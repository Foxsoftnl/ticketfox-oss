<?php

namespace App\Services;

use App\Http\Controllers\AttachmentController;
use App\Models\Asset;
use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\LookupValue;
use App\Models\MailAccount;
use App\Models\MailAction;
use App\Models\MailImportLog;
use App\Models\Person;
use App\Models\Problem;
use App\Models\Setting;
use App\Models\Ticket;
use App\Support\CardNumber;
use App\Support\Html;
use App\Support\LiveUpdates;
use App\Support\Locales;
use App\Support\Modules;
use App\Support\SettingsSchema;
use App\Support\TicketNumber;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Message;

/**
 * Mailimport: nieuwe mail → melding; mail met een nummer in het onderwerp (melding, W…, A…, P…)
 * → actie op die kaart. Automatische antwoorden en eigen mail worden genegeerd, elke mail wordt maar één keer verwerkt.
 */
class MailImportService
{
    public function __construct(protected TicketService $tickets) {}

    /** Map van de adresregel van de laatst verwerkte mail (na verwerken daarheen verplaatsen). */
    /** Object dat bij de laatste nieuwe melding is herkend (voor het logboek) */
    public ?string $recognizedAsset = null;

    public ?string $targetFolder = null;

    /** Laatst verwerkte mail hoe dan ook als gelezen markeren (bv. spam die niet is geïmporteerd). */
    public bool $forceRead = false;

    /** Mailbox ophalen via IMAP. @return array{processed: int, error: ?string} */
    public function run(MailAccount $account, int $limit = 50): array
    {
        $count = 0;
        try {
            if ($account->provider === 'microsoft') {
                $box = new MicrosoftMailbox($account);
                foreach ($account->foldersToImport() as $f) {
                    $target = $this->forFolder($account, $f['overrides']);
                    foreach ($box->fetch($limit, $f['folder']) as $mail) {
                        $this->process($target, Message::fromString($mail['mime']));
                        $box->done($mail['id'], $this->targetFolder, $this->forceRead);
                        $count++;
                    }
                }
                $account->forceFill(['last_run_at' => now(), 'last_error' => null])->save();

                return ['processed' => $count, 'error' => null];
            }
            $client = $this->client($account);
            $client->connect();
            if (in_array($account->after_import, ['move', 'moveread'], true) && ! $client->getFolderByPath($account->processed_folder)) {
                $client->createFolder($account->processed_folder);
            }
            foreach ($account->foldersToImport() as $f) {
                $folder = $client->getFolderByPath($f['folder']) ?? throw new \RuntimeException(__('Folder ":folder" does not exist.', ['folder' => $f['folder']]));
                $query = $folder->query()->leaveUnread()->setFetchOrder('asc');
                // Als gelezen markeren: wat al gelezen is, wordt niet (opnieuw) geïmporteerd
                $messages = ($account->after_import === 'read' ? $query->unseen() : $query->all())->limit($limit)->get();
                $target = $this->forFolder($account, $f['overrides']);
                foreach ($messages as $message) {
                    $this->process($target, $message);
                    // Niet geïmporteerd (spam): als gelezen, naar de spammap of de gewone map; nooit verwijderen
                    if ($this->forceRead) {
                        $message->setFlag('Seen');
                        $to = $this->targetFolder ?: (in_array($account->after_import, ['move', 'moveread'], true) ? $account->processed_folder : null);
                        if ($to) {
                            if (! $client->getFolderByPath($to)) {
                                $client->createFolder($to);
                            }
                            $message->move($to);
                        }
                        $count++;

                        continue;
                    }
                    if ($this->targetFolder) {
                        if (in_array($account->after_import, ['moveread', 'read'], true)) {
                            $message->setFlag('Seen');
                        }
                        if (! $client->getFolderByPath($this->targetFolder)) {
                            $client->createFolder($this->targetFolder);
                        }
                        $message->move($this->targetFolder);
                        $count++;

                        continue;
                    }
                    match ($account->after_import) {
                        'move' => $message->move($account->processed_folder),
                        'moveread' => [$message->setFlag('Seen'), $message->move($account->processed_folder)],
                        'delete' => $message->delete(true),
                        default => $message->setFlag('Seen'),
                    };
                    $count++;
                }
            }
            $client->disconnect();
            $account->forceFill(['last_run_at' => now(), 'last_error' => null])->save();

            return ['processed' => $count, 'error' => null];
        } catch (Throwable $e) {
            Log::warning("Mailimport {$account->name}: ".$e->getMessage());
            $account->forceFill(['last_run_at' => now(), 'last_error' => Str::limit($e->getMessage(), 1000)])->save();

            return ['processed' => $count, 'error' => $e->getMessage()];
        }
    }

