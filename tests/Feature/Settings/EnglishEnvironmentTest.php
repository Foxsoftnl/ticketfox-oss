<?php

namespace Tests\Feature\Settings;

use App\Actions\Tenants\SeedTenantDefaults;
use App\Models\LookupValue;
use App\Models\Setting;
use App\Support\ChangeFields;
use App\Support\Locales;
use App\Support\SettingsSchema;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/**
 * Een nieuwe omgeving met hoofdtaal Engels krijgt Engelse standaardwaarden (opzoeklijsten, statussen, mappen,
 * mailsjablonen, …) en geen Nederlandse. Met hoofdtaal Nederlands blijven de namen letterlijk zoals altijd.
 */
class EnglishEnvironmentTest extends TestCase
{
    use InteractsWithTenant;

    /** Tabellen en kolommen met door TicketFox aangemaakte standaardtekst. */
    private const SEEDED = [
        'lookup_values' => ['name'], 'knowledge_folders' => ['name'], 'categories' => ['name'], 'operator_groups' => ['name'],
        'mail_actions' => ['name', 'subject'], 'action_events' => ['name'], 'change_templates' => ['name'],
        'knowledge_items' => ['title'], 'agreement_templates' => ['name'],
    ];

    private function useLanguage(string $locale): void
    {
        Setting::put('locale.settings', ['language' => $locale]);
        SettingsSchema::flush();
    }

    /** Nederlandse vertalingen die echt anders zijn dan de Engelse brontekst (dus herkenbaar Nederlands). */
    private function dutchTexts(): array
    {
        $nl = app('translator')->getLoader()->load('nl', '*', '*');

        return array_flip(array_values(array_filter($nl, fn ($v, $k) => is_string($v) && $v !== $k, ARRAY_FILTER_USE_BOTH)));
    }

    /** @return list<string> standaardteksten in de omgeving die een Nederlandse vertaling zijn */
    private function dutchLeftovers(): array
    {
        $dutch = $this->dutchTexts();
        $found = [];
        foreach (self::SEEDED as $table => $columns) {
            foreach (DB::table($table)->get($columns) as $row) {
                foreach ($columns as $c) {
                    $value = (string) $row->{$c};
                    if (isset($dutch[$value]) && ! $this->isEnglishKey($value)) {
                        $found[] = "{$table}.{$c}: {$value}";
                    }
                }
            }
        }

        return $found;
    }

    /** Tekst die zelf ook een Engelse brontekst is (bv. "Normal"), telt niet als Nederlands. */
    private function isEnglishKey(string $value): bool
    {
        static $keys = null;
        $keys ??= app('translator')->getLoader()->load('nl', '*', '*');

        return array_key_exists($value, $keys);
    }

    public function test_main_language_is_read_from_the_setting_and_falls_back_to_the_installation()
    {
        $this->assertSame(Locales::installDefault(), Locales::default(), 'Niets gekozen: taal van de installatie');

        $this->useLanguage('en');
        $this->assertSame('en', Locales::default());
        $this->assertSame(['en'], Locales::available());

        // Console/wachtrij: bij het starten van de omgeving komt de hoofdtaal mee; daarna terug
        tenancy()->end();
        $this->assertSame(Locales::installDefault(), app()->getLocale());
        tenancy()->initialize($this->tenant);
        $this->assertSame('en', app()->getLocale());
    }

    public function test_new_english_environment_gets_english_defaults()
    {
        $this->useLanguage('en');
        app(SeedTenantDefaults::class)();

        $statuses = LookupValue::query()->list('change_statuses')->pluck('name')->all();
        $this->assertContains('Not started', $statuses);
        $this->assertNotContains('Nieuw', $statuses);
        $this->assertContains('Being handled', LookupValue::query()->list('statuses')->pluck('name')->all());
        $this->assertContains('No longer in use', LookupValue::query()->list('archive_reasons')->pluck('name')->all());

        // Standaardstatus per fase volgt de namen in de hoofdtaal
        $general = ChangeFields::general();
        $this->assertSame(['Not started', 'Being handled', 'Carried out'], [$general['status_request'], $general['status_progress'], $general['status_evaluation']]);

        $this->assertSame([], $this->dutchLeftovers(), 'Nederlandse standaardwaarden in een Engelse omgeving');
    }

    public function test_data_migrations_follow_the_main_language()
    {
        $this->useLanguage('en');
        foreach (['2026_11_23_004100_seed_knowledge_folders', '2026_11_23_005300_change_status_closed', '2026_11_25_000100_seed_archive_reasons'] as $migration) {
            (require database_path("migrations/tenant/{$migration}.php"))->up();
        }

        $this->assertSame(['General', 'Accounts and passwords', 'Hardware', 'Software', 'Network and internet', 'Telephony'], DB::table('knowledge_folders')->orderBy('position')->pluck('name')->all());
        $this->assertContains('Finalised', LookupValue::query()->list('change_statuses')->pluck('name')->all());
        $this->assertContains('Left the organisation', LookupValue::query()->list('archive_reasons')->pluck('name')->all());
        $this->assertSame([], $this->dutchLeftovers());
    }

    public function test_dutch_environment_keeps_the_dutch_names()
    {
        $this->useLanguage('nl');
        app(SeedTenantDefaults::class)();
        (require database_path('migrations/tenant/2026_11_23_005300_change_status_closed.php'))->up();

        $statuses = LookupValue::query()->list('change_statuses')->pluck('name')->all();
        $this->assertContains('Nieuw', $statuses);
        $this->assertContains('Afgesloten', $statuses);
        $this->assertContains('Niet meer in gebruik', LookupValue::query()->list('archive_reasons')->pluck('name')->all());
        $general = ChangeFields::general();
        $this->assertSame(['Nieuw', 'In behandeling', 'Uitgevoerd'], [$general['status_request'], $general['status_progress'], $general['status_evaluation']]);
        $this->assertNotEmpty($this->dutchLeftovers(), 'Controle herkent Nederlandse namen (anders bewijst de Engelse test niets)');
    }

    public function test_old_dutch_status_names_stay_the_default_in_an_english_environment()
    {
        // Omgeving die al Nederlandse namen had en daarna Engels als hoofdtaal kreeg
        foreach (['Nieuw', 'In behandeling', 'Uitgevoerd'] as $i => $name) {
            LookupValue::create(['list' => 'change_statuses', 'name' => $name, 'position' => $i]);
        }
        $this->useLanguage('en');

        $general = ChangeFields::general();
        $this->assertSame(['Nieuw', 'In behandeling', 'Uitgevoerd'], [$general['status_request'], $general['status_progress'], $general['status_evaluation']]);
    }
}
