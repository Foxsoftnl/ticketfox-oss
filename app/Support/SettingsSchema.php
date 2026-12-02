<?php

namespace App\Support;

use App\Models\AgreementTemplate;
use App\Models\AssetType;
use App\Models\LookupValue;
use App\Models\MailAccount;
use App\Models\OperatorGroup;
use App\Models\Organisation;
use App\Models\PortalForm;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Stancl\Tenancy\Events\TenancyEnded;
use Stancl\Tenancy\Events\TenancyInitialized;

/**
 * Instellingenpagina's die volledig uit een schema bestaan (velden, standaardwaarden, validatie).
 * Het instellingenscherm bouwt zichzelf op uit dit schema; modules lezen waarden via SettingsSchema::values().
 *
 * Veldtypes: toggle, select, number, text, email, time, textarea, secret (versleuteld), checkboxes, rows (lijst met subvelden).
 */
class SettingsSchema
{
    /** @return array<string, array{setting: string, sections: list<array{title: string, help?: string, fields: list<array<string, mixed>>}>}> */
    /** Opgebouwd schema (per verzoek; zie flush). */
    protected static ?array $built = null;

    /**
     * Schema één keer opbouwen en hergebruiken: values() wordt tientallen keren per verzoek aangeroepen en het
     * opbouwen doet ~15 databasevragen (keuzelijsten). Opnieuw opbouwen bij elke (nieuwe) omgeving en zodra
     * een bron van keuzelijsten wijzigt (zie register()).
     */
    public static function all(): array
    {
        return self::$built ??= self::build();
    }

    public static function flush(): void
    {
        self::$built = null;
    }

    public static function register(): void
    {
        Event::listen([TenancyInitialized::class, TenancyEnded::class], function () {
            self::flush();
            Setting::flushMemo();
        });
        foreach ([LookupValue::class, OperatorGroup::class, User::class, MailAccount::class, AssetType::class] as $model) {
            $model::saved(fn () => self::flush());
            $model::deleted(fn () => self::flush());
        }
    }

