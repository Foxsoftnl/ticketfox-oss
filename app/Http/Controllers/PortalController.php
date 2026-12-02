<?php

namespace App\Http\Controllers;

use App\Http\Middleware\PortalAuthenticate;
use App\Models\Agreement;
use App\Models\Attachment;
use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\Contract;
use App\Models\KnowledgeFolder;
use App\Models\KnowledgeItem;
use App\Models\LookupValue;
use App\Models\Person;
use App\Models\PortalApproval;
use App\Models\PortalForm;
use App\Models\PortalLayout;
use App\Models\PortalService;
use App\Models\PortalTile;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ActionService;
use App\Services\Auth\SsoService;
use App\Services\NotificationService;
use App\Services\PortalRequestService;
use App\Services\TicketService;
use App\Support\CompanyName;
use App\Support\Html;
use App\Support\Locales;
use App\Support\LoginBranding;
use App\Support\LoginThrottle;
use App\Support\Modules;
use App\Support\PortalStarterForm;
use App\Support\SettingsSchema;
use App\Support\Terminology;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Selfserviceportal (SSP): aanmelders loggen in met een link per e-mail, doen meldingen,
 * volgen ze, reageren, en lezen kennisitems, nieuws en gepubliceerde storingen.
 */
class PortalController extends Controller
{
    public static function settings(): array
    {
        $s = SettingsSchema::values('selfserviceportal');
        // Instellingen → Functies: uitgeschakelde functies ook niet in het portaal
        $s['enabled'] = Modules::enabled('portal');
        $s['show_knowledge'] = $s['show_knowledge'] && Modules::enabled('knowledge');
        $s['show_assets'] = ($s['show_assets'] ?? true) && Modules::enabled('assets');

        return $s;
    }

    /**
     * Persoon bij inlognaam + wachtwoord. Is de persoon gekoppeld aan een behandelaar, dan zijn de inloggegevens
     * die van de behandelaar (e-mailadres/inlognaam of personeelsnummer + behandelaarswachtwoord): één account.
     * Anders: inlognaam, dan personeelsnummer, en zonder inlognaam ook het e-mailadres, met het portaalwachtwoord.
     */
    public static function personForLogin(string $login, string $password): ?Person
    {
        $user = User::query()->active()->where('can_login', true)->whereNotNull('person_id')
            ->where(fn ($q) => $q->whereRaw('lower(email) = ?', [$login])->orWhereHas('person', fn ($p) => $p->whereRaw('lower(number) = ?', [$login])))
            ->with('person')->orderByRaw('lower(email) = ? desc', [$login])->first();
        if ($user?->person && ! $user->person->archived_at) {
            return Hash::check($password, (string) $user->password) ? $user->person : null;
        }
        $person = Person::query()->active()->whereNotNull('ssp_password')
            ->whereDoesntHave('operator', fn ($o) => $o->whereNull('archived_at')->where('can_login', true))
            ->where(fn ($q) => $q->whereRaw('lower(ssp_login) = ?', [$login])->orWhereRaw('lower(number) = ?', [$login])
                ->orWhere(fn ($w) => $w->whereNull('ssp_login')->whereRaw('lower(email) = ?', [$login])))
            ->orderByRaw('(lower(ssp_login) = ?) desc, (lower(number) = ?) desc', [$login, $login])->first();

        return $person && Hash::check($password, (string) $person->ssp_password) ? $person : null;
    }

    /** Behandelaarsaccount waarmee deze persoon inlogt (gekoppeld, actief, mag inloggen). */
    /** Eenmalig wachtwoord: moet deze persoon (of de gekoppelde behandelaar) eerst een eigen wachtwoord kiezen? */
    public static function mustChangePassword(?Person $p): bool
    {
        return $p !== null && ((bool) $p->ssp_password_must_change || (bool) self::linkedOperator($p)?->password_must_change);
    }

    /** Na inloggen met een eenmalig wachtwoord: eigen wachtwoord kiezen (eisen uit het wachtwoordbeleid in beeld). */
    public function choosePassword(Request $request): Response|RedirectResponse
    {
        $p = $this->me($request);
        if (! self::mustChangePassword($p)) {
            return redirect('/portaal');
        }
        $operator = self::linkedOperator($p);

        return Inertia::render('portaal/wachtwoord-kiezen', $this->shared($request) + ['login' => $operator?->email ?: ($p->ssp_login ?: $p->email)]);
    }

    public function storeChosenPassword(Request $request): RedirectResponse
    {
        $p = $this->me($request);
        abort_unless(self::mustChangePassword($p), 403);
        $operator = self::linkedOperator($p);
        $data = $request->validate(['password' => ['required', 'string', 'confirmed', Password::default()]],
            ['password.confirmed' => __('The passwords do not match.')]);
        $old = $operator ? (string) $operator->password : (string) $p->ssp_password;
        if (filled($old) && Hash::check($data['password'], $old)) {
            return back()->withErrors(['password' => __('Choose a password other than the one-time password.')]);
        }
        if ($operator) {
            $operator->forceFill(['password' => Hash::make($data['password']), 'password_must_change' => false])->save();
            $p->forceFill(['ssp_password_set_at' => now(), 'ssp_password_must_change' => false])->save();
        } else {
            $p->forceFill(['ssp_password' => Hash::make($data['password']), 'ssp_password_set_at' => now(), 'ssp_password_must_change' => false])->save();
        }
        $request->session()->regenerate();

        return redirect()->intended('/portaal');
    }

    public static function linkedOperator(Person $p): ?User
    {
        $u = $p->operator;

        return $u && ! $u->archived_at && $u->can_login ? $u : null;
    }

    /** Mag deze persoon (nog) inloggen? */
    public static function allowed(?Person $p): bool
    {
        $s = self::settings();

        return $p && ! $p->archived_at && $s['enabled'] && ($p->ssp_access || ($s['access'] === 'all' && (filled($p->email) || filled($p->ssp_password) || self::linkedOperator($p))));
    }

    protected function me(Request $request): Person
    {
        return Auth::guard('portal')->user();
    }

    public function shared(Request $request): array
    {
        $p = Auth::guard('portal')->user();
        $s = self::settings();
        $svc = app(PortalRequestService::class);

        return [
            'portal' => [
                'name' => CompanyName::get(), 'welcome' => $s['welcome'] ?? '',
                'person' => $p ? ['name' => $p->display_name, 'first_name' => $p->first_name ?: $p->display_name, 'email' => $p->email,
                    'organisation' => $p->organisation?->name, 'initials' => $this->initials($p)] : null,
                'knowledge' => (bool) $s['show_knowledge'], 'assets' => (bool) ($s['show_assets'] ?? true) && Modules::enabled('assets'),
                'news' => (bool) $s['show_knowledge'] && (bool) ($s['show_news'] ?? true),
                'majors' => $p && $s['show_major'] ? $this->majors($p)->count() : 0,
                // Menu-item Verstoringen alleen als storingen in het portaal aanstaan
                'show_majors' => (bool) $s['show_major'],
                'manager' => $p ? $svc->isManager($p) || $svc->pendingFor($p)->exists() : false,
                'approvals' => $p ? $svc->pendingFor($p)->count() : 0,
                // Overeenkomsten (Contractbeheer) die deze persoon nog moet ondertekenen
                'agreements' => $p && Modules::enabled('contracts') ? Agreement::query()->active()->where('person_id', $p->id)->where('status', 'to_sign')->count() : 0,
                // Balk bovenin: ingelogd als behandelaar
                'via' => ($via = $request->session()->get(PortalAuthenticate::VIA)) && (int) ($via['person_id'] ?? 0) === (int) $p?->id
                    ? ['kind' => 'operator'] : null,
            ],
        ];
    }

    protected function initials(Person $p): string
    {
        return mb_strtoupper(mb_substr((string) ($p->first_name ?: $p->last_name), 0, 1).mb_substr((string) $p->last_name, 0, 1));
    }

    /* ------------------------------------------------------------------ Inloggen */

    public function loginForm(Request $request): Response|RedirectResponse
    {
        abort_unless(self::settings()['enabled'], 404);
        if (Auth::guard('portal')->check()) {
            return redirect('/portaal');
        }

        // Zelfde inlogscherm als behandelaars, met "Selfserviceportal" al gekozen
        return Inertia::render('auth/login', [
            'mode' => 'portaal', 'sent' => (bool) session('sent'), 'expired' => (bool) session('expired'),
            'ssoError' => session('sso_error'), 'login' => LoginBranding::shared(), 'canResetPassword' => false,
        ]);
    }

