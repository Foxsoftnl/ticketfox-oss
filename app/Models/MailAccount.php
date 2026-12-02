<?php

namespace App\Models;

use App\Casts\SafeEncrypted;
use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Mailbox voor de mailimport (IMAP). Het wachtwoord wordt versleuteld opgeslagen. */
class MailAccount extends Model
{
    use Archivable;

    protected $guarded = ['id', 'archived_at'];

    protected $hidden = ['password', 'ms_client_secret'];

    /** Zelfde standaardwaarden als de database, ook vóór het opnieuw inlezen */
    protected $attributes = [
        'active' => true, 'provider' => 'imap', 'port' => 993, 'encryption' => 'ssl', 'validate_cert' => true, 'folder' => 'INBOX',
        'after_import' => 'move', 'processed_folder' => 'Verwerkt', 'line' => 1, 'known_senders_only' => false, 'reopen_completed' => true,
    ];

    protected $casts = [
        'active' => 'boolean', 'validate_cert' => 'boolean', 'known_senders_only' => 'boolean', 'reopen_completed' => 'boolean',
        'password' => SafeEncrypted::class, 'ms_client_secret' => SafeEncrypted::class, 'last_run_at' => 'datetime', 'folder_rules' => 'array', 'address_rules' => 'array', 'spam_rules' => 'array',
    ];

    /**
     * Op te halen mappen: de map van de mailbox zelf, plus de extra mappen met hun eigen lijn/groep/categorie.
     *
     * @return list<array{folder: string, overrides: array<string, mixed>}>
     */
    public function foldersToImport(): array
    {
        $out = [['folder' => (string) ($this->folder ?: ($this->provider === 'microsoft' ? 'inbox' : 'INBOX')), 'overrides' => []]];
        foreach ((array) ($this->folder_rules ?? []) as $r) {
            if (blank($r['folder'] ?? null)) {
                continue;
            }
            $out[] = ['folder' => (string) $r['folder'], 'overrides' => array_filter([
                'line' => isset($r['line']) && $r['line'] !== '' ? (int) $r['line'] : null,
                'operator_group_id' => $r['operator_group_id'] ?? null,
                'category_id' => $r['category_id'] ?? null,
            ], fn ($v) => $v !== null && $v !== '')];
        }

        return $out;
    }

    /** Velden die een adresregel kan zetten (leeg = zoals bij de mailbox of map). */
    public const ADDRESS_RULE_FIELDS = ['line', 'operator_group_id', 'category_id', 'subcategory_id', 'ticket_type_id', 'impact_id', 'urgency_id'];

    /**
     * Eerste adresregel waarvan het adres bij de ontvangers staat (Aan, CC of Delivered-To/X-Original-To).
     *
     * @param  list<string>  $recipients  kleine letters
     * @return array{address: string, overrides: array<string, mixed>, folder: ?string, unlimited: bool}|null
     */
    public function addressRuleFor(array $recipients): ?array
    {
        foreach ((array) ($this->address_rules ?? []) as $r) {
            $address = mb_strtolower(trim((string) ($r['address'] ?? '')));
            if ($address === '' || ! in_array($address, $recipients, true)) {
                continue;
            }
            $overrides = [];
            foreach (self::ADDRESS_RULE_FIELDS as $k) {
                if (isset($r[$k]) && $r[$k] !== '' && $r[$k] !== null) {
                    $overrides[$k] = (int) $r[$k];
                }
            }

            return ['address' => $address, 'overrides' => $overrides, 'folder' => trim((string) ($r['folder'] ?? '')) ?: null,
                'unlimited' => (bool) ($r['unlimited'] ?? false)];
        }

        return null;
    }

    /** Spampreventie: standaardinstellingen (uit), aangevuld met wat is opgeslagen. @return array<string, mixed> */
    public function spamSettings(): array
    {
        return array_replace(['enabled' => false, 'server_flag' => true, 'senders' => '', 'allow' => '', 'subject' => '', 'body' => '',
            'extensions' => '', 'action' => 'folder', 'folder' => 'Ongewenste e-mail',
            'notify' => false, 'notify_action_id' => null,
            // Beveiliging tegen mail-lussen: meer dan flood_max mails van één afzender binnen flood_minutes → flood_block minuten
            // niets meer van die afzender verwerken (0 = uit). Staat los van "Aan" hierboven.
            'flood_max' => 5, 'flood_minutes' => 10, 'flood_block' => 60], (array) ($this->spam_rules ?? []));
    }