    /** Mailbox met de instellingen van een extra map (lijn, groep, categorie); niet opgeslagen. */
    protected function forFolder(MailAccount $account, array $overrides): MailAccount
    {
        if (! $overrides) {
            return $account;
        }
        $copy = clone $account;
        // Andere groep of categorie: subcategorie van de mailbox past dan niet meer
        if (isset($overrides['category_id']) || isset($overrides['operator_group_id'])) {
            $overrides += ['subcategory_id' => null];
        }

        return $copy->forceFill($overrides);
    }

    /**
     * Mappen van de mailbox (knop "Mappen ophalen"): IMAP-paden of Microsoft 365-mappen.
     *
     * @return list<array{value: string, label: string}>
     */
    public function folders(MailAccount $account): array
    {
        if ($account->provider === 'microsoft') {
            return (new MicrosoftMailbox($account))->folders();
        }
        $client = $this->client($account);
        $client->connect();
        $out = [];
        $walk = function ($folders) use (&$walk, &$out) {
            foreach ($folders as $f) {
                $out[] = ['value' => (string) $f->path, 'label' => (string) $f->full_name];
                if ($f->children && count($f->children)) {
                    $walk($f->children);
                }
            }
        };
        $walk($client->getFolders(true));
        $client->disconnect();

        return $out;
    }

    /** Alleen inloggen en de map openen (knop "Verbinding testen"). */
    public function test(MailAccount $account): ?string
    {
        try {
            if ($account->provider === 'microsoft') {
                return (new MicrosoftMailbox($account))->test();
            }
            $client = $this->client($account);
            $client->connect();
            $folder = $client->getFolderByPath($account->folder);
            $client->disconnect();

            return $folder ? null : __('Connected, but the folder ":folder" does not exist.', ['folder' => $account->folder]);
        } catch (Throwable $e) {
            return $e->getMessage();
        }
    }

    protected function client(MailAccount $a)
    {
        return (new ClientManager(['options' => ['fetch_order' => 'asc']]))->make([
            'host' => $a->host, 'port' => $a->port, 'encryption' => $a->encryption === 'none' ? false : $a->encryption,
            'validate_cert' => $a->validate_cert, 'username' => $a->username, 'password' => (string) $a->password,
            'protocol' => 'imap', 'timeout' => 30,
        ]);
    }

    /** Een losse mail (bv. .eml) verwerken; gebruikt door tests en "Nu ophalen". */
    public function importRaw(MailAccount $account, string $raw): MailImportLog
    {
        return $this->process($account, Message::fromString($raw));
    }

    /* ------------------------------------------------------------------ Verwerken */

