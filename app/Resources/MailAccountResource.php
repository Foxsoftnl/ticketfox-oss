<?php

namespace App\Resources;

use App\Models\Category;
use App\Models\LookupValue;
use App\Models\MailAccount;
use App\Models\MailAction;
use App\Models\MailImportLog;
use App\Models\OperatorGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Mailboxen voor de mailimport: server, wat er na verwerken gebeurt, standaardwaarden voor nieuwe meldingen. */
class MailAccountResource extends Resource
{
    public static function slug(): string
    {
        return 'mailboxen';
    }

    public static function model(): string
    {
        return MailAccount::class;
    }

    public static function permission(): string
    {
        return 'admin.mail_import';
    }

    public static function singular(): string
    {
        return __('Mailbox');
    }

    public static function plural(): string
    {
        return __('Mail import');
    }

    public static function newLabel(): string
    {
        return __('New mailbox');
    }

    public static function icon(): string
    {
        return 'mail';
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => __('Name')],
            ['key' => 'username', 'label' => __('Mailbox')],
            ['key' => 'provider', 'label' => __('Type')],
            ['key' => 'active', 'label' => __('Active')],
            ['key' => 'line', 'label' => __('New ticket')],
            ['key' => 'last_run', 'label' => __('Last fetched')],
            ['key' => 'status', 'label' => __('Status')],
        ];
    }

    public function sorts(): array
    {
        return ['name' => 'name', 'username' => 'username', 'last_run' => 'last_run_at'];
    }

    public function row(Model $m): array
    {
        return [
            'name' => $m->name, 'username' => $m->address(), 'provider' => $m->provider === 'microsoft' ? 'Microsoft 365' : 'IMAP', 'active' => $m->active ? __('Yes') : __('No'),
            'line' => $m->line === 2 ? __('Second-line') : __('First-line'), 'last_run' => $m->last_run_at?->format('d-m-Y H:i'),
            'status' => $m->last_error ? __('Error: :message', ['message' => $m->last_error]) : ($m->last_run_at ? 'OK' : '—'),
        ];
    }

    public function rowFlags(Model $m): array
    {
        return ['danger' => (bool) $m->last_error];
    }

    protected static function lookup(string $list): array
    {
        return LookupValue::query()->list($list)->active()->get(['id', 'name'])->map(fn ($v) => ['value' => $v->id, 'label' => $v->name])->all();
    }

    public function sections(): array
    {
        $cats = Category::query()->active()->orderBy('position')->orderBy('name')->get(['id', 'name', 'parent_id']);

        return [
            ['title' => __('Mailbox'), 'fields' => [
                self::text('name', __('Name'), ['required' => true, 'autofocus' => true]),
                ['name' => 'active', 'label' => __('Active'), 'type' => 'checkbox', 'help' => __('Fetch automatically every minute')],
            ]],
            ['title' => __('Connection (mail server)'), 'fields' => [
                self::select('provider', __('Type'), ['microsoft' => __('Microsoft 365 (OAuth)'), 'imap' => __('IMAP (username and password)')]),
            ]],
            ['title' => 'Microsoft 365', 'showWhen' => ['provider' => 'microsoft'], 'fields' => [
                self::text('mailbox', __('Mailbox'), ['required' => true]),
                self::text('ms_tenant_id', __('Tenant ID (directory)'), ['required' => true, 'placeholder' => 'xxxxxxxx-xxxx-…']),
                self::text('ms_client_id', __('Client ID (application)'), ['required' => true, 'placeholder' => 'xxxxxxxx-xxxx-…']),
                self::text('ms_client_secret', __('Client secret'), ['inputType' => 'password', 'placeholder' => __('Leave empty = do not change')]),
                self::text('folder', __('Folder'), ['placeholder' => 'inbox']),
            ]],
            ['title' => __('Server (IMAP)'), 'showWhen' => ['provider' => 'imap'], 'fields' => [
                self::text('host', __('Server'), ['required' => true]),
                self::text('port', __('Port'), ['inputType' => 'number']),
                self::select('encryption', __('Security'), ['ssl' => 'SSL/TLS', 'tls' => 'STARTTLS', 'none' => __('None')]),
                ['name' => 'validate_cert', 'label' => __('Verify certificate'), 'type' => 'checkbox'],
                self::text('username', __('Username'), ['required' => true, 'placeholder' => __('usually the email address')]),
                self::text('password', __('Password'), ['inputType' => 'password', 'placeholder' => __('Leave empty = do not change')]),
                ['name' => 'folder', 'label' => __('Folder'), 'type' => 'text', 'placeholder' => 'INBOX', '_dup' => true],
            ]],
            // Extra mappen met eigen lijn/groep/categorie (bv. map "Infra" → tweedelijns, Infrabeheer); mappen kiezen uit de mailbox
            ['title' => __('Folders'), 'fields' => [
                ['name' => 'folder_rules', 'label' => __('Folders'), 'type' => 'mailfolders', 'hideLabel' => true,
                    'groups' => OperatorGroup::query()->whereNull('archived_at')->orderBy('name')->get(['id', 'name'])->map(fn ($g) => ['value' => $g->id, 'label' => $g->name])->all(),
                    'categories' => $cats->whereNull('parent_id')->map(fn ($c) => ['value' => $c->id, 'label' => $c->name])->values()->all()],
            ]],
            ['title' => __('After processing'), 'fields' => [
                self::select('after_import', __('Mail'), ['move' => __('Move to folder'), 'moveread' => __('Move to folder and mark as read'), 'read' => __('Leave in place, mark as read (read mail is not imported)'), 'delete' => __('Delete')]),
                self::text('processed_folder', __('To folder')),
            ]],
            ['title' => __('Defaults for new tickets'), 'side' => 'right', 'fields' => [
                self::select('line', __('Line'), ['1' => __('First-line ticket'), '2' => __('Second-line ticket')]),
                self::relation('operator_group_id', __('Operator group'), 'behandelaarsgroepen'),
                ['name' => 'category_id', 'label' => __('Category'), 'type' => 'lookup', 'options' => $cats->whereNull('parent_id')->map(fn ($c) => ['value' => $c->id, 'label' => $c->name])->values()->all()],
                ['name' => 'subcategory_id', 'label' => __('Subcategory'), 'type' => 'lookup', 'dependsOn' => 'category_id',
                    'options' => $cats->whereNotNull('parent_id')->map(fn ($c) => ['value' => $c->id, 'label' => $c->name, 'parent' => $c->parent_id])->values()->all()],
                ['name' => 'ticket_type_id', 'label' => __('Ticket type'), 'type' => 'lookup', 'options' => self::lookup('ticket_types')],
                ['name' => 'entry_type_id', 'label' => __('Entry type'), 'type' => 'lookup', 'options' => self::lookup('entry_types')],
                ['name' => 'impact_id', 'label' => __('Impact'), 'type' => 'lookup', 'options' => self::lookup('impacts')],
                ['name' => 'urgency_id', 'label' => __('Urgency'), 'type' => 'lookup', 'options' => self::lookup('urgencies')],
            ]],
            // Regels per ontvangend adres (aliassen van de mailbox), bv. storingen@ → urgentie Kritiek
            ['title' => __('Per-address overrides'), 'side' => 'right', 'fields' => [
                ['name' => 'address_rules', 'label' => __('Addresses'), 'type' => 'mailaddresses', 'hideLabel' => true,
                    'groups' => OperatorGroup::query()->whereNull('archived_at')->orderBy('name')->get(['id', 'name'])->map(fn ($g) => ['value' => $g->id, 'label' => $g->name])->all(),
                    'categories' => $cats->whereNull('parent_id')->map(fn ($c) => ['value' => $c->id, 'label' => $c->name])->values()->all(),
                    'subcategories' => $cats->whereNotNull('parent_id')->map(fn ($c) => ['value' => $c->id, 'label' => $c->name, 'parent' => $c->parent_id])->values()->all(),
                    'ticketTypes' => self::lookup('ticket_types'), 'impacts' => self::lookup('impacts'), 'urgencies' => self::lookup('urgencies')],
            ]],
            // Spampreventie (eigen tabblad): mail die hieraan voldoet wordt niet geïmporteerd
            ['title' => __('Spam prevention'), 'tab' => __('Spam prevention'), 'permission' => 'admin.mail_spam', 'fields' => [
                ['name' => 'spam_enabled', 'label' => __('Spam prevention on'), 'type' => 'checkbox', 'help' => __('Mail that matches one of the rules below is not imported and is added to the log with the reason.')],
                ['name' => 'spam_server_flag', 'label' => __('Follow mail server'), 'type' => 'checkbox', 'help' => __('Also skip mail that the mail server (e.g. Microsoft 365) has marked as spam.')],
                self::select('spam_action', __('What to do with it'), [
                    'folder' => __('Move to a separate folder, mark as read'),
                    'skip' => __('Move as usual per the address rule or mailbox, mark as read'),
                ]),
                self::text('spam_folder', __('Separate folder'), []),
            ]],
            ['title' => __('Notify sender'), 'tab' => __('Spam prevention'), 'permission' => 'admin.mail_spam', 'side' => 'right', 'fields' => [
                ['name' => 'spam_notify', 'label' => __('Message the sender'), 'type' => 'checkbox', 'help' => __('The sender receives the mail action below. Never for mail the mail server marked as spam (the sender is often forged then), never to noreply addresses or your own domain, and at most one message per sender per 24 hours.')],
                self::select('spam_notify_action_id', __('Mail action'), ['' => '—'] + MailAction::query()->whereNull('archived_at')->where('active', true)->orderBy('name')->pluck('name', 'id')->all()),
            ]],
            ['title' => __('Senders'), 'tab' => __('Spam prevention'), 'permission' => 'admin.mail_spam', 'fields' => [
                ['name' => 'spam_senders', 'label' => __('Block'), 'type' => 'textarea', 'placeholder' => __("One per line: address, @domain, .countrycode or pattern with *\nspam@example.com\n@newsletter.example\n.cn\n*@*.ru")],
                ['name' => 'spam_allow', 'label' => __('Always allow'), 'type' => 'textarea', 'placeholder' => __("Takes precedence: never treated as spam\n@foxsoft.nl")],
            ]],
            ['title' => __('Content'), 'tab' => __('Spam prevention'), 'permission' => 'admin.mail_spam', 'side' => 'right', 'fields' => [
                ['name' => 'spam_subject', 'label' => __('Words in the subject'), 'type' => 'textarea', 'placeholder' => __("One word or phrase per line (Enter = next)\nunsubscribe\nwin an iPhone")],
                ['name' => 'spam_body', 'label' => __('Words in the body'), 'type' => 'textarea', 'placeholder' => __("One word or phrase per line (Enter = next)\nbitcoin\nclick here to claim")],
                self::text('spam_extensions', __('Block attachments'), []),
            ]],
            ['title' => __('Too much mail from one sender'), 'tab' => __('Spam prevention'), 'permission' => 'admin.mail_spam', 'fields' => [
                self::text('spam_flood_max', __('More than (emails)'), ['inputType' => 'number', 'help' => __('Protection against mail loops, even when spam prevention is off. If one address sends more emails than this within the time below, mail from that address is not processed for a while (added to the log with the reason). 0 = off. Addresses with "No limit" under Per-address overrides are not counted.')]),
                self::text('spam_flood_minutes', __('Within (minutes)'), ['inputType' => 'number']),
                self::text('spam_flood_block', __('Then block for (minutes)'), ['inputType' => 'number']),
            ]],
            ['title' => __('Rules'), 'side' => 'right', 'fields' => [
                ['name' => 'known_senders_only', 'label' => __('Senders'), 'type' => 'checkbox', 'help' => __('Known senders only (mail from addresses that do not belong to a person is ignored)')],
                ['name' => 'reopen_completed', 'label' => __('Reopen on reply'), 'type' => 'checkbox', 'help' => __('Reopen a resolved ticket when the requester replies. A reply to a closed ticket always creates a new ticket.')],
            ]],
        ];
    }

    public function values(Model $m): array
    {
        $v = parent::values($m);
        $v['password'] = '';
        $v['ms_client_secret'] = '';
        $v['line'] = (string) ($m->line ?? 1);
        $v['folder_rules'] = array_values((array) ($m->folder_rules ?? []));
        $v['address_rules'] = array_values((array) ($m->address_rules ?? []));
        foreach ($m->spamSettings() as $k => $val) {
            $v['spam_'.$k] = $val;
        }
        // Voor "Mappen ophalen" (kan pas als de mailbox is opgeslagen)
        $v['_account_id'] = $m->getKey();

        return $v;
    }

    public function defaults(): array
    {
        return ['active' => true, 'provider' => 'microsoft', 'port' => 993, 'encryption' => 'ssl', 'validate_cert' => true, 'folder' => 'INBOX', 'after_import' => 'move',
            'processed_folder' => 'Verwerkt', 'line' => '1', 'reopen_completed' => true, 'known_senders_only' => false,
            'entry_type_id' => LookupValue::query()->list('entry_types')->whereRaw('lower(name) = ?', ['e-mail'])->value('id')];
    }

    public function rules(?Model $model): array
    {
        $lookup = fn (string $list) => ['nullable', 'integer', Rule::exists('lookup_values', 'id')->where('list', $list)];

        return [
            'name' => ['required', 'string', 'max:150'], 'active' => ['boolean'],
            'provider' => ['required', Rule::in(['imap', 'microsoft'])],
            'host' => ['nullable', 'required_if:provider,imap', 'string', 'max:255'], 'port' => ['nullable', 'required_if:provider,imap', 'integer', 'min:1', 'max:65535'],
            'encryption' => ['nullable', Rule::in(['ssl', 'tls', 'none'])], 'validate_cert' => ['boolean'],
            'username' => ['nullable', 'required_if:provider,imap', 'string', 'max:255'],
            'password' => ['nullable', ($model?->password || request('provider') !== 'imap') ? 'nullable' : 'required', 'string', 'max:500'],
            'mailbox' => ['nullable', 'required_if:provider,microsoft', 'email', 'max:255'],
            'ms_tenant_id' => ['nullable', 'required_if:provider,microsoft', 'string', 'max:100'],
            'ms_client_id' => ['nullable', 'required_if:provider,microsoft', 'string', 'max:100'],
            'ms_client_secret' => ['nullable', ($model?->ms_client_secret || request('provider') !== 'microsoft') ? 'nullable' : 'required', 'string', 'max:500'],
            'folder' => ['nullable', 'string', 'max:150'], 'after_import' => ['required', Rule::in(['move', 'moveread', 'read', 'delete'])],
            'processed_folder' => ['nullable', 'required_if:after_import,move,moveread', 'string', 'max:150'],
            'line' => ['required', Rule::in(['1', '2', 1, 2])],
            'operator_group_id' => ['required', 'integer', Rule::exists('operator_groups', 'id')],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')], 'subcategory_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'ticket_type_id' => $lookup('ticket_types'), 'entry_type_id' => $lookup('entry_types'), 'impact_id' => $lookup('impacts'), 'urgency_id' => $lookup('urgencies'),
            'known_senders_only' => ['boolean'], 'reopen_completed' => ['boolean'],
            'folder_rules' => ['nullable', 'array', 'max:50'],
            'folder_rules.*.folder' => ['required', 'string', 'max:300'],
            'folder_rules.*.label' => ['nullable', 'string', 'max:300'],
            'folder_rules.*.line' => ['nullable', Rule::in(['', '1', '2', 1, 2])],
            'folder_rules.*.operator_group_id' => ['nullable', 'integer', Rule::exists('operator_groups', 'id')],
            'folder_rules.*.category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'spam_enabled' => ['boolean'], 'spam_server_flag' => ['boolean'], 'spam_action' => ['nullable', Rule::in(['folder', 'skip'])],
            'spam_folder' => ['nullable', 'string', 'max:150'], 'spam_extensions' => ['nullable', 'string', 'max:500'],
            'spam_senders' => ['nullable', 'string', 'max:20000'], 'spam_allow' => ['nullable', 'string', 'max:20000'],
            'spam_subject' => ['nullable', 'string', 'max:20000'], 'spam_body' => ['nullable', 'string', 'max:20000'],
            'spam_notify' => ['boolean'], 'spam_notify_action_id' => ['nullable', 'integer', Rule::exists('mail_actions', 'id')],
            'spam_flood_max' => ['nullable', 'integer', 'min:0', 'max:1000'], 'spam_flood_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'spam_flood_block' => ['nullable', 'integer', 'min:1', 'max:10080'],
            'address_rules.*.unlimited' => ['nullable', 'boolean'],
            'address_rules' => ['nullable', 'array', 'max:50'],
            'address_rules.*.address' => ['required', 'email', 'max:250', 'distinct:ignore_case'],
            'address_rules.*.folder' => ['nullable', 'string', 'max:150'],
            'address_rules.*.line' => ['nullable', Rule::in(['', '1', '2', 1, 2])],
            'address_rules.*.operator_group_id' => ['nullable', 'integer', Rule::exists('operator_groups', 'id')],
            'address_rules.*.category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'address_rules.*.subcategory_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'address_rules.*.ticket_type_id' => $lookup('ticket_types'), 'address_rules.*.impact_id' => $lookup('impacts'), 'address_rules.*.urgency_id' => $lookup('urgencies'),
        ];
    }

    /** Spampreventie: losse velden op het scherm, samen opgeslagen in spam_rules. */
    public function virtualFields(): array
    {
        return ['spam_enabled', 'spam_server_flag', 'spam_senders', 'spam_allow', 'spam_subject', 'spam_body', 'spam_extensions', 'spam_action', 'spam_folder',
            'spam_notify', 'spam_notify_action_id', 'spam_flood_max', 'spam_flood_minutes', 'spam_flood_block'];
    }

    public function fill(Model $model, array $data): void
    {
        foreach (['password', 'ms_client_secret'] as $secret) {
            if (blank($data[$secret] ?? null)) {
                unset($data[$secret]); // leeg = huidig geheim houden
            }
        }
        $data['line'] = (int) $data['line'];
        // Spampreventie: losse velden samen in spam_rules (alleen met het recht Mailimport: spampreventie)
        $spam = [];
        $mayEditSpam = (bool) request()->user()?->permits('admin.mail_spam', 'write');
        $defaults = (new MailAccount)->spamSettings();
        foreach (['enabled', 'server_flag', 'senders', 'allow', 'subject', 'body', 'extensions', 'action', 'folder', 'notify', 'notify_action_id', 'flood_max', 'flood_minutes', 'flood_block'] as $k) {
            if ($mayEditSpam && array_key_exists('spam_'.$k, $data)) {
                $spam[$k] = match (true) {
                    in_array($k, ['enabled', 'server_flag', 'notify'], true) => (bool) $data['spam_'.$k],
                    // Leeg = de standaardwaarde
                    str_starts_with($k, 'flood_') => is_numeric($data['spam_'.$k]) ? (int) $data['spam_'.$k] : $defaults[$k],
                    $k === 'notify_action_id' => $data['spam_'.$k] ? (int) $data['spam_'.$k] : null,
                    default => (string) ($data['spam_'.$k] ?? ''),
                };
            }
            unset($data['spam_'.$k]);
        }
        if ($spam) {
            $model->spam_rules = array_replace($model->spamSettings(), $spam);
        }
        // Lege map = de standaardmap (Postvak IN), zoals bij het ophalen
        if (array_key_exists('folder', $data) && blank($data['folder'])) {
            $data['folder'] = ($data['provider'] ?? $model->provider) === 'microsoft' ? 'inbox' : 'INBOX';
        }
        // Alleen nodig bij "verplaatsen"; leeg = de standaardnaam
        if (array_key_exists('processed_folder', $data) && blank($data['processed_folder'])) {
            $data['processed_folder'] = 'Verwerkt';
        }
        $model->fill(collect($data)->only($this->fillable())->all());
        $model->save();
    }

    public function actions(Model $model): array
    {
        return [
            ['label' => __('Test connection'), 'icon' => 'mail', 'url' => "/mailboxen/{$model->getKey()}/testen", 'button' => true, 'method' => 'post'],
            ['label' => __('Fetch now'), 'icon' => 'mail', 'url' => "/mailboxen/{$model->getKey()}/ophalen", 'button' => true, 'method' => 'post'],
            // Spampreventie: mailactie voor het inlichten van de afzender aanmaken (of openen) in Actiebeheer
            ['label' => __('Create spam mail action'), 'icon' => 'mail', 'url' => "/mailboxen/{$model->getKey()}/spam-mailactie", 'method' => 'post'],
        ];
    }

    public function tabs(Model $model): array
    {
        return [RelatedList::make('logboek', __('Log'), MailImportLog::where('mail_account_id', $model->getKey())->latest('id')->limit(200)->get(), MailImportLogResource::class)];
    }

    public function title(Model $m): string
    {
        return $m->name;
    }

    public function subtitle(Model $m): ?string
    {
        return $m->address();
    }
}
