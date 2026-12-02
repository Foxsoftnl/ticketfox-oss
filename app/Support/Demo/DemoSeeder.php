<?php

namespace App\Support\Demo;

use App\Actions\Tenants\SeedAssetDefaults;
use App\Actions\Tenants\SeedDefaultLists;
use App\Actions\Tenants\SeedTenantDefaults;
use App\Models\Asset;
use App\Models\AssetField;
use App\Models\AssetType;
use App\Models\Category;
use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\Contract;
use App\Models\KnowledgeFolder;
use App\Models\KnowledgeItem;
use App\Models\Location;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Organisation;
use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\PortalForm;
use App\Models\PortalService;
use App\Models\PortalTile;
use App\Models\Problem;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AssetService;
use App\Services\ChangeService;
use App\Services\ProblemService;
use App\Services\TaskService;
use App\Services\TicketService;
use App\Support\Modules;
use App\Support\Permissions;
use App\Support\PortalStarterForm;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;

/**
 * Voorbeeldgegevens voor een demo-omgeving (schermafdrukken, uitproberen): het fictieve bedrijf "Acme Corporation"
 * met vestigingen, personen, behandelaars, meldingen, wijzigingen, problemen, assets, kennisitems, taken en een contract.
 *
 * Alles gaat via de gewone services (TicketService, ChangeService, …), zodat nummers, geschiedenis en tijdlijnen kloppen.
 * Met Carbon::setTestNow "reizen" we terug in de tijd: elke kaart krijgt een datum in de afgelopen weken en de
 * nummers horen bij die datum. Draait binnen de tenant-context.
 *
 * Teksten in de gegevens zijn Engels (hoofdtaal en); namen en adressen zijn verzonnen (@acme.example).
 */
class DemoSeeder
{
    public const LOGIN = 'demo@acme.example';

    protected string $locale;

    protected Carbon $realNow;

    /** @var array<string, User> */
    protected array $ops = [];

    /** @var array<string, OperatorGroup> */
    protected array $groups = [];

    /** @var array<string, Person> */
    protected array $people = [];

    /** @var array<string, Location> */
    protected array $sites = [];

    /** @var array<string, Category> sleutel "Categorie" of "Categorie/Subcategorie" */
    protected array $cats = [];

    /** @var array<string, Asset> */
    protected array $assets = [];

    /** @var array<string, Ticket> */
    protected array $tickets = [];

    /** @var array<string, Supplier> */
    protected array $suppliers = [];

    /** @var array<string, KnowledgeItem> */
    protected array $knowledge = [];

    /** @var array<string, string> mooie voorbeeldnummers voor het overzicht */
    public array $examples = [];

    /**
     * @return array{password: string, examples: array<string, string>}
     */
    public function run(string $locale, ?string $password = null): array
    {
        $this->locale = $locale;
        $this->realNow = Carbon::now();
        App::setLocale($locale);

        try {
            $this->basics();
            $password = $this->operators($password);
            $this->organisation();
            $this->categories();
            $this->suppliers();
            $this->assets();
            $this->knowledge();
            $this->tickets();
            $this->problems();
            $this->changes();
            $this->tasks();
            $this->contracts();
            $this->portal();
        } finally {
            Carbon::setTestNow();
        }

        return ['password' => $password, 'examples' => $this->examples];
    }

    /* ------------------------------------------------------------------ Hulpjes */

    /** Datum X werkdagen-ish geleden op een tijdstip; weekend schuift naar vrijdag. */
    protected function day(int $daysAgo, string $time): Carbon
    {
        [$h, $m] = array_map('intval', explode(':', $time));
        $at = $this->realNow->copy()->subDays($daysAgo)->setTime($h, $m);
        while ($at->isWeekend()) {
            $at->subDay();
        }

        return $at->min($this->realNow->copy()->subMinutes(1));
    }

    /** Tijdstip: [dagen, 'HH:MM'] of ['min', minuten geleden]. */
    protected function when(array $at): Carbon
    {
        return $at[0] === 'min' ? $this->realNow->copy()->subMinutes((int) $at[1]) : $this->day((int) $at[0], (string) $at[1]);
    }

    /** "Nu" verzetten (nooit voorbij het echte nu). */
    protected function travel(CarbonInterface $at): Carbon
    {
        $at = Carbon::instance($at)->min($this->realNow->copy()->subSeconds(30));
        Carbon::setTestNow($at);

        return $at;
    }

    protected function future(int $days, string $time): Carbon
    {
        [$h, $m] = array_map('intval', explode(':', $time));
        $at = $this->realNow->copy()->addDays($days)->setTime($h, $m);
        while ($at->isWeekend()) {
            $at->addDay();
        }

        return $at;
    }

    /** Id van een waarde in een opzoeklijst op (Engelse) naam; anders de eerste actieve waarde. */
    protected function lv(string $list, ?string $name): ?int
    {
        if ($name === null) {
            return null;
        }
        $q = fn () => LookupValue::query()->where('list', $list)->whereNull('archived_at');

        return $q()->where('name', __($name, [], $this->locale))->value('id')
            ?? $q()->where('name', $name)->value('id')
            ?? $q()->orderBy('position')->value('id');
    }

    protected function html(string $text): string
    {
        return collect(preg_split("/\n{2,}/", trim($text)))
            ->map(fn ($p) => str_starts_with($p, '<') ? $p : '<p>'.nl2br(e($p), false).'</p>')
            ->implode('');
    }

    /* ------------------------------------------------------------------ Inrichting */

    protected function basics(): void
    {
        // Standaardlijsten (lege lijsten vullen) en de standaard assetsjablonen
        app(SeedDefaultLists::class)($this->locale);
        app(SeedAssetDefaults::class)($this->locale);

        // Alle functies aan voor de schermafdrukken (nieuwe functies staan standaard uit)
        Setting::put(Modules::SETTING, collect(Modules::ALL)->map(fn () => true)->all());
        Modules::flush();

        // Hoofdtaal + standaard huisstijl
        Setting::put('locale.settings', ['language' => $this->locale] + (array) (Setting::get('locale.settings', []) ?? []));
        // Meldingen met tijdregistratie zien er op een schermafdruk completer uit
        Setting::put('tickets.general', ['time_registration' => true] + (array) (Setting::get('tickets.general', []) ?? []));
    }

    protected function operators(?string $password): string
    {
        $t = fn (string $s) => __($s, [], $this->locale);
        $admin = PermissionGroup::firstOrCreate(['name' => PermissionGroup::SAAS_ADMIN], ['permissions' => Permissions::all()]);
        $rights = PermissionGroup::firstOrCreate(['name' => 'IT operators'], ['permissions' => Permissions::all()]);

        // De twee standaardbakken van een nieuwe omgeving hernoemen; anders nieuw
        $rename = function (string $default, string $name, array $tasks): OperatorGroup {
            $g = OperatorGroup::query()->where('name', __($default, [], $this->locale))->first()
                ?? OperatorGroup::query()->firstOrNew(['name' => $name]);
            $g->fill(['name' => $name, 'tasks' => $tasks])->save();

            return $g;
        };
        $this->groups['sd'] = $rename('1st-line tickets', 'Service desk', ['first_line', 'second_line', 'knowledge', 'tasks']);
        $this->groups['wp'] = $rename('2nd-line tickets', 'Workplace', ['second_line', 'changes', 'problems', 'tasks']);
        $this->groups['infra'] = OperatorGroup::firstOrCreate(['name' => 'Infrastructure'], ['tasks' => ['second_line', 'changes', 'problems', 'tasks']]);
        $this->groups['sd']->update(['email' => 'servicedesk@acme.example', 'phone' => '+44 161 555 0100']);
        foreach ($this->groups as $g) {
            $g->permissionGroups()->syncWithoutDetaching([$rights->id]);
        }

        $password ??= SeedTenantDefaults::password();
        $make = function (string $key, string $name, string $email, array $groups, ?string $pw = null) {
            $user = new User;
            $user->forceFill([
                'name' => $name, 'email' => $email, 'password' => $pw ?? SeedTenantDefaults::password(),
                'email_verified_at' => now(), 'can_login' => true, 'tasks' => array_keys(User::TASKS),
                'preferences' => ['language' => $this->locale], 'phone' => '+44 161 555 01'.str_pad((string) (count($this->ops) + 10), 2, '0', STR_PAD_LEFT),
            ])->save();
            foreach ($groups as $g) {
                $this->groups[$g]->operators()->syncWithoutDetaching([$user->id]);
            }
            $this->ops[$key] = $user;
        };
        // Het inlogaccount is zelf een van de behandelaars: dan staat er op een schermafdruk ook werk "op mijn naam"
        $make('emma', 'Emma Clarke', self::LOGIN, ['sd', 'wp', 'infra'], $password);
        $this->ops['emma']->permissionGroups()->syncWithoutDetaching([$admin->id]);
        $make('liam', 'Liam Patel', 'liam.patel@acme.example', ['sd']);
        $make('olivia', 'Olivia Bennett', 'olivia.bennett@acme.example', ['wp']);
        $make('grace', 'Grace Kim', 'grace.kim@acme.example', ['wp']);
        $make('noah', 'Noah Fischer', 'noah.fischer@acme.example', ['infra']);

        return $password;
    }