    public function process(MailAccount $account, Message $m): MailImportLog
    {
        $from = $m->getFrom()->first();
        $email = mb_strtolower(trim((string) ($from?->mail ?? '')));
        // Naam zonder aanhalingstekens; is de "naam" gewoon het adres, dan alleen het adres
        $name = trim((string) ($from?->personal ?? ''), " \t\"'") ?: $email;
        if (mb_strtolower($name) === $email) {
            $name = $email;
        }
        $subject = self::decodeHeader(trim((string) $m->getSubject())) ?: __('(no subject)');
        $messageId = trim((string) $m->getMessageId(), '<> ');
        $log = fn (string $result, ?string $target = null, ?string $url = null, ?string $note = null) => MailImportLog::create([
            'mail_account_id' => $account->id, 'message_id' => $messageId ?: null, 'from' => Str::limit($name !== $email ? "{$name} <{$email}>" : $email, 250, ''),
            'subject' => Str::limit($subject, 490, ''), 'result' => $result, 'target' => $target, 'target_url' => $url, 'note' => $note, 'created_at' => now(),
        ]);

        // Adresregel (alias): eigen instellingen voor een nieuwe melding en eigen map na verwerken (ook bij reacties)
        $rule = $account->addressRuleFor($this->recipients($m));
        $this->targetFolder = $rule['folder'] ?? null;
        $this->forceRead = false;
        $this->recognizedAsset = null;
        try {
            if ($messageId && MailImportLog::where('mail_account_id', $account->id)->where('message_id', $messageId)->whereIn('result', ['created', 'appended'])->exists()) {
                return $log('ignored', note: __('Already processed'));
            }
            if ($reason = $this->ignoreReason($account, $m, $email, $subject)) {
                return $log('ignored', note: $reason);
            }
            [$html, $attachments] = $this->content($m);
            // Spampreventie: niet importeren; naar een aparte map, of de gewone map en als gelezen markeren
            $h = $m->getHeader();
            if ($spam = $account->spamReason($email, $subject, $html, $attachments, ['flag' => (string) $h?->get('x-spam-flag'), 'scl' => (string) $h?->get('x-ms-exchange-organization-scl')])) {
                $settings = $account->spamSettings();
                $this->forceRead = true;
                if ($settings['action'] === 'folder') {
                    $this->targetFolder = trim((string) $settings['folder']) ?: __('Junk email', [], Locales::default());
                }
                $informed = $this->notifySpamSender($account, $settings, $email, $subject, $spam);

                return $log('ignored', note: $informed ? __(':reason · sender informed', ['reason' => $spam]) : $spam);
            }
            if (! ($rule['unlimited'] ?? false) && ($flood = $this->floodReason($account, $email))) {
                return $log('ignored', note: $flood);
            }
            // Automatische mail: wel verwerken, maar geen mail aan de "aanmelder" (geen bevestiging naar een systeem)
            $automatic = $this->isAutomatic($m);
            ActionService::$skipCaller = $automatic;
            $person = $email ? Person::query()->active()->whereRaw('lower(email) = ?', [$email])->first() : null;

            // Antwoord op een bestaande kaart?
            $hit = $this->findReference($subject);
            // Afgemeld of gearchiveerd: een reactie daarop wordt een nieuwe melding (met verwijzing naar de oude)
            $closedTicket = null;
            if ($hit && ($hit[1]->closed_at || $hit[1]->archived_at)) {
                $closedTicket = $hit[1];
                $hit = null;
            }
            $closedNote = $closedTicket ? ($closedTicket->archived_at
                ? __('Reply to archived ticket :number', ['number' => $closedTicket->number])
                : __('Reply to closed ticket :number', ['number' => $closedTicket->number])) : null;
            if ($hit) {
                [$label, $url] = $this->append($account, $hit, $html, $attachments, $person, $name, $email, $subject, $m);

                return $log('appended', $label, $url, $automatic ? __('Automatic email: no message to the sender') : null);
            }

            if ($account->known_senders_only && ! $person) {
                return $log('ignored', note: __('Unknown sender (only known senders allowed)'));
            }
            if ($closedTicket) {
                // Alleen de nieuwe tekst, met een verwijzing naar de afgemelde/gearchiveerde melding
                $html = '<p><i>'.e($closedNote).'.</i></p>'.$this->stripQuoted($html);
            }
            // Nummer van een wijziging, activiteit of probleem in het onderwerp: mail komt nooit op die kaart, wel een
            // nieuwe melding met een verwijzing
            $mentioned = $this->mentionedCard($subject);
            if ($mentioned) {
                $html = '<p><i>'.e(__('Refers to :card.', ['card' => $mentioned])).'</i></p>'.$html;
            }
            $target = $rule ? $this->forFolder($account, $rule['overrides']) : $account;
            $ticket = $this->createTicket($target, $html, $attachments, $person, $name, $email, $subject, $m, $rule['address'] ?? null);
            if ($closedTicket) {
                $closedTicket->actions()->create(['type' => 'system', 'visible_to_caller' => false,
                    'body' => $closedTicket->archived_at
                        ? __('Reply by email received after archiving: new ticket :number', ['number' => $ticket->number])
                        : __('Reply by email received after closing: new ticket :number', ['number' => $ticket->number])]);
            }

            $note = implode(' · ', array_filter([$rule ? __('Address rule :address', ['address' => $rule['address']]) : null, $closedNote,
                $mentioned ? __('Refers to :card', ['card' => $mentioned]) : null,
                $this->recognizedAsset ? __('Object :number recognised', ['number' => $this->recognizedAsset]) : null, $automatic ? __('Automatic email: no confirmation') : null]));

            return $log('created', __('Ticket :number', ['number' => $ticket->number]), "/meldingen/{$ticket->id}", $note ?: null);
        } catch (Throwable $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->first() : $e->getMessage();
            Log::warning("Mailimport {$account->name}: {$msg}");

            return $log('error', note: Str::limit((string) $msg, 1000));
        } finally {
            ActionService::$skipCaller = false;
        }
    }

