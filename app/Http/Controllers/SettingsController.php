<?php

namespace App\Http\Controllers;

use App\Environments\EnvironmentExports;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Change;
use App\Models\KnowledgeItem;
use App\Models\Location;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\Problem;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Resources\DayScheduleResource;
use App\Resources\PersonResource;
use App\Services\FeedbackService;
use App\Services\TicketService;
use App\Support\CardNumber;
use App\Support\ChangeFields;
use App\Support\LoginBranding;
use App\Support\MailRouting;
use App\Support\Names;
use App\Support\PersonNumber;
use App\Support\PersonSettings;
use App\Support\SettingsNavigation;
use App\Support\SettingsSchema;
use App\Support\SettingsTransfer;
use App\Support\Terminology;
use App\Support\TicketFields;
use App\Support\TicketNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Mime\Email;

/**
 * Systeeminstellingen van een omgeving ("Instellingen").
 */
class SettingsController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $first = SettingsNavigation::pages($this->navigation($request))[0] ?? null;
        abort_unless($first, 403, __('You do not have permission to manage settings.'));

        return redirect('/instellingen/'.$first['key']);
    }

    public function show(Request $request, string $key): Response
    {
        $page = $this->page($request, $key, 'read');

        return Inertia::render('instellingen/index', [
            'navigation' => $this->navigation($request),
            'page' => $page,
            'canWrite' => $request->user()->permits($page['permission'], 'write'),
            'data' => $this->data($page),
        ]);
    }

    public function update(Request $request, string $key): RedirectResponse
    {
        $page = $this->page($request, $key, 'write');
        $before = $this->data($page);

        DB::transaction(fn () => $this->save($request, $page));

        DB::table('settings_audit')->insert([
            'page' => $key,
            'user_id' => $request->user()->id,
            'changes' => json_encode(['before' => $before]),
            'created_at' => now(),
        ]);

        return back();
    }

    /* ------------------------------------------------------------------ */

    protected function navigation(Request $request): array
    {
        $user = $request->user();

        return SettingsNavigation::filtered(fn ($p) => $user->permits($p['permission'], 'read'));
    }

    protected function page(Request $request, string $key, string $action): array
    {
        $page = SettingsNavigation::find($key) ?? abort(404);
        abort_unless($request->user()->permits($page['permission'], $action), 403, __('You do not have permission for these settings.'));

        return $page;
    }

    protected function storageStats(): array
    {
        $labels = [Ticket::class => __('Tickets'), Change::class => __('Changes'), Problem::class => __('Problems'),
            KnowledgeItem::class => __('Knowledge articles'), Person::class => __('Persons'), Organisation::class => __('Organisations'),
            Location::class => __('Sites'), Asset::class => __('Assets')];
        $byType = DB::table('attachments')->whereNotNull('path')->selectRaw('attachable_type, count(*) as n, coalesce(sum(size), 0) as bytes')
            ->groupBy('attachable_type')->get()
            ->map(fn ($r) => ['label' => $labels[$r->attachable_type] ?? class_basename((string) $r->attachable_type), 'count' => (int) $r->n, 'bytes' => (int) $r->bytes])
            ->sortByDesc('bytes')->values();
        $age = DB::table('attachments')->whereNotNull('path')->selectRaw("
            case when created_at > now() - interval '1 year' then 'young'
                 when created_at > now() - interval '2 years' then 'middle' else 'old' end as bucket,
            count(*) as n, coalesce(sum(size), 0) as bytes")->groupBy('bucket')->get()
            ->map(fn ($r) => ['label' => ['young' => __('Younger than 1 year'), 'middle' => __('1 to 2 years'), 'old' => __('Older than 2 years')][$r->bucket] ?? $r->bucket,
                'count' => (int) $r->n, 'bytes' => (int) $r->bytes])->values();
        $emails = DB::table('ticket_emails')->selectRaw('count(*) as n, coalesce(sum(length(body)), 0) as bytes')->first();
        $privacy = SettingsSchema::values('verantwoord-datagebruik');

        return [
            'attachments' => $byType, 'age' => $age,
            'emails' => ['count' => (int) ($emails->n ?? 0), 'bytes' => (int) ($emails->bytes ?? 0)],
            'total_bytes' => (int) $byType->sum('bytes') + (int) ($emails->bytes ?? 0),
            'to_anonymize' => [
                'persons' => Person::query()->whereNotNull('archived_at')->where(fn ($q) => $q->whereNull('last_name')->orWhere('last_name', 'not like', 'Geanonimiseerd%'))->count(),
                'operators' => User::query()->whereNotNull('archived_at')->count(),
                'tickets' => Ticket::query()->whereNotNull('closed_at')->where(fn ($q) => $q->whereNotNull('caller_id')->orWhereNotNull('caller_email'))->count(),
            ],
            'settings' => [
                'anonymize_persons_months' => (int) ($privacy['anonymize_persons_months'] ?? 0), 'anonymize_tickets_months' => (int) ($privacy['anonymize_tickets_months'] ?? 0),
                'attachment_retention_months' => (int) ($privacy['attachment_retention_months'] ?? 0), 'email_retention_months' => (int) ($privacy['email_retention_months'] ?? 0),
            ],
        ];
    }

    /** Testmail versturen via de mailserver die deze omgeving nu gebruikt; resultaat ter plekke tonen. */
    public function testMail(Request $request): JsonResponse
    {
        abort_unless($request->user()->permits('admin.mail', 'write'), 403);
        $to = $request->validate(['to' => ['required', 'email', 'max:250']], ['to.required' => __('Enter an email address.')])['to'];
        $via = MailRouting::describe();
        try {
            $sent = Mail::html('<p>'.e(__('This is a test email from TicketFox (:environment).', ['environment' => (string) tenant('name')])).'</p><p>'.e(__('Sent via: :via.', ['via' => $via])).'</p>',
                fn ($m) => $m->to($to)->subject(__('TicketFox test email')));
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => __('Sending failed: :error', ['error' => $e->getMessage()]), 'via' => $via], 422);
        }
        // Restricties: tegengehouden of omgeleid → dat eerlijk melden (niet "verstuurd")
        if (! $sent && (SettingsSchema::values('e-mail')['allowed'] ?? 'all') !== 'all') {
            return response()->json(['ok' => false, 'message' => __('Not sent: the restrictions (Send mail to) block mail to :to.', ['to' => $to]), 'via' => $via], 422);
        }
        $message = $sent?->getOriginalMessage();
        if ($message instanceof Email && $message->getHeaders()->has('X-TicketFox-Omgeleid')) {
            $redirect = $message->getTo()[0]?->getAddress() ?? '';

            return response()->json(['ok' => true, 'message' => __('Test email redirected to :to (restrictions) via :via.', ['to' => $redirect, 'via' => $via]), 'via' => $via]);
        }

        return response()->json(['ok' => true, 'message' => __('Test email sent to :to via :via.', ['to' => $to, 'via' => $via]), 'via' => $via]);
    }

    /** Inrichting exporteren (gekozen onderdelen) als bestand. */
    public function exportSetup(Request $request): StreamedResponse
    {
        abort_unless($request->user()->permits('admin.transfer', 'read'), 403);
        $parts = array_values(array_filter((array) $request->query('parts', []), 'is_string'));
        $json = json_encode(SettingsTransfer::export($parts), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response()->streamDownload(fn () => print ($json), 'inrichting-'.now()->format('Y-m-d').'.json', ['Content-Type' => 'application/json']);
    }

    /** Inrichting importeren: alleen de aangevinkte onderdelen; toevoegen en bijwerken op naam, nooit verwijderen. */
    public function importSetup(Request $request): RedirectResponse
    {
        abort_unless($request->user()->permits('admin.transfer', 'write'), 403);
        $v = $request->validate(['data' => ['required', 'string', 'max:5000000'], 'parts' => ['required', 'array', 'min:1'], 'parts.*' => ['string', 'max:60']],
            ['parts.required' => __('Tick at least one part.')]);
        $data = json_decode($v['data'], true);
        if (! is_array($data)) {
            throw ValidationException::withMessages(['file' => __('The file could not be read.')]);
        }
        $r = SettingsTransfer::import($data, $v['parts']);

        return back()->with('notice', ['title' => __('Import finished'), 'message' => __(':rows rows added or updated in :parts parts.', ['rows' => array_sum($r), 'parts' => count($r)])]);
    }

    protected function lookupRows(string $list): array
    {
        return LookupValue::query()->list($list)->get()
            ->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'meta' => (object) ($v->meta ?? []), 'archived' => $v->isArchived()])
            ->all();
    }

    protected function options(string $list): array
    {
        return LookupValue::query()->list($list)->active()->get(['id', 'name'])->map(fn ($v) => ['value' => $v->id, 'label' => $v->name])->all();
    }

    protected function data(array $page): array
    {
        if ($page['type'] === 'schema') {
            // Geheimen gaan nooit terug naar het scherm: leeg = ongewijzigd, met een hint dat er iets is opgeslagen
            $values = SettingsSchema::values($page['key']);
            $schema = SettingsSchema::forScreen($page['key']);
            foreach (SettingsSchema::secretKeys($page['key']) as $k) {
                $set = filled($values[$k] ?? null);
                $values[$k] = '';
                foreach ($schema as &$section) {
                    foreach ($section['fields'] as &$f) {
                        if ($f['key'] === $k) {
                            $f['placeholder'] = $set ? __('Saved — leave blank to keep') : '';
                        }
                    }
                    unset($f);
                }
                unset($section);
            }

            // E-mailinstellingen: via welke server de mail nu gaat (voor de testmail)
            return ['values' => $values, 'schema' => $schema] + ($page['key'] === 'e-mail' ? ['mail_via' => MailRouting::describe()] : []);
        }
        if ($page['type'] === 'ticket-fields') {
            return [
                // Eigen waarden per lijn (zonder de algemene schakelaars), anders worden die bij opslaan overschreven
                'values' => TicketFields::config($page['line'], false),
                'catalog' => TicketFields::catalog(),
                'globallyOff' => TicketFields::globallyOff(),
                'defaultOptions' => TicketFields::defaultOptions($page['line']),
                'required' => collect(TicketFields::REQUIRED)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values()->all(),
            ];
        }

        if ($page['type'] === 'change-fields') {
            return [
                // Eigen waarden (zonder de algemene schakelaars), anders worden die bij opslaan overschreven
                'values' => ['fields' => collect(ChangeFields::SCOPES)->map(fn ($l, $scope) => ChangeFields::config($scope, false)['fields'])->all()],
                'scopes' => collect(ChangeFields::SCOPES)->map(fn ($label, $scope) => [
                    'key' => $scope, 'label' => __($label),
                    'catalog' => ChangeFields::catalog($scope),
                    'globallyOff' => (object) ChangeFields::globallyOff($scope),
                ])->values()->all(),
                'required' => collect(ChangeFields::REQUIRED)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values()->all(),
            ];
        }

        return match ($page['key']) {
            'algemeen' => [
                'values' => array_merge(['company_name' => tenant('name'), 'own_organisation_id' => null, 'concurrent_warning' => true, 'name_format' => 'last_first'], Setting::get('general', []) ?? []),
                'name_formats' => collect(Names::FORMATS)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values()->all(),
                'organisations' => Organisation::query()->active()->orderBy('name')->get(['id', 'name'])->map(fn ($o) => ['value' => $o->id, 'label' => $o->name])->all(),
            ],
            'huisstijl' => [
                'primary_color' => tenant('primary_color') ?? '#f26514',
                'login_welcome' => Setting::get('branding.login_welcome', ''),
                'tenant_name' => tenant('name'),
                'login_logo_url' => LoginBranding::url('logo'),
                'login_photo_url' => LoginBranding::url('foto'),
                'portal_logo_url' => LoginBranding::url('portaal-logo'),
                'login_logo_dark_url' => LoginBranding::url('logo-donker'),
                'portal_logo_dark_url' => LoginBranding::url('portaal-logo-donker'),
                'login_photo_dark_url' => LoginBranding::url('foto-donker'),
                'portal_photo_dark_url' => LoginBranding::url('portaal-foto-donker'),
                'portal_photo_url' => LoginBranding::url('portaal-foto'),
                'home_title' => (string) Setting::get('branding.home_title', ''),
                'avatars' => (string) Setting::get('branding.avatars', 'auto'),
                'login_link_url' => (string) Setting::get('branding.login_link_url', ''),
                'login_link_text' => (string) Setting::get('branding.login_link_text', ''),
                'privacy_url' => (string) Setting::get('branding.privacy_url', ''),
                'sso_text' => (string) Setting::get('branding.sso_text', ''),
            ],
            'meldingen-algemeen' => ['values' => app(TicketService::class)->settings(),
                'durations' => LookupValue::query()->list('durations')->active()->get(['id', 'name'])->map(fn ($v) => ['value' => $v->id, 'label' => $v->name])],
            'planbord' => ['values' => array_replace(PlanningController::settings(), array_intersect_key((array) Setting::get('planning.general', []), ['visible_from' => 1, 'visible_to' => 1]) + ['visible_from' => null, 'visible_to' => null]),
                'opening' => PlanningController::openingHours(), 'roles' => DayScheduleResource::roleOptions()],
            'personen' => ['values' => [
                ...PersonNumber::config(),
                'number_label' => (Setting::get('persons.settings', [])['number_label'] ?? ''),
                ...collect(PersonSettings::get())->except('fields')->all(),
                'fields' => PersonSettings::fields(),
                'name_format' => Setting::get('general', [])['name_format'] ?? 'last_first',
            ], 'label' => Terminology::personNumber(),
                'catalog' => collect(PersonSettings::catalog())->except(['extra_1', 'extra_2'])->all() + ['extra_1' => __('Extra 1'), 'extra_2' => __('Extra 2')],
                'name_formats' => collect(Names::FORMATS)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values()->all(),
                'types' => collect(['' => __('According to the environment type (:type)', ['type' => mb_strtolower(__(Person::TYPES[Terminology::defaultPersonType()]))])] + Person::TYPES)->map(fn ($l, $v) => ['value' => $v, 'label' => $v === '' ? $l : __($l)])->values()->all(),
                'languages' => self::opts(PersonResource::LANGUAGES),
                'ssp_requests' => self::opts(PersonResource::SSP_REQUESTS),
                'ssp_assets' => self::opts(PersonResource::SSP_ASSETS),
            ],
            'aanmelderblok' => ['values' => self::callerBlock(), 'label' => Terminology::personNumber()],
            // Zoektermen in het portaal: meest gezocht en zonder resultaat (laatste 90 dagen)
            'portaal-zoektermen' => ['values' => [], 'terms' => [
                'top' => DB::table('portal_search_terms')->where('created_at', '>=', now()->subDays(90))->selectRaw('term, count(*) as n, round(avg(results)) as results')
                    ->groupBy('term')->orderByDesc('n')->limit(50)->get(),
                'empty' => DB::table('portal_search_terms')->where('created_at', '>=', now()->subDays(90))->where('results', 0)->selectRaw('term, count(*) as n, max(created_at) as last')
                    ->groupBy('term')->orderByDesc('n')->limit(50)->get()->map(fn ($r) => ['term' => $r->term, 'n' => $r->n, 'last' => Carbon::parse($r->last)->format('d-m-Y')]),
                'total' => DB::table('portal_search_terms')->where('created_at', '>=', now()->subDays(90))->count(),
            ]],
            // Zoektermen in het portaal: meest gezocht en zonder resultaat (laatste 90 dagen)
            'portaal-zoektermen' => ['values' => [], 'terms' => [
                'top' => DB::table('portal_search_terms')->where('created_at', '>=', now()->subDays(90))->selectRaw('term, count(*) as n, round(avg(results)) as results')
                    ->groupBy('term')->orderByDesc('n')->limit(50)->get(),
                'empty' => DB::table('portal_search_terms')->where('created_at', '>=', now()->subDays(90))->where('results', 0)->selectRaw('term, count(*) as n, max(created_at) as last')
                    ->groupBy('term')->orderByDesc('n')->limit(50)->get()->map(fn ($r) => ['term' => $r->term, 'n' => $r->n, 'last' => Carbon::parse($r->last)->format('d-m-Y')]),
                'total' => DB::table('portal_search_terms')->where('created_at', '>=', now()->subDays(90))->count(),
            ]],
            // Dashboard dataopslag (alleen deze omgeving): bijlagen per soort en leeftijd, e-mails, te anonimiseren gegevens
            'dataopslag' => ['values' => [], 'storage' => $this->storageStats()],
            'overzetten' => ['values' => [], 'parts' => SettingsTransfer::parts()],
            'omgeving-exporteren' => ['values' => [], 'exports' => EnvironmentExports::list((string) tenant('id')), 'keep_days' => EnvironmentExports::KEEP_DAYS],
            'meldingen-nummering' => [
                'values' => Setting::get('tickets.numbering', ['format' => '{YY} {MM} {DD} {###}', 'reset' => 'daily']),
                'tokens' => TicketNumber::tokens(),
            ],
            // Wijzigingen, activiteiten, problemen en afspraken: zelfde bouwstenen als meldingen
            'wijzigingen-nummering', 'activiteiten-nummering', 'problemen-nummering', 'afspraken-nummering' => self::cardNumbering((string) CardNumber::typeForPage($page['key'])),
            'prioriteitenmatrix' => [
                'impacts' => $this->options('impacts'),
                'urgencies' => $this->options('urgencies'),
                'priorities' => LookupValue::query()->list('priorities')->active()->get()->map(fn ($p) => [
                    'value' => $p->id, 'label' => $p->name, 'color' => $p->meta['color'] ?? null,
                    'duration' => LookupValue::find($p->meta['duration_id'] ?? 0)?->name,
                ])->all(),
                'matrix' => (object) Setting::get('tickets.priority_matrix', []),
            ],
            'categorieen' => [
                'categories' => Category::query()->whereNull('parent_id')->orderBy('position')->orderBy('name')->with('children')->get()
                    ->map(fn ($c) => $this->categoryRow($c) + ['children' => $c->children->map(fn ($s) => $this->categoryRow($s))->all()])->all(),
                'groups' => OperatorGroup::query()->active()->orderBy('name')->get()->map(fn ($g) => [
                    'value' => $g->id, 'label' => $g->name, 'first_line' => $g->hasTask('first_line'), 'second_line' => $g->hasTask('second_line'),
                ])->all(),
            ],
            default => ($page['type'] === 'lookups') ? [
                'list' => $page['list'],
                'label' => __(LookupValue::LISTS[$page['list']]['label']),
                'metaFields' => collect(LookupValue::LISTS[$page['list']]['meta'] ?? [])->map(fn ($m) => ['label' => __($m['label'])] + (isset($m['list']) ? $m + ['options' => $this->options($m['list'])] : $m))->all(),
                'rows' => $this->lookupRows($page['list']),
                'options' => LookupValue::options($page['list']) + ['default' => null, 'alpha' => false],
            ] : [],
        };
    }

    protected static function opts(array $map): array
    {
        return collect($map)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values()->all();
    }

    /** Naamweergave wijzigen: opgeslagen behandelaarsnamen overal meteen omzetten. */
    protected function applyNameFormat(string $format): void
    {
        $old = Setting::get('general', [])['name_format'] ?? 'last_first';
        if ($old === $format) {
            return;
        }
        Setting::put('general', array_replace(Setting::get('general', []) ?? [], ['name_format' => $format]));
        User::query()->whereNotNull('person_id')->with('person')->get()->each(fn (User $u) => $u->person && $u->forceFill([
            'name' => Names::format($u->person->first_name, $u->person->name_prefix, $u->person->last_name),
        ])->save());
    }

    public static function callerBlock(): array
    {
        return array_merge([
            'show_organisation' => true, 'show_number' => true, 'show_phone' => true,
            'show_email' => true, 'editable_contact' => true, 'focus_field' => 'number',
            // Extra (alleen-lezen) gegevens van de persoon, volgorde, organisatie overnemen, niet-geregistreerde aanmelders
            'show_mobile' => false, 'show_job_title' => false, 'show_department' => false, 'show_cost_centre' => false,
            'show_location' => false, 'show_empty' => false, 'organisation_first' => false, 'overwrite_organisation' => true,
            'allow_unregistered' => true, 'default_unregistered' => false,
            // Vroeger stond dit bij Personen; oude waarde blijft gelden tot het aanmelderblok wordt opgeslagen
            'show_avatar' => (Setting::get('persons.settings', [])['avatars'] ?? 'auto') !== 'off',
        ], Setting::get('tickets.caller_block', []) ?? []);
    }

    protected function categoryRow(Category $c): array
    {
        return [
            'id' => $c->id, 'name' => $c->name, 'description' => $c->description, 'archived' => $c->isArchived(), 'keywords' => (string) $c->keywords,
            'first_line_group_id' => $c->first_line_group_id, 'second_line_group_id' => $c->second_line_group_id,
        ];
    }

    protected function save(Request $request, array $page): void
    {
        if ($page['type'] === 'ticket-fields') {
            $catalog = TicketFields::catalog();
            $v = $request->validate([
                'fields' => ['required', 'array'],
                'fields.*.visible' => ['boolean'],
                'fields.*.required' => [Rule::in(array_keys(TicketFields::REQUIRED))],
                'fields.*.default' => ['nullable', 'integer'],
                'auto_operator' => ['required', Rule::in(['never', 'self'])],
                'min_time' => ['required', 'integer', 'min:0', 'max:480'],
                'round_time' => ['required', 'integer', 'min:0', 'max:60'],
            ]);
            $v['fields'] = collect($v['fields'])->only(array_keys($catalog))->all();
            Setting::put("tickets.fields.{$page['line']}", $v);

            return;
        }
        if ($page['type'] === 'change-fields') {
            $v = $request->validate([
                'fields' => ['required', 'array'],
                'fields.*' => ['array'],
                'fields.*.*.visible' => ['boolean'],
                'fields.*.*.required' => [Rule::in(array_keys(ChangeFields::REQUIRED))],
            ]);
            $clean = [];
            foreach (array_keys(ChangeFields::SCOPES) as $scope) {
                foreach (array_keys(ChangeFields::catalog($scope)) as $key) {
                    $f = $v['fields'][$scope][$key] ?? [];
                    $visible = (bool) ($f['visible'] ?? true);
                    // Verborgen velden zijn nooit verplicht
                    $clean[$scope][$key] = ['visible' => $visible, 'required' => $visible ? ($f['required'] ?? 'never') : 'never'];
                }
            }
            Setting::put('changes.fields', $clean);

            return;
        }
        if ($page['type'] === 'schema') {
            $schema = SettingsSchema::all()[$page['key']];
            $v = $request->validate(SettingsSchema::rules($page['key']));
            $current = SettingsSchema::values($page['key']);
            foreach (SettingsSchema::secretKeys($page['key']) as $k) {
                $v[$k] = filled($v[$k] ?? null) ? Crypt::encryptString($v[$k]) : ($current[$k] ?? '');
            }
            Setting::put($schema['setting'], array_replace($current, $v));
            // Meer cijfers voor kennisitems: bestaande nummers meteen aanvullen ("KI 0012" → "KI 000012")
            if ($page['key'] === 'kennis-algemeen') {
                KnowledgeItem::padNumbers();
            }

            return;
        }

        switch ($page['key']) {
            case 'algemeen':
                $v = $request->validate([
                    'company_name' => ['required', 'string', 'max:150'],
                    'own_organisation_id' => ['nullable', 'integer', Rule::exists('organisations', 'id')],
                    'concurrent_warning' => ['boolean'],
                    'name_format' => ['required', Rule::in(array_keys(Names::FORMATS))],
                ]);
                Setting::put('general', array_replace(Setting::get('general', []) ?? [], collect($v)->except('name_format')->all()));
                // Naamweergave gewijzigd → opgeslagen behandelaarsnamen overal meteen omzetten (ook in te stellen bij Personen)
                $this->applyNameFormat($v['name_format']);
                if ($v['own_organisation_id'] ?? null) {
                    Organisation::query()->update(['is_own' => false]);
                    Organisation::whereKey($v['own_organisation_id'])->update(['is_own' => true]);
                }
                break;

            case 'huisstijl':
                $v = $request->validate([
                    'primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
                    'login_welcome' => ['nullable', 'string', 'max:500'],
                    'home_title' => ['nullable', 'string', 'max:80'],
                    'avatars' => ['nullable', Rule::in(['auto', 'initials', 'off'])],
                    'login_link_url' => ['nullable', 'string', 'max:500', 'regex:/^https?:\/\//i'],
                    'login_link_text' => ['nullable', 'string', 'max:120'],
                    'privacy_url' => ['nullable', 'string', 'max:500', 'regex:/^https?:\/\//i'],
                    'sso_text' => ['nullable', 'string', 'max:300'],
                ], ['login_link_url.regex' => __('Start with https://'), 'privacy_url.regex' => __('Start with https://')]);
                tenant()->update(['primary_color' => strtolower($v['primary_color'])]);
                Setting::put('branding.login_welcome', $v['login_welcome'] ?? '');
                $v['avatars'] ??= 'auto';
                foreach (['home_title', 'avatars', 'login_link_url', 'login_link_text', 'privacy_url', 'sso_text'] as $k) {
                    Setting::put("branding.{$k}", $v[$k] ?? '');
                }
                break;

            case 'planbord':
                $v = $request->validate([
                    ...DayScheduleResource::segmentRules('default_segments'),
                    'default_segments' => ['present', 'array', 'max:12'],
                    'default_weekdays' => ['array'],
                    'default_weekdays.*' => ['integer', 'between:1,7'],
                    // Leeg = volgt het servicewindow (openingstijden)
                    'visible_from' => ['nullable', 'required_with:visible_to', 'date_format:H:i'],
                    'visible_to' => ['nullable', 'required_with:visible_from', 'date_format:H:i', 'after:visible_from'],
                    'show_completed' => ['boolean'],
                    'show_service_windows' => ['boolean'],
                ]);
                $v['default_segments'] = DayScheduleResource::normalizeSegments($v['default_segments'], 'default_segments');
                Setting::put('planning.general', $v);
                break;

            case 'meldingen-algemeen':
                $v = $request->validate([
                    'deadline_from' => ['required', Rule::in(['created', 'changed'])],
                    'escalation_reason' => ['boolean'],
                    'deescalation_reason' => ['boolean'],
                    'use_on_hold' => ['boolean'],
                    'pause_sla_on_hold' => ['boolean'],
                    'major_incidents' => ['boolean'],
                    'show_external_number' => ['boolean'],
                    'use_closure_code' => ['boolean'],
                    'time_registration' => ['boolean'],
                    'time_ask_escalate' => ['boolean'], 'time_ask_complete' => ['boolean'], 'time_ask_status' => ['boolean'],
                    'time_required' => ['boolean'], 'time_reason' => ['boolean'],
                    'auto_close_days' => ['required', 'integer', 'min:0', 'max:365'],
                    'auto_archive_days' => ['required', 'integer', 'min:0', 'max:3650'],
                    'reported_at_editable' => ['boolean'],
                    'escalation_duration' => ['required', Rule::in(['keep', 'clear', 'default', 'priority'])],
                    'escalation_duration_id' => ['nullable', 'required_if:escalation_duration,default', 'integer', Rule::exists('lookup_values', 'id')->where('list', 'durations')],
                    'watch_days' => ['required', 'integer', 'min:0', 'max:365'],
                    'object_filter' => ['required', Rule::in(['none', 'caller', 'organisation'])],
                    'auto_categorize' => ['boolean'], 'keywords_exact' => ['boolean'],
                    'feedback_enabled' => ['boolean'],
                    'feedback_comment_required_max' => ['required', 'integer', 'min:0', 'max:5'],
                ]);
                $feedbackWas = FeedbackService::settings()['enabled'];
                Setting::put('tickets.general', $v);
                // Feedback aan/uit: e-mailactie en gebeurtenis in Actiebeheer aanmaken of (uit)zetten
                if ((bool) ($v['feedback_enabled'] ?? false) !== $feedbackWas) {
                    FeedbackService::syncAction((bool) ($v['feedback_enabled'] ?? false));
                }
                break;

            case 'aanmelderblok':
                $v = $request->validate([
                    'show_organisation' => ['boolean'], 'show_number' => ['boolean'], 'show_phone' => ['boolean'],
                    'show_email' => ['boolean'], 'editable_contact' => ['boolean'], 'show_avatar' => ['boolean'],
                    'show_mobile' => ['boolean'], 'show_job_title' => ['boolean'], 'show_department' => ['boolean'], 'show_cost_centre' => ['boolean'],
                    'show_location' => ['boolean'], 'show_empty' => ['boolean'], 'organisation_first' => ['boolean'], 'overwrite_organisation' => ['boolean'],
                    'allow_unregistered' => ['boolean'], 'default_unregistered' => ['boolean'],
                    'focus_field' => ['required', Rule::in(['number', 'name'])],
                ]);
                Setting::put('tickets.caller_block', $v);
                break;

            case 'personen':
                $p = $request->validate([
                    'number_label' => ['nullable', 'string', 'max:40'],
                    // Alles 'sometimes': wat niet meegestuurd wordt, blijft zoals het was
                    'name_format' => ['sometimes', Rule::in(array_keys(Names::FORMATS))],
                    'fields' => ['array'],
                    'fields.*.visible' => ['boolean'],
                    'fields.*.required' => ['boolean'],
                    'extra_1_label' => ['nullable', 'string', 'max:40'],
                    'extra_2_label' => ['nullable', 'string', 'max:40'],
                    'show_private' => ['boolean'],
                    'show_contract' => ['boolean'],
                    'email_unique' => ['boolean'],
                    'default_type' => ['nullable', Rule::in(array_keys(Person::TYPES))],
                    'default_language' => ['sometimes', Rule::in(array_keys(PersonResource::LANGUAGES))],
                    'default_ssp_access' => ['boolean'],
                    'default_ssp_requests' => ['sometimes', Rule::in(array_keys(PersonResource::SSP_REQUESTS))],
                    'default_ssp_assets' => ['sometimes', Rule::in(array_keys(PersonResource::SSP_ASSETS))],
                    'default_is_requester' => ['boolean'],
                ]);
                if (isset($p['name_format'])) {
                    $this->applyNameFormat($p['name_format']);
                }
                unset($p['name_format']);
                // Alleen bekende velden; een verborgen veld is nooit verplicht
                $p['fields'] = collect(PersonSettings::catalog())->mapWithKeys(fn ($l, $k) => [$k => [
                    'visible' => $visible = (bool) ($p['fields'][$k]['visible'] ?? PersonSettings::fields()[$k]['visible']),
                    'required' => $visible && (bool) ($p['fields'][$k]['required'] ?? PersonSettings::fields()[$k]['required']),
                ]])->all();
                if (array_key_exists('default_type', $p)) {
                    $p['default_type'] ??= '';
                }
                Setting::put('persons.settings', array_replace(Setting::get('persons.settings', []) ?? [], $p));
                $v = $request->validate([
                    'enabled' => ['boolean'],
                    'format' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-\/. ]*\{#{1,12}\}[A-Za-z0-9\-\/. ]*$/'],
                    'next' => ['required', 'integer', 'min:1', 'max:999999999999'],
                ], ['format.regex' => __('Use exactly one sequence number, e.g. {#######} (7 digits), optionally with a prefix such as K{#####}.')]);
                Setting::put('persons.numbering', $v);
                // Personen zonder nummer krijgen er alsnog een (bv. van vóór het aanzetten of uit een import)
                PersonNumber::backfill();
                break;

            case 'wijzigingen-nummering':
            case 'activiteiten-nummering':
            case 'problemen-nummering':
            case 'afspraken-nummering':
                $v = $request->validate([
                    'format' => ['required', 'string', 'max:40', 'regex:/\{#{2,8}\}/'],
                    'reset' => ['required', Rule::in(['daily', 'monthly', 'yearly', 'never'])],
                ], ['format.regex' => __('The format must contain a sequence number, e.g. {###}.')]);
                Setting::put(CardNumber::setting((string) CardNumber::typeForPage($page['key'])), $v);
                break;

            case 'meldingen-nummering':
                $v = $request->validate([
                    'format' => ['required', 'string', 'max:40', 'regex:/\{#{2,8}\}/'],
                    'reset' => ['required', Rule::in(['daily', 'monthly', 'yearly', 'never'])],
                ], ['format.regex' => __('The format must contain a sequence number, e.g. {###}.')]);
                Setting::put('tickets.numbering', $v);
                break;

            case 'prioriteitenmatrix':
                $v = $request->validate(['matrix' => ['array']]);
                $priorityIds = LookupValue::query()->list('priorities')->pluck('id')->all();
                $clean = [];
                foreach ($v['matrix'] as $urgency => $row) {
                    foreach ((array) $row as $impact => $priority) {
                        if (in_array((int) $priority, $priorityIds, true)) {
                            $clean[(int) $urgency][(int) $impact] = (int) $priority;
                        }
                    }
                }
                Setting::put('tickets.priority_matrix', $clean);
                break;

            case 'categorieen':
                $this->saveCategories($request);
                break;

            default:
                abort_unless($page['type'] === 'lookups', 404);
                $this->saveLookups($request, $page['list']);
        }
    }

    protected function saveLookups(Request $request, string $list): void
    {
        $v = $request->validate([
            'rows' => ['array'],
            'rows.*.id' => ['nullable', 'integer'],
            'rows.*.name' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
            'rows.*.meta' => ['nullable', 'array'],
            'rows.*.archived' => ['boolean'],
            'default_index' => ['nullable', 'integer', 'min:0'],
            'alpha' => ['boolean'],
        ], ['rows.*.name.distinct' => __('This name appears twice.'), 'rows.*.name.required' => __('Name is required.')]);
        $ids = [];

        $allowedMeta = collect(LookupValue::LISTS[$list]['meta'] ?? [])->pluck('key')->all();

        foreach ($v['rows'] ?? [] as $position => $row) {
            $value = ! empty($row['id'])
                ? LookupValue::where('list', $list)->findOrFail($row['id'])
                : new LookupValue(['list' => $list]);
            $value->fill([
                'name' => trim($row['name']),
                'position' => $position,
                'meta' => collect($row['meta'] ?? [])->only($allowedMeta)->all() ?: null,
            ]);
            $value->archived_at = ($row['archived'] ?? false) ? ($value->archived_at ?? now()) : null;
            $value->save();
            $ids[$position] = $value->id;
        }
        // "Stel in als standaard" en alfabetisch sorteren (per lijst)
        $all = (array) Setting::get('lookups.options', []);
        $all[$list] = ['default' => isset($v['default_index']) ? ($ids[$v['default_index']] ?? null) : null, 'alpha' => (bool) ($v['alpha'] ?? false)];
        Setting::put('lookups.options', $all);
    }

    protected function saveCategories(Request $request): void
    {
        $v = $request->validate([
            'categories' => ['array'],
            'categories.*.id' => ['nullable', 'integer'],
            'categories.*.name' => ['required', 'string', 'max:100'],
            'categories.*.description' => ['nullable', 'string', 'max:500'],
            'categories.*.keywords' => ['nullable', 'string', 'max:2000'],
            'categories.*.children.*.keywords' => ['nullable', 'string', 'max:2000'],
            'categories.*.archived' => ['boolean'],
            'categories.*.first_line_group_id' => ['nullable', 'integer', Rule::exists('operator_groups', 'id')],
            'categories.*.second_line_group_id' => ['nullable', 'integer', Rule::exists('operator_groups', 'id')],
            'categories.*.children' => ['array'],
            'categories.*.children.*.id' => ['nullable', 'integer'],
            'categories.*.children.*.name' => ['required', 'string', 'max:100'],
            'categories.*.children.*.description' => ['nullable', 'string', 'max:500'],
            'categories.*.children.*.archived' => ['boolean'],
            'categories.*.children.*.first_line_group_id' => ['nullable', 'integer', Rule::exists('operator_groups', 'id')],
            'categories.*.children.*.second_line_group_id' => ['nullable', 'integer', Rule::exists('operator_groups', 'id')],
        ], ['categories.*.name.required' => __('Name is required.'), 'categories.*.children.*.name.required' => __('Name is required.')]);

        $store = function (array $row, int $position, ?int $parentId): Category {
            $cat = ! empty($row['id']) ? Category::findOrFail($row['id']) : new Category;
            $cat->fill([
                'name' => trim($row['name']),
                'description' => $row['description'] ?? null,
                'keywords' => trim((string) ($row['keywords'] ?? '')) ?: null,
                'position' => $position,
                'parent_id' => $parentId,
                'first_line_group_id' => $row['first_line_group_id'] ?? null,
                'second_line_group_id' => $row['second_line_group_id'] ?? null,
            ]);
            $cat->archived_at = ($row['archived'] ?? false) ? ($cat->archived_at ?? now()) : null;
            $cat->save();

            return $cat;
        };

        foreach ($v['categories'] ?? [] as $i => $row) {
            $parent = $store($row, $i, null);
            foreach ($row['children'] ?? [] as $j => $child) {
                $store($child, $j, $parent->id);
            }
        }
    }

    /** Instellingenpagina "Nummering" voor wijzigingen, activiteiten, problemen of afspraken. @return array<string, mixed> */
    protected static function cardNumbering(string $type): array
    {
        return ['values' => CardNumber::config($type), 'tokens' => TicketNumber::tokens(), 'title' => __(CardNumber::TYPES[$type][4]),
            'note' => __('Existing numbers stay as they are; the format applies to new cards. Only numbers in the configured format are recognised (clickable in texts, reference in the email); searching for a full old number keeps working.')];
    }
}