    protected function organisation(): void
    {
        $org = Organisation::create([
            'name' => 'Acme Corporation', 'number' => 'ACME', 'is_own' => true, 'phone' => '+44 161 555 0000',
            'email' => 'info@acme.example', 'website' => 'https://www.acme.example', 'street' => '1 Riverside Park',
            'postcode' => 'M1 0AA', 'city' => 'Manchester', 'country' => 'United Kingdom',
        ]);
        foreach ([
            'man' => ['Manchester Head Office', '1 Riverside Park', 'M1 0AA', 'Manchester', '+44 161 555 0000'],
            'lds' => ['Leeds Office', '20 Station Square', 'LS1 0AA', 'Leeds', '+44 113 555 0200'],
            'brs' => ['Bristol Distribution Centre', 'Unit 7, Harbour Trade Park', 'BS1 0AA', 'Bristol', '+44 117 555 0300'],
        ] as $key => [$name, $street, $postcode, $city, $phone]) {
            $this->sites[$key] = Location::create(['organisation_id' => $org->id, 'name' => $name, 'street' => $street,
                'postcode' => $postcode, 'city' => $city, 'phone' => $phone]);
        }

        $people = [
            'owen' => ['Owen', 'Price', 'Management', 'Managing director', 'man', true],
            'katie' => ['Katie', 'Walsh', 'Management', 'Office manager', 'man', false],
            'hannah' => ['Hannah', 'Brooks', 'Human Resources', 'HR advisor', 'man', false],
            'zoe' => ['Zoe', 'Campbell', 'Human Resources', 'Recruiter', 'man', false],
            'daniel' => ['Daniel', 'Hughes', 'Finance', 'Financial controller', 'man', true],
            'priya' => ['Priya', 'Shah', 'Finance', 'Accounts payable clerk', 'man', false],
            'laura' => ['Laura', 'Jenkins', 'Marketing', 'Marketing specialist', 'man', false],
            'marcus' => ['Marcus', 'Reid', 'Sales', 'Sales director', 'lds', true],
            'tom' => ['Tom', 'Gallagher', 'Sales', 'Account manager', 'lds', false],
            'chloe' => ['Chloe', 'Martin', 'Sales', 'Sales coordinator', 'lds', false],
            'megan' => ['Megan', 'Lloyd', 'Customer Service', 'Team lead customer service', 'lds', true],
            'arjun' => ['Arjun', 'Mehta', 'Customer Service', 'Customer service agent', 'lds', false],
            'ben' => ['Ben', 'Okafor', 'Logistics', 'Warehouse supervisor', 'brs', true],
            'ellie' => ['Ellie', 'Fraser', 'Logistics', 'Logistics planner', 'brs', false],
            'ryan' => ['Ryan', 'Cole', 'Logistics', 'Warehouse operative', 'brs', false],
            'lucas' => ['Lucas', 'Wright', 'Finance', 'Junior accountant', 'man', false],
        ];
        $i = 0;
        foreach ($people as $key => [$first, $last, $dept, $job, $site, $manager]) {
            $i++;
            $this->people[$key] = Person::create([
                'type' => 'employee', 'first_name' => $first, 'last_name' => $last, 'initials' => $first[0].'.',
                'email' => strtolower($first.'.'.$last).'@acme.example', 'phone' => substr((string) $this->sites[$site]->phone, 0, -4).str_pad((string) (100 + $i * 7), 4, '0', STR_PAD_LEFT),
                'mobile' => '+44 7700 900'.str_pad((string) ($i * 37 % 1000), 3, '0', STR_PAD_LEFT),
                'job_title' => $job, 'department' => $dept, 'organisation_id' => $org->id, 'location_id' => $this->sites[$site]->id,
                'network_login' => strtolower($first[0].$last), 'ssp_access' => true, 'is_requester' => true, 'is_manager' => $manager,
                'language' => $this->locale,
                // Nieuwe medewerker begint volgende week
                'employment_start' => $key === 'lucas' ? $this->future(5, '09:00')->toDateString() : $this->realNow->copy()->subYears(1 + $i % 6)->subDays($i * 23)->toDateString(),
            ]);
        }
        foreach (['katie', 'hannah', 'zoe', 'daniel', 'priya', 'laura'] as $k) {
            $this->people[$k]->update(['manager_id' => $this->people['owen']->id]);
        }
        foreach (['tom', 'chloe'] as $k) {
            $this->people[$k]->update(['manager_id' => $this->people['marcus']->id]);
        }
        $this->people['arjun']->update(['manager_id' => $this->people['megan']->id]);
        foreach (['ellie', 'ryan'] as $k) {
            $this->people[$k]->update(['manager_id' => $this->people['ben']->id]);
        }
        $this->people['lucas']->update(['manager_id' => $this->people['daniel']->id]);
        $megan = $this->people['megan']->fresh();
        $this->examples['person'] = trim(($megan->number ? $megan->number.' ' : '').$megan->display_name);
    }

    protected function categories(): void
    {
        $tree = [
            'Hardware' => ['wp', ['Laptop / PC', 'Monitor', 'Printer', 'Mobile phone'], 'laptop, pc, computer, monitor, screen, printer, toner, phone, keyboard, mouse'],
            'Software' => ['wp', ['Microsoft 365', 'Business applications', 'Installation request'], 'outlook, teams, excel, word, office, install, software'],
            'Accounts & access' => ['wp', ['Password / login', 'Permissions', 'Joiners & leavers'], 'password, login, locked, account, access, permission, new employee'],
            'Network' => ['infra', ['VPN', 'Wi-Fi', 'Internet'], 'vpn, wifi, wi-fi, internet, network, connection'],
        ];
        $pos = 0;
        foreach ($tree as $name => [$second, $subs, $keywords]) {
            $parent = Category::create(['name' => $name, 'position' => $pos++, 'keywords' => $keywords,
                'first_line_group_id' => $this->groups['sd']->id, 'second_line_group_id' => $this->groups[$second]->id]);
            $this->cats[$name] = $parent;
            foreach ($subs as $i => $sub) {
                $this->cats["{$name}/{$sub}"] = Category::create(['name' => $sub, 'parent_id' => $parent->id, 'position' => $i]);
            }
        }
    }

    protected function suppliers(): void
    {
        $this->suppliers['northwind'] = Supplier::create(['name' => 'Northwind IT Supplies', 'specification' => 'Hardware and maintenance',
            'phone' => '+44 20 5550 1234', 'email' => 'support@northwind.example', 'website' => 'https://www.northwind.example',
            'street' => 'Commerce Road', 'house_number' => '15', 'postcode' => 'EC1A 0AA', 'city' => 'London', 'country' => 'United Kingdom',
            'for_first_line' => true, 'for_second_line' => true, 'for_changes' => true]);
        $this->suppliers['fabrikam'] = Supplier::create(['name' => 'Fabrikam Networks', 'specification' => 'Network, firewall and internet connection',
            'phone' => '+44 20 5550 5678', 'email' => 'noc@fabrikam.example', 'website' => 'https://www.fabrikam.example',
            'city' => 'Birmingham', 'country' => 'United Kingdom', 'for_second_line' => true, 'for_changes' => true]);
        $this->suppliers['contoso'] = Supplier::create(['name' => 'Contoso Software', 'specification' => 'Software licences',
            'email' => 'licensing@contoso.example', 'website' => 'https://www.contoso.example', 'city' => 'Reading', 'country' => 'United Kingdom']);
    }

    /* ------------------------------------------------------------------ Assets */