    /**
     * Spampreventie: de afzender laten weten dat de mail niet is afgeleverd (als dat aan staat). Nooit bij een vervalste
     * afzender (door de mailserver als spam gemarkeerd), noreply-/systeemadressen of het eigen domein; hooguit één bericht
     * per afzender per 24 uur (voorkomt "backscatter").
     */
    protected function notifySpamSender(MailAccount $account, array $settings, string $email, string $subject, string $reason): bool
    {
        if (! $settings['notify'] || $email === '' || $reason === __('Spam filter: marked as spam by the mail server')) {
            return false;
        }
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $ownDomains = collect([$account->address(), config('mail.from.address'), Setting::get('mail.from_address')])
            ->filter()->map(fn ($a) => mb_strtolower(substr((string) strrchr((string) $a, '@'), 1)))->filter()->all();
        if (preg_match('/^(no-?reply|do-?not-?reply|mailer-daemon|postmaster|bounce)/i', $local) || in_array(mb_strtolower($domain), $ownDomains, true)) {
            return false;
        }
        if (! Cache::add("spam-notify:{$account->id}:".sha1($email), 1, now()->addDay())) {
            return false;
        }
        $action = $settings['notify_action_id'] ? MailAction::query()->whereNull('archived_at')->where('active', true)->find($settings['notify_action_id']) : null;
        if (! $action) {
            return false;
        }
        // Mailactie uit Actiebeheer; velden: [Reden], [Afzender], [Onderwerp_mail] (geen melding: meldingvelden blijven leeg)
        $svc = app(ActionService::class);
        $t = new Ticket;
        $values = array_map(fn ($v) => is_string($v) && str_contains($v, '/meldingen/') ? '' : $v, $svc->values($t));
        $values = array_merge($values, ['Reden' => (string) preg_replace('/^[^:]+:\s*/', '', $reason), 'Afzender' => $email, 'Onderwerp_mail' => $subject,
            'E-mail_aanmelder' => $email, 'Naam_aanmelder' => $email]);
        $html = $svc->document((string) $action->format, (string) $action->body, $t, $values);
        $mailSubject = trim((string) preg_replace('/\s+/', ' ', $svc->render((string) $action->subject, $t, false, $values))) ?: __('Your email was not delivered');
        try {
            Mail::html($html, fn ($m) => $m->to($email)->subject($mailSubject));
        } catch (Throwable $e) {
            Log::warning("Spampreventie {$account->name}: bericht aan afzender mislukt: ".$e->getMessage());

            return false;
        }

        return true;
    }

    /**
     * Gecodeerd onderwerp (=?utf-8?B?…?=) dat de mailbibliotheek niet ontsleutelde, bv. een onderwerp in meerdere
     * gecodeerde stukken: alsnog leesbaar maken.
     */
    public static function decodeHeader(string $value): string
    {
        if (! str_contains($value, '=?')) {
            return $value;
        }
        $decoded = iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
        if ($decoded === false || str_contains($decoded, '=?')) {
            $decoded = mb_decode_mimeheader($value);
        }

        return trim((string) $decoded);
    }

    /** Automatisch verstuurde mail (monitoring, GitHub, nieuwsbrief, mailinglijst): wel verwerken, maar nooit een bevestiging terug. */
    protected function isAutomatic(Message $m): bool
    {
        $h = $m->getHeader();
        $auto = mb_strtolower(trim((string) $h?->get('auto-submitted')));

        return ($auto !== '' && $auto !== 'no')
            || in_array(mb_strtolower((string) $h?->get('precedence')), ['bulk', 'junk', 'list'], true)
            || $h?->has('list-id') || $h?->has('list-unsubscribe');
    }

    /**
     * Beveiliging tegen mail-lussen: stuurt één afzender meer dan het ingestelde aantal mails binnen de tijd, dan wordt
     * mail van dat adres een tijd niet verwerkt. Geeft de reden terug (voor het logboek), anders null.
     */
    protected function floodReason(MailAccount $account, string $email): ?string
    {
        $s = $account->spamSettings();
        $max = (int) $s['flood_max'];
        if ($max <= 0 || $email === '') {
            return null;
        }
        $key = 'mailimport:flood:'.(tenant()?->getTenantKey() ?? 'central').":{$account->id}:".sha1($email);
        if ($until = Cache::get("{$key}:blocked")) {
            return __('Too much email from this address: blocked until :time', ['time' => Carbon::parse($until)->timezone(config('app.timezone'))->format('H:i')]);
        }
        $minutes = max(1, (int) $s['flood_minutes']);
        RateLimiter::hit($key, $minutes * 60);
        if (RateLimiter::attempts($key) <= $max) {
            return null;
        }
        $until = now()->addMinutes(max(1, (int) $s['flood_block']));
        Cache::put("{$key}:blocked", $until->toIso8601String(), $until);
        RateLimiter::clear($key);
        Log::warning("Mailimport {$account->name}: {$email} geblokkeerd tot {$until->format('H:i')} (meer dan {$max} mails in {$minutes} minuten)");

        return __('Too much email from this address (more than :max in :minutes minutes): blocked until :time', ['max' => $max, 'minutes' => $minutes, 'time' => $until->timezone(config('app.timezone'))->format('H:i')]);
    }