    /**
     * Is deze mail spam volgens de instellingen van de mailbox? Geeft de reden terug (voor het logboek), anders null.
     *
     * @param  list<array{name: string}>  $attachments
     * @param  array{flag?: string, scl?: string}  $server  spamkenmerk van de mailserver (X-Spam-Flag, Microsoft SCL)
     */
    public function spamReason(string $email, string $subject, string $html, array $attachments, array $server = []): ?string
    {
        $s = $this->spamSettings();
        if (! $s['enabled']) {
            return null;
        }
        $lines = fn (string $v) => array_values(array_filter(array_map(fn ($l) => mb_strtolower(trim($l)), preg_split('/[\n,;]+/', $v) ?: [])));
        // Woorden en zinsdelen: alleen Enter scheidt (spaties en komma's horen erbij); witruimte telt als één spatie
        $phrases = fn (string $v) => array_values(array_filter(array_map(fn ($l) => mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $l))), preg_split('/\r?\n/', $v) ?: [])));
        $email = mb_strtolower($email);
        // Afzenderregels: heel adres (iemand@x.nl), domein (@x.nl), einde van het domein (.cn = alles wat op .cn eindigt)
        // of een patroon met * (bv. *@*.cn, nieuwsbrief*@*)
        $matchSender = function (string $rule) use ($email) {
            if (str_contains($rule, '*')) {
                return fnmatch($rule, $email, FNM_CASEFOLD);
            }
            if (str_starts_with($rule, '@')) {
                return str_ends_with($email, $rule);
            }
            if (str_starts_with($rule, '.')) {
                return str_ends_with(substr((string) strrchr($email, '@'), 1), $rule);
            }

            return $email === $rule;
        };
        foreach ($lines((string) $s['allow']) as $rule) {
            if ($matchSender($rule)) {
                return null;
            }
        }
        if ($s['server_flag'] && (mb_strtolower(trim((string) ($server['flag'] ?? ''))) === 'yes' || (int) ($server['scl'] ?? 0) >= 5)) {
            return __('Spam filter: marked as spam by the mail server');
        }
        foreach ($lines((string) $s['senders']) as $rule) {
            if ($matchSender($rule)) {
                return __('Spam filter: sender :rule', ['rule' => $rule]);
            }
        }
        $subj = mb_strtolower((string) preg_replace('/\s+/u', ' ', $subject));
        foreach ($phrases((string) $s['subject']) as $w) {
            if (str_contains($subj, $w)) {
                return __('Spam filter: ":word" in the subject', ['word' => $w]);
            }
        }
        $text = mb_strtolower((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['<br', '</p>', '</div>'], [' <br', ' </p>', ' </div>'], $html)), ENT_QUOTES | ENT_HTML5)));
        foreach ($phrases((string) $s['body']) as $w) {
            if (str_contains($text, $w)) {
                return __('Spam filter: ":word" in the text', ['word' => $w]);
            }
        }
        $exts = array_map(fn ($e) => ltrim($e, '.*'), $lines((string) $s['extensions']));
        foreach ($attachments as $a) {
            $ext = mb_strtolower(pathinfo((string) ($a['name'] ?? ''), PATHINFO_EXTENSION));
            if ($ext !== '' && in_array($ext, $exts, true)) {
                return __('Spam filter: attachment .:ext', ['ext' => $ext]);
            }
        }

        return null;
    }

    public function logs(): HasMany
    {
        return $this->hasMany(MailImportLog::class)->latest('id');
    }

    public function operatorGroup(): BelongsTo
    {
        return $this->belongsTo(OperatorGroup::class);
    }

    /** Mailadres van deze mailbox (voor herkennen van eigen mail en het logboek). */
    public function address(): string
    {
        return (string) ($this->provider === 'microsoft' ? $this->mailbox : $this->username);
    }
}