    protected static function build(): array
    {
        $tz = collect(['Europe/Amsterdam', 'Europe/Brussels', 'Europe/London', 'Europe/Berlin', 'Europe/Paris', 'Atlantic/Canary', 'America/Curacao', 'America/Paramaribo', 'UTC'])
            ->map(fn ($z) => ['value' => $z, 'label' => $z])->all();
        $days = [['value' => '1', 'label' => Str::ucfirst(__('Monday'))], ['value' => '7', 'label' => Str::ucfirst(__('Sunday'))]];
        $weekdays = collect([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'])->map(fn ($l, $v) => ['value' => (string) $v, 'label' => __($l)])->values()->all();

        return [
            // ---------------- Functionele instellingen ----------------
            'inloggen' => ['setting' => 'auth.settings', 'sections' => [
                ['title' => __('Operators'), 'fields' => [
                    ['key' => 'require_2fa', 'type' => 'toggle', 'label' => __('Require two-factor authentication'), 'default' => false,
                        'help' => __('Operators without two-factor authentication must set it up before they can continue.')],
                    ['key' => 'session_minutes', 'type' => 'number', 'label' => __('Log out automatically after (minutes inactive)'), 'default' => 480, 'min' => 15, 'max' => 10080],
                    ['key' => 'max_attempts', 'type' => 'number', 'label' => __('Login attempts before the account is temporarily locked'), 'default' => 5, 'min' => 3, 'max' => 20],
                    ['key' => 'lockout_minutes', 'type' => 'number', 'label' => __('Account locked after too many attempts (minutes)'), 'default' => 3, 'min' => 1, 'max' => 120,
                        'help' => __('Applies to operators and the self-service portal (same account). On the person or operator card you can reset the login attempts via More.')],
                    ['key' => 'password_reset_operators', 'type' => 'toggle', 'label' => __('"Forgot password" for operators'), 'default' => true,
                        'help' => __('Off: operators cannot request a new password themselves (e.g. if everyone logs in via SSO).')],
                    ['key' => 'hide_user_existence', 'type' => 'toggle', 'label' => __('Hide whether user details exist'), 'default' => true,
                        'help' => __('With "forgot password" everyone gets the same message, so nobody can find out which email addresses have an account.')],
                ]],
                ['title' => __('Password policy'), 'fields' => [
                    ['key' => 'password_min', 'type' => 'number', 'label' => __('Minimum length'), 'default' => 12, 'min' => 8, 'max' => 64],
                    ['key' => 'password_mixed', 'type' => 'toggle', 'label' => __('Upper and lower case letters required'), 'default' => true],
                    ['key' => 'password_numbers', 'type' => 'toggle', 'label' => __('Digit required'), 'default' => true],
                    ['key' => 'password_symbols', 'type' => 'toggle', 'label' => __('Special character required'), 'default' => false],
                    ['key' => 'password_uncompromised', 'type' => 'toggle', 'label' => __('Reject leaked passwords (checked anonymously via Have I Been Pwned)'), 'default' => true],
                ]],
                ['title' => __('Single sign-on (SSO)'), 'help' => __('Log in via your own identity provider with OpenID Connect, e.g. Microsoft Entra ID or Authentik. Accounts are matched on email address; accounts are never created automatically. Redirect URI for the app registration: :url', ['url' => self::ssoCallback()]), 'fields' => [
                    ['key' => 'sso_enabled', 'type' => 'toggle', 'label' => __('Use SSO'), 'default' => false],
                    ['key' => 'sso_label', 'type' => 'text', 'label' => __('Button text'), 'default' => 'Microsoft', 'showWhen' => ['sso_enabled', 'true']],
                    ['key' => 'sso_issuer', 'type' => 'text', 'label' => __('Issuer URL'), 'default' => '', 'showWhen' => ['sso_enabled', 'true'],
                        'placeholder' => __('https://login.microsoftonline.com/<tenant-id>/v2.0  or  https://auth.example.com/application/o/ticketfox/')],
                    ['key' => 'sso_client_id', 'type' => 'text', 'label' => __('Client ID'), 'default' => '', 'showWhen' => ['sso_enabled', 'true']],
                    ['key' => 'sso_client_secret', 'type' => 'secret', 'label' => __('Client secret'), 'default' => '', 'showWhen' => ['sso_enabled', 'true']],
                    ['key' => 'sso_operators', 'type' => 'select', 'label' => __('Operators'), 'default' => 'optional', 'showWhen' => ['sso_enabled', 'true'], 'options' => [
                        ['value' => 'off', 'label' => __('No SSO')],
                        ['value' => 'optional', 'label' => __('SSO alongside password and passkey')],
                        ['value' => 'only', 'label' => __('SSO only')],
                    ]],
                    ['key' => 'sso_portal', 'type' => 'select', 'label' => __('Self-service portal'), 'default' => 'optional', 'showWhen' => ['sso_enabled', 'true'], 'options' => [
                        ['value' => 'off', 'label' => __('No SSO')],
                        ['value' => 'optional', 'label' => __('SSO alongside login link by email')],
                        ['value' => 'only', 'label' => __('SSO only')],
                    ]],
                    ['key' => 'sso_break_glass', 'type' => 'toggle', 'label' => __('Emergency access: administrators (permission Environment settings) can always log in with a password'), 'default' => true,
                        'showWhen' => ['sso_enabled', 'true'], 'help' => __('This way you can still get in if the identity provider is not working.')],
                ]],
            ]],

            'e-mail' => ['setting' => 'mail.settings', 'sections' => [
                ['title' => __('Outgoing mail server'), 'help' => __('By default mail is sent via the mail server of this installation (:server).', ['server' => MailRouting::providerLabel()]).' '.__('If you connect your own server, all mail from this environment is sent via your own domain. Microsoft 365: enter the details of the app registration (permission Mail.Send), or choose a mailbox already listed under Mailboxes.'), 'fields' => [
                    ['key' => 'out_mode', 'type' => 'select', 'label' => __('Send mail via'), 'default' => 'platform', 'options' => [
                        ['value' => 'platform', 'label' => __(':server (default)', ['server' => MailRouting::providerLabel()])],
                        ['value' => 'smtp', 'label' => __('Own mail server (SMTP)')],
                        ['value' => 'microsoft', 'label' => __('Own Microsoft 365 mailbox')],
                    ]],
                    ['key' => 'smtp_host', 'type' => 'text', 'label' => __('SMTP server'), 'default' => '', 'placeholder' => __('smtp.example.com'), 'showWhen' => ['out_mode', 'smtp']],
                    ['key' => 'smtp_port', 'type' => 'number', 'label' => __('Port'), 'default' => 587, 'min' => 1, 'max' => 65535, 'showWhen' => ['out_mode', 'smtp']],
                    ['key' => 'smtp_encryption', 'type' => 'select', 'label' => __('Security'), 'default' => 'tls', 'showWhen' => ['out_mode', 'smtp'], 'options' => [
                        ['value' => 'tls', 'label' => __('STARTTLS (usually port 587)')], ['value' => 'ssl', 'label' => __('SSL/TLS (usually port 465)')],
                    ]],
                    ['key' => 'smtp_username', 'type' => 'text', 'label' => __('Username'), 'default' => '', 'showWhen' => ['out_mode', 'smtp']],
                    ['key' => 'smtp_password', 'type' => 'secret', 'label' => __('Password'), 'default' => '', 'showWhen' => ['out_mode', 'smtp']],
                    // Microsoft 365 via OAuth (app-registratie), net als de mailserver van Foxsoft in het beheerportaal
                    ['key' => 'ms_tenant_id', 'type' => 'text', 'label' => __('Tenant ID'), 'default' => '', 'placeholder' => 'xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx', 'showWhen' => ['out_mode', 'microsoft']],
                    ['key' => 'ms_client_id', 'type' => 'text', 'label' => __('Client ID (application)'), 'default' => '', 'showWhen' => ['out_mode', 'microsoft']],
                    ['key' => 'ms_client_secret', 'type' => 'secret', 'label' => __('Client secret'), 'default' => '', 'showWhen' => ['out_mode', 'microsoft']],
                    ['key' => 'ms_mailbox', 'type' => 'email', 'label' => __('Mailbox (send as)'), 'default' => '', 'placeholder' => __('servicedesk@example.com'), 'showWhen' => ['out_mode', 'microsoft']],
                    ['key' => 'out_account_id', 'type' => 'select', 'label' => __('Or: mailbox from Mailboxes'), 'default' => '', 'showWhen' => ['out_mode', 'microsoft'],
                        'help' => __('If the mailbox is already listed under Mailboxes (for fetching mail), you can also choose it instead of the details above.'),
                        'options' => self::microsoftMailboxes()],
                ]],
                // Alleen bij een eigen mailserver: via de mailserver van Foxsoft bepaalt Foxsoft de afzender
                ['title' => __('Sender'), 'fields' => [
                    ['key' => 'from_name', 'type' => 'text', 'label' => __('Sender name'), 'default' => '', 'placeholder' => __('Empty = name of the environment'), 'showWhen' => ['out_mode', '!platform']],
                    ['key' => 'from_address', 'type' => 'email', 'label' => __('Sender email address'), 'default' => '', 'placeholder' => __('Empty = address of the mail server'), 'showWhen' => ['out_mode', '!platform']],
                    ['key' => 'reply_to', 'type' => 'email', 'label' => __('Reply to'), 'default' => '', 'showWhen' => ['out_mode', '!platform']],
                ]],
                ['title' => __('Restrictions'), 'help' => __('Useful for test and acceptance environments: prevent real customers from receiving mail.'), 'fields' => [
                    ['key' => 'allowed', 'type' => 'select', 'label' => __('Send mail to'), 'default' => 'all', 'options' => [
                        ['value' => 'all', 'label' => __('Everyone')],
                        ['value' => 'domains', 'label' => __('Only the domains below')],
                        ['value' => 'none', 'label' => __('Nobody (mail is not sent)')],
                    ]],
                    ['key' => 'domains', 'type' => 'textarea', 'label' => __('Allowed domains'), 'default' => '', 'placeholder' => "example.com\nexample.org", 'showWhen' => ['allowed', 'domains']],
                    ['key' => 'redirect_to', 'type' => 'email', 'label' => __('Redirect disallowed mail to'), 'default' => '', 'placeholder' => __('Empty = do not send')],
                ]],
            ]],

            'land-en-taal' => ['setting' => 'locale.settings', 'sections' => [
                ['title' => __('Country and language'), 'fields' => [
                    ['key' => 'language', 'type' => 'select', 'label' => __('Main language'), 'default' => Locales::installDefault(), 'options' => Locales::supportedOptions(),
                        'help' => __('Language for everyone who does not choose one, and for the default lists of a new environment.')],
                    ['key' => 'languages', 'type' => 'checkboxes', 'label' => __('Also available'), 'default' => [], 'options' => Locales::supportedOptions(),
                        'help' => __('Operators choose from these in their profile, persons in the self-service portal. Nothing ticked: only the main language, without a language choice.')],
                    ['key' => 'timezone', 'type' => 'select', 'label' => __('Time zone'), 'default' => 'Europe/Amsterdam', 'options' => $tz],
                    ['key' => 'week_start', 'type' => 'select', 'label' => __('First day of the week'), 'default' => '1', 'options' => $days],
                    ['key' => 'currency', 'type' => 'select', 'label' => __('Currency (costs, hourly rates)'), 'default' => '€|prefix', 'options' => [
                        ['value' => '€|prefix', 'label' => __('Euro (€ 12.50)')], ['value' => '€|postfix', 'label' => __('Euro (12.50 €)')],
                        ['value' => '$|prefix', 'label' => __('Dollar ($ 12.50)')], ['value' => '£|prefix', 'label' => __('Pound (£ 12.50)')],
                        ['value' => 'CHF|prefix', 'label' => __('Swiss franc (CHF 12.50)')],
                    ]],
                ]],
                ['title' => __('Working hours (for target dates and SLA)'), 'fields' => [
                    ['key' => 'work_days', 'type' => 'checkboxes', 'label' => __('Working days'), 'default' => ['1', '2', '3', '4', '5'], 'options' => $weekdays],
                    ['key' => 'work_start', 'type' => 'time', 'label' => __('Start of working day'), 'default' => '08:30'],
                    ['key' => 'work_end', 'type' => 'time', 'label' => __('End of working day'), 'default' => '17:00'],
                ]],
                ['title' => __('Public holidays and closing days'), 'help' => __('On these days the duration does not count: if the resolution time is 2 working days and Monday is a public holiday, the target date moves one day.'), 'fields' => [
                    ['key' => 'dutch_holidays', 'type' => 'toggle', 'label' => __('Dutch public holidays automatically (New Year, Easter, King\'s Day, Ascension Day, Whitsun, Christmas)'), 'default' => true],
                    ['key' => 'liberation_day', 'type' => 'select', 'label' => __('Liberation Day (5 May)'), 'default' => 'lustrum', 'showWhen' => ['dutch_holidays', 'true'], 'options' => [
                        ['value' => 'never', 'label' => __('Working day')], ['value' => 'lustrum', 'label' => __('Day off every 5 years (2025, 2030, …)')], ['value' => 'always', 'label' => __('Day off every year')],
                    ]],
                    ['key' => 'good_friday', 'type' => 'toggle', 'label' => __('Good Friday off'), 'default' => false, 'showWhen' => ['dutch_holidays', 'true']],
                    ['key' => 'closed_days', 'type' => 'rows', 'label' => __('Own closing days'), 'default' => [], 'columns' => [
                        ['key' => 'date', 'type' => 'date', 'label' => __('Date')],
                        ['key' => 'name', 'type' => 'text', 'label' => __('Description')],
                    ]],
                ]],
            ]],

            'verantwoord-datagebruik' => ['setting' => 'privacy.settings', 'sections' => [
                ['title' => __('Protection of personal data (GDPR)'), 'help' => __('Runs automatically every night. 0 = never.'), 'fields' => [
                    ['key' => 'anonymize_persons_months', 'type' => 'number', 'label' => __('Anonymise archived persons after (months)'), 'default' => 0, 'min' => 0, 'max' => 240],
                    ['key' => 'anonymize_tickets_months', 'type' => 'number', 'label' => __('Anonymise requester details in closed tickets after (months)'), 'default' => 0, 'min' => 0, 'max' => 240],
                ]],
                ['title' => __('Retention periods'), 'help' => __('Runs every night. 0 = never delete. The period counts from closing (tickets) or archiving (relations).'), 'fields' => [
                    ['key' => 'attachment_retention_months', 'type' => 'number', 'label' => __('Delete attachments and screenshots of closed tickets after (months)'), 'default' => 0, 'min' => 0, 'max' => 240],
                    ['key' => 'email_retention_months', 'type' => 'number', 'label' => __('Delete sent and received emails of closed tickets after (months)'), 'default' => 0, 'min' => 0, 'max' => 240],
                    ['key' => 'archived_files_months', 'type' => 'number', 'label' => __('Delete files of archived persons, organisations and sites after (months)'), 'default' => 0, 'min' => 0, 'max' => 240],
                    ['key' => 'audit_retention_months', 'type' => 'number', 'label' => __('Delete audit log entries after (months)'), 'default' => 24, 'min' => 0, 'max' => 240],
                    ['key' => 'portal_visits_enabled', 'type' => 'toggle', 'label' => __('Track use of the self-service portal (for the portal usage reports)'), 'default' => false,
                        'help' => __('Per day per person which parts of the portal were visited, without IP address. Off: nothing is recorded.')],
                    ['key' => 'portal_visits_months', 'type' => 'number', 'label' => __('Delete self-service portal usage (visits per day) after (months)'), 'default' => 12, 'min' => 0, 'max' => 240],
                ]],
                ['title' => __('Attachments'), 'fields' => [
                    ['key' => 'attachment_max_mb', 'type' => 'number', 'label' => __('Maximum size per attachment (MB)'), 'default' => 25, 'min' => 1, 'max' => 200],
                    ['key' => 'attachment_blocked', 'type' => 'text', 'label' => __('Blocked file types'), 'default' => 'exe, bat, cmd, com, js, vbs, ps1, msi, scr'],
                ]],
            ]],

            // Functies aan/uit (zie App\Support\Modules): uit = volledig weg, gegevens blijven bewaard
            'functies' => ['setting' => 'modules.enabled', 'sections' => [
                ['title' => __('Features'), 'help' => __('A disabled feature disappears everywhere: menu, sidebar, search, tickets, home, self-service portal and permissions. Data is kept and comes back when you turn the feature on again.'), 'fields' => [
                    ['key' => 'changes', 'type' => 'toggle', 'label' => __('Change management (changes, activities, change calendar, templates)'), 'default' => true],
                    ['key' => 'problems', 'type' => 'toggle', 'label' => __('Problem management (problems and known errors)'), 'default' => true],
                    ['key' => 'knowledge', 'type' => 'toggle', 'label' => __('Knowledge base (knowledge articles and news)'), 'default' => true],
                    ['key' => 'assets', 'type' => 'toggle', 'label' => __('Asset management (assets and objects on tickets)'), 'default' => true],
                    ['key' => 'contracts', 'type' => 'toggle', 'label' => __('Contract management (contracts with end date, reminder and renewal; agreements such as loans)'), 'default' => false],
                    ['key' => 'tasks', 'type' => 'toggle', 'label' => __('Tasks (operational activities and task series, such as maintenance and checks on a fixed schedule)'), 'default' => false],
                    ['key' => 'mobile', 'type' => 'toggle', 'label' => __('Mobile app (TicketFox Mobile for phone and tablet, push notifications)'), 'default' => true],
                    ['key' => 'portal', 'type' => 'toggle', 'label' => __('Self-service portal (off = login screen goes straight to operators)'), 'default' => true],
                ]],
            ]],

            'takennotificaties' => ['setting' => 'notifications.settings', 'sections' => [
                ['title' => __('Notifications'), 'fields' => [
                    ['key' => 'enabled', 'type' => 'toggle', 'label' => __('Use notifications (bell)'), 'default' => true],
                    ['key' => 'browser', 'type' => 'toggle', 'label' => __('Operators may turn on browser notifications'), 'default' => true],
                    ['key' => 'push', 'type' => 'toggle', 'label' => __('Push notifications on phone and tablet (TicketFox Mobile)'), 'default' => true,
                        'help' => __('Operators turn them on in the app (More → Notifications). By default only during their shift on the planner.')],
                ]],
                ['title' => __('Default for new operators'), 'help' => __('Operators can change this themselves via the bell → Settings.'), 'fields' => [
                    ['key' => 'default_assigned', 'type' => 'toggle', 'label' => __('Ticket assigned to me'), 'default' => true],
                    ['key' => 'default_updated', 'type' => 'toggle', 'label' => __('My ticket updated by someone else'), 'default' => true],
                    ['key' => 'default_group', 'type' => 'toggle', 'label' => __('New ticket in one of my operator groups'), 'default' => false],
                    ['key' => 'default_mention', 'type' => 'toggle', 'label' => __('Someone tags me (@name)'), 'default' => true],
                ]],
            ]],

            'mobiel' => ['setting' => 'mobile.settings', 'sections' => [
                ['title' => __('TicketFox Mobile'), 'help' => __('The app for operators on location (/m), which can also be added to the home screen. Permissions per operator always apply; here you decide what the app allows on top of that.'), 'fields' => [
                    ['key' => 'auto_open', 'type' => 'toggle', 'label' => __('Open the mobile app automatically on a phone'), 'default' => true,
                        'help' => __('Off: open the mobile app via your name at the top right → Mobile view.')],
                ]],
                ['title' => __('Tickets'), 'fields' => [
                    ['key' => 'tickets_create', 'type' => 'toggle', 'label' => __('Create tickets in the app'), 'default' => true],
                    ['key' => 'tickets_swipe', 'type' => 'toggle', 'label' => __('Swipe in the list to pick up or resolve'), 'default' => true],
                ]],
                ['title' => __('Assets'), 'fields' => [
                    ['key' => 'assets_view', 'type' => 'toggle', 'label' => __('View assets in the app'), 'default' => true],
                    ['key' => 'assets_scan', 'type' => 'toggle', 'label' => __('Scan with the camera (QR label or barcode)'), 'default' => true, 'showWhen' => ['assets_view', 'true']],
                    ['key' => 'assets_edit', 'type' => 'toggle', 'label' => __('Edit assets in the app (operational, assign)'), 'default' => true, 'showWhen' => ['assets_view', 'true']],
                    ['key' => 'assets_create', 'type' => 'toggle', 'label' => __('Create assets in the app'), 'default' => false, 'showWhen' => ['assets_view', 'true']],
                ]],
                ['title' => __('Devices'), 'help' => __('After logging in to the app the operator chooses whether it is a personal or shared device.'), 'fields' => [
                    ['key' => 'device_choice', 'type' => 'toggle', 'label' => __('Ask whether it is a personal or shared device'), 'default' => true],
                    ['key' => 'pin', 'type' => 'toggle', 'label' => __('Personal device: stay logged in and unlock with a 6-digit PIN'), 'default' => true, 'showWhen' => ['device_choice', 'true']],
                    ['key' => 'lock_on_open', 'type' => 'toggle', 'label' => __('Personal device: always ask for the PIN when opening the app'), 'default' => true, 'showWhen' => ['pin', 'true']],
                    ['key' => 'lock_minutes', 'type' => 'number', 'label' => __('Personal device: lock after (minutes not used)'), 'default' => 15, 'min' => 1, 'max' => 1440, 'showWhen' => ['pin', 'true']],
                    ['key' => 'shared_minutes', 'type' => 'number', 'label' => __('Shared device: log out after (minutes not used)'), 'default' => 30, 'min' => 5, 'max' => 1440, 'showWhen' => ['device_choice', 'true']],
                ]],
            ]],

            'servicewindows' => ['setting' => 'service_windows', 'sections' => [
                ['title' => __('Service windows'), 'help' => __('Fixed maintenance windows, e.g. for changes and the planner.'), 'fields' => [
                    ['key' => 'windows', 'type' => 'rows', 'label' => __('Service windows'), 'default' => [], 'columns' => [
                        ['key' => 'name', 'type' => 'text', 'label' => __('Name')],
                        ['key' => 'days', 'type' => 'checkboxes', 'label' => __('Days'), 'options' => $weekdays],
                        ['key' => 'from', 'type' => 'time', 'label' => __('From')],
                        ['key' => 'to', 'type' => 'time', 'label' => __('Until')],
                        ['key' => 'default', 'type' => 'toggle', 'label' => __('Default')],
                    ]],
                ]],
            ]],

            // ---------------- Module-instellingen ----------------
            'selfserviceportal' => ['setting' => 'portal.settings', 'sections' => self::portalSections()],
            'wijzigingen-algemeen' => ['setting' => 'changes.general', 'sections' => self::changeSections()],
            'taken-algemeen' => ['setting' => 'tasks.settings', 'sections' => self::taskSections()],
            'contracten' => ['setting' => 'contracts.settings', 'sections' => self::contractSections()],
            'overeenkomsten' => ['setting' => 'agreements.settings', 'sections' => self::agreementSections()],
            'assets-algemeen' => ['setting' => 'assets.settings', 'sections' => [
                ['title' => __('Status of assets'), 'help' => __('With "Determine status automatically" on an asset, it is not operational as long as an open ticket of a chosen type is linked to it (as object or via Links → Assets), and it becomes operational again automatically when that ticket is resolved. "Manual status" on the asset always takes precedence.'), 'fields' => [
                    ['key' => 'status_enabled', 'type' => 'toggle', 'label' => __('Track status of assets (operational / not operational)'), 'default' => true,
                        'help' => __('Off: no status and switch on the asset card and no Status column in the overview.')],
                    ['key' => 'auto_status_enabled', 'type' => 'toggle', 'label' => __('Determine status automatically based on tickets'), 'default' => true, 'showWhen' => ['status_enabled', 'true']],
                    ['key' => 'auto_status_types', 'type' => 'checkboxes', 'label' => __('Ticket types that count as an outage'), 'default' => [], 'showWhen' => ['auto_status_enabled', 'true'],
                        'help' => __('Nothing ticked = "Outage".'),
                        'options' => LookupValue::query()->list('ticket_types')->active()->orderBy('position')->get()->map(fn ($v) => ['value' => (string) $v->id, 'label' => $v->name])->all()],
                ]],
            ]],
            'meldingen-deelmeldingen' => ['setting' => 'tickets.partials', 'sections' => [
                ['title' => __('Planning'), 'help' => __('Sub-tickets split a second-line ticket into parts for other groups.'), 'fields' => [
                    ['key' => 'allow_first_line', 'type' => 'toggle', 'label' => __('Sub-tickets for first-line tickets too'), 'default' => false,
                        'help' => __('By default only for second-line tickets. The sub-tickets themselves are always second-line.')],
                    ['key' => 'duration_id', 'type' => 'select', 'label' => __('Default duration'), 'default' => '',
                        'options' => [['value' => '', 'label' => __('— None (choose yourself) —')], ...LookupValue::query()->list('durations')->active()->get()
                            ->map(fn ($v) => ['value' => (string) $v->id, 'label' => $v->name])->all()]],
                ]],
            ]],
            'kennis-algemeen' => ['setting' => 'knowledge.settings', 'sections' => [
                ['title' => __('Knowledge article numbering'), 'help' => __('For example KI 0001. Existing numbers stay as they are; new knowledge articles count on from the highest number with this prefix (or the start number if that is higher).'), 'fields' => [
                    ['key' => 'number_prefix', 'type' => 'text', 'label' => __('Prefix'), 'default' => 'KI'],
                    ['key' => 'number_space', 'type' => 'toggle', 'label' => __('Space between prefix and number'), 'default' => true],
                    ['key' => 'number_length', 'type' => 'number', 'label' => __('Number of digits'), 'default' => 4, 'min' => 1, 'max' => 10],
                    ['key' => 'number_start', 'type' => 'number', 'label' => __('Start number'), 'default' => 1, 'min' => 1, 'max' => 99999999],
                ]],
                ['title' => __('Status'), 'fields' => [
                    ['key' => 'default_status', 'type' => 'select', 'label' => __('Status of a new knowledge article'), 'default' => 'in_use', 'options' => [
                        ['value' => 'concept', 'label' => __('Draft')], ['value' => 'in_use', 'label' => __('In use')], ['value' => 'review', 'label' => __('Marked for review')],
                    ]],
                    ['key' => 'review_months', 'type' => 'number', 'label' => __('Automatically mark knowledge articles for review if they have not been updated for this long (months, 0 = never)'), 'default' => 0, 'min' => 0, 'max' => 120,
                        'help' => __('"Marked for review" can still be used, but stands out in the overview so the administrator checks it.')],
                ]],
            ]],
            'takenbord' => ['setting' => 'taskboard.settings', 'sections' => [
                ['title' => __('Task board'), 'fields' => [
                    ['key' => 'show_completed', 'type' => 'toggle', 'label' => __('Show resolved tickets'), 'default' => false],
                ]],
            ]],
        ];
    }

    /** Microsoft 365-mailboxen (Mailboxen) om mee te versturen. */
    protected static function microsoftMailboxes(): array
    {
        try {
            return [['value' => '', 'label' => __('— Use the details above —')], ...MailAccount::query()->where('provider', 'microsoft')->orderBy('name')->get()
                ->map(fn ($a) => ['value' => (string) $a->id, 'label' => trim(($a->name ?? '').' ('.$a->mailbox.')')])->all()];
        } catch (\Throwable) {
            return [['value' => '', 'label' => __('— Use the details above —')]];
        }
    }

    /** Instellingen selfserviceportal (keuzelijsten uit de eigen gegevens van de omgeving). */
    protected static function portalSections(): array
    {
        $groups = [['value' => '', 'label' => __('— According to category —')]];
        $types = [['value' => '', 'label' => __('— None —')]];
        $forms = [['value' => '', 'label' => __('— Default: form "Create ticket" —')]];
        $statuses = [['value' => '', 'label' => __('— Do not change —')]];
        $entries = [['value' => '', 'label' => __('— Self-service portal —')]];
        $assetTypes = [];
        try {
            foreach (LookupValue::query()->list('entry_types')->active()->get(['id', 'name']) as $e) {
                $entries[] = ['value' => (string) $e->id, 'label' => $e->name];
            }
            foreach (AssetType::query()->whereNull('archived_at')->orderBy('name')->get(['id', 'name']) as $at) {
                $assetTypes[] = ['value' => (string) $at->id, 'label' => $at->name];
            }
            foreach (LookupValue::query()->list('statuses')->active()->get(['id', 'name']) as $st) {
                $statuses[] = ['value' => (string) $st->id, 'label' => $st->name];
            }
            foreach (OperatorGroup::query()->active()->orderBy('name')->get(['id', 'name']) as $g) {
                $groups[] = ['value' => (string) $g->id, 'label' => $g->name];
            }
            foreach (LookupValue::query()->list('ticket_types')->active()->get(['id', 'name']) as $t) {
                $types[] = ['value' => (string) $t->id, 'label' => $t->name];
            }
            foreach (PortalForm::query()->where('active', true)->whereIn('result', ['ticket1', 'ticket2'])->with('service:id,name')->orderBy('name')->get() as $f) {
                $forms[] = ['value' => (string) $f->id, 'label' => ($f->service?->name ? $f->service->name.' – ' : '').$f->name];
            }
        } catch (\Throwable) {
        }

        return [
            ['title' => __('Self-service portal'), 'fields' => [
                // Aan/uit staat bij Instellingen → Functies (zie App\Support\Modules)
                ['key' => 'access', 'type' => 'select', 'label' => __('Who can log in'), 'default' => 'flag', 'options' => [
                    ['value' => 'flag', 'label' => __('Only persons with "Access to self-service portal"')],
                    ['value' => 'all', 'label' => __('Every person with an email address or portal password')],
                ]],
                ['key' => 'welcome', 'type' => 'textarea', 'label' => __('Welcome text'), 'default' => __('How can we help you?')],
                ['key' => 'login_methods', 'type' => 'select', 'label' => __('Log in with'), 'default' => 'both', 'options' => [
                    ['value' => 'both', 'label' => __('Password and login link by email')],
                    ['value' => 'password', 'label' => __('Password only (login name or email address)')],
                    ['value' => 'link', 'label' => __('Login link by email only')],
                ], 'help' => __('A password is useful for shared accounts (e.g. a customer\'s outage account). You set passwords on the person card, or the user does it themselves in the portal.')],
            ]],
            ['title' => __('New tickets from the portal'), 'fields' => [
                ['key' => 'operator_group_id', 'type' => 'select', 'label' => __('Operator group'), 'default' => '', 'options' => $groups],
                ['key' => 'ticket_type_id', 'type' => 'select', 'label' => __('Ticket type'), 'default' => '', 'options' => $types],
                ['key' => 'entry_type_id', 'type' => 'select', 'label' => __('Entry type'), 'default' => '', 'options' => $entries],
                // Geen vast formulier: welke velden een melding heeft, stel je per formulier in de formulierdesigner in
                ['key' => 'new_ticket_form_id', 'type' => 'select', 'label' => __('Form behind "Create ticket"'), 'default' => '', 'options' => $forms,
                    'help' => __('Which form the requester gets for the "Create ticket" tile and the buttons in the portal. Fields (category, ticket type, object, phone number, attachments) and what is required are set under Self-service portal → Services in the form designer.')],
                ['key' => 'allow_attachments', 'type' => 'toggle', 'label' => __('Add attachments when replying to a ticket'), 'default' => true],
            ]],
            ['title' => __('What the requester sees'), 'fields' => [
                ['key' => 'show_operator', 'type' => 'toggle', 'label' => __('Show the operator\'s name on the ticket'), 'default' => true],
                ['key' => 'show_operator_messages', 'type' => 'toggle', 'label' => __('Show the operator\'s name with messages (otherwise "Service desk")'), 'default' => true],
                ['key' => 'detail_fields', 'type' => 'checkboxes', 'label' => __('Details on the ticket (besides number, status and date)'), 'default' => ['type', 'category', 'object'], 'options' => [
                    ['value' => 'type', 'label' => __('Ticket type')], ['value' => 'category', 'label' => __('Categorisation')], ['value' => 'object', 'label' => __('Object')],
                    ['value' => 'priority', 'label' => __('Priority')], ['value' => 'deadline', 'label' => __('Target date')],
                ]],
                ['key' => 'profile_edit_contact', 'type' => 'toggle', 'label' => __('Requester may change their phone and mobile number in their profile'), 'default' => false],
                ['key' => 'show_organisation_tickets', 'type' => 'toggle', 'label' => __('Also show tickets of colleagues (same organisation)'), 'default' => false],
                ['key' => 'show_major', 'type' => 'toggle', 'label' => __('Show published outages (major incidents)'), 'default' => true],
                ['key' => 'show_knowledge', 'type' => 'toggle', 'label' => __('Show knowledge articles and news'), 'default' => true],
                ['key' => 'show_news', 'type' => 'toggle', 'label' => __('Show news in the menu'), 'default' => true, 'showWhen' => ['show_knowledge', 'true']],
                ['key' => 'show_assets', 'type' => 'toggle', 'label' => __('Show my objects (assigned to the person or their site)'), 'default' => true],
                ['key' => 'asset_types', 'type' => 'checkboxes', 'label' => __('Which object types (nothing ticked = all)'), 'default' => [], 'options' => $assetTypes, 'showWhen' => ['show_assets', 'true']],
                ['key' => 'allow_close', 'type' => 'toggle', 'label' => __('Requester may close their own ticket'), 'default' => true],
            ]],
            ['title' => __('Replies, reopening and closing'), 'help' => __('Which status a ticket gets when the requester replies, reopens or closes it. Choose a status without "on hold" to end on hold.'), 'fields' => [
                ['key' => 'reply_status_id', 'type' => 'select', 'label' => __('Status when the requester replies'), 'default' => '', 'options' => $statuses],
                ['key' => 'reply_status_mail', 'type' => 'toggle', 'label' => __('Also set this status for a reply by email'), 'default' => false,
                    'help' => __('Off: only a reply in the portal sets the status.')],
                ['key' => 'allow_reopen', 'type' => 'toggle', 'label' => __('Requester may reopen a resolved ticket ("Not solved after all")'), 'default' => true],
                ['key' => 'reopen_status_id', 'type' => 'select', 'label' => __('Status when reopening'), 'default' => '', 'options' => array_merge([['value' => '', 'label' => __('— Default (In progress) —')]], array_slice($statuses, 1))],
                ['key' => 'close_status_id', 'type' => 'select', 'label' => __('Status when closed by the requester'), 'default' => '', 'options' => array_merge([['value' => '', 'label' => __('— Default (Closed) —')]], array_slice($statuses, 1))],
            ]],
            ['title' => __('Managers'), 'fields' => [
                ['key' => 'managers_self_approve', 'type' => 'toggle', 'label' => __('Requests from managers do not need extra approval'), 'default' => true],
                ['key' => 'managers_see_team', 'type' => 'toggle', 'label' => __('Managers see the requests of their people (own employees and their site, never another organisation)'), 'default' => true],
            ]],
        ];
    }

    /** Wijzigingsbeheer → Algemeen (registratie, standaardwaarden nieuwe wijziging, goedkeuren van fasen). */
    protected static function changeSections(): array
    {
        $groups = [['value' => '', 'label' => __('— None —')]];
        $coordinators = [['value' => 'self', 'label' => __('The operator who creates the change')], ['value' => '', 'label' => __('— None —')]];
        // Status per fase: keuze uit de opzoeklijst Status wijziging (op naam, zodat het na verversen naar acceptatie blijft kloppen)
        $statuses = [['value' => '', 'label' => __('— Do not change —')]];
        // Standaardstatus per fase: de naam zoals de seeder hem in de hoofdtaal aanmaakte. Taal rechtstreeks uit de
        // instelling (Locales::default() kan hier niet via het schema). Staat alleen de oude Nederlandse naam in de
        // lijst, dan die.
        $language = Locales::settingLanguage() ?? Locales::installDefault();
        $names = [];
        try {
            $names = LookupValue::query()->list('change_statuses')->active()->pluck('name')->all();
        } catch (\Throwable) {
        }
        $default = function (string $source, string $dutch) use ($language, $names): string {
            $name = __($source, [], $language);

            return in_array($name, $names, true) || ! in_array($dutch, $names, true) ? $name : $dutch;
        };
        $defaults = ['request' => $default('Not started', 'Nieuw'), 'busy' => $default('Being handled', 'In behandeling'), 'done' => $default('Carried out', 'Uitgevoerd')];
        try {
            foreach (LookupValue::query()->list('change_statuses')->active()->get(['id', 'name']) as $v) {
                $statuses[] = ['value' => $v->name, 'label' => $v->name];
            }
            // Standaardwaarden altijd geldig, ook als de opzoeklijst ze (nog) niet heeft (dan verandert de status niet)
            foreach (array_unique(array_values($defaults)) as $n) {
                if (! collect($statuses)->contains('value', $n)) {
                    $statuses[] = ['value' => $n, 'label' => __(':name (not in the list)', ['name' => $n])];
                }
            }
            foreach (OperatorGroup::query()->active()->orderBy('name')->get(['id', 'name']) as $g) {
                $groups[] = ['value' => (string) $g->id, 'label' => $g->name];
            }
            foreach (User::query()->active()->orderBy('name')->get(['id', 'name']) as $u) {
                $coordinators[] = ['value' => (string) $u->id, 'label' => $u->name];
            }
        } catch (\Throwable) {
        }

        return [
            ['title' => __('Registration'), 'help' => __('Disabled = the field does not appear anywhere on the card and is not saved.'), 'fields' => [
                ['key' => 'time_registration', 'type' => 'toggle', 'label' => __('Register time spent on changes (time registration)'), 'default' => true],
                ['key' => 'costs_registration', 'type' => 'toggle', 'label' => __('Register costs on changes'), 'default' => true],
                ['key' => 'budget_registration', 'type' => 'toggle', 'label' => __('Register budget (budgeted time and costs)'), 'default' => true],
                ['key' => 'activity_time_registration', 'type' => 'toggle', 'label' => __('Activities: register time spent'), 'default' => true],
            ]],
            ['title' => __('New changes'), 'help' => __('A change template takes precedence over these defaults.'), 'fields' => [
                ['key' => 'evaluation_default', 'type' => 'toggle', 'label' => __('Evaluation phase on by default for extensive changes'), 'default' => true],
                ['key' => 'coordinator', 'type' => 'select', 'label' => __('Default coordinator'), 'default' => 'self', 'options' => $coordinators],
                ['key' => 'operator_group_id', 'type' => 'select', 'label' => __('Default operator group'), 'default' => '', 'options' => $groups],
            ]],
            ['title' => __('Status per phase'), 'help' => __('When a change enters a phase (also when reopening), it gets this status. In between you can change the status yourself. When closing, the status with "Means closed" applies.'), 'fields' => [
                ['key' => 'status_request', 'type' => 'select', 'label' => __('Change request'), 'default' => $defaults['request'], 'options' => $statuses],
                ['key' => 'status_acceptance', 'type' => 'select', 'label' => __('Acceptance'), 'default' => $defaults['busy'], 'options' => $statuses],
                ['key' => 'status_acc_eval', 'type' => 'select', 'label' => __('Acceptance evaluation'), 'default' => $defaults['busy'], 'options' => $statuses],
                ['key' => 'status_progress', 'type' => 'select', 'label' => __('In progress (phase)'), 'default' => $defaults['busy'], 'options' => $statuses],
                ['key' => 'status_evaluation', 'type' => 'select', 'label' => __('Evaluation'), 'default' => $defaults['done'], 'options' => $statuses],
            ]],
            ['title' => __('Approving phases'), 'help' => __('Operators with the permission "Change coordinator" can always approve and reject.'), 'fields' => [
                ['key' => 'approve_coordinator', 'type' => 'toggle', 'label' => __('The coordinator of the change can approve'), 'default' => true],
                ['key' => 'approve_approver', 'type' => 'toggle', 'label' => __('The operator under "Authorisation by" can approve'), 'default' => true],
                ['key' => 'approve_group', 'type' => 'toggle', 'label' => __('Members of the operator group under "Authorisation by" can approve'), 'default' => true],
                ['key' => 'require_activities_done', 'type' => 'toggle', 'label' => __('Only approve a phase when all activities of that phase are done'), 'default' => true],
                ['key' => 'reject_reason', 'type' => 'toggle', 'label' => __('Reason required when rejecting'), 'default' => true],
            ]],
        ];
    }

    protected static function ssoCallback(): string
    {
        try {
            return tenant() ? tenant()->url('/sso/callback') : url('/sso/callback');
        } catch (\Throwable) {
            return '/sso/callback';
        }
    }

    /** Velden van het type "secret" (versleuteld opgeslagen, nooit terug naar het scherm). @return list<string> */
    public static function secretKeys(string $page): array
    {
        return collect(self::all()[$page]['sections'] ?? [])->flatMap(fn ($s) => $s['fields'])->where('type', 'secret')->pluck('key')->all();
    }

    /** Waarden van een schema-pagina, aangevuld met standaardwaarden. */
    /** Overeenkomsten: per assetsoort (en eventueel per organisatie) of er bij uitreiken een overeenkomst nodig is. */
    protected static function agreementSections(): array
    {
        $types = $orgs = $templates = [];
        // Bij een nieuwe omgeving (migraties) bestaan deze tabellen soms nog niet. Niet proberen en de fout opvangen:
        // in PostgreSQL breekt een mislukte query de hele transactie af.
        if (Schema::hasTable('agreement_templates')) {
            $types = AssetType::query()->whereNull('archived_at')->orderBy('name')->get(['id', 'name'])->map(fn ($t) => ['value' => (string) $t->id, 'label' => $t->name])->all();
            $orgs = [['value' => '', 'label' => __('All organisations')], ...Organisation::query()->active()->orderBy('name')->get(['id', 'name'])->map(fn ($o) => ['value' => (string) $o->id, 'label' => $o->name])->all()];
            $templates = [['value' => '', 'label' => __('— First active template —')], ...AgreementTemplate::query()->active()->where('active', true)->orderBy('name')->get(['id', 'name'])->map(fn ($t) => ['value' => (string) $t->id, 'label' => $t->name])->all()];
        }

        return [
            ['title' => __('When is an agreement required'), 'help' => __('Assigning to a person is always possible. When handing out on the asset card the rule applies: Warn = a message, but handing out is allowed; Required = hand out only once the agreement has been signed. A rule for an organisation takes precedence over the rule for all organisations.'), 'fields' => [
                ['key' => 'rules', 'type' => 'rows', 'label' => __('Rules'), 'default' => [], 'columns' => [
                    ['key' => 'asset_type', 'type' => 'select', 'label' => __('Asset type'), 'options' => $types],
                    ['key' => 'organisation', 'type' => 'select', 'label' => __('Organisation'), 'options' => $orgs],
                    ['key' => 'mode', 'type' => 'select', 'label' => __('Agreement on hand-out'), 'options' => [
                        ['value' => 'none', 'label' => __('None')], ['value' => 'warn', 'label' => __('Warn')], ['value' => 'required', 'label' => __('Required')],
                    ]],
                    ['key' => 'template', 'type' => 'select', 'label' => __('Template'), 'options' => $templates],
                ]],
            ]],
            ['title' => __('Bundling'), 'fields' => [
                ['key' => 'bundle_minutes', 'type' => 'number', 'label' => __('Assets assigned to the same person within this many minutes, in one agreement'), 'default' => 15, 'min' => 0, 'max' => 1440],
            ]],
        ];
    }

    /** Taken: vooruit plannen van reeksen, afronden en bestede tijd. */
    protected static function taskSections(): array
    {
        $statuses = [['value' => '', 'label' => __('— None —')]];
        if (Schema::hasTable('lookup_values')) {
            foreach (LookupValue::query()->list('task_statuses')->active()->get(['id', 'name']) as $v) {
                $statuses[] = ['value' => (string) $v->id, 'label' => $v->name];
            }
        }

        return [
            ['title' => trans_choice('Task series|Task series', 2), 'help' => __('When a series is activated and every night after that, the tasks of the series are created in advance, so they appear in the work queue, on the task board and on the planner. A task is never created twice.'), 'fields' => [
                ['key' => 'plan_ahead_months', 'type' => 'number', 'label' => __('Create tasks in advance (months)'), 'default' => 12, 'min' => 1, 'max' => 36],
            ]],
            ['title' => __('New tasks'), 'fields' => [
                ['key' => 'default_status_id', 'type' => 'select', 'label' => __('Status of a new task'), 'default' => '', 'options' => $statuses],
                ['key' => 'default_duration', 'type' => 'number', 'label' => __('Default duration of a new task (minutes)'), 'default' => 60, 'min' => 5, 'max' => 100000],
                ['key' => 'categories', 'type' => 'toggle', 'label' => __('Category and subcategory on the task'), 'default' => true],
            ]],
            ['title' => __('Completing'), 'help' => __('A task is completed as Done, Skipped or Deviation.'), 'fields' => [
                ['key' => 'reason_done', 'type' => 'toggle', 'label' => __('Reason required for Done'), 'default' => false],
                ['key' => 'reason_skipped', 'type' => 'toggle', 'label' => __('Reason required for Skipped'), 'default' => true],
                ['key' => 'reason_anomaly', 'type' => 'toggle', 'label' => __('Reason required for Deviation'), 'default' => true],
            ]],
            ['title' => __('Time spent'), 'fields' => [
                ['key' => 'time_registration', 'type' => 'toggle', 'label' => __('Register time spent on tasks'), 'default' => true],
                ['key' => 'time_ask_complete', 'type' => 'toggle', 'label' => __('Ask when completing'), 'default' => false, 'showWhen' => ['time_registration', 'true']],
                ['key' => 'time_ask_status', 'type' => 'toggle', 'label' => __('Ask when changing status'), 'default' => false, 'showWhen' => ['time_registration', 'true']],
                ['key' => 'time_required', 'type' => 'toggle', 'label' => __('Time spent required when asked'), 'default' => false, 'showWhen' => ['time_registration', 'true']],
                ['key' => 'time_reason', 'type' => 'toggle', 'label' => __('Ask for a reason with the time spent'), 'default' => false, 'showWhen' => ['time_registration', 'true']],
            ]],
        ];
    }

    /** Contractbeheer: standaard voor de herinneringsmelding (per contract aan te passen). */
    protected static function contractSections(): array
    {
        $groups = [['value' => '', 'label' => __('— Default group of the line —')]];
        try {
            foreach (OperatorGroup::query()->active()->orderBy('name')->get(['id', 'name']) as $g) {
                $groups[] = ['value' => (string) $g->id, 'label' => $g->name];
            }
        } catch (\Throwable) {
        }

        return [
            ['title' => __('Reminder'), 'help' => __('Before the notice date (or the end date if there is no notice period), TicketFox creates a ticket so you can renew or cancel in time.'), 'fields' => [
                ['key' => 'remind_days', 'type' => 'number', 'label' => __('Reminder (days in advance)'), 'default' => 60, 'min' => 0, 'max' => 730],
                ['key' => 'line', 'type' => 'select', 'label' => __('Line of the reminder ticket'), 'default' => '1', 'options' => [['value' => '1', 'label' => __('First-line')], ['value' => '2', 'label' => __('Second-line')]]],
                ['key' => 'operator_group_id', 'type' => 'select', 'label' => __('Operator group'), 'default' => '', 'options' => $groups],
            ]],
            ['title' => __('Overview'), 'fields' => [
                ['key' => 'soon_days', 'type' => 'number', 'label' => __('"Expires soon": end date within (days)'), 'default' => 90, 'min' => 1, 'max' => 730],
            ]],
        ];
    }

    public static function values(string $page): array
    {
        $schema = self::all()[$page] ?? null;
        if (! $schema) {
            return [];
        }
        $defaults = [];
        foreach ($schema['sections'] as $s) {
            foreach ($s['fields'] as $f) {
                $defaults[$f['key']] = $f['default'] ?? null;
            }
        }

        return array_replace($defaults, (array) Setting::get($schema['setting'], []));
    }

    /** Validatieregels uit het schema. */
    public static function rules(string $page): array
    {
        $rules = [];
        foreach (self::all()[$page]['sections'] as $s) {
            foreach ($s['fields'] as $f) {
                $rules[$f['key']] = self::fieldRules($f);
                if ($f['type'] === 'checkboxes') {
                    $rules[$f['key'].'.*'] = [Rule::in(array_column($f['options'], 'value'))];
                }
                if ($f['type'] === 'rows') {
                    foreach ($f['columns'] as $c) {
                        $rules["{$f['key']}.*.{$c['key']}"] = self::fieldRules($c);
                    }
                }
            }
        }

        return $rules;
    }

    protected static function fieldRules(array $f): array
    {
        return match ($f['type']) {
            'toggle' => ['boolean'],
            'number' => ['required', 'integer', 'min:'.($f['min'] ?? 0), 'max:'.($f['max'] ?? 999999)],
            'select' => [in_array('', array_column($f['options'], 'value'), true) ? 'nullable' : 'required', Rule::in(array_column($f['options'], 'value'))],
            'email' => ['nullable', 'email', 'max:150'],
            'time' => ['required', 'date_format:H:i'],
            'checkboxes', 'rows' => ['array'],
            'textarea' => ['nullable', 'string', 'max:5000'],
            'secret' => ['nullable', 'string', 'max:2000'],
            default => ['nullable', 'string', 'max:255'],
        };
    }

    /** Schema zonder serverwaarden (voor het scherm). */
    public static function forScreen(string $page): array
    {
        return self::all()[$page]['sections'];
    }
}