    /**
     * Automatische antwoorden (afwezigheid, autoresponders) en onze eigen mail niet verwerken: dat zijn reacties op onze
     * mail en daar ontstaan lussen mee. Andere automatische mail (monitoring, GitHub, nieuwsbrieven) wordt wel verwerkt,
     * zonder bevestiging (zie isAutomatic) en binnen de limiet per afzender.
     */
    protected function ignoreReason(MailAccount $account, Message $m, string $email, string $subject): ?string
    {
        $h = $m->getHeader();
        if (str_starts_with(mb_strtolower(trim((string) $h?->get('auto-submitted'))), 'auto-replied')) {
            return __('Automatic reply (Auto-Submitted: auto-replied)');
        }
        if ($h?->has('x-autoreply') || $h?->has('x-autorespond')) {
            return __('Automatic reply');
        }
        if (mb_strtolower((string) $h?->get('precedence')) === 'auto_reply') {
            return __('Automatic reply (Precedence)');
        }
        if (preg_match('/^(automatisch antwoord|automatic reply|auto(matic)?[- ]?reply|out of office|afwezig|niet aanwezig)\b/i', $subject)) {
            return __('Out-of-office message');
        }
        $own = array_filter([mb_strtolower($account->address()), mb_strtolower((string) config('mail.from.address')),
            mb_strtolower((string) (Setting::get('mail.from_address') ?? ''))]);
        if ($email === '' || in_array($email, $own, true)) {
            return $email === '' ? __('No sender') : __('Email from our own address');
        }

        return null;
    }

    /** Veilig maken en opruimen: hooguit één lege regel achter elkaar, geen lege regels aan begin of eind. */
    protected function clean(string $html): string
    {
        $empty = '<p>(?:\s|&nbsp;|&#160;|<br\s*/?>)*</p>';
        $out = preg_replace("~(?:{$empty}\s*){2,}~i", '<p></p>', Html::clean($html)) ?? '';

        return trim(preg_replace(["~^(?:{$empty}\s*)+~i", "~(?:\s*{$empty})+$~i"], '', $out) ?? $out);
    }

    /** HTML van de mail (veilig) + bijlagen; inline afbeeldingen (cid:) worden later naar de opgeslagen bijlage gezet. */
    protected function content(Message $m): array
    {
        // Platte tekst: HTML-codes die sommige systemen er toch in zetten (bv. Proxmox: &#039;) eerst terug naar tekens,
        // anders staat er in de melding letterlijk "&#039;"
        $html = $m->hasHTMLBody() ? $m->getHTMLBody()
            : '<p>'.nl2br(e(html_entity_decode(trim($m->getTextBody()), ENT_QUOTES | ENT_HTML5, 'UTF-8'))).'</p>';
        // Alleen de inhoud van <body>, zonder stijl/script
        if (preg_match('#<body[^>]*>(.*)</body>#is', $html, $b)) {
            $html = $b[1];
        }
        $html = preg_replace('#<(style|script|head)[^>]*>.*?</\1>#is', '', $html) ?? $html;
        // Outlook en webmail zetten tekst in <div>'s en handtekeningen in tabellen: als alinea's en regels houden
        $html = Html::mailBlocks($html);

        $attachments = [];
        foreach ($m->getAttachments() as $att) {
            $attachments[] = [
                'name' => (string) ($att->name ?: __('attachment')), 'content' => (string) $att->content,
                'mime' => (string) ($att->getMimeType() ?: 'application/octet-stream'), 'cid' => trim((string) $att->id, '<> '),
                'inline' => mb_strtolower((string) $att->disposition) === 'inline',
            ];
        }

        return [$html, $attachments];
    }