    /** Inloglink mailen. Altijd hetzelfde antwoord, zodat niet te achterhalen is welke adressen bestaan. */
    public function sendLink(Request $request): RedirectResponse
    {
        abort_unless(self::settings()['enabled'], 404);
        abort_if(app(SsoService::class)->mode('portaal') === 'only', 403, __('Sign-in is via single sign-on.'));
        $email = mb_strtolower(trim((string) $request->validate(['email' => ['required', 'email', 'max:150']], ['email.required' => __('Enter your email address.'), 'email.email' => __('This is not a valid email address.')])['email']));
        $key = 'portal-login:'.tenant('id').':'.$email.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['email' => __('Too many attempts. Try again in a few minutes.')]);
        }
        RateLimiter::hit($key, 600);

        abort_if((self::settings()['login_methods'] ?? 'both') === 'password', 403, __('Sign-in is with a password.'));
        $person = Person::query()->active()->whereRaw('lower(email) = ?', [$email])->orderBy('id')->first();
        if (self::allowed($person)) {
            self::mailLoginLink($person, $request->ip());
        }

        return back()->with('sent', true);
    }

    /**
     * Na inloggen in het portaal: terug naar de portaalpagina die gevraagd werd, anders de startpagina.
     * (De sessie kan nog een "bedoelde" behandelaarspagina bevatten, bv. /dashboard — daar hoort een aanmelder niet heen.)
     */
    public static function afterLogin(Request $request): RedirectResponse
    {
        $url = (string) $request->session()->pull('url.intended', '');
        $path = '/'.ltrim((string) parse_url($url, PHP_URL_PATH), '/');

        return redirect(str_starts_with($path, '/portaal') && ! str_starts_with($path, '/portaal/inloggen') ? $url : '/portaal');
    }

    /** Nieuwe eenmalige inloglink (20 minuten geldig). */
    public static function loginUrl(Person $person, ?string $ip = null): string
    {
        $token = Str::random(48);
        DB::table('portal_login_tokens')->insert(['person_id' => $person->id, 'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addMinutes(20), 'ip' => $ip, 'created_at' => now()]);

        return tenant() ? tenant()->url('/portaal/inloggen/'.$token) : url('/portaal/inloggen/'.$token);
    }

    /** Eenmalige inloglink mailen (20 minuten geldig). */
    public static function mailLoginLink(Person $person, ?string $ip = null): void
    {
        abort_if(blank($person->email), 422, __('This person has no email address.'));
        $url = self::loginUrl($person, $ip);
        $name = e($person->first_name ?: $person->display_name);
        $org = e(CompanyName::get());
        try {
            // In de taal van de ontvanger
            App::withLocale(Locales::forPerson($person), function () use ($url, $name, $org, $person) {
                $html = '<p>'.__('Dear :name,', ['name' => $name]).'</p><p>'.__('Click the button to sign in to the self-service portal of :organisation. The link works for 20 minutes and only once.', ['organisation' => $org]).'</p>'
                    ."<p><a href=\"{$url}\" style=\"display:inline-block;background:#f26514;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none;font-weight:bold\">".e(__('Sign in')).'</a></p>'
                    .'<p style="color:#6b7280;font-size:13px">'.e(__('Did you not request this? Then you can ignore this email.')).'</p>';
                Mail::html(ActionService::finalize(app(ActionService::class)->layout($html)), fn ($m) => $m->to($person->email)->subject(__('Sign in to the self-service portal of :organisation', ['organisation' => $org])));
            });
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Inloggen met inlognaam (of e-mailadres) en portaalwachtwoord. */
    public function passwordLogin(Request $request): RedirectResponse
    {
        $s = self::settings();
        abort_unless($s['enabled'], 404);
        abort_if(app(SsoService::class)->mode('portaal') === 'only' || ($s['login_methods'] ?? 'both') === 'link', 403);
        $data = $request->validate(['login' => ['required', 'string', 'max:150'], 'password' => ['required', 'string', 'max:200'], 'remember' => ['boolean']],
            ['login.required' => __('Enter your username, employee number or email address.'), 'password.required' => __('Enter your password.')]);
        $login = mb_strtolower(trim($data['login']));
        // Te veel mislukte pogingen: account tijdelijk geblokkeerd (zelfde teller als het behandelaarsaccount)
        if ($wait = LoginThrottle::blockedFor($login)) {
            return back()->withErrors(['login' => LoginThrottle::message($wait)])->onlyInput('login');
        }
        $person = self::personForLogin($login, $data['password']);
        if (! $person || ! self::allowed($person)) {
            LoginThrottle::hit($login);

            return back()->withErrors(['login' => __('Username or password is incorrect.')])->onlyInput('login');
        }
        LoginThrottle::clear($login);
        Auth::guard('portal')->login($person, (bool) ($data['remember'] ?? false));
        $request->session()->regenerate();
        $person->forceFill(['ssp_last_login_at' => now()])->save();

        return self::afterLogin($request);
    }

    public function profile(Request $request): Response
    {
        $p = $this->me($request);
        $operator = self::linkedOperator($p);

        return Inertia::render('portaal/profiel', $this->shared($request) + [
            'profile' => ['name' => $p->display_name, 'email' => $p->email, 'login' => $operator?->email ?: ($p->ssp_login ?: $p->email), 'phone' => $p->phone, 'mobile' => $p->mobile,
                'organisation' => $p->organisation?->name, 'location' => $p->location?->name, 'department' => $p->department,
                'has_password' => $operator ? filled($operator->password) : filled($p->ssp_password), 'password_set_at' => $p->ssp_password_set_at?->format('d-m-Y'),
                'linked_operator' => (bool) $operator],
            'canPassword' => (self::settings()['login_methods'] ?? 'both') !== 'link' && app(SsoService::class)->mode('portaal') !== 'only',
            'canEditContact' => (bool) (self::settings()['profile_edit_contact'] ?? false),
            // Contractbeheer: eigen overeenkomsten (bv. bruikleen) en contracten waarbij je contactpersoon of betrokkene bent
            'agreements' => Modules::enabled('contracts') ? Agreement::query()->active()->where('person_id', $p->id)->with('template:id,name')->latest('id')->get()
                ->map(fn (Agreement $a) => ['id' => $a->id, 'name' => $a->template?->name ?? __('Agreement'), 'status' => $a->status, 'status_label' => $a->statusLabel(),
                    'assets' => $a->linkedAssets()->pluck('number')->implode(', '), 'signed_at' => $a->signed_at?->format('d-m-Y')])->all() : [],
            'contracts' => Modules::enabled('contracts') ? Contract::query()->whereNull('archived_at')
                ->where(fn ($q) => $q->where('contact_person_id', $p->id)->orWhereHas('persons', fn ($w) => $w->whereKey($p->id)))
                ->orderBy('end_date')->get(['id', 'name', 'reference', 'end_date'])
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'reference' => $c->reference, 'end_date' => $c->end_date?->format('d-m-Y')])->all() : [],
        ]);
    }

    /** Eigen telefoonnummer en mobiel wijzigen (als dat mag, Instellingen → Selfserviceportal). */
    public function updateContact(Request $request): RedirectResponse
    {
        abort_unless(self::settings()['profile_edit_contact'] ?? false, 403);
        $data = $request->validate(['phone' => ['nullable', 'string', 'max:40'], 'mobile' => ['nullable', 'string', 'max:40']]);
        $this->me($request)->forceFill(['phone' => $data['phone'] ?: null, 'mobile' => $data['mobile'] ?: null])->save();

        return back()->with('success', __('Your details have been saved.'));
    }

    /** Eigen portaalwachtwoord instellen of wijzigen (huidig wachtwoord nodig als er al een is). */
    public function updatePassword(Request $request): RedirectResponse
    {
        $p = $this->me($request);
        abort_if((self::settings()['login_methods'] ?? 'both') === 'link' || app(SsoService::class)->mode('portaal') === 'only', 403);
        // Gekoppeld aan een behandelaar: één wachtwoord voor beide, dus het behandelaarswachtwoord wijzigen
        $operator = self::linkedOperator($p);
        $currentHash = $operator ? (string) $operator->password : (string) $p->ssp_password;
        $data = $request->validate([
            'current' => filled($currentHash) ? ['required', 'string'] : ['nullable'],
            'password' => ['required', 'string', 'confirmed', Password::default()],
        ], ['current.required' => __('Enter your current password.'), 'password.confirmed' => __('The passwords do not match.')]);
        if (filled($currentHash) && ! Hash::check((string) $data['current'], $currentHash)) {
            return back()->withErrors(['current' => __('Your current password is incorrect.')]);
        }
        if ($operator) {
            $operator->forceFill(['password' => Hash::make($data['password']), 'password_must_change' => false, 'remember_token' => Str::random(60)])->save();
            $p->forceFill(['ssp_password_set_at' => now(), 'ssp_password_must_change' => false, 'remember_token' => Str::random(60)])->save();

            return back()->with('success', __('Your password has been saved (also for signing in as an operator).'));
        }
        // Nieuw wachtwoord: "ingelogd blijven" op andere apparaten vervalt
        $p->forceFill(['ssp_password' => Hash::make($data['password']), 'ssp_password_set_at' => now(), 'ssp_password_must_change' => false, 'remember_token' => Str::random(60)])->save();

        return back()->with('success', __('Your password has been saved.'));
    }

    public function loginWithToken(Request $request, string $token): RedirectResponse
    {
        abort_unless(self::settings()['enabled'], 404);
        $row = DB::table('portal_login_tokens')->where('token_hash', hash('sha256', $token))->first();
        $person = $row ? Person::find($row->person_id) : null;
        if (! $row || $row->used_at || now()->gt($row->expires_at) || ! self::allowed($person)) {
            return redirect('/portaal/inloggen')->with('expired', true);
        }
        DB::table('portal_login_tokens')->where('id', $row->id)->update(['used_at' => now()]);
        Auth::guard('portal')->login($person, true);
        $request->session()->regenerate();
        $person->forceFill(['ssp_last_login_at' => now()])->save();

        return self::afterLogin($request);
    }

    public function logout(Request $request): RedirectResponse
    {
        // Via het behandelaarsaccount: terug naar de werkplek (blijft ingelogd als behandelaar)
        $via = $request->session()->pull(PortalAuthenticate::VIA);
        Auth::guard('portal')->logout();
        $request->session()->regenerateToken();

        return redirect($via && Auth::guard('web')->check() ? '/werkplek' : '/portaal/inloggen');
    }

    /* ------------------------------------------------------------------ Pagina's */

    protected function svc(): PortalRequestService
    {
        return app(PortalRequestService::class);
    }

    /** Gepubliceerde storingen (major meldingen) die deze persoon mag zien. */
    protected function majors(Person $p)
    {
        return Ticket::query()->active()->where('is_major', true)->where('major_published', true)->whereNull('completed_at')
            ->where(fn ($q) => $q->whereNull('major_organisation_ids')->orWhereRaw("major_organisation_ids::jsonb = '[]'::jsonb")
                ->when($p->organisation_id, fn ($x) => $x->orWhereJsonContains('major_organisation_ids', (int) $p->organisation_id)
                    ->orWhereJsonContains('major_organisation_ids', (string) $p->organisation_id)));
    }

    protected function majorRows(Person $p): array
    {
        $mine = Ticket::query()->where('caller_id', $p->id)->whereNotNull('major_ticket_id')->whereNull('archived_at')->get(['id', 'number', 'major_ticket_id'])->keyBy('major_ticket_id');

        return $this->majors($p)->latest('id')->get()->map(fn ($t) => ['id' => $t->id, 'number' => $t->number, 'subject' => $t->subject,
            'since' => $t->created_at->format('d-m-Y H:i'),
            // Omschrijving van de storing (het verzoek van de major), opgemaakt zoals op de melding
            'request' => self::portalHtml((string) $t->actions()->where('type', 'request')->value('body')),
            'reported' => ($m = $mine->get($t->id)) ? ['id' => $m->id, 'number' => $m->number] : null,
            'update' => Str::limit(trim(html_entity_decode(strip_tags((string) $t->actions()->where('visible_to_caller', true)->where('type', 'action')->latest('id')->value('body')))), 300)])->all();
    }

    protected function ticketsQuery(Person $p, bool $onlyMine = false)
    {
        $ids = $this->svc()->visibleCallerIds($p, $onlyMine);

        return Ticket::query()->whereNull('archived_at')->when($ids === null, fn ($q) => $q->whereNotNull('caller_id'), fn ($q) => $q->whereIn('caller_id', $ids));
    }

    protected function changesQuery(Person $p, bool $onlyMine = false)
    {
        $ids = $this->svc()->visibleCallerIds($p, $onlyMine);

        return Change::query()->whereNull('archived_at')->whereNotNull('portal_form_id')->when(! Modules::enabled('changes'), fn ($q) => $q->whereRaw('false'))->when($ids === null, fn ($q) => $q->whereNotNull('caller_id'), fn ($q) => $q->whereIn('caller_id', $ids));
    }

    /** Fase zoals de aanvrager hem begrijpt ("In behandeling", met de echte status eronder). */
    protected function stage(?string $status, bool $done, bool $closed): string
    {
        return match (true) {
            $closed => 'closed', $done => 'completed', in_array($status, PortalRequestService::waitingNames(), true) => 'approval', default => 'open',
        };
    }

    protected function ticketRow(Ticket $t): array
    {
        return [
            'id' => $t->id, 'kind' => 'ticket', 'url' => "/portaal/meldingen/{$t->id}", 'number' => $t->number, 'subject' => $t->subject, 'status' => $t->status?->name,
            'state' => $this->stage($t->status?->name, (bool) $t->completed_at, (bool) $t->closed_at),
            'created' => ($t->reported_at ?? $t->created_at)->format('d-m-Y'), 'updated' => $t->updated_at->format('d-m-Y H:i'),
            'caller' => $t->callerDisplayName(), 'sort' => $t->updated_at->timestamp,
        ];
    }

    protected function changeRow(Change $c): array
    {
        return [
            'id' => $c->id, 'kind' => 'change', 'url' => "/portaal/wijzigingen/{$c->id}", 'number' => $c->number, 'subject' => $c->subject,
            'status' => $c->phase === 'rejected' ? __('Rejected') : ($c->status?->name ?? (isset(Change::PHASES[$c->phase]) ? __(Change::PHASES[$c->phase]) : null)),
            'state' => $this->stage($c->status?->name, $c->phase === 'closed', ! $c->isOpen()),
            'created' => ($c->requested_at ?? $c->created_at)->format('d-m-Y'), 'updated' => $c->updated_at->format('d-m-Y H:i'),
            'caller' => $c->caller?->display_name, 'sort' => $c->updated_at->timestamp,
        ];
    }

    protected function serviceTile(PortalService $s): array
    {
        return ['id' => $s->id, 'name' => $s->name, 'description' => $s->description, 'icon' => $s->icon];
    }

    public function home(Request $request): Response
    {
        $p = $this->me($request);
        $s = self::settings();
        // Ontwerp voor de organisatie of persoonsgroep van deze persoon (SSP-designer), anders het standaardontwerp
        $design = PortalLayout::forPerson($p);
        $home = self::homeTexts($design ? PortalDesignerController::normalize($design->data)['home'] : null);
        $tiles = $design ? PortalTile::forDesign($design, PortalDesignerController::normalize($design->data)['tiles'], $p) : PortalTile::forPage(null, $p);
        $widgets = collect($tiles)->pluck('type')->all();

        return Inertia::render('portaal/home', $this->shared($request) + [
            'open' => collect($this->ticketsQuery($p, true)->whereNull('closed_at')->with('status')->latest('updated_at')->limit(5)->get()->map(fn ($t) => $this->ticketRow($t)))
                ->merge($this->changesQuery($p, true)->whereNotIn('phase', ['closed', 'rejected'])->with(['status', 'caller'])->latest('updated_at')->limit(5)->get()->map(fn ($c) => $this->changeRow($c)))
                ->sortByDesc('sort')->take(5)->values(),
            'majors' => $home['show_major'] || in_array('w_majors', $widgets, true) ? $this->majorRows($p) : [],
            // Tegels uit de SSP-designer (Selfserviceportal → Designer)
            'tiles' => $tiles,
            'home' => $home,
            // Widget Populaire kennisitems: meest bekeken in de laatste 90 dagen
            'popular' => in_array('w_popular', $widgets, true) && $s['show_knowledge'] ? KnowledgeItem::query()->forPortal(Auth::guard('portal')->user())
                ->withCount(['views' => fn ($q) => $q->where('viewed_at', '>=', now()->subDays(90))])->orderByDesc('views_count')->orderBy('title')->limit(6)->get()
                ->map(fn ($k) => ['id' => $k->id, 'title' => $k->title, 'number' => $k->number]) : [],
            'news' => $s['show_knowledge'] && ($home['show_knowledge'] || in_array('w_news', $widgets, true)) ? KnowledgeItem::query()->currentNews()->forPortal(Auth::guard('portal')->user())->latest('updated_at')->limit(3)->get()
                ->map(fn ($k) => ['id' => $k->id, 'title' => $k->title, 'date' => ($k->news_from ?? $k->created_at)->format('d-m-Y'),
                    'snippet' => Str::limit(trim(html_entity_decode(strip_tags((string) ($k->description ?: $k->content)))), 160)]) : [],
        ]);
    }

    /**
     * Teksten en opmaak van de startpagina uit de SSP-designer: van het standaardontwerp, of van het ontwerp
     * voor de organisatie/persoonsgroep van deze persoon ($h = startpagina-instellingen van dat ontwerp).
     *
     * @return array<string, mixed>
     */
    public static function homeTexts(?array $h = null): array
    {
        $h ??= PortalDesignerController::homeSettings();

        return [
            'search' => (string) ($h['search_placeholder'] ?: __('What are you looking for?')),
            'title' => (string) ($h['tab_title'] ?: __('Self-service portal')),
            'welcome' => (string) $h['welcome'],
            'tile_size' => $h['tile_size'] === 'small' ? 'small' : 'large',
            'mode' => $h['mode'], 'columns' => $h['columns'], 'hero' => $h['hero'], 'subtitle' => $h['subtitle'],
            'show_requests' => $h['show_requests'], 'show_major' => $h['show_major'], 'show_knowledge' => $h['show_knowledge'],
            'photo' => $h['hero'] === 'photo' ? (($h['hero_image'] ?? '') ?: (LoginBranding::url('portaal-foto') ?? LoginBranding::url('foto'))) : null,
            'hero_align' => $h['hero_align'] ?? 'center', 'hero_size' => $h['hero_size'] ?? 'normal', 'show_greeting' => (bool) ($h['show_greeting'] ?? true),
        ];
    }

    /** Subpagina uit de SSP-designer: eigen tegels, met kruimelpad terug naar de startpagina. */
    public function page(Request $request, PortalTile $tile): Response
    {
        $p = $this->me($request);
        abort_unless($tile->type === 'page' && PortalTile::query()->forAudience($p)->whereKey($tile->id)->exists(), 404);
        $trail = [];
        for ($t = $tile->parent; $t; $t = $t->parent) {
            array_unshift($trail, ['id' => $t->id, 'title' => $t->title ?: __('Page')]);
        }

        return Inertia::render('portaal/pagina', $this->shared($request) + [
            'page' => ['id' => $tile->id, 'title' => $tile->title ?: __('Page'), 'text' => $tile->subtitle],
            'trail' => $trail,
            'tiles' => PortalTile::forPage($tile->id, $p),
            'home' => self::homeTexts(),
        ]);
    }

    /** Subpagina in een ontwerp voor een organisatie of persoonsgroep (tegels staan in het ontwerp, niet in portal_tiles). */
    public function designPage(Request $request, PortalLayout $layout, string $uid): Response
    {
        $p = $this->me($request);
        abort_unless(PortalLayout::forPerson($p)?->id === $layout->id, 404);
        $data = PortalDesignerController::normalize($layout->data ?? []);
        // Pad naar de pagina zoeken (kruimelpad), en alleen als elke pagina onderweg zichtbaar is
        $find = function (array $nodes, array $trail) use (&$find, $uid, $p, $layout) {
            foreach ($nodes as $n) {
                if (($n['type'] ?? '') !== 'page' || ! PortalTile::fromNode($n, $layout->id)->visibleTo($p)) {
                    continue;
                }
                if (($n['uid'] ?? '') === $uid) {
                    return [$n, $trail];
                }
                if ($hit = $find($n['children'] ?? [], [...$trail, ['id' => $n['uid'], 'title' => $n['title'] ?: __('Page'), 'href' => "/portaal/ontwerp/{$layout->id}/{$n['uid']}"]])) {
                    return $hit;
                }
            }

            return null;
        };
        [$node, $trail] = $find($data['tiles'], []) ?? abort(404);

        return Inertia::render('portaal/pagina', $this->shared($request) + [
            'page' => ['id' => $node['uid'], 'title' => $node['title'] ?: __('Page'), 'text' => $node['subtitle'] ?: null],
            'trail' => $trail,
            'tiles' => PortalTile::forDesign($layout, $node['children'] ?? [], $p),
            'home' => self::homeTexts($data['home']),
        ]);
    }

    /** Zoeken over diensten, formulieren en kennisitems. */
    public function search(Request $request): Response
    {
        $p = $this->me($request);
        $term = trim((string) $request->query('q', ''));
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], mb_strtolower($term)).'%';
        $services = $term === '' ? collect() : PortalService::query()->visibleFor($p)
            ->where(fn ($q) => $q->whereRaw('lower(name) like ?', [$like])->orWhereRaw('lower(coalesce(keywords, \'\')) like ?', [$like])->orWhereRaw('lower(coalesce(description, \'\')) like ?', [$like])
                ->orWhereHas('forms', fn ($f) => $f->visibleFor($p)->whereRaw('lower(name) like ?', [$like])))
            ->orderBy('name')->limit(20)->get();
        $knowledge = $term === '' || ! self::settings()['show_knowledge'] ? collect() : KnowledgeItem::query()->forPortal(Auth::guard('portal')->user())->search($term)->limit(20)->get();
        // Zoektermen bijhouden (anoniem) voor Instellingen → Selfserviceportal → Zoektermen
        if (mb_strlen($term) >= 2) {
            DB::table('portal_search_terms')->insert(['term' => Str::limit(mb_strtolower($term), 190, ''), 'results' => $services->count() + $knowledge->count(), 'created_at' => now()]);
        }

        return Inertia::render('portaal/zoeken', $this->shared($request) + [
            'q' => $term,
            'services' => $services->map(fn ($x) => $this->serviceTile($x)),
            'knowledge' => $knowledge->map(fn ($k) => ['id' => $k->id, 'title' => $k->title,
                'snippet' => Str::limit(trim(html_entity_decode(strip_tags((string) ($k->description ?: $k->content)))), 200)]),
        ]);
    }

    public function services(Request $request): Response
    {
        $p = $this->me($request);

        return Inertia::render('portaal/diensten', $this->shared($request) + [
            'services' => PortalService::query()->visibleFor($p)->orderBy('position')->orderBy('name')->get()->map(fn ($x) => $this->serviceTile($x)),
        ]);
    }

    public function service(Request $request, PortalService $service): Response
    {
        $p = $this->me($request);
        abort_unless($service->visibleTo($p), 404);
        $forms = $service->forms()->visibleFor($p)->get();

        return Inertia::render('portaal/dienst', $this->shared($request) + [
            'service' => $this->serviceTile($service),
            'forms' => $forms->map(fn (PortalForm $f) => ['id' => $f->id, 'name' => $f->name, 'intro' => $f->intro, 'result' => $f->result,
                'url' => $f->result === 'link' ? $f->link_url : "/portaal/formulieren/{$f->id}", 'external' => $f->result === 'link', 'approval' => $f->needs_approval]),
            'knowledge' => self::settings()['show_knowledge'] ? KnowledgeItem::query()->forPortal(Auth::guard('portal')->user())
                ->whereIn('id', $forms->pluck('knowledge_item_ids')->flatten()->filter()->unique()->all())->get(['id', 'title'])
                ->map(fn ($k) => ['id' => $k->id, 'title' => $k->title]) : [],
        ]);
    }

    protected function visibleForm(Request $request, PortalForm $form): PortalForm
    {
        abort_unless($form->visibleTo($this->me($request)), 404);
        // Asset Management uit: objectvelden verdwijnen uit het formulier (ook uit de controle bij versturen)
        if (! Modules::enabled('assets')) {
            $form->fields = array_values(array_filter($form->fields ?? [], fn ($f) => ($f['type'] ?? null) !== 'asset'));
        }

        return $form;
    }

    public function form(Request $request, PortalForm $form): Response|\Symfony\Component\HttpFoundation\Response
    {
        $this->visibleForm($request, $form);
        if ($form->result === 'link') {
            return Inertia::location((string) $form->link_url);
        }
        $p = $this->me($request);

        return Inertia::render('portaal/formulier', $this->shared($request) + [
            'service' => $this->serviceTile($form->service),
            'form' => ['id' => $form->id, 'name' => $form->name, 'intro' => $form->intro, 'fields' => $form->fields ?? [],
                'approval' => ($plan = $this->svc()->approvalPlan($p, $form))['needed'], 'approval_reason' => $plan['reason'],
                'approver' => $plan['approver']?->display_name, 'number_label' => Terminology::personNumber()],
            'knowledge' => self::settings()['show_knowledge'] && $form->knowledge_item_ids ? KnowledgeItem::query()->forPortal(Auth::guard('portal')->user())->whereIn('id', $form->knowledge_item_ids)->get(['id', 'title'])
                ->map(fn ($k) => ['id' => $k->id, 'title' => $k->title]) : [],
            // Velden Categorie / Soort melding: de keuzes; Telefoonnummer: vooraf ingevuld vanaf de persoonskaart
            'options' => collect($form->fields ?? [])->whereIn('type', ['category', 'ticket_type'])->isNotEmpty() ? PortalRequestService::fieldOptions() : null,
            'phone' => collect($form->fields ?? [])->where('type', 'phone')->isNotEmpty() ? (string) ($p->phone ?: $p->mobile) : null,
            // Vooraf ingevuld via het adres (?onderwerp=…&omschrijving=…)
            // ?v[veldsleutel]=… vult een tekstveld van dit formulier (bv. "Foutgegevens" bij een bugmelding)
            'prefill' => ['subject' => mb_substr((string) $request->query('onderwerp', ''), 0, 250), 'request' => mb_substr((string) $request->query('omschrijving', ''), 0, 5000),
                'answers' => (object) collect((array) $request->query('v', []))
                    ->filter(function ($v, $key) use ($form) {
                        $field = collect($form->fields ?? [])->firstWhere('key', $key);

                        // Tekstvelden vrij; keuzevelden alleen met een bestaande keuze (bv. "Heb je een foutcode?" = Ja)
                        return is_string($v) && $field && (in_array($field['type'], ['text', 'textarea'], true)
                            || (in_array($field['type'], ['radio', 'select'], true) && in_array($v, $field['options'] ?? [], true)));
                    })->map(fn ($v) => mb_substr($v, 0, 5000))->all()],
            // Per objectveld de keuzes (bereik en middelsoorten kunnen per veld verschillen)
            'assets' => (object) collect($form->fields ?? [])->where('type', 'asset')->mapWithKeys(fn ($field) => [$field['key'] => $this->svc()->fieldAssetsQuery($p, $field)
                ->with('type')->orderBy('number')->limit(200)->get()->map(fn ($a) => ['value' => $a->id, 'label' => $a->title(), 'type' => $a->type?->name])])->all(),
        ]);
    }

    /** Opzoekveld "Collega": zoeken op naam of personeelsnummer binnen het bereik van dat veld. */
    public function searchPeople(Request $request, PortalForm $form): JsonResponse
    {
        $this->visibleForm($request, $form);
        $field = collect($form->fields ?? [])->firstWhere('key', (string) $request->query('veld'));
        abort_unless($field && $field['type'] === 'person', 404);

        return response()->json($this->svc()->searchColleagues($this->me($request), $field['scope'] ?? 'organisation', (string) $request->query('q', ''), ! empty($field['confirm_number'])));
    }

    public function submitForm(Request $request, PortalForm $form): RedirectResponse
    {
        $this->visibleForm($request, $form);
        abort_if($form->result === 'link', 404);
        $svc = $this->svc();
        $data = $request->validate($svc->rules($form, (array) $request->input('answers', [])) + ['answers.__confirm' => ['nullable', 'array'], 'answers.__confirm.*' => ['nullable', 'string', 'max:50']], $svc->messages($form));
        $card = $svc->submit($this->me($request), $form, $data['answers'] ?? []);

        return redirect($card instanceof Change ? "/portaal/wijzigingen/{$card->id}" : "/portaal/meldingen/{$card->id}")->with('created', true);
    }

    /** Mijn aanvragen: meldingen en (via formulieren aangevraagde) wijzigingen; managers ook die van hun mensen. */
    public function tickets(Request $request): Response
    {
        $p = $this->me($request);
        $status = in_array($request->query('status'), ['open', 'gesloten', 'alle'], true) ? $request->query('status') : 'open';
        $kind = in_array($request->query('soort'), ['meldingen', 'wijzigingen'], true) ? $request->query('soort') : 'alle';
        $mine = $request->query('mijn', '1') !== '0';
        $rows = collect();
        if ($kind !== 'wijzigingen') {
            $q = $this->ticketsQuery($p, $mine)->with(['status', 'caller'])->latest('updated_at');
            $status === 'open' && $q->whereNull('closed_at');
            $status === 'gesloten' && $q->whereNotNull('closed_at');
            $rows = $rows->merge($q->limit(200)->get()->map(fn ($t) => $this->ticketRow($t)));
        }
        if ($kind !== 'meldingen') {
            $q = $this->changesQuery($p, $mine)->with(['status', 'caller'])->latest('updated_at');
            $status === 'open' && $q->whereNotIn('phase', ['closed', 'rejected']);
            $status === 'gesloten' && $q->whereIn('phase', ['closed', 'rejected']);
            $rows = $rows->merge($q->limit(200)->get()->map(fn ($c) => $this->changeRow($c)));
        }

        return Inertia::render('portaal/meldingen', $this->shared($request) + [
            'rows' => $rows->sortByDesc('sort')->values(), 'status' => $status, 'soort' => $kind, 'mine' => $mine,
            'canWiden' => $this->svc()->canWiden($p),
        ]);
    }

    /**
     * "Melding maken": er is geen vast formulier; het formulier dat bij Instellingen → Selfserviceportal is gekozen
     * (gemaakt in de formulierdesigner), anders het overzicht van de diensten.
     */
    public function create(Request $request): RedirectResponse
    {
        $f = PortalStarterForm::current();

        // Vooraf ingevuld (bv. "Melden bij Foxsoft" vanaf een foutpagina): onderwerp en omschrijving doorgeven
        $prefill = array_filter($request->only(['onderwerp', 'omschrijving', 'v']), fn ($v) => (is_string($v) && $v !== '') || is_array($v));
        $query = $prefill ? '?'.http_build_query($prefill) : '';

        return redirect($f && $f->visibleTo($this->me($request)) ? "/portaal/formulieren/{$f->id}{$query}" : '/portaal/diensten');
    }

    protected function authorizeTicket(Request $request, Ticket $ticket): void
    {
        abort_unless($this->ticketsQuery($this->me($request))->whereKey($ticket->id)->exists(), 404);
    }

    public function show(Request $request, Ticket $ticket): Response
    {
        $this->authorizeTicket($request, $ticket);
        $s = self::settings();
        $ticket->load(['status', 'operator', 'caller', 'category', 'subcategory', 'ticketType', 'asset', 'priority']);
        $detail = (array) ($s['detail_fields'] ?? ['type', 'category', 'object']);
        $mine = (int) $ticket->caller_id === $this->me($request)->id;
        $operatorName = fn ($a) => ($s['show_operator_messages'] ?? $s['show_operator']) ? ($a ?? __('Service desk')) : __('Service desk');

        $messages = $ticket->actions()->where('visible_to_caller', true)->whereIn('type', ['request', 'action'])->with(['author', 'authorPerson'])->oldest('id')->get();
        $bodies = $messages->pluck('body')->implode(' ');
        $items = $messages->map(fn ($a) => [
            'kind' => 'message', 'id' => 'm'.$a->id, 'body' => self::portalHtml((string) $a->body), 'at' => $a->created_at->format('d-m-Y H:i'),
            'ts' => $a->created_at->getTimestamp(), 'request' => $a->type === 'request',
            // Het verzoek is altijd de vraag van de aanmelder (ook als een behandelaar de melding namens hem aanmaakte)
            'from_caller' => $a->type === 'request' || ((bool) $a->author_person_id && ! $a->author_id),
            'author' => $a->type === 'request' ? ($ticket->caller?->display_name ?? $ticket->callerDisplayName() ?? __('Requester'))
                : ($a->author_person_id && ! $a->author_id ? ($a->authorPerson?->display_name ?? __('Requester')) : $operatorName($a->author?->name)),
        ]);
        // Bijlagen die niet al in een bericht staan (foto in de tekst) als eigen bericht in het gesprek
        $files = $ticket->attachments()->where('visible_to_caller', true)->whereNull('url')->with('uploader')->oldest('id')->get()
            ->reject(fn (Attachment $a) => preg_match('#/bijlagen/'.$a->id.'(\D|$)#', $bodies))
            ->map(fn (Attachment $a) => [
                'kind' => 'file', 'id' => 'f'.$a->id, 'name' => $a->name, 'size' => $a->size, 'url' => "/portaal/bijlagen/{$a->id}",
                'image' => str_starts_with((string) $a->mime, 'image/'), 'at' => $a->created_at->format('d-m-Y H:i'), 'ts' => $a->created_at->getTimestamp(),
                'from_caller' => ! $a->uploaded_by, 'author' => $a->uploaded_by ? $operatorName($a->uploader?->name) : ($ticket->caller?->display_name ?? __('Requester')),
            ]);

        return Inertia::render('portaal/melding', $this->shared($request) + [
            'ticket' => $this->ticketRow($ticket) + [
                'operator' => $s['show_operator'] ? ($ticket->operator?->name) : null,
                'mine' => $mine,
                'can_reply' => ! $ticket->closed_at,
                // Gereedgemeld: alleen heropenen (of laten staan, dan meldt het systeem hem na de ingestelde termijn af)
                'can_close' => $mine && ! $ticket->closed_at && ! $ticket->completed_at && ($s['allow_close'] ?? true),
                'can_reopen' => $mine && $ticket->completed_at && ! $ticket->closed_at && ($s['allow_reopen'] ?? true),
                // Gegevens volgens Instellingen → Selfserviceportal → "Gegevens op de melding"
                'type' => in_array('type', $detail, true) ? $ticket->ticketType?->name : null,
                'category' => in_array('category', $detail, true) ? (trim(($ticket->category?->name ?? '').($ticket->subcategory ? ' - '.$ticket->subcategory->name : '')) ?: null) : null,
                'extra' => array_values(array_filter([
                    in_array('object', $detail, true) && $ticket->asset ? [__('Object'), trim($ticket->asset->number.' '.($ticket->asset->summary ? '· '.$ticket->asset->summary : ''))] : null,
                    in_array('priority', $detail, true) && $ticket->priority ? [__('Priority'), $ticket->priority->name] : null,
                    in_array('deadline', $detail, true) && $ticket->deadline_at && ! $ticket->completed_at ? [__('Target date'), $ticket->deadline_at->format('d-m-Y H:i')] : null,
                ])),
                'created_at' => ($ticket->reported_at ?? $ticket->created_at)->format('d-m-Y H:i'),
                'approval' => $this->approvalInfo($ticket),
                'timeline' => $items->concat($files)->sortBy([['ts', 'asc'], ['kind', 'desc']])->values(),
            ],
            'created' => (bool) session('created'),
            'attachments' => (bool) $s['allow_attachments'],
        ]);
    }

    /** Links naar bijlagen in berichten: behandelaarsadres → portaaladres (en terug bij opslaan). */
    public static function portalHtml(string $html): string
    {
        // Bijlagen via het portaal; @-vermeldingen als gewone tekst met alleen de voornaam
        return Html::plainMentions(preg_replace('#(href|src)="/bijlagen/(\d+)#', '$1="/portaal/bijlagen/$2', $html) ?? $html);
    }

    public static function operatorHtml(string $html): string
    {
        return preg_replace('#(href|src)="/portaal/bijlagen/(\d+)#', '$1="/bijlagen/$2', $html);
    }

    /** Bestanden uploaden vanuit het portaal (paperclip of geplakte foto in de editor). */
    public function upload(Request $request, Ticket $ticket): JsonResponse
    {
        $this->authorizeTicket($request, $ticket);
        abort_unless(self::settings()['allow_attachments'] && ! $ticket->closed_at, 403);
        $request->validate(['files' => ['required', 'array', 'max:10'], 'files.*' => ['file', 'max:25600']], ['files.*.max' => __('A file may be at most 25 MB.')]);
        $created = $this->storeFiles($ticket, $request->file('files') ?? []);

        return response()->json(collect($created)->map(fn (Attachment $a) => ['id' => $a->id, 'name' => $a->name, 'url' => "/portaal/bijlagen/{$a->id}"])->all());
    }

    protected function approvalInfo(Ticket|Change $card): ?array
    {
        $a = PortalApproval::query()->where('status', '!=', 'cancelled')->where(fn ($q) => $q->where(fn ($w) => $w->where('subject_type', $card::class)->where('subject_id', $card->id))
            ->when($card instanceof Change, fn ($x) => $x->orWhere(fn ($w) => $w->where('subject_type', ChangeActivity::class)
                ->whereIn('subject_id', $card->activities()->select('id')))))->with('approver')->latest('id')->first();

        return $a ? ['status' => $a->status, 'approver' => $a->approver?->display_name, 'note' => $a->note, 'at' => $a->decided_at?->format('d-m-Y H:i')] : null;
    }

    /** Aanmelder sluit zijn eigen melding (knop "Sluiten"). */
    public function close(Request $request, Ticket $ticket, TicketService $tickets): RedirectResponse
    {
        $this->authorizeTicket($request, $ticket);
        $p = $this->me($request);
        abort_unless((int) $ticket->caller_id === $p->id && (self::settings()['allow_close'] ?? true), 403);
        abort_if($ticket->completed_at && ! $ticket->closed_at, 422, __('This ticket has been resolved; you can only reopen it.'));
        if (! $ticket->closed_at) {
            $status = (int) (self::settings()['close_status_id'] ?? 0);
            $tickets->save($ticket, ['closed' => true, 'completed' => true] + ($status ? ['status_id' => $status] : []), null);
            $ticket->actions()->create(['type' => 'action', 'visible_to_caller' => true, 'author_person_id' => $p->id, 'body' => '<p>'.e(__('Closed by the requester via the self-service portal.')).'</p>']);
        }

        return back();
    }

    public function showChange(Request $request, Change $change): Response
    {
        abort_unless($this->changesQuery($this->me($request))->whereKey($change->id)->exists(), 404);
        $change->load(['status', 'caller', 'changeType']);

        return Inertia::render('portaal/wijziging', $this->shared($request) + [
            'change' => $this->changeRow($change) + [
                'request' => $change->request, 'type' => $change->changeType?->name, 'phase' => isset(Change::PHASES[$change->phase]) ? __(Change::PHASES[$change->phase]) : $change->phase,
                'created_at' => ($change->requested_at ?? $change->created_at)->format('d-m-Y H:i'),
                'planned' => $change->planned_implementation_at?->format('d-m-Y'),
                'approval' => $this->approvalInfo($change),
            ],
            'created' => (bool) session('created'),
        ]);
    }

    /** "Toch niet opgelost": gereedgemelde melding heropenen met een reden (Instellingen → Selfserviceportal). */
    public function reopen(Request $request, Ticket $ticket, TicketService $tickets): RedirectResponse
    {
        $this->authorizeTicket($request, $ticket);
        $p = $this->me($request);
        $s = self::settings();
        abort_unless((int) $ticket->caller_id === $p->id && ($s['allow_reopen'] ?? true) && $ticket->completed_at && ! $ticket->closed_at, 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:5000']], ['reason.required' => __('Let us know what is still not right.')]);
        $ticket->actions()->create(['type' => 'action', 'visible_to_caller' => true, 'author_person_id' => $p->id,
            'body' => '<p><strong>'.e(__('Reopened: not solved after all.')).'</strong></p><p>'.nl2br(e($data['reason'])).'</p>']);
        $status = (int) ($s['reopen_status_id'] ?? 0);
        $tickets->save($ticket, ['completed' => false] + ($status ? ['status_id' => $status] : []), null);
        app(NotificationService::class)->ticketSaved($ticket->fresh(), ['operator_id' => $ticket->operator_id], null, [], fn () => __('Reopened by :name (self-service portal)', ['name' => $p->display_name]), false);

        return back();
    }

    public function reply(Request $request, Ticket $ticket, TicketService $tickets): RedirectResponse
    {
        $this->authorizeTicket($request, $ticket);
        abort_if((bool) $ticket->closed_at, 422, __('This ticket has been closed. Create a new ticket.'));
        $p = $this->me($request);
        $data = $request->validate(['message' => ['nullable', 'string', 'max:200000'], 'files' => ['nullable', 'array', 'max:10'], 'files.*' => ['file', 'max:25600']]);
        $body = Html::clean(self::operatorHtml((string) ($data['message'] ?? '')));
        $hasFiles = self::settings()['allow_attachments'] && $request->hasFile('files');
        if (Html::isEmpty($body) && ! str_contains($body, '<img') && ! $hasFiles) {
            return back()->withErrors(['message' => __('Type your reply first.')]);
        }

        $before = ['operator_id' => $ticket->operator_id];
        if (! Html::isEmpty($body) || str_contains($body, '<img')) {
            $ticket->actions()->create(['type' => 'action', 'visible_to_caller' => true, 'author_person_id' => $p->id, 'body' => $body]);
        }
        if ($hasFiles) {
            $this->storeFiles($ticket, $request->file('files') ?? []);
        }
        $s = self::settings();
        if ($ticket->completed_at) {
            $status = (int) ($s['reopen_status_id'] ?? 0);
            $tickets->save($ticket, ['completed' => false] + ($status ? ['status_id' => $status] : []), null);
            $ticket->actions()->create(['type' => 'system', 'body' => __('Reopened by a reply from the requester (self-service portal)', [], Locales::default()), 'visible_to_caller' => false]);
        } elseif ($status = (int) ($s['reply_status_id'] ?? 0)) {
            // Instellingen → Selfserviceportal: status bij reactie (bv. "Wacht op behandeling", heft on hold op)
            $tickets->save($ticket, ['status_id' => $status], null);
        } else {
            $ticket->forceFill(['updated_by' => null])->touch();
            app(ActionService::class)->callerReacted($ticket->fresh());
        }
        app(NotificationService::class)->ticketSaved($ticket->fresh(), $before, null, [], fn () => __('Reply from :name (self-service portal)', ['name' => $p->display_name]), false);

        return back();
    }

    /** @param  list<UploadedFile>  $files  @return list<Attachment> */
    protected function storeFiles(Ticket $ticket, array $files): array
    {
        $created = [];
        foreach ($files as $file) {
            $ext = mb_strtolower($file->getClientOriginalExtension());
            if (in_array($ext, AttachmentController::BLOCKED, true)) {
                continue;
            }
            $path = $file->storeAs("attachments/tickets/{$ticket->id}", Str::uuid().($ext ? ".{$ext}" : ''), 'local');
            $name = Str::limit(trim(preg_replace('/[\x00-\x1F\/\\\\]/', '', $file->getClientOriginalName())) ?: __('attachment'), 200, '');
            $created[] = $ticket->attachments()->create(['name' => $name, 'path' => $path, 'mime' => $file->getMimeType(),
                'size' => $file->getSize(), 'description' => __('Via the self-service portal', [], Locales::default()), 'visible_to_caller' => true, 'uploaded_by' => null]);
        }

        return $created;
    }

    public function attachment(Request $request, Attachment $attachment): StreamedResponse
    {
        abort_unless($attachment->visible_to_caller && $attachment->attachable_type === Ticket::class && $attachment->path, 404);
        $this->authorizeTicket($request, Ticket::findOrFail($attachment->attachable_id));
        $headers = ['X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "sandbox; default-src 'none'; img-src 'self'; style-src 'unsafe-inline'"];
        // Foto's en pdf's in de browser tonen (voorbeeld in het gesprek), de rest downloaden
        if ($request->boolean('bekijken') && preg_match('#^(image/(png|jpe?g|gif|webp)|application/pdf)$#', (string) $attachment->mime)) {
            return Storage::disk('local')->response($attachment->path, $attachment->name, ['Content-Type' => $attachment->mime] + $headers);
        }

        return Storage::disk('local')->download($attachment->path, $attachment->name, $headers);
    }

    /** Mijn objecten: aan mij of aan mijn vestiging toegewezen. */
    /** Objecten die de aanmelder mag zien/kiezen (eigen + vestiging), beperkt tot de ingestelde soorten. */
    protected function portalAssets(Person $p)
    {
        $types = array_filter(array_map('intval', (array) (self::settings()['asset_types'] ?? [])));

        return $this->svc()->assetsQuery($p)->with(['type', 'assignments'])->when($types, fn ($q) => $q->whereIn('asset_type_id', $types))
            // Sjabloon "niet weergeven in de selfserviceportal"
            ->whereDoesntHave('type', fn ($t) => $t->where('portal_hidden', true))->orderBy('number');
    }

    public function assets(Request $request): Response
    {
        abort_unless(self::settings()['show_assets'] ?? true, 404);
        $p = $this->me($request);

        return Inertia::render('portaal/objecten', $this->shared($request) + [
            'rows' => $this->portalAssets($p)->limit(500)->get()->map(fn ($a) => [
                // Titel = asset-ID; daaronder de omschrijving voor de SSP (per sjabloon in te stellen)
                'id' => $a->id, 'number' => $a->number, 'summary' => $a->portalDescription(), 'type' => $a->type?->name, 'icon' => $a->type?->icon,
                'personal' => $a->assignments->contains(fn ($x) => $x->assignable_type === Person::class && (int) $x->assignable_id === $p->id),
            ]),
            'location' => $p->location?->name,
        ]);
    }

    /**
     * "Ik heb hier last van": in één klik een melding die gekoppeld is aan de storing (velden van de major), zodat de
     * servicedesk ziet hoeveel mensen last hebben en de aanmelder de gereedmelding krijgt als de storing is opgelost.
     */
    public function affected(Request $request, Ticket $ticket, TicketService $tickets): RedirectResponse
    {
        $p = $this->me($request);
        abort_unless(self::settings()['show_major'] && $this->majors($p)->whereKey($ticket->id)->exists(), 404);
        $existing = Ticket::query()->where('caller_id', $p->id)->where('major_ticket_id', $ticket->id)->whereNull('archived_at')->first();
        if ($existing) {
            return back()->with('success', __('You already reported this under ticket number :number.', ['number' => $existing->number]));
        }
        $t = $tickets->save(new Ticket, array_filter([
            'line' => $ticket->line, 'caller_id' => $p->id, 'subject' => $ticket->subject, 'major_ticket_id' => $ticket->id,
            'request' => '<p>'.e(__('I am affected by this outage (:number).', ['number' => $ticket->number])).'</p>',
            'ticket_type_id' => $ticket->ticket_type_id, 'category_id' => $ticket->category_id, 'subcategory_id' => $ticket->subcategory_id,
            'impact_id' => $ticket->impact_id, 'urgency_id' => $ticket->urgency_id, 'priority_id' => $ticket->priority_id,
            'operator_group_id' => $ticket->operator_group_id, 'operator_id' => $ticket->operator_id, 'asset_id' => $ticket->asset_id,
            'entry_type_id' => LookupValue::query()->list('entry_types')->whereRaw('lower(name) = ?', ['selfserviceportal'])->value('id'),
        ], fn ($v) => $v !== null), null);

        return back()->with('success', __('Thank you! We have noted that you are affected (ticket number :number). You will be notified when it is solved.', ['number' => $t->number]));
    }

    public function disruptions(Request $request): Response
    {
        abort_unless(self::settings()['show_major'], 404);

        return Inertia::render('portaal/verstoringen', $this->shared($request) + ['rows' => $this->majorRows($this->me($request))]);
    }

    public function news(Request $request): Response
    {
        abort_unless(self::settings()['show_knowledge'], 404);

        return Inertia::render('portaal/nieuws', $this->shared($request) + [
            'rows' => KnowledgeItem::query()->currentNews()->forPortal(Auth::guard('portal')->user())->latest('updated_at')->limit(30)->get()
                ->map(fn ($k) => ['id' => $k->id, 'title' => $k->title, 'date' => ($k->news_from ?? $k->created_at)->format('d-m-Y'),
                    'snippet' => Str::limit(trim(html_entity_decode(strip_tags((string) ($k->description ?: $k->content)))), 260)]),
        ]);
    }

    /** Goedkeuringen: akkoordverzoeken van mijn mensen. */
    public function approvals(Request $request): Response
    {
        $p = $this->me($request);
        $map = function (PortalApproval $a) {
            $s = $a->subject;
            if ($s instanceof ChangeActivity) {
                // Autorisatie-activiteit: de activiteit zelf beoordelen, met de wijziging als achtergrond
                $c = $s->change;

                return [
                    'id' => $a->id, 'status' => $a->status, 'note' => $a->note,
                    'requester' => $c?->caller?->display_name ?? $a->requester?->display_name,
                    'form' => __('Authorisation'), 'number' => $s->number, 'subject' => $s->subject,
                    'request' => $s->description,
                    'context' => $c ? ['number' => $c->number, 'subject' => $c->subject, 'request' => $c->request] : null,
                    'at' => $a->created_at->format('d-m-Y H:i'), 'decided' => $a->decided_at?->format('d-m-Y H:i'),
                ];
            }

            return [
                'id' => $a->id, 'status' => $a->status, 'note' => $a->note, 'requester' => $a->requester?->display_name,
                'form' => $a->form?->name, 'number' => $s?->number, 'subject' => $s?->subject,
                'request' => $s?->request ?? ($s instanceof Ticket ? $s->actions()->where('type', 'request')->value('body') : null),
                'context' => null,
                'at' => $a->created_at->format('d-m-Y H:i'), 'decided' => $a->decided_at?->format('d-m-Y H:i'),
            ];
        };

        return Inertia::render('portaal/goedkeuringen', $this->shared($request) + [
            'pending' => $this->svc()->pendingFor($p)->with(['requester', 'form', 'subject'])->oldest('id')->get()->map($map),
            'done' => PortalApproval::query()->where('approver_id', $p->id)->whereIn('status', ['approved', 'rejected'])->with(['requester', 'form', 'subject'])
                ->latest('decided_at')->limit(30)->get()->map($map),
        ]);
    }

    public function decide(Request $request, PortalApproval $approval): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'note' => ['nullable', 'string', 'max:2000', 'required_if:decision,reject']],
            ['note.required_if' => __('Indicate why you are rejecting the request.')]);
        $this->svc()->decide($approval, $this->me($request), $data['decision'] === 'approve', $data['note'] ?? null);

        return back()->with('success', $data['decision'] === 'approve' ? __('Approval given.') : __('Request rejected.'));
    }

    public function knowledge(Request $request): Response
    {
        abort_unless(self::settings()['show_knowledge'], 404);
        $term = trim((string) $request->query('q', ''));
        $snip = fn ($k) => Str::limit(trim(html_entity_decode(strip_tags((string) ($k->description ?: $k->content)))), 200);
        $tree = $this->portalFolderTree();
        if ($term !== '') {
            return Inertia::render('portaal/kennis', $this->shared($request) + [
                'q' => $term, 'folder' => null, 'path' => [], 'folders' => [], 'items' => [],
                'rows' => KnowledgeItem::query()->forPortal(Auth::guard('portal')->user())->search($term)->limit(50)->get()->map(fn ($k) => ['id' => $k->id, 'number' => $k->number,
                    'title' => $k->title, 'snippet' => $snip($k), 'path' => collect($tree['path']($k->folder_id))->pluck('name')->implode(' › ')]),
            ]);
        }
        // Zonder zoekterm: door de mappen bladeren. Mappen zonder openbare kennisitems (ook niet eronder) vallen weg.
        $folderId = $request->integer('map') ?: null;
        abort_if($folderId && ! isset($tree['counts'][$folderId]), 404);
        $items = $folderId ? KnowledgeItem::query()->forPortal(Auth::guard('portal')->user())->where('is_news', false)->where('folder_id', $folderId)->orderBy('number')->get(['id', 'number', 'title']) : collect();

        return Inertia::render('portaal/kennis', $this->shared($request) + [
            'q' => '', 'rows' => [],
            'folder' => $folderId ? ['id' => $folderId, 'name' => $tree['folders'][$folderId]->name] : null,
            'path' => $folderId ? $tree['path']($folderId) : [],
            'folders' => $tree['children']($folderId),
            'items' => $items->map(fn ($k) => ['id' => $k->id, 'number' => $k->number, 'title' => $k->title])->values(),
        ]);
    }

    /**
     * Mappen van de kennisbank voor het portaal: aantal openbare kennisitems per map (inclusief submappen),
     * de submappen van een map (alleen met items) en het pad van hoofdmap tot een map.
     *
     * @return array{folders: Collection, counts: array<int, int>, children: \Closure, path: \Closure}
     */
    protected function portalFolderTree(): array
    {
        $folders = KnowledgeFolder::query()->whereNull('archived_at')->orderBy('position')->orderBy('name')->get(['id', 'name', 'parent_id'])->keyBy('id');
        $direct = KnowledgeItem::query()->forPortal(Auth::guard('portal')->user())->where('is_news', false)->selectRaw('folder_id, count(*) as n')->groupBy('folder_id')->pluck('n', 'folder_id');
        $counts = [];
        foreach ($direct as $id => $n) {
            // Optellen bij de map en al zijn bovenliggende mappen (max. 3 lagen, maar veilig tegen lussen)
            for ($f = $folders[$id] ?? null, $i = 0; $f && $i < 10; $f = $folders[$f->parent_id] ?? null, $i++) {
                $counts[$f->id] = ($counts[$f->id] ?? 0) + (int) $n;
            }
        }
        $path = function (?int $id) use ($folders): array {
            $out = [];
            for ($f = $folders[$id] ?? null, $i = 0; $f && $i < 10; $f = $folders[$f->parent_id] ?? null, $i++) {
                array_unshift($out, ['id' => $f->id, 'name' => $f->name]);
            }

            return $out;
        };
        $children = fn (?int $parent) => $folders->filter(fn ($f) => $f->parent_id === $parent && ($counts[$f->id] ?? 0) > 0)
            ->map(fn ($f) => ['id' => $f->id, 'name' => $f->name, 'count' => $counts[$f->id],
                'subfolders' => $folders->filter(fn ($c) => $c->parent_id === $f->id && ($counts[$c->id] ?? 0) > 0)->count()])->values();

        return ['folders' => $folders, 'counts' => $counts, 'children' => $children, 'path' => $path];
    }

    public function knowledgeItem(Request $request, KnowledgeItem $item): Response
    {
        abort_unless(self::settings()['show_knowledge'] && KnowledgeItem::query()->forPortal(Auth::guard('portal')->user())->whereKey($item->id)->exists(), 404);
        // Weergave tellen (zonder behandelaar): voor de widget Populaire kennisitems en de rapportages
        $item->views()->create(['user_id' => null]);

        return Inertia::render('portaal/kennisitem', $this->shared($request) + [
            'item' => ['id' => $item->id, 'number' => $item->number, 'title' => $item->title, 'description' => $item->description, 'content' => $item->content,
                'updated' => $item->updated_at->format('d-m-Y'), 'folder' => $item->folder?->name],
            'path' => $this->portalFolderTree()['path']($item->folder_id),
            'attachments' => $item->attachments()->get()->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'size' => $a->size,
                'url' => "/portaal/kennis/{$item->id}/bijlagen/{$a->id}", 'viewable' => (bool) preg_match('#^(image/|application/pdf)#', (string) $a->mime)]),
        ]);
    }

    /** Bijlage van een openbaar kennisitem downloaden (alleen als het kennisitem in het portaal staat). */
    public function knowledgeAttachment(Request $request, KnowledgeItem $item, Attachment $attachment): \Symfony\Component\HttpFoundation\Response
    {
        abort_unless(self::settings()['show_knowledge'] && KnowledgeItem::query()->forPortal(Auth::guard('portal')->user())->whereKey($item->id)->exists(), 404);
        abort_unless($attachment->attachable_type === KnowledgeItem::class && (int) $attachment->attachable_id === $item->id, 404);

        return KnowledgeAttachmentController::send($request, $attachment);
    }
}