    protected function assets(): void
    {
        $this->travel($this->day(24, '10:00'));
        $user = $this->ops['olivia'];
        $service = app(AssetService::class);
        $type = fn (string $name) => AssetType::query()->where('name', __($name, [], $this->locale))->first();
        // Servers: eigen sjabloon (zelfde velden als de standaardsjablonen)
        $server = AssetType::firstOrCreate(['name' => 'Server'], [
            'icon' => 'server', 'number_prefix' => 'SRV-', 'number_length' => 3, 'number_next' => 1, 'auto_number' => true,
            'summary_fields' => ['naam', 'type'],
            'layout' => AssetType::normalizeLayout([['title' => __('Specifications', [], $this->locale), 'fields' => array_map(
                fn ($k) => ['key' => $k, 'required' => $k === 'naam'], ['naam', 'merk', 'type', 'serienummer', 'ip_adres', 'garantie_tot', 'leverancier'])]]),
        ]);
        $owned = __('Owned', [], $this->locale);
        $lease = __('Lease', [], $this->locale);
        $fin = fn (string $date, int $price, string $warranty, string $eig) => ['aanschafdatum' => $date, 'aankoopbedrag' => $price,
            'garantie_tot' => $warranty, 'eigendom' => $eig, 'leverancier' => 'Northwind IT Supplies'];

        $rows = [
            // sleutel, soort, gegevens, toewijzing [person|location, sleutel]
            ['lt-daniel', 'PC / laptop', ['naam' => 'ACME-LT-014', 'merk' => 'Dell', 'type' => 'Latitude 5440', 'serienummer' => '7HQ2KX3', 'besturingssysteem' => 'Windows 11', 'ip_adres' => 'DHCP'] + $fin('2025-03-12', 1240, '2028-03-12', $lease), ['person', 'daniel']],
            ['lt-priya', 'PC / laptop', ['naam' => 'ACME-LT-015', 'merk' => 'Dell', 'type' => 'Latitude 5440', 'serienummer' => '9JQ2KX3', 'besturingssysteem' => 'Windows 11'] + $fin('2025-03-12', 1240, '2028-03-12', $lease), ['person', 'priya']],
            ['lt-tom', 'PC / laptop', ['naam' => 'ACME-LT-021', 'merk' => 'Lenovo', 'type' => 'ThinkPad T14 Gen 4', 'serienummer' => 'PF4BQ7Z1', 'besturingssysteem' => 'Windows 11'] + $fin('2024-09-02', 1385, '2027-09-02', $owned), ['person', 'tom']],
            ['lt-chloe', 'PC / laptop', ['naam' => 'ACME-LT-022', 'merk' => 'Lenovo', 'type' => 'ThinkPad T14 Gen 4', 'serienummer' => 'PF4BQ8A2', 'besturingssysteem' => 'Windows 11'] + $fin('2024-09-02', 1385, '2027-09-02', $owned), ['person', 'chloe']],
            ['lt-laura', 'PC / laptop', ['naam' => 'ACME-MB-003', 'merk' => 'Apple', 'type' => 'MacBook Pro 14"', 'serienummer' => 'C02FK3MLQ6L4', 'besturingssysteem' => 'macOS'] + $fin('2025-01-20', 2149, '2026-01-20', $owned), ['person', 'laura']],
            ['lt-hannah', 'PC / laptop', ['naam' => 'ACME-LT-009', 'merk' => 'HP', 'type' => 'EliteBook 840 G10', 'serienummer' => '5CG3281KXT', 'besturingssysteem' => 'Windows 11'] + $fin('2023-11-15', 1290, '2026-11-15', $owned), ['person', 'hannah']],
            ['lt-megan', 'PC / laptop', ['naam' => 'ACME-LT-018', 'merk' => 'Dell', 'type' => 'Latitude 5440', 'serienummer' => '3KQ2KX3', 'besturingssysteem' => 'Windows 11'] + $fin('2025-03-12', 1240, '2028-03-12', $lease), ['person', 'megan']],
            ['lt-zoe', 'PC / laptop', ['naam' => 'ACME-LT-011', 'merk' => 'Dell', 'type' => 'Latitude 5430', 'serienummer' => '1BX8JW3', 'besturingssysteem' => 'Windows 11'] + $fin('2023-06-05', 1150, '2026-06-05', $lease), ['person', 'zoe']],
            ['lt-spare', 'PC / laptop', ['naam' => 'ACME-LT-024', 'merk' => 'Dell', 'type' => 'Latitude 5450', 'serienummer' => '4PL7MZ4', 'besturingssysteem' => 'Windows 11'] + $fin('2026-11-10', 1295, '2029-11-10', $lease), ['location', 'man']],
            ['mon-daniel', 'Monitor', ['merk' => 'Dell', 'type' => 'P2723D', 'serienummer' => 'CN-0P27-3341', 'schermgrootte' => 27] + $fin('2025-03-12', 289, '2028-03-12', $owned), ['person', 'daniel']],
            ['mon-owen', 'Monitor', ['merk' => 'Dell', 'type' => 'U2724D', 'serienummer' => 'CN-0U27-8812', 'schermgrootte' => 27] + $fin('2024-02-01', 449, '2027-02-01', $owned), ['person', 'owen']],
            ['mon-laura', 'Monitor', ['merk' => 'Samsung', 'type' => 'ViewFinity S8 27"', 'serienummer' => 'H4ZW700312', 'schermgrootte' => 27] + $fin('2025-05-06', 339, '2027-05-06', $owned), ['person', 'laura']],
            ['mon-spare', 'Monitor', ['merk' => 'Dell', 'type' => 'P2423D', 'serienummer' => 'CN-0P24-1190', 'schermgrootte' => 24] + $fin('2024-02-01', 219, '2027-02-01', $owned), ['location', 'man']],
            ['ph-marcus', 'Mobile phone', ['merk' => 'Apple', 'type' => 'iPhone 15', 'serienummer' => 'F2LXK9P0Q1', 'imei' => '356789104523871', 'telefoonnummer' => '+44 7700 900412', 'besturingssysteem' => 'iOS'] + $fin('2024-10-01', 869, '2026-10-01', $lease), ['person', 'marcus']],
            ['ph-ben', 'Mobile phone', ['merk' => 'Samsung', 'type' => 'Galaxy A55', 'serienummer' => 'R58W31ABC2D', 'imei' => '352094117788014', 'telefoonnummer' => '+44 7700 900518', 'besturingssysteem' => 'Android'] + $fin('2025-04-14', 439, '2027-04-14', $lease), ['person', 'ben']],
            ['ph-owen', 'Mobile phone', ['merk' => 'Apple', 'type' => 'iPhone 14', 'serienummer' => 'G6TYH2K8P3', 'imei' => '353912110094552', 'telefoonnummer' => '+44 7700 900101', 'besturingssysteem' => 'iOS'] + $fin('2023-09-25', 799, '2025-09-25', $lease), ['person', 'owen']],
            ['pr-man', 'Printer', ['naam' => 'PRN-MAN-2F', 'merk' => 'HP', 'type' => 'Color LaserJet Pro MFP 4302fdw', 'serienummer' => 'VNB3R12345', 'ip_adres' => '10.10.20.31'] + $fin('2024-01-10', 699, '2027-01-10', $owned), ['location', 'man']],
            ['pr-brs', 'Printer', ['naam' => 'PRN-BRS-LABEL1', 'merk' => 'Brother', 'type' => 'TD-4550DNWB label printer', 'serienummer' => 'E78213K5N44', 'ip_adres' => '10.30.20.15'] + $fin('2024-06-18', 529, '2026-06-18', $owned), ['location', 'brs']],
            ['net-fw', 'Network device', ['naam' => 'ACME-FW01', 'merk' => 'Cisco', 'type' => 'Meraki MX85', 'serienummer' => 'Q2YN-4K7B-82XH', 'ip_adres' => '10.10.0.1'] + $fin('2024-03-04', 2950, '2029-03-04', $owned), ['location', 'man']],
            ['net-ap', 'Network device', ['naam' => 'LDS-AP-01', 'merk' => 'Ubiquiti', 'type' => 'UniFi AP AC Pro', 'serienummer' => '788A20C1D2E3', 'ip_adres' => '10.20.0.21'] + $fin('2019-08-12', 149, '2021-08-12', $owned), ['location', 'lds']],
            ['srv-erp', $server, ['naam' => 'ACME-ERP01', 'merk' => 'Dell', 'type' => 'PowerEdge R650', 'serienummer' => '8RT4KZ3', 'ip_adres' => '10.10.1.10', 'garantie_tot' => '2027-05-31', 'leverancier' => 'Northwind IT Supplies'], ['location', 'man']],
            ['srv-fs', $server, ['naam' => 'ACME-FS01', 'merk' => 'Dell', 'type' => 'PowerEdge R450', 'serienummer' => '2MN7QZ3', 'ip_adres' => '10.10.1.20', 'garantie_tot' => '2026-02-28', 'leverancier' => 'Northwind IT Supplies'], ['location', 'man']],
            ['lic-m365', 'Software licence', ['naam' => 'Microsoft 365 Business Premium', 'versie' => '2026', 'aantal_licenties' => 60, 'verloopt_op' => $this->realNow->copy()->addMonths(7)->startOfMonth()->toDateString(), 'leverancier' => 'Contoso Software'], ['organisation', null]],
            ['lic-acrobat', 'Software licence', ['naam' => 'Adobe Acrobat Pro', 'versie' => '2025', 'aantal_licenties' => 5, 'verloopt_op' => $this->realNow->copy()->addMonths(3)->startOfMonth()->toDateString(), 'leverancier' => 'Contoso Software'], ['organisation', null]],
        ];

        $orgId = Organisation::query()->where('is_own', true)->value('id');
        foreach ($rows as $i => [$key, $typeName, $data, [$kind, $target]]) {
            $assetType = $typeName instanceof AssetType ? $typeName : $type($typeName);
            if (! $assetType) {
                continue;
            }
            $this->travel($this->day(24, '10:00')->addMinutes($i * 3));
            $asset = $service->save(new Asset(['auto_status' => true, 'operational' => true]), $assetType, ['data' => $this->assetData($assetType, $data)], $user, false);
            $id = match ($kind) {
                'person' => $this->people[$target]->id,
                'location' => $this->sites[$target]->id,
                default => $orgId,
            };
            $service->assign($asset, $kind, $id, $user);
            $this->assets[$key] = $asset;
        }
        $this->examples['asset'] = $this->assets['lt-chloe']->number ?? '';
    }