    /**
     * Alleen het nieuwe deel van een antwoord: alles vanaf het geciteerde eerdere gesprek eraf
     * (Outlook "Van:/Verzonden:", Gmail-citaat, "Op … schreef …:", "-----Oorspronkelijk bericht-----", blockquote).
     */
    public function stripQuoted(string $html): string
    {
        $markers = [
            '/<div[^>]*id=["\']?(divRplyFwdMsg|appendonsend|mail-editor-reference-message-container)/i',
            '/<div[^>]*class=["\'][^"\']*(gmail_quote|gmail_attr|yahoo_quoted|moz-cite-prefix|OutlookMessageHeader)/i',
            '/<blockquote\b/i',
            '/-{2,}\s*(Original Message|Oorspronkelijk bericht|Origineel bericht|Forwarded message|Doorgestuurd bericht)\s*-{2,}/i',
            // Outlook-kop in tekst: "Van: … Verzonden: …" (of From/Sent/Date)
            '/(?:<(?!\/)[^>]+>|\s)*\b(Van|From)\s*:(?:(?!<\/?(?:p|div)\b).){0,300}?(?:<[^>]+>|\s|&nbsp;)*(?:(?:<[^>]+>|\s|&nbsp;)*[^<]{0,300}?)?\b(Verzonden|Sent|Datum|Date)\s*:/isu',
            '/(?:<(?!\/)[^>]+>|\s)*\bOp\b[^<]{4,160}\b(schreef|het volgende geschreven)[^<]{0,80}:/iu',
            '/(?:<(?!\/)[^>]+>|\s)*\bOn\b[^<]{4,180}\bwrote\s*:/iu',
            '/<hr\b[^>]*>(?=(?:\s|<[^>]+>|&nbsp;)*(?:<b>)?\s*(Van|From)\s*:)/i',
        ];
        $cut = strlen($html);
        foreach ($markers as $re) {
            if (preg_match($re, $html, $m, PREG_OFFSET_CAPTURE) && $m[0][1] < $cut) {
                $cut = $m[0][1];
            }
        }
        $new = substr($html, 0, $cut);

        // Niets over (bv. alleen een citaat)? Dan het origineel houden
        return trim(html_entity_decode(strip_tags($new))) === '' ? $html : $new;
    }

    /**
     * Wijziging, activiteit of probleem genoemd in het onderwerp (volgens het ingestelde nummerformaat of het standaard-
     * formaat): alleen voor een verwijzing in de nieuwe melding. Mail komt nooit rechtstreeks op die kaarten.
     */
    public function mentionedCard(string $subject): ?string
    {
        // Tekst per soort (hele zin met het nummer erin), bv. "wijziging W 26 001"
        $labels = [
            'activities' => fn ($n) => __('activity :number', ['number' => $n]),
            'changes' => fn ($n) => __('change :number', ['number' => $n]),
            'problems' => fn ($n) => __('problem :number', ['number' => $n]),
        ];
        foreach ([[ChangeActivity::class, 'activities'], [Change::class, 'changes'], [Problem::class, 'problems']] as [$class, $type]) {
            foreach (CardNumber::patterns($type) as $re) {
                if (! preg_match_all($re, $subject, $all)) {
                    continue;
                }
                foreach ($all[1] as $candidate) {
                    $compact = mb_strtolower(preg_replace('/\s+/', '', $candidate));
                    if ($card = $class::query()->whereRaw("lower(replace(number, ' ', '')) = ?", [$compact])->first()) {
                        return $labels[$type]($card->number);
                    }
                }
            }
        }

        return null;
    }

    /** Meldingnummer in het onderwerp (alleen meldingen: mail komt nooit op een wijziging, activiteit of probleem). */
    public function findReference(string $subject): ?array
    {
        // Meldingnummer volgens het ingestelde formaat (bv. "INC-00042" of "26 11 23 012").
        // Spaties tellen niet mee; het nummer moet bij een bestaande melding horen.
        $format = (string) (Setting::get('tickets.numbering', [])['format'] ?? '{YY} {MM} {DD} {###}');
        // Alleen het ingestelde formaat: na het wijzigen van de nummering worden oude nummers niet meer herkend
        foreach ([TicketNumber::pattern($format)] as $re) {
            if (! preg_match_all($re, $subject, $all)) {
                continue;
            }
            foreach ($all[1] as $candidate) {
                $compact = mb_strtolower(preg_replace('/\s+/', '', $candidate));
                if ($t = Ticket::query()->whereRaw("lower(replace(number, ' ', '')) = ?", [$compact])->first()) {
                    return ['ticket', $t];
                }
            }
        }

        return null;
    }

