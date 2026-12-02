<?php

declare(strict_types=1);

use App\Http\Controllers\ActionManagementController;
use App\Http\Controllers\ActivityLinkController;
use App\Http\Controllers\AgreementController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetLinkController;
use App\Http\Controllers\AssetTemplateController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\SsoController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\BrandingController;
use App\Http\Controllers\CardActionController;
use App\Http\Controllers\CardMailController;
use App\Http\Controllers\ChangeCalendarController;
use App\Http\Controllers\ChangeController;
use App\Http\Controllers\ChangeTemplateController;
use App\Http\Controllers\ChoosePasswordController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\ContractLinkController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnvironmentExportController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\HovercardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\KnowledgeAttachmentController;
use App\Http\Controllers\KnowledgeController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LinkMailController;
use App\Http\Controllers\MailAccountController;
use App\Http\Controllers\MobileController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OperatorPasswordController;
use App\Http\Controllers\PersonPortalPasswordController;
use App\Http\Controllers\PlanningController;
use App\Http\Controllers\PortalAgreementController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PortalDesignerController;
use App\Http\Controllers\PortalServiceController;
use App\Http\Controllers\ProblemController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\Settings\PreferencesController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StandardSolutionController;
use App\Http\Controllers\TaskboardController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TicketBulkController;
use App\Http\Controllers\TicketController;
use App\Http\Middleware\ApplyLocale;
use App\Http\Middleware\ApplyTenantSettings;
use App\Http\Middleware\DetectEditConflict;
use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsureTenantIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\InitializeTenancy;
use App\Http\Middleware\LogoutDisabledOperator;
use App\Http\Middleware\MobileDeviceLock;
use App\Http\Middleware\PortalAuthenticate;
use App\Http\Middleware\RedirectPhonesToMobile;
use App\Http\Middleware\RequirePasswordChange;
use App\Resources\Registry;
use App\Support\LoginBranding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
| Tenant-routes: <tenant>.<domein>. Draaien met de database van de betreffende tenant.
| Login/2FA/wachtwoord-routes komen van Fortify (zie config/fortify.php 'middleware').
*/