    /** Alleen velden die het sjabloon kent en geldige keuzes in keuzelijsten (bestaande omgeving met eigen lijsten). */
    protected function assetData(AssetType $type, array $data): array
    {
        $fields = AssetField::query()->whereIn('key', $type->fieldKeys())->get()->keyBy('key');

        $out = [];
        foreach ($data as $key => $value) {
            $field = $fields[$key] ?? null;
            // Leveranciersveld: de naam wordt de leverancierskaart
            if ($field?->type === 'supplier') {
                $value = Supplier::query()->where('name', $value)->value('id');
            }
            if ($field && $value !== null && ($field->type !== 'lookup' || in_array($value, $field->options ?? [], true))) {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    /* ------------------------------------------------------------------ Kennis */

    protected function knowledge(): void
    {
        $this->travel($this->day(22, '14:00'));
        $folders = [];
        foreach (['Accounts and passwords', 'Working remotely', 'Email and calendar', 'Hardware and printing', 'IT procedures'] as $i => $name) {
            $folders[$name] = KnowledgeFolder::create(['name' => $name, 'position' => $i]);
        }
        $items = [
            'password' => ['Accounts and passwords', 'How to reset your password', 'Reset a forgotten or expired password yourself, without calling the service desk.', 'visible', 'password, reset, forgotten, expired, locked, login', <<<'HTML'
<p>You can reset your Acme password yourself, any time of day.</p>
<ol><li>Go to <strong>passwordreset.acme.example</strong> on your phone or any computer.</li><li>Enter your work email address and choose <em>Next</em>.</li><li>Confirm with the code from the Authenticator app or the text message we send to your mobile number.</li><li>Choose a new password: at least 14 characters. A short sentence works well, for example <em>Four blue bikes in the rain</em>.</li></ol>
<p>Your new password works straight away on your laptop, email and Teams. On your phone you may need to enter it again in Outlook.</p>
<h3>Account locked?</h3><p>After 10 wrong attempts your account is locked for 15 minutes. Wait, or call the service desk on +44 161 555 0100.</p>
HTML],
            'vpn' => ['Working remotely', 'Connecting to the VPN from home', 'Use the VPN to reach the file shares and the ERP system when you are not in the office.', 'visible', 'vpn, home, remote, working from home, globalprotect, connection', <<<'HTML'
<p>You only need the VPN for the file shares (S: and P: drives) and the ERP system. Email, Teams and SharePoint work without it.</p>
<ol><li>Click the <strong>Acme VPN</strong> icon in the system tray (bottom right, next to the clock).</li><li>Choose <em>Connect</em> and sign in with your work account.</li><li>Approve the sign-in on your phone.</li></ol>
<h3>The VPN keeps disconnecting</h3><p>We are investigating connection drops for some home workers. Until this is fixed: connect your laptop with a network cable if you can, and make sure your laptop does not go to sleep (Settings → System → Power).</p>
HTML],
            'outlook' => ['Email and calendar', 'Outlook freezes when opening a shared calendar', 'Workaround while we work on a permanent fix.', 'visible', 'outlook, calendar, shared, freezes, not responding, hangs', <<<'HTML'
<p>Some colleagues see Outlook stop responding when they open a calendar that someone shared with them. This is a known error; a fix is planned.</p>
<h3>Workaround</h3><ol><li>Close Outlook (if needed via Task Manager).</li><li>Open shared calendars in <strong>Outlook on the web</strong> (outlook.office.com) or in the <strong>new Outlook</strong> (switch at the top right).</li><li>In classic Outlook, remove the shared calendar from your calendar list: right-click → <em>Delete calendar</em>. This only removes it from your view.</li></ol>
HTML],
            'mobile' => ['Email and calendar', 'Setting up Outlook and Teams on your phone', 'Read your work email and join Teams meetings on your iPhone or Android phone.', 'visible', 'phone, mobile, iphone, android, outlook, teams, email', <<<'HTML'
<ol><li>Install <strong>Microsoft Authenticator</strong>, <strong>Outlook</strong> and <strong>Teams</strong> from the App Store or Google Play.</li><li>Open Outlook and sign in with your work email address.</li><li>Approve the sign-in in Authenticator.</li><li>Your phone will ask to be registered with Acme: choose <em>Allow</em>. This protects company data on your phone; we cannot see your personal photos or messages.</li></ol>
HTML],
            'printer' => ['Hardware and printing', 'Adding a printer on Windows 11', 'Add the office printers at Manchester, Leeds or Bristol to your laptop.', 'visible', 'printer, print, add printer, toner, scan', <<<'HTML'
<ol><li>Open <strong>Settings → Bluetooth &amp; devices → Printers &amp; scanners</strong>.</li><li>Choose <em>Add device</em> and wait a few seconds.</li><li>Pick the printer for your location, for example <strong>PRN-MAN-2F</strong> (Manchester, 2nd floor).</li></ol>
<p>Printer not in the list? Make sure you are in the office or connected to the VPN.</p>
HTML],
            'hardware' => ['Hardware and printing', 'Requesting extra hardware', 'How to order a second monitor, headset, keyboard or other accessories.', 'visible', 'hardware, monitor, headset, keyboard, mouse, order, request', <<<'HTML'
<p>Use the form <strong>Request hardware</strong> in the self-service portal. Standard accessories (headset, keyboard, mouse, docking station) are delivered within 3 working days. A second monitor for working from home needs approval from your manager.</p>
HTML],
            'joiner' => ['IT procedures', 'New employee: IT checklist', 'Steps for the service desk when a new colleague starts.', 'hidden', 'new employee, joiner, starter, onboarding, account', <<<'HTML'
<ol><li>Create the account in Entra ID with the department template.</li><li>Assign a Microsoft 365 Business Premium licence.</li><li>Prepare a laptop from stock, install updates and register it in Intune.</li><li>Add the person to the department groups and shared mailboxes.</li><li>Link the laptop to the person in Asset management and hand it out with the signed agreement.</li><li>Book a 30-minute welcome session on the first day.</li></ol>
HTML],
            'erp' => ['IT procedures', 'Restarting the ERP application service', 'Safe restart of the ERP service on ACME-ERP01 outside business hours.', 'hidden', 'erp, restart, server, service, acme-erp01', <<<'HTML'
<ol><li>Announce the restart in the Logistics Teams channel 15 minutes in advance.</li><li>Sign in to ACME-ERP01 with your admin account.</li><li>Stop the service <em>ERP Application Server</em>, wait until all sessions are closed, then start it again.</li><li>Check the order picking screen at Bristol before closing the ticket.</li></ol>
HTML],
        ];
        foreach ($items as $key => [$folder, $title, $description, $ssp, $keywords, $content]) {
            $item = new KnowledgeItem([
                'title' => $title, 'folder_id' => $folders[$folder]->id, 'description' => $description, 'content' => $content,
                'keywords' => $keywords, 'status' => 'in_use', 'ssp' => $ssp, 'manager_id' => $this->ops['emma']->id,
                'helpful' => $ssp === 'visible' ? random_int(3, 25) : 0, 'not_helpful' => $ssp === 'visible' ? random_int(0, 3) : 0,
            ]);
            $item->number = KnowledgeItem::nextNumber();
            $item->created_by = $item->updated_by = $this->ops['emma']->id;
            $item->save();
            $this->knowledge[$key] = $item;
        }
        $this->examples['knowledge'] = $this->knowledge['vpn']->number;
    }

    protected function news(): void
    {
        $this->travel($this->day(2, '16:30'));
        foreach ([
            ['Planned maintenance: firewall update on Saturday', 'Short internet interruption on Saturday morning between 07:00 and 09:00.', <<<'HTML'
<p>On <strong>Saturday morning between 07:00 and 09:00</strong> we will update the firewall at the Manchester head office. During this window the internet connection, the VPN and email on your laptop may be unavailable for a few minutes.</p><p>You do not need to do anything. Questions? Contact the service desk.</p>
HTML, -1, 6],
            ['Faster Wi-Fi at the Leeds office', 'New access points in all meeting rooms from next week.', <<<'HTML'
<p>Many of you told us the Wi-Fi in the Leeds meeting rooms drops during calls. Next week we will replace all access points. Installation takes place outside office hours, so you will not notice anything except a better connection.</p>
HTML, -3, 14],
        ] as [$title, $description, $content, $from, $until]) {
            $item = new KnowledgeItem([
                'title' => $title, 'description' => $description, 'content' => $content, 'status' => 'in_use', 'ssp' => 'visible',
                'is_news' => true, 'news_from' => $this->realNow->copy()->addDays($from)->toDateString(), 'news_until' => $this->realNow->copy()->addDays($until)->toDateString(),
                'manager_id' => $this->ops['emma']->id,
            ]);
            $item->number = KnowledgeItem::nextNumber();
            $item->created_by = $item->updated_by = $this->ops['emma']->id;
            $item->save();
        }
    }

    /* ------------------------------------------------------------------ Meldingen */

    /**
     * Elke melding: aanmaken op het tijdstip "at" en daarna de stappen (minuten na aanmaken):
     * [min, 'op'|'internal'|'caller', tekst] · [min, 'status', naam] · [min, 'escalate', groep, behandelaar, reden]
     * · [min, 'assign', behandelaar] · [min, 'resolve', afmeldcode, tekst] · [min, 'close'] · [min, 'time', minuten]
     */
    protected function ticketScenarios(): array
    {
        return [
            't01' => ['at' => [20, '08:47'], 'caller' => 'priya', 'subject' => 'Password expired, cannot log in', 'entry' => 'By phone', 'type' => 'Incident',
                'cat' => 'Accounts & access/Password / login', 'impact' => 'Individual', 'urgency' => 'High', 'op' => 'liam',
                'request' => 'Priya calls: her password expired over the weekend and the laptop no longer accepts the old one. She needs to process supplier invoices before 10:00.',
                'steps' => [[6, 'op', "Verified identity via call-back on her mobile number and set a temporary password. Priya has changed it and is logged in again.\n\nPointed her to the self-service password reset for next time."], [8, 'resolve', 'Solved'], [60 * 24 * 3, 'close']]],
            't02' => ['at' => [19, '11:20'], 'caller' => 'katie', 'subject' => 'Printer on 2nd floor keeps jamming', 'entry' => 'E-mail', 'type' => 'Incident',
                'cat' => 'Hardware/Printer', 'impact' => 'Department', 'urgency' => 'Normal', 'op' => 'liam', 'asset' => 'pr-man',
                'request' => "Hi IT,\n\nThe big printer on the 2nd floor (next to the kitchen) jams on almost every job since yesterday. We have cleared it three times already. Could someone have a look?\n\nThanks, Katie",
                'steps' => [[40, 'op', 'Removed torn paper from tray 2 and the fuser area. Test page prints fine. Katie, could you let us know if it happens again?'], [60 * 22, 'caller', 'It jammed again this morning, twice. It seems to happen with the new paper.'], [60 * 23, 'internal', 'New paper delivery is 100% recycled 70 g/m². Same issue reported at Leeds last year. Registering a problem.'], [60 * 24 * 5, 'resolve', 'Solved', 'Switched back to 80 g/m² paper and cleaned the rollers. No jams for three days now.'], [60 * 24 * 8, 'close']]],
            't03' => ['at' => [18, '09:15'], 'caller' => 'hannah', 'subject' => 'New employee: laptop and account for Lucas Wright', 'entry' => 'Self-service portal', 'type' => 'Request',
                'cat' => 'Accounts & access/Joiners & leavers', 'impact' => 'Individual', 'urgency' => 'Normal', 'line' => 2, 'group' => 'wp', 'op' => 'olivia',
                'request' => "New employee: Lucas Wright\nDepartment: Finance\nJob title: Junior accountant\nManager: Daniel Hughes\nStart date: next Monday\n\nNeeds: laptop, Microsoft 365, access to the Finance share and the ERP system (read only).",
                'steps' => [[90, 'op', 'Hi Hannah, thanks. We will have everything ready on his first day. We will let you know when the laptop is prepared.'], [60 * 24, 'internal', 'Account created with the Finance template, licence assigned. Laptop ACME-LT-024 reserved from stock.'], [60 * 24 * 2, 'status', 'Being handled'], [60 * 24 * 2 + 30, 'time', 45]]],
            't04' => ['at' => [17, '10:05'], 'caller' => 'tom', 'subject' => 'VPN disconnects every 30 minutes', 'entry' => 'By phone', 'type' => 'Incident',
                'cat' => 'Network/VPN', 'impact' => 'Individual', 'urgency' => 'Normal', 'op' => 'liam', 'asset' => 'lt-tom',
                'request' => 'Tom works from home on Fridays. The VPN drops roughly every half hour and he has to reconnect, which kills his ERP session.',
                'steps' => [[15, 'op', 'Reinstalled the VPN client and disabled power saving on the network adapter. Asked Tom to try again today.'], [60 * 5, 'caller', 'Still happening, it dropped at 13:40 and again at 14:12.'], [60 * 5 + 20, 'escalate', 'infra', 'noah', 'Client side looks fine, needs investigation on the VPN gateway.'], [60 * 6, 'internal', 'Gateway logs show IKE rekey failures for this client. Same pattern for two other home workers.'], [60 * 24, 'status', 'Waiting for supplier']]],
            't05' => ['at' => [16, '08:55'], 'caller' => 'daniel', 'subject' => 'Outlook freezes when opening shared calendar', 'entry' => 'E-mail', 'type' => 'Incident',
                'cat' => 'Software/Microsoft 365', 'impact' => 'Individual', 'urgency' => 'Normal', 'op' => 'emma', 'asset' => 'lt-daniel',
                'request' => "Good morning,\n\nEvery time I open Owen's calendar, Outlook stops responding and I have to close it via Task Manager. My own calendar works fine.\n\nDaniel",
                'steps' => [[25, 'op', 'Repaired the Office installation and rebuilt the Outlook profile. Problem persists with shared calendars only.'], [60, 'escalate', 'wp', 'olivia', 'Office repair did not help, needs further investigation.'], [60 * 24 * 4, 'op', 'Hi Daniel, this is a known issue we are working on. In the meantime you can open shared calendars in Outlook on the web without problems. See the knowledge article for the steps.'], [60 * 24 * 4 + 5, 'resolve', 'Solved with workaround'], [60 * 24 * 7, 'close']]],
            't06' => ['at' => [15, '13:30'], 'caller' => 'chloe', 'subject' => 'Laptop very slow since last update', 'entry' => 'Self-service portal', 'type' => 'Incident',
                'cat' => 'Hardware/Laptop / PC', 'impact' => 'Individual', 'urgency' => 'Normal', 'op' => 'liam', 'asset' => 'lt-chloe',
                'request' => 'Since the update on Tuesday my laptop takes ages to start and Excel freezes for several seconds when I scroll. Fan is running constantly.',
                'steps' => [[50, 'op', 'Remote session: the search indexer was stuck at 100% disk usage after the feature update. Rebuilt the index and removed 18 GB of old update files.'], [60 * 3, 'caller', 'Much better now, thank you!'], [60 * 3 + 5, 'resolve', 'Solved'], [60 * 24 * 3, 'close']]],
            't07' => ['at' => [14, '10:10'], 'caller' => 'laura', 'subject' => 'Second monitor for home office', 'entry' => 'Self-service portal', 'type' => 'Request',
                'cat' => 'Hardware/Monitor', 'impact' => 'Individual', 'urgency' => 'Low', 'op' => 'emma',
                'request' => 'I work from home three days a week and would like a second monitor, preferably 27". My manager Owen has approved.',
                'steps' => [[60 * 2, 'op', 'Approved by Owen Price. A Samsung 27" monitor is ready for you at the Manchester service desk.'], [60 * 26, 'op', 'Handed out the monitor and linked it to Laura in Asset management.'], [60 * 26 + 2, 'resolve', 'Solved'], [60 * 24 * 4, 'close']]],
            't08' => ['at' => [13, '15:40'], 'caller' => 'priya', 'subject' => 'No access to Finance shared folder', 'entry' => 'By phone', 'type' => 'Incident',
                'cat' => 'Accounts & access/Permissions', 'impact' => 'Individual', 'urgency' => 'High', 'op' => 'emma',
                'request' => 'Priya gets "access denied" on S:\\Finance\\Invoices 2026 since this afternoon. Colleagues in Finance can open it.',
                'steps' => [[12, 'op', 'Priya was removed from the group FIN-Invoices-RW during the clean-up of last week. Added her back; access works after signing out and in again.'], [14, 'resolve', 'Solved'], [60 * 24 * 2, 'close']]],
            't09' => ['at' => [12, '09:25'], 'caller' => 'megan', 'subject' => 'Outlook not responding with team calendar', 'entry' => 'E-mail', 'type' => 'Incident',
                'cat' => 'Software/Microsoft 365', 'impact' => 'Individual', 'urgency' => 'Normal', 'op' => 'liam', 'asset' => 'lt-megan',
                'request' => "Hi,\n\nWhen I click on the Customer Service team calendar, Outlook hangs and shows \"Not responding\". This happens every day now.\n\nMegan",
                'steps' => [[20, 'op', 'This is a known error. Explained the workaround (open the team calendar in Outlook on the web). Megan is fine with that for now.'], [22, 'resolve', 'Solved with workaround']]],
            't10' => ['at' => [11, '14:05'], 'caller' => 'arjun', 'subject' => 'Microphone not working in Teams', 'entry' => 'By phone', 'type' => 'Incident',
                'cat' => 'Software/Microsoft 365', 'impact' => 'Individual', 'urgency' => 'High', 'op' => 'liam',
                'request' => 'Customers cannot hear Arjun in Teams calls. The headset works on his phone.',
                'steps' => [[10, 'op', 'Teams was using the laptop microphone, which was muted in Windows. Selected the headset in Teams → Settings → Devices and made a test call.'], [12, 'resolve', 'Solved'], [60 * 24 * 3, 'close']]],
            't11' => ['at' => [10, '11:45'], 'caller' => 'megan', 'subject' => 'Wi-Fi drops in Leeds meeting rooms', 'entry' => 'E-mail', 'type' => 'Incident',
                'cat' => 'Network/Wi-Fi', 'impact' => 'Department', 'urgency' => 'Normal', 'op' => 'liam', 'asset' => 'net-ap',
                'request' => "Hello,\n\nIn meeting rooms 2 and 3 in Leeds the Wi-Fi keeps dropping during Teams calls. It has been like this for weeks, but it is getting worse.\n\nMegan Lloyd",
                'steps' => [[30, 'escalate', 'infra', 'noah', 'Coverage issue, needs a site check.'], [60 * 24, 'internal', 'Site survey: the access points in Leeds are from 2019, end of life and overloaded. Replacement via a change.'], [60 * 24 + 15, 'op', 'Hi Megan, we will replace the Wi-Fi access points in Leeds. We will keep you posted on the planning.'], [60 * 24 + 20, 'status', 'Waiting for supplier']]],
            't12' => ['at' => [9, '07:58'], 'caller' => 'ben', 'subject' => 'Cracked screen on mobile phone', 'entry' => 'By phone', 'type' => 'Incident',
                'cat' => 'Hardware/Mobile phone', 'impact' => 'Individual', 'urgency' => 'Normal', 'line' => 2, 'group' => 'wp', 'op' => 'grace', 'asset' => 'ph-ben',
                'request' => 'Ben dropped his phone in the warehouse. The screen is cracked and the touch screen only works on the bottom half.',
                'steps' => [[45, 'op', 'Replacement ordered at Northwind IT Supplies under the lease contract. Expected delivery: Thursday.'], [50, 'status', 'Waiting for supplier']]],
            't13' => ['at' => [8, '10:30'], 'caller' => 'laura', 'subject' => 'Please install Power BI Desktop', 'entry' => 'Self-service portal', 'type' => 'Request',
                'cat' => 'Software/Installation request', 'impact' => 'Individual', 'urgency' => 'Low', 'op' => 'emma', 'asset' => 'lt-laura',
                'request' => 'I need Power BI Desktop for the campaign dashboards.',
                'steps' => [[60 * 3, 'op', 'Power BI Desktop is not available for macOS. I have enabled Power BI in the browser for your account; you can find it at app.powerbi.com.'], [60 * 3 + 2, 'resolve', 'Solved'], [60 * 24 * 3, 'close']]],
            't14' => ['at' => [7, '16:10'], 'caller' => 'chloe', 'subject' => 'VPN keeps dropping when working from home', 'entry' => 'E-mail', 'type' => 'Incident',
                'cat' => 'Network/VPN', 'impact' => 'Individual', 'urgency' => 'Normal', 'op' => 'liam', 'asset' => 'lt-chloe',
                'request' => "Hi service desk,\n\nMy VPN connection drops several times a day when I work from home. Reconnecting works, but I lose what I was doing in the ERP.\n\nChloe",
                'steps' => [[20, 'escalate', 'infra', 'noah', 'Same symptoms as the other VPN tickets, linked to the problem.'], [40, 'op', 'Hi Chloe, we are investigating this together with our supplier. Workaround for now: use a network cable and disable sleep mode.']]],
            't15' => ['at' => [6, '07:35'], 'caller' => 'ellie', 'subject' => 'Label printer prints blank labels', 'entry' => 'By phone', 'type' => 'Incident',
                'cat' => 'Hardware/Printer', 'impact' => 'Team', 'urgency' => 'High', 'op' => 'liam', 'asset' => 'pr-brs',
                'request' => 'The shipping label printer at Bristol feeds labels but they come out blank. Outbound orders are piling up.',
                'steps' => [[15, 'escalate', 'wp', 'grace', 'Needs someone on site at Bristol.'], [60 * 2, 'op', 'Print head was dirty and the label roll was loaded upside down. Cleaned the print head; printing works again. Will check again tomorrow morning.'], [60 * 2 + 10, 'time', 90], [60 * 24, 'status', 'Being handled']]],
            't16' => ['at' => [5, '08:20'], 'caller' => 'ryan', 'subject' => 'Account locked after password change', 'entry' => 'In person', 'type' => 'Incident',
                'cat' => 'Accounts & access/Password / login', 'impact' => 'Individual', 'urgency' => 'Normal', 'op' => 'emma',
                'request' => 'Ryan changed his password yesterday; this morning his account is locked.',
                'steps' => [[8, 'op', 'His old phone still had the old password in the mail app. Unlocked the account and updated the password on the phone.'], [9, 'resolve', 'Solved'], [60 * 24 * 2, 'close']]],
            't17' => ['at' => [4, '11:00'], 'caller' => 'marcus', 'subject' => 'Access to CRM reports for sales team', 'entry' => 'E-mail', 'type' => 'Request',
                'cat' => 'Accounts & access/Permissions', 'impact' => 'Team', 'urgency' => 'Low', 'op' => 'emma',
                'request' => "Hi,\n\nCould Tom and Chloe get access to the CRM reports section? They need the monthly pipeline report.\n\nKind regards,\nMarcus Reid\nSales director",
                'steps' => [[60, 'op', 'Hi Marcus, the reports contain margin data. Could you confirm in writing that both may see margins? Then we will arrange it right away.'], [62, 'status', 'Waiting for customer']]],
            't18' => ['at' => [3, '13:15'], 'caller' => 'hannah', 'subject' => 'Outlook hangs on shared HR calendar', 'entry' => 'Self-service portal', 'type' => 'Incident',
                'cat' => 'Software/Microsoft 365', 'impact' => 'Individual', 'urgency' => 'Normal', 'op' => 'liam', 'asset' => 'lt-hannah',
                'request' => 'Outlook freezes every time I open the HR interviews calendar.',
                'steps' => [[30, 'status', 'Being handled'], [35, 'op', 'Hi Hannah, this is a known issue. Please use Outlook on the web for the shared calendar for now; we will let you know when there is a permanent fix.']]],
            't19' => ['at' => [1, '09:40'], 'caller' => 'daniel', 'subject' => 'Cannot open PDF attachments', 'entry' => 'By phone', 'type' => 'Incident',
                'cat' => 'Software/Business applications', 'impact' => 'Individual', 'urgency' => 'Normal', 'op' => 'emma',
                'request' => 'PDF invoices from suppliers open as a blank page in the browser.',
                'steps' => [[15, 'op', 'Set Adobe Acrobat as the default app for PDF files. Invoices open correctly now.'], [16, 'resolve', 'Solved']]],
            't20' => ['at' => [1, '15:20'], 'caller' => 'zoe', 'subject' => 'Laptop does not charge', 'entry' => 'Self-service portal', 'type' => 'Incident',
                'cat' => 'Hardware/Laptop / PC', 'impact' => 'Individual', 'urgency' => 'High', 'op' => 'liam', 'asset' => 'lt-zoe',
                'request' => 'My laptop shows "plugged in, not charging" and the battery is at 9%. I have interviews all afternoon.',
                'steps' => [[10, 'op', 'Lent Zoe a spare charger. If that does not help, we will swap the laptop.'], [12, 'status', 'Being handled']]],
            't21' => ['at' => ['min', 95], 'caller' => 'arjun', 'subject' => 'How do I set up email on my new phone?', 'entry' => 'Self-service portal', 'type' => 'Question',
                'cat' => 'Software/Microsoft 365', 'impact' => 'Individual', 'urgency' => 'Low',
                'request' => 'I have a new iPhone. What do I need to install to get my work email and Teams?', 'steps' => []],
            't22' => ['at' => ['min', 40], 'caller' => 'owen', 'subject' => 'New keyboard and mouse', 'entry' => 'Self-service portal', 'type' => 'Request',
                'cat' => 'Hardware', 'impact' => 'Individual', 'urgency' => 'Low',
                'request' => 'Could I get a wireless keyboard and mouse for my desk? The current keyboard is missing a few keys.', 'steps' => []],
        ];
    }

    protected function tickets(): void
    {
        $service = app(TicketService::class);
        $scenarios = $this->ticketScenarios();
        // Op volgorde van aanmaken (nummers lopen op per dag)
        uasort($scenarios, fn ($a, $b) => $this->when($a['at'])->getTimestamp() <=> $this->when($b['at'])->getTimestamp());

        // Eerst alles van vóór vandaag; meldingen van vandaag na de major (zelfde volgorde als de tijd)
        foreach ($scenarios as $key => $s) {
            if ($s['at'][0] !== 'min') {
                $this->tickets[$key] = $this->ticket($service, $s);
            }
        }

        // Major melding: storing bij het distributiecentrum, met drie gekoppelde meldingen van vandaag
        $linked = [];
        foreach ([
            ['min', 150, 'ben', 'No internet in the warehouse', 'By phone', 'Ben calls: nothing in the warehouse can reach the internet, the ERP order screens show "connection lost".'],
            ['min', 142, 'ellie', 'Handheld scanners cannot connect', 'E-mail', 'All handheld scanners show "server unreachable". We cannot pick orders.'],
            ['min', 131, 'ryan', 'Cannot print shipping labels', 'Self-service portal', 'The label printer is fine but the ERP cannot send labels to it. Trucks leave at 12:00.'],
        ] as [$m, $ago, $caller, $subject, $entry, $request]) {
            $linked[] = $this->ticket($service, ['at' => [$m, $ago], 'caller' => $caller, 'subject' => $subject, 'entry' => $entry, 'type' => 'Incident',
                'cat' => 'Network/Internet', 'impact' => 'Department', 'urgency' => 'High', 'op' => 'liam', 'request' => $request, 'steps' => []]);
        }
        $this->travel($this->realNow->copy()->subMinutes(125));
        $major = $service->save(new Ticket, [
            'line' => 2, 'subject' => 'Internet outage at Bristol Distribution Centre', 'is_major' => true, 'major_published' => true,
            'caller_id' => $this->people['ben']->id, 'location_id' => $this->sites['brs']->id,
            'ticket_type_id' => $this->lv('ticket_types', 'Incident'), 'entry_type_id' => $this->lv('entry_types', 'By phone'),
            'category_id' => $this->cats['Network']->id, 'subcategory_id' => $this->cats['Network/Internet']->id,
            'impact_id' => $this->lv('impacts', 'Organisation'), 'urgency_id' => $this->lv('urgencies', 'Critical'),
            'operator_group_id' => $this->groups['infra']->id, 'operator_id' => $this->ops['noah']->id, 'supplier_id' => $this->suppliers['fabrikam']->id,
            'external_number' => 'FAB-INC-48213',
            'request' => $this->html("The Bristol Distribution Centre has had no internet connection since early this morning. ERP, scanners and label printing are down; order picking has stopped.\n\nOther sites are not affected."),
        ], $this->ops['emma']);
        $service->linkToMajor($major, collect($linked), $this->ops['emma']);
        $this->travel($this->realNow->copy()->subMinutes(110));
        $service->save($major, ['status_id' => $this->lv('statuses', 'Being handled'),
            'action' => $this->html('Fiber line at Bristol is down. Fabrikam Networks has confirmed a cable cut near the trade park and sent an engineer (ticket FAB-INC-48213). Expected repair: within 4 hours.'),
            'action_internal' => false, 'time_spent' => 30], $this->ops['noah']);
        $this->travel($this->realNow->copy()->subMinutes(70));
        $service->save($major, ['action' => $this->html('Temporary 4G backup router installed. ERP and label printing are working again at reduced speed; handheld scanners are reconnecting.'),
            'action_internal' => false, 'time_spent' => 45], $this->ops['noah']);
        $this->tickets['major'] = $major;

        foreach ($scenarios as $key => $s) {
            if ($s['at'][0] === 'min') {
                $this->tickets[$key] = $this->ticket($service, $s);
            }
        }

        // Kennisitems bij de meldingen waar ze gebruikt zijn
        $this->knowledge['outlook']->tickets()->syncWithoutDetaching([$this->tickets['t05']->id, $this->tickets['t09']->id, $this->tickets['t18']->id]);
        $this->knowledge['vpn']->tickets()->syncWithoutDetaching([$this->tickets['t14']->id]);
        $this->knowledge['password']->tickets()->syncWithoutDetaching([$this->tickets['t01']->id]);

        $this->news();

        $this->examples['ticket'] = $this->tickets['t11']->number;
        $this->examples['major incident'] = $major->number;
    }

    protected function ticket(TicketService $service, array $s): Ticket
    {
        $created = $this->travel($this->when($s['at']));
        $line = (int) ($s['line'] ?? 1);
        [$cat, $sub] = array_pad(explode('/', $s['cat'], 2), 2, null);
        $caller = $this->people[$s['caller']];
        // Binnengekomen via mail of portaal: door het systeem geregistreerd; anders door de behandelaar
        $byOperator = in_array($s['entry'], ['By phone', 'In person'], true) || $line === 2;
        $op = isset($s['op']) ? $this->ops[$s['op']] : null;
        $data = [
            'line' => $line, 'subject' => $s['subject'], 'caller_id' => $caller->id,
            'ticket_type_id' => $this->lv('ticket_types', $s['type']), 'entry_type_id' => $this->lv('entry_types', $s['entry']),
            'category_id' => $this->cats[$cat]->id, 'subcategory_id' => $sub ? $this->cats["{$cat}/{$sub}"]->id : null,
            'impact_id' => $this->lv('impacts', $s['impact']), 'urgency_id' => $this->lv('urgencies', $s['urgency']),
            'operator_group_id' => $this->groups[$s['group'] ?? 'sd']->id,
            'operator_id' => $byOperator ? $op?->id : null,
            'asset_id' => isset($s['asset']) ? ($this->assets[$s['asset']]->id ?? null) : null,
            'request' => $this->html($s['request']),
        ];
        $ticket = $service->save(new Ticket, $data, $byOperator ? $op : null);

        // Via mail/portaal: de behandelaar pakt hem kort daarna op
        if (! $byOperator && $op) {
            $this->travel($created->copy()->addMinutes(4));
            $ticket = $service->save($ticket, ['operator_id' => $op->id, 'status_id' => $this->lv('statuses', 'Being handled')], $op);
        }

        foreach ($s['steps'] as $step) {
            $at = $this->travel($created->copy()->addMinutes($step[0]));
            $actor = $op ?? $this->ops['emma'];
            $ticket = $ticket->fresh();
            match ($step[1]) {
                'op', 'internal' => $service->save($ticket, ['action' => $this->html($step[2]), 'action_internal' => $step[1] === 'internal',
                    'time_spent' => $step[1] === 'op' ? 10 : 5], $actor),
                'caller' => $ticket->actions()->create(['type' => 'action', 'visible_to_caller' => true, 'author_person_id' => $caller->id,
                    'body' => $this->html($step[2]), 'created_at' => $at, 'updated_at' => $at]),
                'status' => $service->save($ticket, ['status_id' => $this->lv('statuses', $step[2])], $actor),
                'time' => $service->save($ticket, ['time_spent' => $step[2], 'action' => ''], $actor),
                'assign' => $service->save($ticket, ['operator_id' => $this->ops[$step[2]]->id], $actor),
                'escalate' => (function () use ($service, $ticket, $step, &$op, $actor) {
                    $service->save($ticket, ['line' => 2, 'operator_group_id' => $this->groups[$step[2]]->id,
                        'operator_id' => $this->ops[$step[3]]->id, 'escalation_reason' => $step[4] ?? null], $actor);
                    $op = $this->ops[$step[3]];
                })(),
                'resolve' => $service->save($ticket, ['completed' => true, 'closure_code_id' => $this->lv('closure_codes', $step[2]),
                    'action' => isset($step[3]) ? $this->html($step[3]) : null, 'time_spent' => isset($step[3]) ? 15 : 0], $actor),
                'close' => $service->save($ticket, ['closed' => true], $actor),
            };
        }

        return $ticket->fresh();
    }

    /* ------------------------------------------------------------------ Problemen */

    protected function problems(): void
    {
        $service = app(ProblemService::class);

        // 1. Bekende fout met workaround (meerdere meldingen)
        $this->travel($this->day(15, '10:30'));
        $outlook = $service->save(new Problem, [
            'subject' => 'Outlook freezes when opening shared calendars', 'problem_type_id' => $this->lv('problem_types', 'Reactive (based on tickets)'),
            'category_id' => $this->cats['Software']->id, 'subcategory_id' => $this->cats['Software/Microsoft 365']->id,
            'impact_id' => $this->lv('impacts', 'Department'), 'urgency_id' => $this->lv('urgencies', 'Normal'),
            'operator_group_id' => $this->groups['wp']->id, 'operator_id' => $this->ops['olivia']->id, 'manager_id' => $this->ops['emma']->id,
            'status_id' => $this->lv('problem_statuses', 'Under investigation'),
            'description' => $this->html('Classic Outlook (Microsoft 365 Apps, current channel) stops responding when a user opens a calendar shared by a colleague. Own calendar and Outlook on the web work fine. Seen in Finance, HR and Customer Service.'),
            '_ticket' => $this->tickets['t05']->id,
        ], $this->ops['olivia']);
        $service->linkTicket($outlook, $this->tickets['t09'], $this->ops['olivia']);
        $this->travel($this->day(12, '15:10'));
        $outlook = $service->save($outlook, [
            'status_id' => $this->lv('problem_statuses', 'Known error'), 'known_error' => true,
            'cause' => $this->html('Caused by the "shared calendar improvements" feature in build 2410 of Microsoft 365 Apps, combined with calendars that contain more than 5,000 items.'),
            'workaround' => $this->html('Open shared calendars in Outlook on the web or in the new Outlook. See the knowledge article for the steps.'),
            'ke_cause_id' => $this->lv('known_error_causes', 'Software'), 'ke_status_id' => $this->lv('known_error_statuses', 'Waiting for change'),
            'action' => $this->html('Reproduced on a test laptop. Microsoft confirms the issue; fix expected in the next monthly enterprise channel release.'),
        ], $this->ops['olivia']);
        $this->travel($this->day(3, '14:00'));
        $service->linkTicket($outlook, $this->tickets['t18'], $this->ops['liam']);

        // 2. In onderzoek
        $this->travel($this->day(9, '09:00'));
        $vpn = $service->save(new Problem, [
            'subject' => 'VPN connection drops for home workers', 'problem_type_id' => $this->lv('problem_types', 'Reactive (based on tickets)'),
            'category_id' => $this->cats['Network']->id, 'subcategory_id' => $this->cats['Network/VPN']->id,
            'impact_id' => $this->lv('impacts', 'Department'), 'urgency_id' => $this->lv('urgencies', 'High'),
            'operator_group_id' => $this->groups['infra']->id, 'operator_id' => $this->ops['noah']->id, 'manager_id' => $this->ops['emma']->id,
            'status_id' => $this->lv('problem_statuses', 'Under investigation'), 'supplier_id' => $this->suppliers['fabrikam']->id,
            'description' => $this->html('Home workers lose their VPN connection every 25–35 minutes. Office connections are not affected. Gateway logs show failed IKE rekeys.'),
            '_ticket' => $this->tickets['t04']->id,
        ], $this->ops['noah']);
        $this->travel($this->day(7, '16:45'));
        $service->linkTicket($vpn, $this->tickets['t14'], $this->ops['noah']);
        $this->travel($this->day(6, '10:00'));
        $service->save($vpn, ['action' => $this->html('Case opened with Fabrikam Networks. They suspect a mismatch in the rekey lifetime between gateway and client profile; test profile scheduled with two users.')], $this->ops['noah']);

        // 3. Opgelost en afgesloten
        $this->travel($this->day(19, '14:20'));
        $printer = $service->save(new Problem, [
            'subject' => 'Paper jams on Manchester 2nd floor printer', 'problem_type_id' => $this->lv('problem_types', 'Reactive (based on tickets)'),
            'category_id' => $this->cats['Hardware']->id, 'subcategory_id' => $this->cats['Hardware/Printer']->id, 'asset_id' => $this->assets['pr-man']->id ?? null,
            'impact_id' => $this->lv('impacts', 'Department'), 'urgency_id' => $this->lv('urgencies', 'Normal'),
            'operator_group_id' => $this->groups['wp']->id, 'operator_id' => $this->ops['grace']->id,
            'status_id' => $this->lv('problem_statuses', 'Registered'),
            'description' => $this->html('Frequent paper jams since the new paper delivery.'),
            '_ticket' => $this->tickets['t02']->id,
        ], $this->ops['grace']);
        $this->travel($this->day(14, '11:00'));
        $service->save($printer, [
            'cause' => $this->html('The new 70 g/m² recycled paper is too thin for the duplex unit of this model.'),
            'solution' => $this->html('Switched back to 80 g/m² paper for all printers. Purchasing has updated the standard order.'),
            'status_id' => $this->lv('problem_statuses', 'Solved'), 'closure_code_id' => $this->lv('problem_closure_codes', 'Solved'),
        ], $this->ops['grace']);
        $this->travel($this->day(12, '09:30'));
        $service->save($printer, ['status_id' => $this->lv('problem_statuses', 'Closed')], $this->ops['grace']);

        $this->examples['problem'] = $outlook->number;
        $this->problemsByKey = ['outlook' => $outlook, 'vpn' => $vpn];
    }

    /** @var array<string, Problem> */
    protected array $problemsByKey = [];

    /* ------------------------------------------------------------------ Wijzigingen */

    protected function changes(): void
    {
        $s = app(ChangeService::class);
        $emma = $this->ops['emma'];
        $noah = $this->ops['noah'];
        $olivia = $this->ops['olivia'];
        $base = fn (array $extra) => $extra + [
            'change_type_id' => $this->lv('change_types', 'Normal change'),
            'impact_id' => $this->lv('impacts', 'Team'), 'urgency_id' => $this->lv('urgencies', 'Normal'),
        ];
        $activity = function (Change $c, string $phase, string $subject, array $extra, User $user) use ($s): ChangeActivity {
            return $s->saveActivity(new ChangeActivity(['change_id' => $c->id]), ['subject' => $subject, 'phase' => $phase,
                'kind' => $extra['kind'] ?? 'normal'] + $extra, $user);
        };

        // 1. Eenvoudig, afgerond
        $this->travel($this->day(18, '10:00'));
        $c1 = $s->save(new Change, $base(['kind' => 'simple', 'subject' => 'Install Adobe Acrobat Pro for the Finance team',
            'caller_id' => $this->people['daniel']->id, 'change_type_id' => $this->lv('change_types', 'Standard change'),
            'category_id' => $this->cats['Software']->id, 'subcategory_id' => $this->cats['Software/Installation request']->id,
            'request' => $this->html('Finance needs to edit and sign PDF invoices. Please install Adobe Acrobat Pro for Daniel, Priya and the new junior accountant.'),
            'operator_group_id' => $this->groups['wp']->id, 'operator_id' => $olivia->id, 'coordinator_id' => $emma->id,
            'planned_implementation_at' => $this->day(16, '12:00')]), $emma)->refresh();
        $this->travel($this->day(17, '09:30'));
        $s->advance($c1, $emma);
        $c1->refresh();
        $s->save($c1, ['started' => true, 'action' => $this->html('Licences assigned in the Adobe admin console; installation pushed via Intune.')], $olivia);
        $this->travel($this->day(16, '11:40'));
        $s->save($c1->refresh(), ['implemented' => true, 'closed' => true, 'action' => $this->html('Installed on all three laptops and tested signing a PDF.')], $olivia);

        // 2. Eenvoudig, in uitvoering
        $this->travel($this->day(6, '13:20'));
        $c2 = $s->save(new Change, $base(['kind' => 'simple', 'subject' => 'Give Leeds team access to the Customer Service mailbox',
            'caller_id' => $this->people['megan']->id, 'change_type_id' => $this->lv('change_types', 'Standard change'),
            'category_id' => $this->cats['Accounts & access']->id, 'subcategory_id' => $this->cats['Accounts & access/Permissions']->id,
            'request' => $this->html('Please give the whole Customer Service team in Leeds "send as" rights on customerservice@acme.example.'),
            'operator_group_id' => $this->groups['wp']->id, 'operator_id' => $emma->id, 'planned_implementation_at' => $this->future(1, '17:00')]), $emma)->refresh();
        $this->travel($this->day(5, '09:10'));
        $s->advance($c2, $emma);
        $s->save($c2->refresh(), ['started' => true, 'action' => $this->html('Rights granted for Megan and Arjun. Waiting for the list of the other team members.')], $emma);

        // 3. Uitgebreid, in uitvoering met geplande activiteiten (lost melding t11 op)
        $this->travel($this->day(10, '15:00'));
        $c3 = $s->save(new Change, $base(['kind' => 'extended', 'acceptance' => false, 'evaluation' => true,
            'subject' => 'Replace Wi-Fi access points at the Leeds office', 'caller_id' => $this->people['megan']->id,
            'category_id' => $this->cats['Network']->id, 'subcategory_id' => $this->cats['Network/Wi-Fi']->id,
            'impact_id' => $this->lv('impacts', 'Department'), 'location_id' => $this->sites['lds']->id, 'asset_id' => $this->assets['net-ap']->id ?? null,
            'request' => $this->html('The access points in Leeds date from 2019, are end of life and cannot handle the number of devices in the meeting rooms. Replace them with 6 Wi-Fi 6 access points.'),
            'risks' => $this->html('Short Wi-Fi interruption per room during installation. Work takes place after 18:00.'),
            'fallback' => $this->html('Old access points stay on site for one week and can be reconnected.'),
            'operator_group_id' => $this->groups['infra']->id, 'operator_id' => $noah->id, 'coordinator_id' => $emma->id,
            'supplier_id' => $this->suppliers['fabrikam']->id, 'budget_costs' => 3600,
            'planned_start_at' => $this->day(6, '09:00'), 'planned_implementation_at' => $this->future(3, '18:00'), 'planned_end_at' => $this->future(5, '17:00'),
            '_ticket' => $this->tickets['t11']->id]), $noah)->refresh();
        $auth = $activity($c3, 'request', 'Approval by IT manager', ['kind' => 'authorization', 'operator_id' => $emma->id, 'operator_group_id' => $this->groups['sd']->id], $noah);
        $survey = $activity($c3, 'progress', 'Wi-Fi site survey', ['operator_group_id' => $this->groups['infra']->id, 'operator_id' => $noah->id,
            'planned_start_at' => $this->day(6, '09:00'), 'planned_end_at' => $this->day(6, '12:00')], $noah);
        $order = $activity($c3, 'progress', 'Order 6 access points', ['operator_group_id' => $this->groups['infra']->id, 'operator_id' => $noah->id,
            'planned_start_at' => $this->day(5, '09:00'), 'planned_end_at' => $this->day(5, '17:00'), 'depends_on_id' => $survey->id], $noah);
        $install = $activity($c3, 'progress', 'Install and configure access points', ['operator_group_id' => $this->groups['infra']->id, 'operator_id' => $noah->id,
            'planned_start_at' => $this->future(3, '18:00'), 'planned_end_at' => $this->future(3, '22:00'), 'depends_on_id' => $order->id,
            'description' => $this->html('Mount the new access points, adopt them in the controller and remove the old ones.')], $noah);
        $activity($c3, 'progress', 'Test coverage in all meeting rooms', ['operator_group_id' => $this->groups['sd']->id, 'operator_id' => $this->ops['liam']->id,
            'planned_start_at' => $this->future(4, '09:00'), 'planned_end_at' => $this->future(4, '12:00'), 'depends_on_id' => $install->id], $noah);
        $this->travel($this->day(8, '10:15'));
        $s->saveActivity($auth->refresh(), ['approval' => 'approved', 'action' => $this->html('Approved. Please schedule the installation outside office hours.')], $emma);
        $s->advance($c3->refresh(), $emma);
        $this->travel($this->day(6, '11:50'));
        $s->saveActivity($survey->refresh(), ['completed' => true, 'action' => $this->html('Survey done: 6 access points needed, two extra in the open office area.')], $noah);
        $this->travel($this->day(5, '14:30'));
        $s->saveActivity($order->refresh(), ['completed' => true, 'action' => $this->html('Ordered at Fabrikam Networks, delivery confirmed.')], $noah);

        // 4. Uitgebreid, aanvraag wacht op goedkeuring
        $this->travel($this->day(3, '10:40'));
        $c4 = $s->save(new Change, $base(['kind' => 'extended', 'acceptance' => false, 'evaluation' => true,
            'subject' => 'Migrate departmental file shares to SharePoint Online', 'caller_id' => $this->people['owen']->id,
            'change_type_id' => $this->lv('change_types', 'Major change (CAB approval)'),
            'category_id' => $this->cats['Software']->id, 'subcategory_id' => $this->cats['Software/Microsoft 365']->id,
            'impact_id' => $this->lv('impacts', 'Organisation'), 'urgency_id' => $this->lv('urgencies', 'Low'),
            'request' => $this->html('Move the Finance, HR and Marketing shares from ACME-FS01 to SharePoint Online, so the file server can be retired when its warranty ends.'),
            'communication' => $this->html('Announcement per department two weeks before the migration, plus a short training session.'),
            'operator_group_id' => $this->groups['wp']->id, 'operator_id' => $olivia->id, 'coordinator_id' => $emma->id, 'asset_id' => $this->assets['srv-fs']->id ?? null,
            'budget_minutes' => 60 * 40, 'planned_authorization_at' => $this->future(2, '12:00'),
            'planned_start_at' => $this->future(14, '09:00'), 'planned_implementation_at' => $this->future(28, '18:00'), 'planned_end_at' => $this->future(35, '17:00')]), $olivia)->refresh();
        $activity($c4, 'request', 'Approval by managing director', ['kind' => 'authorization', 'operator_id' => $emma->id, 'operator_group_id' => $this->groups['sd']->id,
            'planned_end_at' => $this->future(2, '12:00')], $olivia);
        $prev = null;
        foreach ([['Inventory shares and permissions', 14], ['Migrate Finance share', 21], ['Migrate HR and Marketing shares', 28], ['Communicate the new way of working', 30]] as [$subject, $days]) {
            $prev = $activity($c4, 'progress', $subject, ['operator_group_id' => $this->groups['wp']->id, 'operator_id' => $olivia->id,
                'planned_start_at' => $this->future($days, '09:00'), 'planned_end_at' => $this->future($days + 2, '17:00'), 'depends_on_id' => $prev?->id], $olivia);
        }

        // 5. Uitgebreid, afgesloten na evaluatie
        $this->travel($this->day(21, '09:00'));
        $c5 = $s->save(new Change, $base(['kind' => 'extended', 'acceptance' => false, 'evaluation' => true,
            'subject' => 'Windows 11 feature update for Sales laptops', 'caller_id' => $this->people['marcus']->id,
            'category_id' => $this->cats['Hardware']->id, 'subcategory_id' => $this->cats['Hardware/Laptop / PC']->id,
            'request' => $this->html('Roll out the latest Windows 11 feature update to the Sales laptops in Leeds, in two waves.'),
            'operator_group_id' => $this->groups['wp']->id, 'operator_id' => $this->ops['grace']->id, 'coordinator_id' => $emma->id,
            'planned_start_at' => $this->day(19, '09:00'), 'planned_implementation_at' => $this->day(12, '17:00'), 'planned_end_at' => $this->day(8, '17:00')]), $this->ops['grace'])->refresh();
        $a5 = $activity($c5, 'request', 'Approval by Sales director', ['kind' => 'authorization', 'operator_id' => $emma->id], $this->ops['grace']);
        $w1 = $activity($c5, 'progress', 'Wave 1: pilot group (4 laptops)', ['operator_id' => $this->ops['grace']->id, 'operator_group_id' => $this->groups['wp']->id,
            'planned_start_at' => $this->day(19, '09:00'), 'planned_end_at' => $this->day(18, '17:00')], $this->ops['grace']);
        $w2 = $activity($c5, 'progress', 'Wave 2: remaining Sales laptops', ['operator_id' => $this->ops['grace']->id, 'operator_group_id' => $this->groups['wp']->id,
            'planned_start_at' => $this->day(15, '09:00'), 'planned_end_at' => $this->day(12, '17:00'), 'depends_on_id' => $w1->id], $this->ops['grace']);
        $ev = $activity($c5, 'evaluation', 'Evaluate with Sales team', ['operator_id' => $emma->id, 'operator_group_id' => $this->groups['sd']->id,
            'planned_start_at' => $this->day(9, '10:00'), 'planned_end_at' => $this->day(9, '11:00')], $this->ops['grace']);
        $this->travel($this->day(20, '11:00'));
        $s->saveActivity($a5->refresh(), ['approval' => 'approved'], $emma);
        $s->advance($c5->refresh(), $emma);
        $this->travel($this->day(18, '16:00'));
        $s->saveActivity($w1->refresh(), ['completed' => true, 'time_spent_minutes' => 180, 'action' => $this->html('Pilot went well; one driver issue with the docking station, fixed with a firmware update.')], $this->ops['grace']);
        $this->travel($this->day(12, '15:30'));
        $s->saveActivity($w2->refresh(), ['completed' => true, 'time_spent_minutes' => 420], $this->ops['grace']);
        $s->advance($c5->refresh(), $emma, 'All Sales laptops updated.');
        $this->travel($this->day(9, '11:05'));
        $s->saveActivity($ev->refresh(), ['completed' => true, 'action' => $this->html('Sales team is positive. Lesson learned: update docking station firmware before the first wave.')], $emma);
        $s->advance($c5->refresh(), $emma);

        // 6. Eenvoudig, gepland (onderhoudsvenster zaterdag)
        $this->travel($this->day(2, '15:45'));
        $saturday = $this->realNow->copy()->next(Carbon::SATURDAY)->setTime(7, 0);
        $c6 = $s->save(new Change, $base(['kind' => 'simple', 'subject' => 'Firewall firmware update (maintenance window Saturday)',
            'change_type_id' => $this->lv('change_types', 'Standard change'),
            'category_id' => $this->cats['Network']->id, 'subcategory_id' => $this->cats['Network/Internet']->id,
            'impact_id' => $this->lv('impacts', 'Organisation'), 'urgency_id' => $this->lv('urgencies', 'Normal'),
            'asset_id' => $this->assets['net-fw']->id ?? null, 'location_id' => $this->sites['man']->id,
            'request' => $this->html('Install the latest security firmware on ACME-FW01. Short interruption of internet and VPN.'),
            'fallback' => $this->html('Roll back to the previous firmware via the Meraki dashboard (about 10 minutes).'),
            'operator_group_id' => $this->groups['infra']->id, 'operator_id' => $noah->id, 'coordinator_id' => $emma->id,
            'planned_start_at' => $saturday, 'planned_implementation_at' => $saturday->copy()->addHour(), 'planned_end_at' => $saturday->copy()->addHours(2)]), $noah)->refresh();
        $s->advance($c6, $noah);
        $s->save($c6->refresh(), ['status_id' => $this->lv('change_statuses', 'Planned')], $noah);

        $this->examples['change'] = $c3->number;
    }

    /* ------------------------------------------------------------------ Taken, contracten, portaal */

    protected function tasks(): void
    {
        $s = app(TaskService::class);
        $rows = [
            ['Check backup reports', 'Check', 'infra', 'noah', $this->day(1, '08:30'), $this->day(1, '09:00'), 'done', 'All backups of last night completed successfully.'],
            ['Monthly patch round servers', 'Updates', 'infra', 'noah', $this->future(5, '19:00'), $this->future(5, '22:00'), null, null],
            ['Test UPS at Bristol Distribution Centre', 'Maintenance', 'infra', 'noah', $this->future(9, '10:00'), $this->future(9, '11:00'), null, null],
            ['Prepare laptop for Lucas Wright', 'Maintenance', 'wp', 'olivia', $this->future(2, '09:00'), $this->future(2, '11:00'), null, null],
            ['Check toner and paper stock', 'Check', 'sd', 'liam', $this->day(4, '14:00'), $this->day(4, '14:30'), 'done', 'Ordered 4 black toner cartridges for Manchester.'],
        ];
        foreach ($rows as [$subject, $type, $group, $op, $start, $end, $outcome, $note]) {
            $this->travel($start->copy()->min($this->realNow)->subDays(2));
            $task = $s->save(new Task, ['subject' => $subject, 'task_type_id' => $this->lv('task_types', $type), 'start_at' => $start, 'end_at' => $end,
                'operator_group_id' => $this->groups[$group]->id, 'operator_id' => $this->ops[$op]->id], $this->ops['emma']);
            if ($outcome) {
                $this->travel($end);
                $s->save($task, ['outcome' => $outcome, 'outcome_reason' => $note, 'action' => $note ? $this->html($note) : null], $this->ops[$op]);
            }
        }
    }

    protected function contracts(): void
    {
        $this->travel($this->day(23, '11:00'));
        $type = LookupValue::query()->where('list', 'contract_types')->get()->first(fn ($v) => ! ($v->meta['sale'] ?? false))?->id;
        $year = $this->realNow->year;
        $maintenance = Contract::create([
            'name' => 'Hardware maintenance and support', 'reference' => 'NW-2025-0412', 'supplier_id' => $this->suppliers['northwind']->id,
            'contract_type_id' => $type, 'start_date' => ($year - 1).'-01-01', 'end_date' => ($year + 1).'-12-31', 'renewal_months' => 12,
            'notice_amount' => 3, 'notice_unit' => 'months', 'auto_renew' => true, 'costs' => 450, 'costs_period' => 'month', 'remind_days' => 30,
            'operator_group_id' => $this->groups['infra']->id, 'operator_id' => $this->ops['noah']->id,
            'notes' => 'Next business day on-site support for servers, laptops and printers. Phone support 08:00–18:00.',
        ]);
        $maintenance->linkedAssets()->syncWithoutDetaching(array_filter([$this->assets['srv-erp']->id ?? null, $this->assets['srv-fs']->id ?? null, $this->assets['pr-man']->id ?? null]));
        $licences = Contract::create([
            'name' => 'Microsoft 365 Business Premium subscription', 'reference' => 'CS-M365-2291', 'supplier_id' => $this->suppliers['contoso']->id,
            'contract_type_id' => $type, 'start_date' => $this->realNow->copy()->subMonths(5)->startOfMonth()->toDateString(),
            'end_date' => $this->realNow->copy()->addMonths(7)->startOfMonth()->subDay()->toDateString(), 'renewal_months' => 12,
            'notice_amount' => 1, 'notice_unit' => 'months', 'auto_renew' => false, 'costs' => 13200, 'costs_period' => 'year', 'remind_days' => 60,
            'operator_group_id' => $this->groups['wp']->id, 'operator_id' => $this->ops['olivia']->id,
        ]);
        if (isset($this->assets['lic-m365'])) {
            $licences->linkedAssets()->syncWithoutDetaching([$this->assets['lic-m365']->id]);
        }
    }

    protected function portal(): void
    {
        $this->travel($this->day(22, '15:00'));
        $starter = PortalStarterForm::ensure();
        $field = fn (string $key, string $type, string $label, bool $required = false, ?array $options = null, ?string $maps = null) => [
            'key' => $key, 'type' => $type, 'label' => $label, 'help' => null, 'required' => $required, 'options' => $options, 'maps_to' => $maps,
        ];
        $services = [
            ['Request hardware', 'Order a monitor, headset, keyboard or other accessories', 'monitor', 'ticket1', [
                $field('wat', 'select', 'What do you need?', true, ['Second monitor', 'Headset', 'Keyboard and mouse', 'Docking station', 'Other']),
                $field('waarom', 'textarea', 'Why do you need it?', false, null, 'request'),
                $field('thuis', 'checkbox', 'It is for my home office'),
            ], [$this->knowledge['hardware']->id]],
            ['New employee', 'Arrange a laptop, account and access for a new colleague', 'user-plus', 'ticket2', [
                $field('naam', 'text', 'Name of the new employee', true),
                $field('start', 'date', 'Start date', true),
                $field('afdeling', 'select', 'Department', true, ['Finance', 'Human Resources', 'Marketing', 'Sales', 'Customer Service', 'Logistics', 'Management']),
                $field('laptop', 'checkbox', 'Needs a laptop'),
                $field('extra', 'textarea', 'Extra access or software', false, null, 'request'),
            ], []],
            ['Access to an application or folder', 'Request access to a shared folder, mailbox or application', 'key', 'change', [
                $field('wat', 'text', 'Which folder, mailbox or application?', true, null, 'subject'),
                $field('waarom', 'textarea', 'Why do you need access?', true, null, 'request'),
            ], []],
            ['Reset my password', 'Forgot your password? Reset it yourself', 'shield', 'link', [], [$this->knowledge['password']->id]],
        ];
        foreach ($services as $i => [$name, $description, $icon, $result, $fields, $kis]) {
            $service = PortalService::create(['name' => $name, 'description' => $description, 'icon' => $icon, 'position' => $i + 1, 'active' => true]);
            PortalForm::create(['portal_service_id' => $service->id, 'name' => $name, 'position' => 0, 'active' => true, 'result' => $result,
                'link_url' => $result === 'link' ? 'https://passwordreset.acme.example' : null,
                'fields' => $fields, 'knowledge_item_ids' => $kis ?: null,
                'defaults' => $result === 'link' ? [] : ['subject_prefix' => true]]);
        }
        PortalTile::ensureDefaults();
        // Bestaande startpagina (al aangemaakt bij de omgeving): de nieuwe diensten als tegel erbij, zoals bij "Nieuwe dienst"
        foreach (PortalService::query()->whereKeyNot($starter->portal_service_id)->orderBy('position')->get() as $service) {
            if (! PortalTile::query()->where('type', 'service')->where('target_id', $service->id)->exists()) {
                PortalTile::create(['type' => 'service', 'target_id' => $service->id, 'position' => (int) PortalTile::query()->whereNull('parent_id')->max('position') + 1]);
            }
        }
    }
}