    protected function append(MailAccount $account, array $hit, string $html, array $attachments, ?Person $person, string $name, string $email, string $subject, Message $m): array
    {
        [, $card] = $hit;
        /** @var Ticket $card */
        $saved = $this->storeAttachments($card, $attachments);
        $full = $this->clean($this->replaceCids($html, $saved));
        // In de actie alleen het nieuwe antwoord; het volledige gesprek blijft bij Bijlagen → E-mailberichten
        $body = $this->clean($this->replaceCids($this->stripQuoted($html), $saved)) ?: $full;
        $before = ['operator_id' => $card->operator_id];
        $authorPerson = $person?->id ?? ($email && mb_strtolower((string) $card->caller?->email) === $email ? $card->caller_id : null);
        $reply = $card->actions()->create([
            'type' => 'action', 'visible_to_caller' => true, 'author_person_id' => $authorPerson,
            // Onbekende afzender: naam en adres bovenaan, zodat je ziet van wie de reactie komt
            'body' => ($authorPerson ? '' : '<p><b>'.e(__('Email from :sender', ['sender' => $name !== $email ? "{$name} <{$email}>" : $email])).'</b></p>').($body ?: '<p>'.e(__('(empty email)')).'</p>'),
        ]);
        $this->recordEmail($card, $account, $name, $email, $subject, $full);
        // Volledige mail (met het geciteerde gesprek) bewaren; in de actie staat alleen het nieuwe antwoord
        $this->storeOriginal($card, $m, __('Reply by email from :sender', ['sender' => $name !== $email ? "{$name} <{$email}>" : $email]), $reply->id);
        if ($card->completed_at && ! $card->closed_at && $account->reopen_completed) {
            $this->tickets->save($card, ['completed' => false], null);
            $card->actions()->create(['type' => 'system', 'body' => __('Reopened by reply by email'), 'visible_to_caller' => false]);
        } elseif (! $card->completed_at && (SettingsSchema::values('selfserviceportal')['reply_status_mail'] ?? false) && ($status = (int) (SettingsSchema::values('selfserviceportal')['reply_status_id'] ?? 0)) && $status !== (int) $card->status_id) {
            // Instellingen → Selfserviceportal: status bij reactie van de aanmelder geldt ook voor een reactie per mail
            $this->tickets->save($card, ['status_id' => $status], null);
        } else {
            $card->forceFill(['updated_by' => null])->touch();
            app(ActionService::class)->callerReacted($card->fresh());
        }
        app(NotificationService::class)->ticketSaved($card->fresh(), $before, null, [], fn () => __('Reply by email from :sender', ['sender' => $name ?: $email]), false);

        // Live: "gewijzigd door Mailimport" in plaats van "Systeem"
        app(LiveUpdates::class)->flush('Mailimport');

        return [__('Ticket :number', ['number' => $card->number]), "/meldingen/{$card->id}"];
    }

    /**
     * Ontvangers van de mail (Aan, CC en de afleveradressen in de kopregels), in kleine letters.
     *
     * @return list<string>
     */
    public function recipients(Message $m): array
    {
        $out = [];
        foreach ([$m->getTo(), $m->getCc()] as $list) {
            foreach ($list?->toArray() ?? [] as $a) {
                $out[] = (string) ($a->mail ?? '');
            }
        }
        $h = $m->getHeader();
        foreach (['delivered-to', 'x-original-to', 'envelope-to'] as $key) {
            if ($h?->has($key)) {
                preg_match_all('/[^\s<>,;"]+@[^\s<>,;"]+/', (string) $h->get($key), $hits);
                array_push($out, ...$hits[0]);
            }
        }

        return array_values(array_unique(array_filter(array_map(fn ($a) => mb_strtolower(trim($a)), $out))));
    }

    protected function createTicket(MailAccount $account, string $html, array $attachments, ?Person $person, string $name, string $email, string $subject, Message $m, ?string $to = null): Ticket
    {
        $entryType = $account->entry_type_id ?? LookupValue::query()->list('entry_types')->whereRaw('lower(name) = ?', ['e-mail'])->value('id');
        $data = array_filter([
            'line' => $account->line ?: 1,
            'caller_id' => $person?->id, 'caller_name' => $person ? null : $name, 'caller_email' => $person ? null : $email,
            'subject' => Str::limit(preg_replace('/^\s*((re|fw|fwd|antw|doorst)\s*:\s*)+/i', '', $subject) ?: $subject, 200, ''),
            'request' => $this->clean($html) ?: '<p>'.e(__('(empty email)')).'</p>',
            'entry_type_id' => $entryType, 'ticket_type_id' => $account->ticket_type_id, 'category_id' => $account->category_id,
            'subcategory_id' => $account->subcategory_id, 'impact_id' => $account->impact_id, 'urgency_id' => $account->urgency_id,
            'operator_group_id' => $account->operator_group_id,
        ], fn ($v) => $v !== null);
        // Precies één object genoemd (nummer, hostnaam of serienummer): meteen koppelen; bij meer dan één niets doen
        if ($asset = $this->mentionedAsset($subject.' '.strip_tags($this->stripQuoted($html)))) {
            $data['asset_id'] = $asset->id;
            $this->recognizedAsset = $asset->number;
        }
        $ticket = $this->tickets->save(new Ticket, $data, null);

        if ($attachments) {
            $saved = $this->storeAttachments($ticket, $attachments);
            // Inline afbeeldingen in het verzoek naar de opgeslagen bijlagen laten wijzen
            if ($saved && ($req = $ticket->actions()->where('type', 'request')->first())) {
                $req->update(['body' => $this->clean($this->replaceCids($html, $saved))]);
            }
        }
        $this->recordEmail($ticket, $account, $name, $email, $subject, $this->clean($html), $to);
        $this->storeOriginal($ticket, $m, $to ? __('Original request by email, received at :address', ['address' => $to]) : __('Original request by email'));

        return $ticket;
    }

