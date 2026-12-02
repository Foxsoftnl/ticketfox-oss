<?php

namespace Tests\Feature\Reports;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\LookupValue;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Ticket;
use App\Reports\ReportCatalog;
use App\Reports\ReportEngine;
use App\Support\SettingsSchema;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Rapporten over het gebruik van de selfserviceportal en de herkomst van meldingen. */
class PortalUsageReportTest extends TestCase
{
    use InteractsWithTenant;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
    }

    private function report(array $def): array
    {
        $u = $this->fullRightsUser();

        return ReportEngine::run(ReportEngine::normalize($def, $u), $u);
    }

    public function test_portal_visits_are_counted_per_person_per_day_without_operator_views()
    {
        $org = Organisation::create(['name' => 'Bakkerij De Korst']);
        $p = Person::create(['first_name' => 'Sanne', 'last_name' => 'Jansen', 'email' => 'sanne@example.com', 'ssp_access' => true, 'organisation_id' => $org->id]);
        $q = Person::create(['first_name' => 'Piet', 'last_name' => 'Bakker', 'email' => 'piet@example.com', 'ssp_access' => true, 'organisation_id' => $org->id]);

        // Standaard uit: niets vastleggen
        $this->actingAs($p, 'portal');
        $this->get('/portaal')->assertOk();
        $this->assertSame(0, DB::table('portal_visits')->count());
        Setting::put('privacy.settings', ['portal_visits_enabled' => true]);
        SettingsSchema::flush();

        $this->get('/portaal')->assertOk();
        $this->get('/portaal')->assertOk();
        $this->get('/portaal/kennis')->assertOk();
        $this->actingAs($q, 'portal');
        $this->get('/portaal')->assertOk();

        $this->assertSame(2, (int) DB::table('portal_visits')->where('person_id', $p->id)->where('page', 'start')->value('views'));
        $this->assertSame(3, DB::table('portal_visits')->count());

        $r = $this->report(['source' => 'portal_visits', 'measure' => 'visitors', 'date' => 'date', 'group' => 'organisation', 'period' => ['preset' => 'today']]);
        $this->assertSame(2, (int) $r['rows'][0]['total']);
        $this->assertSame('Bakkerij De Korst', $r['rows'][0]['label']);
        $pages = $this->report(['source' => 'portal_visits', 'measure' => 'views', 'date' => 'date', 'group' => 'page', 'period' => ['preset' => 'today']]);
        $this->assertSame(['Kennisbank en nieuws' => 1, 'Startpagina' => 3], collect($pages['rows'])->mapWithKeys(fn ($row) => [$row['label'] => (int) $row['total']])->sortKeys()->all());

        // Geen doorklik naar personen
        $this->assertSame([], ReportEngine::details(ReportEngine::normalize(['source' => 'portal_visits', 'group' => 'organisation'], $this->fullRightsUser()), $this->fullRightsUser(), (string) $org->id, null));

        // Een behandelaar die zijn eigen portaal bekijkt telt niet mee
        $op = $this->fullRightsUser();
        $own = Person::create(['last_name' => 'Behandelaar', 'email' => 'op@example.com', 'ssp_access' => true]);
        $op->forceFill(['person_id' => $own->id])->save();
        auth('portal')->logout();
        $this->actingAs($op)->get('/portaal');
        $this->assertSame(0, DB::table('portal_visits')->where('person_id', $own->id)->count());
    }

    public function test_visits_are_deleted_after_the_retention_period()
    {
        $p = Person::create(['last_name' => 'Oud', 'ssp_access' => true]);
        DB::table('portal_visits')->insert([
            ['date' => now()->subMonths(13)->toDateString(), 'person_id' => $p->id, 'page' => 'start', 'views' => 1],
            ['date' => now()->subMonths(2)->toDateString(), 'person_id' => $p->id, 'page' => 'start', 'views' => 1],
        ]);
        Artisan::call('privacy:run', ['--tenant' => tenant('id')]);
        $this->assertSame(1, DB::table('portal_visits')->count());

        Setting::put('privacy.settings', ['portal_visits_months' => 1]);
        Artisan::call('privacy:run', ['--tenant' => tenant('id')]);
        $this->assertSame(0, DB::table('portal_visits')->count());
    }

    public function test_origin_department_and_search_terms_without_result()
    {
        $entry = fn (string $n) => LookupValue::query()->list('entry_types')->where('name', $n)->value('id');
        $p = Person::create(['last_name' => 'Jansen', 'department' => 'Financiën']);
        $base = ['line' => 1, 'subject' => 'x', 'reported_at' => now(), 'caller_id' => $p->id];
        $n = 0;
        $make = function (array $a) use ($base, &$n) {
            return Ticket::query()->forceCreate($a + $base + ['number' => 'H'.(++$n)]);
        };
        $make(['entry_type_id' => $entry('Selfserviceportaal')]);
        $make(['entry_type_id' => $entry('Selfserviceportaal')]);
        $make(['entry_type_id' => $entry('E-mail')]);

        $origin = collect($this->report(['source' => 'tickets', 'group' => 'origin', 'period' => ['preset' => 'today']])['rows'])
            ->mapWithKeys(fn ($r) => [$r['label'] => (int) $r['total']])->sortKeys()->all();
        $this->assertSame(['E-mail' => 1, 'Selfserviceportaal' => 2], $origin);
        $this->assertSame('Financiën', $this->report(['source' => 'tickets', 'group' => 'department', 'period' => ['preset' => 'today']])['rows'][0]['label']);

        DB::table('portal_search_terms')->insert([['term' => 'vpn', 'results' => 0], ['term' => 'vpn', 'results' => 0], ['term' => 'printer', 'results' => 3]]);
        $r = $this->report(ReportCatalog::all()['portaal-zoektermen-zonder-resultaat']['definition']);
        $this->assertSame([['vpn', 2]], collect($r['rows'])->map(fn ($row) => [$row['label'], (int) $row['total']])->all());
    }
}