Route::middleware([
    'web',
    InitializeTenancy::class,
    PreventAccessFromCentralDomains::class,
    EnsureTenantIsActive::class,
    LogoutDisabledOperator::class,
    ApplyLocale::class,
    ApplyTenantSettings::class,
    EnsureModuleEnabled::class,
    DetectEditConflict::class,
])->group(function () {
    Route::redirect('/', '/dashboard');

    // Taal kiezen (behandelaar, persoon in het portaal of niet ingelogd)
    Route::post('taal', [LanguageController::class, 'update'])->middleware('throttle:30,1')->name('language.update');

    // Live updates: kanaalautorisatie binnen de tenant (zie routes/channels.php)
    Broadcast::routes(['middleware' => ['auth']]);
    require __DIR__.'/channels.php';

    // TicketFox Mobiel als app: manifest en service worker zonder inloggen (de browser haalt ze zonder cookies op)
    Route::get('m/manifest.webmanifest', [MobileController::class, 'manifest'])->name('mobile.manifest');
    Route::get('m/sw.js', [MobileController::class, 'serviceWorker'])->name('mobile.sw');
    Route::get('m/icoon-{size}.png', [MobileController::class, 'icon'])->whereIn('size', ['180', '192', '512', 'maskable'])->name('mobile.icon');

    // Feedback (klanttevredenheid): openbare link uit de feedbackmail, zonder inloggen
    Route::get('feedback/{token}', [FeedbackController::class, 'show'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:30,1')->name('feedback.show');
    Route::post('feedback/{token}', [FeedbackController::class, 'store'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,1')->name('feedback.store');

    // Inlogscherm: eigen logo/foto (openbaar) en single sign-on
    // Afbeeldingen uit de SSP-designer (tekst-tegels): openbaar zoals het logo, onraadbare naam
    Route::get('ssp-afbeelding/{name}', [PortalDesignerController::class, 'image'])->where('name', '[A-Za-z0-9]{24}\\.(png|jpe?g|webp|gif)')->name('portal-designer.image');
    Route::get('huisstijl/{kind}', [BrandingController::class, 'show'])->whereIn('kind', array_keys(LoginBranding::FILES))->name('branding.show');
    Route::get('sso/{audience}/start', [SsoController::class, 'start'])->whereIn('audience', ['behandelaar', 'portaal'])->middleware('throttle:30,1')->name('sso.start');
    Route::get('sso/callback', [SsoController::class, 'callback'])->middleware('throttle:30,1')->name('sso.callback');

    // ---------------- Selfserviceportal (aanmelders, eigen inlog) ----------------
    Route::prefix('portaal')->group(function () {
        Route::get('inloggen', [PortalController::class, 'loginForm'])->name('portal.login');
        Route::post('inloggen', [PortalController::class, 'sendLink'])->name('portal.login.send');
        Route::post('inloggen/wachtwoord', [PortalController::class, 'passwordLogin'])->middleware('throttle:20,1')->name('portal.login.password');
        Route::get('inloggen/{token}', [PortalController::class, 'loginWithToken'])->where('token', '[A-Za-z0-9]{48}')->name('portal.login.token');
        Route::post('uitloggen', [PortalController::class, 'logout'])->name('portal.logout');
        Route::middleware([PortalAuthenticate::class])->group(function () {
            require __DIR__.'/portal-pages.php';
            Route::get('/', [PortalController::class, 'home'])->name('portal.home');
            Route::get('meldingen', [PortalController::class, 'tickets'])->name('portal.tickets');
            Route::get('meldingen/nieuw', [PortalController::class, 'create'])->name('portal.tickets.create');
            Route::get('meldingen/{ticket}', [PortalController::class, 'show'])->whereNumber('ticket')->name('portal.tickets.show');
            Route::post('meldingen/{ticket}/reactie', [PortalController::class, 'reply'])->whereNumber('ticket')->name('portal.tickets.reply');
            Route::get('bijlagen/{attachment}', [PortalController::class, 'attachment'])->whereNumber('attachment')->name('portal.attachment');
            Route::get('kennis', [PortalController::class, 'knowledge'])->name('portal.knowledge');
            Route::get('kennis/{item}', [PortalController::class, 'knowledgeItem'])->whereNumber('item')->name('portal.knowledge.show');
            Route::get('kennis/{item}/bijlagen/{attachment}', [PortalController::class, 'knowledgeAttachment'])->whereNumber(['item', 'attachment'])->name('portal.knowledge.attachment');
            Route::get('zoeken', [PortalController::class, 'search'])->name('portal.search');
            Route::get('profiel', [PortalController::class, 'profile'])->name('portal.profile');
            Route::put('profiel/contact', [PortalController::class, 'updateContact'])->middleware('throttle:20,1')->name('portal.profile.contact');
            Route::put('profiel/wachtwoord', [PortalController::class, 'updatePassword'])->middleware('throttle:10,1')->name('portal.profile.password');
            Route::get('wachtwoord-kiezen', [PortalController::class, 'choosePassword'])->name('portal.password.choose');
            Route::put('wachtwoord-kiezen', [PortalController::class, 'storeChosenPassword'])->middleware('throttle:10,1')->name('portal.password.choose.update');
            Route::get('diensten', [PortalController::class, 'services'])->name('portal.services');
            Route::get('diensten/{service}', [PortalController::class, 'service'])->whereNumber('service')->name('portal.service');
            Route::get('formulieren/{form}', [PortalController::class, 'form'])->whereNumber('form')->name('portal.form');
            Route::get('formulieren/{form}/personen', [PortalController::class, 'searchPeople'])->whereNumber('form')->middleware('throttle:120,1')->name('portal.form.people');
            Route::post('formulieren/{form}', [PortalController::class, 'submitForm'])->whereNumber('form')->middleware('throttle:30,1')->name('portal.form.submit');
            Route::post('meldingen/{ticket}/bijlagen', [PortalController::class, 'upload'])->whereNumber('ticket')->middleware('throttle:30,1')->name('portal.tickets.upload');
            Route::post('meldingen/{ticket}/sluiten', [PortalController::class, 'close'])->whereNumber('ticket')->name('portal.tickets.close');
            Route::post('meldingen/{ticket}/heropenen', [PortalController::class, 'reopen'])->whereNumber('ticket')->middleware('throttle:10,1')->name('portal.tickets.reopen');
            Route::get('wijzigingen/{change}', [PortalController::class, 'showChange'])->whereNumber('change')->name('portal.changes.show');
            Route::get('objecten', [PortalController::class, 'assets'])->name('portal.assets');
            Route::get('verstoringen', [PortalController::class, 'disruptions'])->name('portal.disruptions');
            Route::post('verstoringen/{ticket}/last', [PortalController::class, 'affected'])->whereNumber('ticket')->middleware('throttle:20,1')->name('portal.disruptions.affected');
            Route::get('nieuws', [PortalController::class, 'news'])->name('portal.news');
            Route::get('goedkeuringen', [PortalController::class, 'approvals'])->name('portal.approvals');
            // Overeenkomsten (Contractbeheer): lezen en ondertekenen
            Route::get('overeenkomsten', [PortalAgreementController::class, 'agreementList'])->name('portal.agreements');
            Route::get('overeenkomsten/{agreement}', [PortalAgreementController::class, 'agreementShow'])->whereNumber('agreement')->name('portal.agreements.show');
            Route::post('overeenkomsten/{agreement}', [PortalAgreementController::class, 'agreementSign'])->whereNumber('agreement')->middleware('throttle:20,1')->name('portal.agreements.sign');
            Route::get('overeenkomsten/{agreement}/document', [PortalAgreementController::class, 'agreementDocument'])->whereNumber('agreement')->name('portal.agreements.document');
            Route::get('overeenkomsten/{agreement}/pdf/{attachment}', [PortalAgreementController::class, 'agreementPdf'])->whereNumber(['agreement', 'attachment'])->name('portal.agreements.pdf');
            Route::post('goedkeuringen/{approval}', [PortalController::class, 'decide'])->whereNumber('approval')->name('portal.approvals.decide');
        });
    });

    // Eenmalig wachtwoord: eerst een eigen wachtwoord kiezen (RequirePasswordChange stuurt hierheen)
    Route::middleware('auth')->group(function () {
        Route::get('wachtwoord-kiezen', [ChoosePasswordController::class, 'show'])->name('password.choose');
        Route::put('wachtwoord-kiezen', [ChoosePasswordController::class, 'update'])->middleware('throttle:10,1')->name('password.choose.update');
    });

    // MobileDeviceLock: eigen apparaat met pincode vergrendelt (ook de werkplek), gedeeld apparaat logt uit bij niet gebruiken
    Route::middleware(['auth', MobileDeviceLock::class, RequirePasswordChange::class])->group(function () {
        Route::get('dashboard', DashboardController::class)->middleware(RedirectPhonesToMobile::class)->name('dashboard');
        require __DIR__.'/mobile.php';
        Route::get('bladwijzers', BookmarkController::class)->name('bookmarks');
        require __DIR__.'/reports.php';
        require __DIR__.'/accounts.php';
        require __DIR__.'/portal-services.php';
        require __DIR__.'/search.php';
        require __DIR__.'/archive.php';

        // Auditlog (hoofdmenu, recht Beheer → Auditlog inzien)
        Route::get('auditlog', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('auditlog/exporteren', [AuditLogController::class, 'export'])->name('audit.export');

        // Actiebeheer
        Route::get('actiebeheer', [ActionManagementController::class, 'index'])->name('actions.index');
        Route::post('actiebeheer/voorbeeld', [ActionManagementController::class, 'preview'])->name('actions.preview');
        Route::put('actiebeheer/opmaak', [ActionManagementController::class, 'saveLayout'])->name('actions.layout');
        Route::get('actiebeheer/acties/nieuw', [ActionManagementController::class, 'createAction'])->name('actions.mail.create');
        Route::post('actiebeheer/acties', [ActionManagementController::class, 'storeAction'])->name('actions.mail.store');
        Route::get('actiebeheer/acties/{action}', [ActionManagementController::class, 'showAction'])->whereNumber('action')->name('actions.mail.show');
        Route::put('actiebeheer/acties/{action}', [ActionManagementController::class, 'updateAction'])->whereNumber('action')->name('actions.mail.update');
        Route::post('actiebeheer/acties/{action}/archiveren', [ActionManagementController::class, 'archiveAction'])->whereNumber('action')->name('actions.mail.archive');
        Route::get('actiebeheer/gebeurtenissen/nieuw', [ActionManagementController::class, 'createEvent'])->name('actions.events.create');
        Route::post('actiebeheer/gebeurtenissen', [ActionManagementController::class, 'storeEvent'])->name('actions.events.store');
        Route::get('actiebeheer/gebeurtenissen/{event}', [ActionManagementController::class, 'showEvent'])->whereNumber('event')->name('actions.events.show');
        Route::put('actiebeheer/gebeurtenissen/{event}', [ActionManagementController::class, 'updateEvent'])->whereNumber('event')->name('actions.events.update');
        Route::post('actiebeheer/gebeurtenissen/{event}/archiveren', [ActionManagementController::class, 'archiveEvent'])->whereNumber('event')->name('actions.events.archive');
        // Koppelingen gebeurtenis ↔ mailactie (tabbladen op beide kaarten), met een ALS-voorwaarde per koppeling
        Route::get('actiebeheer/zoek/{kind}', [ActionManagementController::class, 'search'])->whereIn('kind', ['acties', 'gebeurtenissen'])->name('actions.search');
        Route::post('actiebeheer/gebeurtenissen/{event}/mailacties', [ActionManagementController::class, 'linkActions'])->whereNumber('event')->name('actions.links.actions');
        Route::post('actiebeheer/gebeurtenissen/{event}/mailacties/volgorde', [ActionManagementController::class, 'orderLinks'])->whereNumber('event')->name('actions.links.order');
        Route::put('actiebeheer/gebeurtenissen/{event}/mailacties/{action}', [ActionManagementController::class, 'updateLink'])->whereNumber(['event', 'action'])->name('actions.links.update');
        Route::delete('actiebeheer/gebeurtenissen/{event}/mailacties/{action}', [ActionManagementController::class, 'unlink'])->whereNumber(['event', 'action'])->name('actions.links.unlink');
        Route::post('actiebeheer/acties/{action}/gebeurtenissen', [ActionManagementController::class, 'linkEvents'])->whereNumber('action')->name('actions.links.events');

        // Standaardoplossingen
        Route::get('standaardoplossingen', [StandardSolutionController::class, 'index'])->name('solutions.index');
        Route::get('standaardoplossingen/nieuw', [StandardSolutionController::class, 'create'])->name('solutions.create');
        Route::post('standaardoplossingen', [StandardSolutionController::class, 'store'])->name('solutions.store');
        Route::get('standaardoplossingen/voor-melding', [StandardSolutionController::class, 'forTicket'])->name('solutions.for-ticket');
        Route::get('standaardoplossingen/{solution}', [StandardSolutionController::class, 'show'])->whereNumber('solution')->name('solutions.show');
        Route::put('standaardoplossingen/{solution}', [StandardSolutionController::class, 'update'])->whereNumber('solution')->name('solutions.update');
        Route::post('standaardoplossingen/{solution}/archiveren', [StandardSolutionController::class, 'archive'])->whereNumber('solution')->name('solutions.archive');
        Route::post('standaardoplossingen/{solution}/gebruikt', [StandardSolutionController::class, 'used'])->whereNumber('solution')->name('solutions.used');

        // Kennissysteem
        Route::get('kennis', [KnowledgeController::class, 'index'])->name('knowledge.index');
        Route::get('kennis/nieuw', [KnowledgeController::class, 'create'])->name('knowledge.create');
        Route::post('kennis', [KnowledgeController::class, 'store'])->name('knowledge.store');
        Route::get('kennis/suggesties', [KnowledgeController::class, 'suggest'])->name('knowledge.suggest');
        Route::get('kennis/{item}/widget', [KnowledgeController::class, 'widget'])->whereNumber('item')->name('knowledge.widget');
        Route::post('kennis/mappen', [KnowledgeController::class, 'storeFolder'])->name('knowledge.folders.store');
        Route::put('kennis/mappen/{folder}', [KnowledgeController::class, 'updateFolder'])->whereNumber('folder')->name('knowledge.folders.update');
        Route::post('kennis/mappen/{folder}/archiveren', [KnowledgeController::class, 'archiveFolder'])->whereNumber('folder')->name('knowledge.folders.archive');
        Route::get('kennis/{item}', [KnowledgeController::class, 'show'])->whereNumber('item')->name('knowledge.show');
        Route::put('kennis/{item}', [KnowledgeController::class, 'update'])->whereNumber('item')->name('knowledge.update');
        Route::post('kennis/{item}/archiveren', [KnowledgeController::class, 'archive'])->whereNumber('item')->name('knowledge.archive');
        Route::post('kennis/{item}/bijlagen', [KnowledgeAttachmentController::class, 'store'])->whereNumber('item')->middleware('throttle:30,1')->name('knowledge.attachments.store');
        Route::get('kennis/bijlagen/{attachment}', [KnowledgeAttachmentController::class, 'show'])->whereNumber('attachment')->name('knowledge.attachments.show');
        Route::delete('kennis/bijlagen/{attachment}', [KnowledgeAttachmentController::class, 'destroy'])->whereNumber('attachment')->name('knowledge.attachments.destroy');
        Route::delete('kennis/{item}', [KnowledgeController::class, 'destroy'])->whereNumber('item')->name('knowledge.destroy');
        Route::get('nieuws/{item}', [KnowledgeController::class, 'news'])->whereNumber('item')->name('knowledge.news');
        Route::get('kennis/{item}/voorbeeld', [KnowledgeController::class, 'preview'])->whereNumber('item')->name('knowledge.preview');
        Route::post('kennis/{item}/feedback', [KnowledgeController::class, 'feedback'])->whereNumber('item')->middleware('throttle:30,1')->name('knowledge.feedback');
        // Banner/widget vragen dit elke minuut na zolang er onderhoud staat: weg zodra het klaar is, zonder te verversen
        Route::get('onderhoud/status', fn () => response()->json(['maintenance' => HandleInertiaRequests::maintenanceForClient()]))->name('maintenance.status');
        // Neutraal adres in de adresbalk; verversen = terug naar je werkruimte (actieve tab wordt hersteld)
        Route::get('werkplek', function (Request $request) {
            // Inertia-verzoek vanaf een open pagina (bv. verversen): terug naar díe pagina, niet naar Start
            $page = (string) $request->header('X-TF-Page', '');
            if ($request->header('X-Inertia') && preg_match('#^/(?!/)[^\s]*$#', $page) && ! str_starts_with($page, '/werkplek')) {
                return redirect($page);
            }

            return redirect('/dashboard?herstel=1');
        })->name('workplace');
        Route::put('werkruimte', [PreferencesController::class, 'workspace'])->name('workspace');

        // Notificaties (belletje)
        Route::get('notificaties', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notificaties/alles-gelezen', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('notificaties/{notification}/gelezen', [NotificationController::class, 'read'])->whereNumber('notification')->name('notifications.read');
        Route::delete('notificaties/{notification}', [NotificationController::class, 'destroy'])->whereNumber('notification')->name('notifications.destroy');
        Route::delete('notificaties', [NotificationController::class, 'clear'])->name('notifications.clear');
        Route::put('notificaties/instellingen', [NotificationController::class, 'preferences'])->name('notifications.preferences');

        Route::get('tagbaar', [TicketController::class, 'mentionables'])->name('mentionables');

        // Asset Management
        Route::get('assets', [AssetController::class, 'index'])->name('assets.index');
        Route::get('assets/nieuw', [AssetController::class, 'create'])->name('assets.create');
        Route::post('assets', [AssetController::class, 'store'])->name('assets.store');
        Route::patch('assets/voorkeuren', [AssetController::class, 'preferences'])->name('assets.preferences');
        Route::post('assets/bulk', [AssetController::class, 'bulk'])->name('assets.bulk');
        Route::get('assets/exporteren', [AssetController::class, 'export'])->name('assets.export');
        // Importeren (CSV/Excel) via Modules → Importeren, in een eigen tabblad
        Route::get('importeren/{kind}', [ImportController::class, 'show'])->whereIn('kind', ImportController::KINDS)->name('imports.show');
        Route::post('importeren/{kind}/voorbeeld', [ImportController::class, 'preview'])->whereIn('kind', ImportController::KINDS)->middleware('throttle:120,1')->name('imports.preview');
        Route::post('importeren/{kind}/starten', [ImportController::class, 'start'])->whereIn('kind', ImportController::KINDS)->name('imports.start');
        Route::post('importeren/batch/{batch}/regels', [ImportController::class, 'rows'])->whereNumber('batch')->middleware('throttle:240,1')->name('imports.rows');
        Route::post('importeren/batch/{batch}/afronden', [ImportController::class, 'finish'])->whereNumber('batch')->name('imports.finish');
        Route::post('importeren/batch/{batch}/ongedaan-maken', [ImportController::class, 'undo'])->whereNumber('batch')->middleware('throttle:240,1')->name('imports.undo');
        Route::get('assets/zoeken', [AssetController::class, 'lookup'])->name('assets.lookup');
        Route::get('assets/sjablonen', [AssetTemplateController::class, 'index'])->name('assets.templates');
        Route::post('assets/sjablonen', [AssetTemplateController::class, 'storeType'])->name('assets.templates.store');
        Route::get('assets/sjablonen/exporteren', [AssetTemplateController::class, 'export'])->name('assets.templates.export');
        Route::post('assets/sjablonen/importeren', [AssetTemplateController::class, 'import'])->name('assets.templates.import');
        Route::get('assets/sjablonen/{type}', [AssetTemplateController::class, 'show'])->whereNumber('type')->name('assets.templates.show');
        Route::put('assets/sjablonen/{type}', [AssetTemplateController::class, 'updateType'])->whereNumber('type')->name('assets.templates.update');
        Route::post('assets/sjablonen/{type}/archiveren', [AssetTemplateController::class, 'archiveType'])->whereNumber('type')->name('assets.templates.archive');
        Route::delete('assets/sjablonen/{type}', [AssetTemplateController::class, 'destroyType'])->whereNumber('type')->name('assets.templates.destroy');
        Route::post('assets/velden', [AssetTemplateController::class, 'saveField'])->name('assets.fields.save');
        Route::get('assets/{asset}', [AssetController::class, 'show'])->whereNumber('asset')->name('assets.show');
        Route::get('assets/{asset}/info', [AssetController::class, 'info'])->whereNumber('asset')->name('assets.info');
        Route::get('assets/{asset}/boom', [AssetController::class, 'tree'])->whereNumber('asset')->name('assets.tree');
        Route::put('assets/{asset}', [AssetController::class, 'update'])->whereNumber('asset')->name('assets.update');
        Route::post('assets/{asset}/archiveren', [AssetController::class, 'archive'])->whereNumber('asset')->name('assets.archive');
        Route::delete('assets/{asset}', [AssetController::class, 'destroy'])->whereNumber('asset')->name('assets.destroy');
        Route::post('assets/{asset}/toewijzen', [AssetController::class, 'assign'])->whereNumber('asset')->name('assets.assign');
        Route::put('assets/{asset}/toewijzingen/{assignment}', [AssetController::class, 'move'])->whereNumber('asset')->name('assets.move');
        Route::delete('assets/{asset}/toewijzingen/{assignment}', [AssetController::class, 'unassign'])->whereNumber('asset')->name('assets.unassign');
        Route::post('assets/{asset}/relaties', [AssetController::class, 'relate'])->whereNumber('asset')->name('assets.relate');

        // Takenbord
        Route::get('takenbord', [TaskboardController::class, 'index'])->name('taskboard.index');
        Route::get('takenbord/{ticket}/voorbeeld', [TaskboardController::class, 'preview'])->whereNumber('ticket')->name('taskboard.preview');
        Route::post('takenbord/filters', [TaskboardController::class, 'saveFilter'])->name('taskboard.filters.store');
        Route::delete('takenbord/filters/{id}', [TaskboardController::class, 'deleteFilter'])->name('taskboard.filters.destroy');
        Route::patch('takenbord/voorkeuren', [TaskboardController::class, 'preferences'])->name('taskboard.preferences');

        // Planbord
        Route::get('planbord', [PlanningController::class, 'index'])->name('planning.index');
        Route::post('planbord/rooster', [PlanningController::class, 'roster'])->name('planning.roster');
        Route::get('planbord/dienst', [PlanningController::class, 'shift'])->name('planning.shift');
        Route::get('planbord/blokrooster/{user}', [PlanningController::class, 'pattern'])->whereNumber('user')->name('planning.pattern');
        Route::put('planbord/blokrooster/{user}', [PlanningController::class, 'savePattern'])->whereNumber('user')->name('planning.pattern.save');
        Route::post('planbord/plannen', [PlanningController::class, 'plan'])->name('planning.plan');
        Route::post('planbord/afspraken', [PlanningController::class, 'storeAppointment'])->name('planning.appointments.store');
        Route::put('planbord/afspraken/{appointment}', [PlanningController::class, 'updateAppointment'])->whereNumber('appointment')->name('planning.appointments.update');
        Route::post('planbord/afspraken/{appointment}/verplaatsen', [PlanningController::class, 'moveAppointment'])->whereNumber('appointment')->name('planning.appointments.move');
        Route::delete('planbord/afspraken/{appointment}', [PlanningController::class, 'destroyAppointment'])->whereNumber('appointment')->name('planning.appointments.destroy');
        Route::patch('planbord/voorkeuren', [PlanningController::class, 'preferences'])->name('planning.preferences');

        // Systeeminstellingen en modules
        Route::get('instellingen', [SettingsController::class, 'index'])->name('settings.system');
        Route::get('instellingen/{key}', [SettingsController::class, 'show'])->name('settings.system.show');
        Route::post('instellingen/e-mail/testmail', [SettingsController::class, 'testMail'])->middleware('throttle:10,1')->name('settings.mail.test');
        Route::get('instellingen/overzetten/exporteren', [SettingsController::class, 'exportSetup'])->name('settings.transfer.export');
        Route::post('instellingen/omgeving-exporteren', [EnvironmentExportController::class, 'store'])->middleware('throttle:5,1')->name('settings.environment-export.store');
        Route::get('instellingen/omgeving-exporteren/{export}/downloaden', [EnvironmentExportController::class, 'download'])->name('settings.environment-export.download');
        Route::delete('instellingen/omgeving-exporteren/{export}', [EnvironmentExportController::class, 'destroy'])->name('settings.environment-export.destroy');
        Route::post('instellingen/overzetten/importeren', [SettingsController::class, 'importSetup'])->name('settings.transfer.import');
        Route::put('instellingen/{key}', [SettingsController::class, 'update'])->name('settings.system.update');
        Route::inertia('modules', 'modules/index')->name('modules');
        Route::get('zoeken', SearchController::class)->name('search');
        Route::get('kaartinfo', HovercardController::class)->name('hovercard');

        // Meldingen (vóór de generieke routes)
        Route::get('meldingen/eerstelijns', [ResourceController::class, 'index'])->defaults('resource', 'meldingen')->defaults('line', 1)->name('tickets.first');
        Route::get('meldingen/tweedelijns', [ResourceController::class, 'index'])->defaults('resource', 'meldingen')->defaults('line', 2)->name('tickets.second');
        // Sterrenparade: meldingen waarop aanmelders feedback (sterren) gaven
        Route::get('meldingen/sterrenparade', [ResourceController::class, 'index'])->defaults('resource', 'meldingen')->defaults('sterrenparade', true)->name('tickets.stars');
        Route::get('meldingen/nieuw', [TicketController::class, 'create'])->name('tickets.create');
        Route::get('meldingen/categorie-suggestie', [TicketController::class, 'categorySuggestion'])->middleware('throttle:120,1')->name('tickets.category-suggestion');
        Route::post('meldingen/bulk', [TicketBulkController::class, 'bulk'])->middleware('throttle:30,1')->name('tickets.bulk');
        Route::get('meldingen/afdrukken', [TicketBulkController::class, 'print'])->name('tickets.print');
        Route::post('meldingen', [TicketController::class, 'store'])->name('tickets.store');
        Route::get('meldingen/{ticket}', [TicketController::class, 'show'])->whereNumber('ticket')->name('tickets.show');
        Route::put('meldingen/{ticket}', [TicketController::class, 'update'])->whereNumber('ticket')->name('tickets.update');
        Route::post('meldingen/{ticket}/archiveren', [TicketController::class, 'archive'])->whereNumber('ticket')->name('tickets.archive');
        Route::delete('meldingen/{ticket}', [TicketController::class, 'destroy'])->whereNumber('ticket')->name('tickets.destroy');
        Route::post('meldingen/{ticket}/bladwijzer', [TicketController::class, 'bookmark'])->whereNumber('ticket')->name('tickets.bookmark');
        // Acties op problemen, wijzigingen en activiteiten: markeren, bewerken, verwijderen
        Route::patch('kaartacties/{cardAction}', [CardActionController::class, 'update'])->whereNumber('cardAction')->name('card-actions.update');
        Route::delete('kaartacties/{cardAction}', [CardActionController::class, 'destroy'])->whereNumber('cardAction')->name('card-actions.destroy');
        Route::patch('meldingen/{ticket}/vermeldingen/{action}', [TicketController::class, 'updateAction'])->whereNumber(['ticket', 'action'])->name('tickets.actions.update');
        Route::delete('meldingen/{ticket}/vermeldingen/{action}', [TicketController::class, 'deleteAction'])->whereNumber(['ticket', 'action'])->name('tickets.actions.delete');
        Route::get('meldingen/aanvullen', [TicketController::class, 'complete'])->name('tickets.complete');
        Route::post('meldingen/{ticket}/probleem', [TicketController::class, 'linkProblem'])->whereNumber('ticket')->name('tickets.problem.link');
        Route::delete('meldingen/{ticket}/probleem', [TicketController::class, 'unlinkProblem'])->whereNumber('ticket')->name('tickets.problem.unlink');
        Route::get('meldingen/{ticket}/mail/opstellen', [TicketController::class, 'mailCompose'])->whereNumber('ticket')->name('tickets.mail.compose');
        Route::get('meldingen/{ticket}/mail', [TicketController::class, 'mailDraft'])->whereNumber('ticket')->name('tickets.mail.draft');
        Route::post('meldingen/{ticket}/mail', [TicketController::class, 'sendMail'])->whereNumber('ticket')->middleware('throttle:30,1')->name('tickets.mail.send');
        Route::post('meldingen/{ticket}/aanmelder-registreren', [TicketController::class, 'registerCaller'])->whereNumber('ticket')->name('tickets.register-caller');
        Route::post('meldingen/bijlagen/tijdelijk', [AttachmentController::class, 'stage'])->middleware('throttle:60,1')->name('tickets.attachments.stage');
        Route::get('bijlagen/tijdelijk/{id}', [AttachmentController::class, 'showStaged'])->whereUuid('id')->name('attachments.staged');
        Route::post('meldingen/{ticket}/bijlagen', [AttachmentController::class, 'store'])->whereNumber('ticket')->middleware('throttle:60,1')->name('tickets.attachments.store');
        Route::post('meldingen/{ticket}/bijlagen/url', [AttachmentController::class, 'link'])->whereNumber('ticket')->name('tickets.attachments.link');
        Route::get('bijlagen/{attachment}', [AttachmentController::class, 'show'])->whereNumber('attachment')->name('attachments.show');
        Route::get('bijlagen/{attachment}/email', [AttachmentController::class, 'email'])->whereNumber('attachment')->name('attachments.email');
        Route::get('bijlagen/{attachment}/email/{index}', [AttachmentController::class, 'emailPart'])->whereNumber(['attachment', 'index'])->name('attachments.email.part');
        Route::patch('bijlagen/{attachment}', [AttachmentController::class, 'update'])->whereNumber('attachment')->name('attachments.update');
        Route::delete('bijlagen/{attachment}', [AttachmentController::class, 'destroy'])->whereNumber('attachment')->name('attachments.destroy');
        Route::post('meldingen/{ticket}/koppelingen/{kind}', [TicketController::class, 'links'])->whereNumber('ticket')->whereIn('kind', ['personen', 'middelen', 'kennisitems'])->name('tickets.links');
        Route::get('meldingen/{ticket}/major/zoeken', [TicketController::class, 'linkable'])->whereNumber('ticket')->name('tickets.major.linkable');
        Route::post('meldingen/{ticket}/major/koppelen', [TicketController::class, 'linkToMajor'])->whereNumber('ticket')->name('tickets.major.link');
        Route::post('meldingen/{ticket}/major/afmelden', [TicketController::class, 'closeLinked'])->whereNumber('ticket')->name('tickets.major.close');
        Route::post('meldingen/{ticket}/major/mail', [TicketController::class, 'mailLinked'])->whereNumber('ticket')->middleware('throttle:10,1')->name('tickets.major.mail');
        Route::get('meldingen/aanmelder/{person}', [TicketController::class, 'caller'])->whereNumber('person')->name('tickets.caller');

        Route::post('personen/{person}/portaalwachtwoord', PersonPortalPasswordController::class)->whereNumber('person')->middleware('throttle:10,1')->name('persons.portal-password');
        // Mails met een persoonlijke link openen eerst als tabblad (nooit direct versturen)
        Route::get('behandelaars/{user}/uitnodiging', [LinkMailController::class, 'operator'])->whereNumber('user')->name('operators.invite');
        Route::post('behandelaars/{user}/uitnodiging', [LinkMailController::class, 'sendOperator'])->whereNumber('user')->middleware('throttle:10,1')->name('operators.invite.send');
        Route::get('personen/{person}/inloglink', [LinkMailController::class, 'person'])->whereNumber('person')->name('persons.login-link');
        Route::post('personen/{person}/inloglink', [LinkMailController::class, 'sendPerson'])->whereNumber('person')->middleware('throttle:10,1')->name('persons.login-link.send');
        // Mailen vanaf de persoons-/behandelaarskaart (Meer → E-mail versturen), als tabblad in TicketFox
        Route::get('personen/{person}/mail', [CardMailController::class, 'person'])->whereNumber('person')->name('persons.mail');
        Route::post('personen/{person}/mail', [CardMailController::class, 'sendPerson'])->whereNumber('person')->middleware('throttle:30,1')->name('persons.mail.send');
        Route::get('behandelaars/{user}/mail', [CardMailController::class, 'operator'])->whereNumber('user')->name('operators.mail');
        Route::post('behandelaars/{user}/mail', [CardMailController::class, 'sendOperator'])->whereNumber('user')->middleware('throttle:30,1')->name('operators.mail.send');
        Route::post('behandelaars/{user}/wachtwoord', OperatorPasswordController::class)->whereNumber('user')->middleware('throttle:10,1')->name('operators.password');

        // Generieke kaartsoorten: organisaties, personen, behandelaars, bakken, …
        $slugs = array_keys(Registry::all());
        // Wijzigingsbeheer: eigen kaarten (overzichten via het generieke overzicht)
        Route::get('wijzigingen/nieuw', [ChangeController::class, 'create'])->name('changes.create');
        Route::post('wijzigingen', [ChangeController::class, 'store'])->name('changes.store');
        Route::get('wijzigingen/{change}', [ChangeController::class, 'show'])->whereNumber('change')->name('changes.show');
        Route::put('wijzigingen/{change}', [ChangeController::class, 'update'])->whereNumber('change')->name('changes.update');
        Route::post('wijzigingen/{change}/archiveren', [ChangeController::class, 'archive'])->whereNumber('change')->name('changes.archive');
        Route::post('wijzigingen/{change}/bladwijzer', [ChangeController::class, 'bookmark'])->whereNumber('change')->name('changes.bookmark');
        Route::post('wijzigingen/{change}/fase', [ChangeController::class, 'decide'])->whereNumber('change')->name('changes.decide');
        Route::post('wijzigingen/{change}/doorzetten', [ChangeController::class, 'forward'])->whereNumber('change')->name('changes.forward');
        Route::post('wijzigingen/{change}/vervallen', [ChangeController::class, 'cancelChange'])->whereNumber('change')->name('changes.cancel');
        Route::post('wijzigingen/{change}/terugzetten', [ChangeController::class, 'forwardBack'])->whereNumber('change')->name('changes.forward-back');
        Route::post('wijzigingen/{change}/koppelen', [ChangeController::class, 'link'])->whereNumber('change')->name('changes.link');
        Route::post('wijzigingen/{change}/kennis', [ChangeController::class, 'linkKnowledge'])->whereNumber('change')->name('changes.knowledge.link');
        Route::delete('wijzigingen/{change}/kennis/{item}', [ChangeController::class, 'unlinkKnowledge'])->whereNumber(['change', 'item'])->name('changes.knowledge.unlink');
        Route::delete('wijzigingen/{change}/koppelen/{type}/{id}', [ChangeController::class, 'unlink'])->whereNumber('change')->whereIn('type', ['meldingen', 'problemen'])->whereNumber('id')->name('changes.unlink');
        Route::get('wijzigingen/{change}/activiteiten/nieuw', [ChangeController::class, 'createActivity'])->whereNumber('change')->name('changes.activities.create');
        Route::post('wijzigingen/{change}/activiteiten', [ChangeController::class, 'storeActivity'])->whereNumber('change')->name('changes.activities.store');
        Route::get('activiteiten/{activity}', [ChangeController::class, 'showActivity'])->whereNumber('activity')->name('changes.activities.show');
        Route::put('activiteiten/{activity}', [ChangeController::class, 'updateActivity'])->whereNumber('activity')->name('changes.activities.update');
        Route::post('activiteiten/{activity}/besluit', [ChangeController::class, 'decideActivity'])->whereNumber('activity')->name('changes.activities.decide');
        Route::patch('activiteiten/{activity}/planning', [ChangeController::class, 'planActivity'])->whereNumber('activity')->name('changes.activities.plan');
        Route::delete('activiteiten/{activity}', [ChangeController::class, 'deleteActivity'])->whereNumber('activity')->name('changes.activities.delete');

        Route::get('wijzigingsagenda', [ChangeCalendarController::class, 'index'])->name('changes.calendar');
        Route::post('instellingen/huisstijl/{kind}', [BrandingController::class, 'store'])->whereIn('kind', array_keys(LoginBranding::FILES))->name('branding.store');
        Route::delete('instellingen/huisstijl/{kind}', [BrandingController::class, 'destroy'])->whereIn('kind', array_keys(LoginBranding::FILES))->name('branding.destroy');

        // Selfserviceportal: diensten en formulieren
        Route::get('portaaldiensten', [PortalServiceController::class, 'index'])->name('portal-services.index');
        Route::post('portaaldiensten/volgorde', [PortalServiceController::class, 'reorder'])->name('portal-services.reorder');
        Route::get('portaaldiensten/nieuw', [PortalServiceController::class, 'create'])->name('portal-services.create');
        Route::post('portaaldiensten', [PortalServiceController::class, 'store'])->name('portal-services.store');
        Route::get('portaaldiensten/{service}', [PortalServiceController::class, 'show'])->whereNumber('service')->name('portal-services.show');
        Route::put('portaaldiensten/{service}', [PortalServiceController::class, 'update'])->whereNumber('service')->name('portal-services.update');
        Route::post('portaaldiensten/{service}/archiveren', [PortalServiceController::class, 'archive'])->whereNumber('service')->name('portal-services.archive');
        Route::get('portaaldiensten/{service}/formulieren/nieuw', [PortalServiceController::class, 'builderCreate'])->whereNumber('service')->name('portal-forms.create');
        Route::post('portaaldiensten/{service}/formulieren', [PortalServiceController::class, 'builderStore'])->whereNumber('service')->name('portal-forms.store');
        Route::get('portaaldiensten/{service}/formulieren/{form}', [PortalServiceController::class, 'builderShow'])->whereNumber(['service', 'form'])->name('portal-forms.show');
        Route::put('portaaldiensten/{service}/formulieren/{form}', [PortalServiceController::class, 'builderUpdate'])->whereNumber(['service', 'form'])->name('portal-forms.update');
        Route::delete('portaaldiensten/{service}/formulieren/{form}', [PortalServiceController::class, 'builderDestroy'])->whereNumber(['service', 'form'])->name('portal-forms.destroy');
        Route::get('wijzigingssjablonen', [ChangeTemplateController::class, 'index'])->name('change-templates.index');
        Route::get('wijzigingssjablonen/nieuw', [ChangeTemplateController::class, 'create'])->name('change-templates.create');
        Route::post('wijzigingssjablonen', [ChangeTemplateController::class, 'store'])->name('change-templates.store');
        Route::get('wijzigingssjablonen/{template}', [ChangeTemplateController::class, 'show'])->whereNumber('template')->name('change-templates.show');
        Route::put('wijzigingssjablonen/{template}', [ChangeTemplateController::class, 'update'])->whereNumber('template')->name('change-templates.update');
        Route::post('wijzigingssjablonen/{template}/archiveren', [ChangeTemplateController::class, 'archive'])->whereNumber('template')->name('change-templates.archive');

        Route::post('mailboxen/{account}/testen', [MailAccountController::class, 'test'])->whereNumber('account')->name('mail-accounts.test');
        Route::get('mailboxen/{account}/mappen', [MailAccountController::class, 'folders'])->whereNumber('account')->middleware('throttle:30,1')->name('mail-accounts.folders');
        // Koppelingen van een wijzigingsactiviteit (meldingen, problemen, wijzigingen, kennisitems, personen)
        Route::post('activiteiten/{activity}/koppelingen/{type}', [ActivityLinkController::class, 'store'])->whereNumber('activity')->whereIn('type', array_keys(ActivityLinkController::TYPES))->name('activity-links.store');
        Route::delete('activiteiten/{activity}/koppelingen/{type}/{id}', [ActivityLinkController::class, 'destroy'])->whereNumber(['activity', 'id'])->whereIn('type', array_keys(ActivityLinkController::TYPES))->name('activity-links.destroy');
        // Objecten (assets) koppelen aan probleem, wijzigingsactiviteit of kennisitem
        Route::post('{kind}/{id}/objecten', [AssetLinkController::class, 'store'])->whereIn('kind', ['problemen', 'activiteiten', 'kennis', 'contracten', 'overeenkomsten', 'taken', 'takenreeksen'])->whereNumber('id')->name('asset-links.store');
        Route::delete('{kind}/{id}/objecten/{asset}', [AssetLinkController::class, 'destroy'])->whereIn('kind', ['problemen', 'activiteiten', 'kennis', 'contracten', 'overeenkomsten', 'taken', 'takenreeksen'])->whereNumber(['id', 'asset'])->name('asset-links.destroy');
        Route::post('mailboxen/{account}/ophalen', [MailAccountController::class, 'fetch'])->whereNumber('account')->name('mail-accounts.fetch');
        Route::post('mailboxen/{account}/spam-mailactie', [MailAccountController::class, 'spamAction'])->whereNumber('account')->name('mail-accounts.spam-action');
        // Contracten: verlengen en bijlagen
        Route::post('contracten/{contract}/verlengen', [ContractController::class, 'renew'])->whereNumber('contract')->name('contracts.renew');
        Route::post('contracten/{contract}/bijlagen', [ContractController::class, 'storeAttachments'])->whereNumber('contract')->middleware('throttle:30,1')->name('contracts.attachments.store');
        Route::get('contracten/bijlagen/{attachment}', [ContractController::class, 'showAttachment'])->whereNumber('attachment')->name('contracts.attachments.show');
        Route::delete('contracten/bijlagen/{attachment}', [ContractController::class, 'destroyAttachment'])->whereNumber('attachment')->name('contracts.attachments.destroy');
        Route::patch('contracten/bijlagen/{attachment}', [ContractController::class, 'updateAttachment'])->whereNumber('attachment')->name('contracts.attachments.update');
        Route::get('contracten/aanvullen', [ContractLinkController::class, 'complete'])->name('contracts.complete');
        // Overeenkomsten: uitreiken/innemen op de assetkaart, versturen, op papier, bijlagen
        Route::post('assets/{asset}/toewijzingen/{assignment}/uitreiken', [AgreementController::class, 'handOut'])->whereNumber(['asset', 'assignment'])->name('agreements.hand-out');
        Route::post('assets/{asset}/toewijzingen/{assignment}/innemen', [AgreementController::class, 'takeBack'])->whereNumber(['asset', 'assignment'])->name('agreements.take-back');
        Route::post('overeenkomsten/{agreement}/versturen', [AgreementController::class, 'resend'])->whereNumber('agreement')->name('agreements.resend');
        Route::post('overeenkomsten/{agreement}/papier', [AgreementController::class, 'paper'])->whereNumber('agreement')->name('agreements.paper');
        Route::post('overeenkomsten/{agreement}/beeindigen', [AgreementController::class, 'end'])->whereNumber('agreement')->name('agreements.end');
        Route::post('overeenkomsten/{agreement}/heropenen', [AgreementController::class, 'reopen'])->whereNumber('agreement')->name('agreements.reopen');
        Route::post('overeenkomstsjablonen/{template}/bijlagen', [AgreementController::class, 'storeTemplatePdf'])->whereNumber('template')->middleware('throttle:30,1')->name('agreement-templates.pdf.store');
        Route::get('overeenkomstsjablonen/bijlagen/{attachment}', [AgreementController::class, 'showTemplatePdf'])->whereNumber('attachment')->name('agreement-templates.pdf.show');
        Route::delete('overeenkomstsjablonen/bijlagen/{attachment}', [AgreementController::class, 'destroyTemplatePdf'])->whereNumber('attachment')->name('agreement-templates.pdf.destroy');
        Route::post('overeenkomsten/{agreement}/bijlagen', [AgreementController::class, 'storeAttachments'])->whereNumber('agreement')->middleware('throttle:30,1')->name('agreements.attachments.store');
        Route::get('overeenkomsten/bijlagen/{attachment}', [AgreementController::class, 'showAttachment'])->whereNumber('attachment')->name('agreements.attachments.show');
        Route::delete('overeenkomsten/bijlagen/{attachment}', [AgreementController::class, 'destroyAttachment'])->whereNumber('attachment')->name('agreements.attachments.destroy');
        Route::post('{kind}/{id}/contracten', [ContractLinkController::class, 'store'])->whereIn('kind', ['meldingen', 'wijzigingen', 'problemen'])->whereNumber('id')->name('contract-links.store');
        Route::delete('{kind}/{id}/contracten/{contract}', [ContractLinkController::class, 'destroy'])->whereIn('kind', ['meldingen', 'wijzigingen', 'problemen'])->whereNumber(['id', 'contract'])->name('contract-links.destroy');

        // Taken (operationele activiteiten): eigen kaart; overzicht, archiveren en reeksen via de generieke routes
        Route::get('taken/nieuw', [TaskController::class, 'create'])->name('tasks.create');
        Route::post('taken', [TaskController::class, 'store'])->name('tasks.store');
        Route::get('taken/{task}', [TaskController::class, 'show'])->whereNumber('task')->name('tasks.show');
        Route::put('taken/{task}', [TaskController::class, 'update'])->whereNumber('task')->name('tasks.update');
        Route::post('taken/{task}/koppelingen/{type}', [TaskController::class, 'link'])->whereNumber('task')->whereIn('type', ['meldingen', 'vestigingen', 'locaties'])->name('tasks.links.store');
        Route::delete('taken/{task}/koppelingen/{type}/{id}', [TaskController::class, 'unlink'])->whereNumber(['task', 'id'])->whereIn('type', ['meldingen', 'vestigingen', 'locaties'])->name('tasks.links.destroy');
        Route::post('taken/{task}/bijlagen', [TaskController::class, 'storeAttachments'])->whereNumber('task')->middleware('throttle:30,1')->name('tasks.attachments.store');
        Route::get('taken/bijlagen/{attachment}', [TaskController::class, 'showAttachment'])->whereNumber('attachment')->name('tasks.attachments.show');
        Route::delete('taken/bijlagen/{attachment}', [TaskController::class, 'destroyAttachment'])->whereNumber('attachment')->name('tasks.attachments.destroy');
        Route::post('takenreeksen/{series}/voorbeeld', [TaskController::class, 'previewSeries'])->whereNumber('series')->name('task-series.preview');
        Route::post('takenreeksen/{series}/activeren', [TaskController::class, 'activateSeries'])->whereNumber('series')->name('task-series.activate');

        // Probleembeheer: eigen kaart (overzicht via het generieke overzicht)
        Route::get('problemen/nieuw', [ProblemController::class, 'create'])->name('problems.create');
        Route::post('problemen', [ProblemController::class, 'store'])->name('problems.store');
        Route::get('problemen/{problem}', [ProblemController::class, 'show'])->whereNumber('problem')->name('problems.show');
        Route::put('problemen/{problem}', [ProblemController::class, 'update'])->whereNumber('problem')->name('problems.update');
        Route::post('problemen/{problem}/archiveren', [ProblemController::class, 'archive'])->whereNumber('problem')->name('problems.archive');
        Route::post('problemen/{problem}/bladwijzer', [ProblemController::class, 'bookmark'])->whereNumber('problem')->name('problems.bookmark');
        Route::post('problemen/{problem}/meldingen', [ProblemController::class, 'linkTickets'])->whereNumber('problem')->name('problems.tickets.link');
        Route::post('problemen/{problem}/meldingen/afmelden', [ProblemController::class, 'closeTickets'])->whereNumber('problem')->name('problems.tickets.close');
        Route::delete('problemen/{problem}/meldingen/{ticket}', [ProblemController::class, 'unlinkTicket'])->whereNumber('problem')->name('problems.tickets.unlink');
        Route::post('problemen/{problem}/kennis', [ProblemController::class, 'linkKnowledge'])->whereNumber('problem')->name('problems.knowledge.link');
        Route::delete('problemen/{problem}/kennis/{item}', [ProblemController::class, 'unlinkKnowledge'])->whereNumber('problem')->name('problems.knowledge.unlink');

        Route::get('zoek/{resource}', [ResourceController::class, 'lookup'])->whereIn('resource', $slugs)->name('resources.lookup');
        Route::get('{resource}', [ResourceController::class, 'index'])->whereIn('resource', $slugs)->name('resources.index');
        Route::get('{resource}/nieuw', [ResourceController::class, 'create'])->whereIn('resource', $slugs)->name('resources.create');
        Route::post('{resource}', [ResourceController::class, 'store'])->whereIn('resource', $slugs)->name('resources.store');
        Route::get('{resource}/{id}', [ResourceController::class, 'show'])->whereIn('resource', $slugs)->whereNumber('id')->name('resources.show');
        Route::put('{resource}/{id}', [ResourceController::class, 'update'])->whereIn('resource', $slugs)->whereNumber('id')->name('resources.update');
        Route::delete('{resource}/{id}', [ResourceController::class, 'destroy'])->whereIn('resource', $slugs)->whereNumber('id')->name('resources.destroy');
        Route::post('{resource}/{id}/archiveren', [ResourceController::class, 'archive'])->whereIn('resource', $slugs)->whereNumber('id')->name('resources.archive');
        Route::post('{resource}/{id}/koppelen/{tab}', [ResourceController::class, 'link'])->whereIn('resource', $slugs)->whereNumber('id')->name('resources.link');
        Route::post('{resource}/{id}/herstellen', [ResourceController::class, 'restore'])->whereIn('resource', $slugs)->whereNumber('id')->name('resources.restore');

        // Alleen lokaal: voorbeelden van foutpagina's, om te zien hoe ze in het tabblad verschijnen
        if (app()->isLocal()) {
            Route::get('dev/fout/{soort}', function (string $soort) {
                match ($soort) {
                    'server' => throw new RuntimeException('Voorbeeld van een serverfout: kolom "kind" bestaat niet.'),
                    'niet-gevonden' => abort(404),
                    'geen-rechten' => abort(403, __('You do not have permission to view contracts.')),
                    'te-vaak' => abort(429),
                    'onderhoud' => abort(503),
                    'methode' => abort(405),
                    default => abort(404),
                };
            })->where('soort', '[a-z-]+');
        }
    });

    require __DIR__.'/settings.php';

    // Onbekend adres (bv. een oud tabblad): via de web-middleware, zodat de 404 als nette pagina in het tabblad komt
    // in plaats van schermvullend (zonder sessie kan de foutpagina van de werkplek niet)
    Route::any('{fallbackPlaceholder}', fn () => abort(404))->where('fallbackPlaceholder', '.*')->fallback();
});