    /**
     * Het object dat in de mail wordt genoemd: op nummer (met of zonder streepje/spatie), hostnaam of serienummer,
     * als heel woord. Alleen als het er precies één is; bij geen of meerdere: null.
     */
    protected function mentionedAsset(string $text): ?Asset
    {
        if (! Modules::enabled('assets')) {
            return null;
        }
        preg_match_all('/[\p{L}\p{N}][\p{L}\p{N}._-]*[\p{L}\p{N}]/u', mb_strtolower(html_entity_decode($text, ENT_QUOTES | ENT_HTML5)), $m);
        $words = array_values(array_unique(array_filter($m[0], fn ($w) => mb_strlen($w) >= 3)));
        if (! $words) {
            return null;
        }
        // Nummers ook zonder streepje/spatie ("FC1-C113", "fc1c113")
        $normal = array_values(array_unique(array_map(fn ($w) => str_replace(['-', ' '], '', $w), $words)));
        $words = array_slice($words, 0, 2000);
        $normal = array_slice($normal, 0, 2000);
        $in = fn (array $list) => implode(',', array_fill(0, count($list), '?'));
        $hits = Asset::query()->whereNull('archived_at')
            ->where(fn ($q) => $q->whereRaw("lower(replace(replace(number, '-', ''), ' ', '')) in ({$in($normal)})", $normal)
                ->orWhereRaw("lower(data->>'hostnaam') in ({$in($words)})", $words)
                ->orWhereRaw("lower(data->>'serienummer') in ({$in($words)})", $words))
            ->limit(2)->get(['id', 'number']);

        return $hits->count() === 1 ? $hits->first() : null;
    }

    /** "Originele aanvraag" bij een melding uit de mail: de oorspronkelijke e-mail als .eml (bekijken kan in het bestandsvenster). */
    protected function storeOriginal(Ticket $ticket, Message $m, ?string $description = null, ?int $actionId = null): void
    {
        try {
            $raw = rtrim($m->getHeader()?->raw ?? '')."\r\n\r\n".$m->getRawBody();
            if (strlen($raw) > 30 * 1024 * 1024 || trim($m->getRawBody()) === '') {
                return;
            }
            $path = "attachments/tickets/{$ticket->id}/".Str::uuid().'.eml';
            Storage::disk('local')->put($path, $raw);
            $ticket->attachments()->create([
                'name' => __('Original email').'.eml', 'path' => $path, 'mime' => 'message/rfc822', 'size' => strlen($raw),
                'description' => $description ?? __('Original request by email'), 'visible_to_caller' => false, 'uploaded_by' => null, 'is_original' => true, 'ticket_action_id' => $actionId,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** @return array<string, int> cid => bijlage-id */
    protected function storeAttachments(Ticket $ticket, array $attachments): array
    {
        $byCid = [];
        foreach ($attachments as $a) {
            $ext = mb_strtolower(pathinfo($a['name'], PATHINFO_EXTENSION));
            if (in_array($ext, AttachmentController::BLOCKED, true) || strlen($a['content']) > 25 * 1024 * 1024 || $a['content'] === '') {
                continue;
            }
            $path = "attachments/tickets/{$ticket->id}/".Str::uuid().($ext ? ".{$ext}" : '');
            Storage::disk('local')->put($path, $a['content']);
            $att = $ticket->attachments()->create([
                'name' => Str::limit($a['name'], 250, ''), 'path' => $path, 'mime' => $a['mime'], 'size' => strlen($a['content']),
                'description' => __('From email'), 'visible_to_caller' => true, 'uploaded_by' => null,
            ]);
            if ($a['cid']) {
                $byCid[$a['cid']] = $att->id;
            }
        }

        return $byCid;
    }

    protected function replaceCids(string $html, array $byCid): string
    {
        return preg_replace_callback('/src=(["\'])cid:([^"\']+)\1/i', fn ($m) => isset($byCid[$m[2]]) ? 'src="/bijlagen/'.$byCid[$m[2]].'?bekijken=1"' : $m[0], $html) ?? $html;
    }

    protected function recordEmail(Ticket $t, MailAccount $account, string $name, string $email, string $subject, string $body, ?string $to = null): void
    {
        $t->emails()->create([
            'direction' => 'in', 'from' => $name !== $email ? "{$name} <{$email}>" : $email, 'to' => $to ?: $account->address(),
            'subject' => Str::limit($subject, 250, ''), 'format' => 'editor', 'body' => $body, 'status' => 'received',
        ]);
    }
}
