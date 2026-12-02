<?php

namespace Tests\Feature\Mobile;

use App\Actions\Tenants\SeedAssetDefaults;
use App\Actions\Tenants\SeedTicketDefaults;
use App\Http\Middleware\MobileDeviceLock;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Category;
use App\Models\Location;
use App\Models\LookupValue;
use App\Models\MobileDevice;
use App\Models\OperatorGroup;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use App\Support\Modules;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class MobileTest extends TestCase
{
    use InteractsWithTenant;

    private User $me;

    private OperatorGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        app(SeedAssetDefaults::class)();
        $this->group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line', 'second_line']]);
        $this->me = $this->fullRightsUser(['name' => 'Monteur']);
        $this->me->operatorGroups()->attach($this->group);
        $this->actingAs($this->me);
        // Apparaatkeuze test test_private_device_pin_lock_and_shared_device_logout apart
        Setting::put('mobile.settings', ['device_choice' => false]);
    }

    private function ticket(array $extra = []): Ticket
    {
        return app(TicketService::class)->save(new Ticket, array_merge([
            'line' => 1, 'caller_id' => Person::create(['last_name' => 'Jansen', 'number' => uniqid()])->id, 'subject' => 'Printer stuk',
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'operator_group_id' => $this->group->id,
            'impact_id' => LookupValue::query()->list('impacts')->value('id'), 'urgency_id' => LookupValue::query()->list('urgencies')->value('id'),
        ], $extra), $this->me);
    }

    public function test_views_filter_by_who_and_group_and_are_remembered()
    {
        $mine = $this->ticket(['operator_id' => $this->me->id]);
        $open = $this->ticket();
        $other = OperatorGroup::create(['name' => 'Den Helder', 'tasks' => ['first_line']]);
        $elsewhere = $this->ticket(['operator_group_id' => $other->id]);

        $ids = fn (string $view) => collect($this->get('/m?weergave='.$view)->assertOk()->viewData('page')['props']['items'])->pluck('id')->sort()->values()->all();
        $this->assertSame([$mine->id], $ids('mijn'));
        $this->assertSame(collect([$mine->id, $open->id])->sort()->values()->all(), $ids('mijnopen'));

        // Eigen weergave: niet toegewezen in groep Den Helder
        $this->post('/m/weergaven', ['name' => 'Den Helder', 'wie' => 'open', 'groepen' => [$other->id]])->assertRedirect();
        $view = collect($this->me->fresh()->preference('mobile_views'))->firstWhere('name', 'Den Helder');
        $this->assertSame([$elsewhere->id], $ids($view['id']));

        // Zonder parameter: de laatst gekozen weergave
        $this->assertSame($view['id'], $this->get('/m')->viewData('page')['props']['view']['id']);

        $this->delete('/m/weergaven/'.$view['id'])->assertRedirect();
        $this->assertSame([], (array) $this->me->fresh()->preference('mobile_views'));
    }

    public function test_views_have_a_sort_order_and_standard_views_can_be_changed_and_restored()
    {
        $old = $this->ticket(['operator_id' => $this->me->id]);
        $new = $this->ticket(['operator_id' => $this->me->id]);
        $old->forceFill(['created_at' => now()->subDays(3)])->saveQuietly();

        // Standaardweergave "Mijn meldingen" aanpassen: nieuwste eerst
        $this->post('/m/weergaven', ['id' => 'mijn', 'name' => 'Mijn dienst', 'wie' => 'mijn', 'sort' => 'nieuw'])->assertRedirect('/m?weergave=mijn');
        $props = $this->get('/m?weergave=mijn')->assertOk()->viewData('page')['props'];
        $this->assertSame('Mijn dienst', $props['view']['name']);
        $this->assertSame([$new->id, $old->id], collect($props['items'])->pluck('id')->all());
        $this->assertCount(3, array_filter($props['views'], fn ($v) => $v['fixed'] ?? false));

        $this->post('/m/weergaven', ['id' => 'mijn', 'name' => 'Mijn dienst', 'wie' => 'mijn', 'sort' => 'oud'])->assertRedirect();
        $this->assertSame([$old->id, $new->id], collect($this->get('/m?weergave=mijn')->viewData('page')['props']['items'])->pluck('id')->all());

        // Standaard herstellen
        $this->delete('/m/weergaven/mijn')->assertRedirect('/m?weergave=mijn');
        $this->assertSame('Mijn meldingen', $this->get('/m?weergave=mijn')->viewData('page')['props']['view']['name']);

        $this->post('/m/weergaven', ['name' => 'X', 'wie' => 'mijn', 'sort' => 'onzin'])->assertSessionHasErrors('sort');
    }

    public function test_quick_pick_up_and_complete_from_the_list()
    {
        $t = $this->ticket();
        $this->post("/m/meldingen/{$t->id}/snel", ['what' => 'oppakken'])->assertSessionHasNoErrors();
        $this->assertSame($this->me->id, $t->fresh()->operator_id);

        $this->post("/m/meldingen/{$t->id}/snel", ['what' => 'gereed'])->assertSessionHasNoErrors();
        $this->assertNotNull($t->fresh()->completed_at);
    }

    public function test_ticket_page_and_create_with_defaults()
    {
        $t = $this->ticket();
        $page = $this->get("/m/meldingen/{$t->id}")->assertOk()->viewData('page');
        $this->assertSame('mobiel/melding', $page['component']);
        $this->assertSame('Printer stuk', $page['props']['ticket']['subject']);

        $caller = Person::create(['last_name' => 'Pietersen', 'number' => uniqid()]);
        $this->post('/m/meldingen', [
            'line' => 1, 'caller_id' => $caller->id, 'subject' => 'Scherm flikkert', 'request' => '<p>Sinds vanochtend</p>',
            'category_id' => Category::where('name', 'Hardware')->value('id'), 'operator_group_id' => $this->group->id,
            // Zoals het formulier ze meestuurt (extra velden: standaardwaarde of keuze)
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'),
            'impact_id' => LookupValue::query()->list('impacts')->value('id'), 'urgency_id' => LookupValue::query()->list('urgencies')->value('id'),
        ])->assertSessionHasNoErrors();
        $new = Ticket::where('subject', 'Scherm flikkert')->firstOrFail();
        $this->assertNotNull($new->status_id, 'Status krijgt de standaardwaarde');
        $this->assertNotNull($new->entry_type_id, 'Soort binnenkomst krijgt de standaardwaarde');
        $this->assertSame(['ticket_type_id', 'impact_id', 'urgency_id'], collect($this->get('/m/meldingen/nieuw')->viewData('page')['props']['extra'])->pluck('key')->all());
    }

    public function test_scan_finds_asset_by_number_serial_and_label_link()
    {
        $this->post('/assets', ['asset_type_id' => AssetType::where('name', 'PC / laptop')->value('id'),
            'data' => ['merk' => 'Lenovo', 'type' => 'T14', 'serienummer' => 'SN-4455']])->assertSessionHasNoErrors();
        $a = Asset::latest('id')->firstOrFail();
        $compact = str_replace(['-', ' '], '', strtolower($a->number));

        $this->getJson('/m/scan?code='.$compact)->assertJsonPath('id', $a->id);
        $this->getJson('/m/scan?code=SN-4455')->assertJsonPath('id', $a->id);
        $this->getJson('/m/scan?code='.urlencode("https://x.ticketfox.cloud/m/assets/{$a->id}"))->assertJsonPath('id', $a->id);
        $this->getJson('/m/scan?code=bestaatniet')->assertJsonPath('id', null);
        $this->get("/m/assets/{$a->id}")->assertOk();
    }

    public function test_phone_opens_mobile_and_view_choice_is_remembered()
    {
        $iphone = ['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Mobile/15E148 Safari/604.1'];
        $this->withHeaders($iphone)->get('/dashboard')->assertRedirect('/m');
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Macintosh) Safari'])->get('/dashboard')->assertOk();

        $this->get('/weergave/desktop')->assertRedirect('/dashboard')->assertCookie('tf_view', 'desktop', false);
        $this->withUnencryptedCookie('tf_view', 'desktop')->withHeaders($iphone)->get('/dashboard')->assertOk();
        $this->withUnencryptedCookie('tf_view', 'mobiel')->get('/start')->assertRedirect('/m');
        $this->get('/m/manifest.webmanifest')->assertOk()->assertJsonPath('start_url', '/start');
    }

    public function test_private_device_pin_lock_and_shared_device_logout()
    {
        Setting::put('mobile.settings', ['device_choice' => true]);
        // Nog geen apparaat gekozen: eerst kiezen
        $this->get('/m')->assertRedirect('/m/apparaat');
        $this->post('/m/apparaat', ['kind' => 'private', 'pin' => '111111'])->assertSessionHasErrors('pin');
        $res = $this->post('/m/apparaat', ['kind' => 'private', 'pin' => '135790'])->assertRedirect('/m');
        $cookie = $res->getCookie(MobileDevice::COOKIE)->getValue();
        $this->withCookie(MobileDevice::COOKIE, $cookie);
        $this->get('/m')->assertOk();

        // Lang niet gebruikt: de werkplek in een desktopbrowser blijft open, de app is vergrendeld
        $this->withSession([MobileDeviceLock::LAST => time() - 3600, MobileDeviceLock::UNLOCKED => true]);
        $this->get('/dashboard')->assertOk();
        $this->get('/m')->assertRedirect('/m/ontgrendelen');
        $this->post('/m/ontgrendelen', ['pin' => '000000'])->assertSessionHasErrors('pin');
        $this->post('/m/ontgrendelen', ['pin' => '135790'])->assertRedirect();
        $this->get('/m')->assertOk();

        // App opnieuw geopend: vergrendelen, ontgrendelen brengt je terug waar je was
        $this->assertNotNull($this->get('/m')->viewData('page')['props']['mobile']['lock']);
        $this->post('/m/vergrendelen', ['terug' => '/m/assets'])->assertRedirect('/m/ontgrendelen');
        $this->post('/m/ontgrendelen', ['pin' => '135790'])->assertRedirect('/m/assets');

        // Gedeeld apparaat: uitloggen na niet gebruiken
        $this->post('/m/apparaat/vergeten');
        $this->actingAs($this->me);
        $res = $this->post('/m/apparaat', ['kind' => 'shared'])->assertRedirect('/m');
        $this->withCookie(MobileDevice::COOKIE, $res->getCookie(MobileDevice::COOKIE)->getValue());
        $this->withSession([MobileDeviceLock::LAST => time() - 7200]);
        $this->get('/m')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_assets_can_be_created_in_the_app_only_when_enabled()
    {
        $type = AssetType::where('name', 'PC / laptop')->firstOrFail();
        $this->get('/m/assets/nieuw')->assertForbidden();

        Setting::put('mobile.settings', ['device_choice' => false, 'assets_create' => true]);
        $this->get('/m/assets/nieuw')->assertOk();
        $this->get('/m/assets/nieuw?soort='.$type->id)->assertOk();
        $this->post('/m/assets', ['asset_type_id' => $type->id, 'data' => ['merk' => 'Dell', 'type' => 'Latitude', 'serienummer' => 'APP-1']])->assertSessionHasNoErrors();
        $this->assertSame('Dell', Asset::latest('id')->first()->data['merk']);

        // Functies → Mobiele app uit: de app is weg (ook het installeren en het doorsturen van telefoons)
        Setting::put('modules.enabled', ['mobile' => false]);
        Modules::flush();
        $this->get('/m')->assertNotFound();
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Mobile/15E148'])->get('/dashboard')->assertOk();
    }

    public function test_escalate_from_the_app_like_the_card()
    {
        $t = $this->ticket();
        $values = $this->get("/m/meldingen/{$t->id}")->viewData('page')['props']['values'];
        $this->put("/meldingen/{$t->id}", array_merge($values, ['line' => 2, 'operator_group_id' => $this->group->id, 'operator_id' => null, 'escalation_reason' => 'Ter plekke niet op te lossen']),
            ['X-TF-Changed' => 'line,operator_group_id,operator_id,escalation_reason'])->assertSessionHasNoErrors();
        $this->assertSame(2, $t->fresh()->line);
        $this->assertTrue($this->get("/m/meldingen/{$t->id}")->viewData('page')['props']['can']['deescalate']);
    }

    public function test_two_locations_device_forget_and_status_setting()
    {
        $this->post('/assets', ['asset_type_id' => AssetType::where('name', 'PC / laptop')->value('id'),
            'data' => ['merk' => 'HP', 'type' => 'X', 'serienummer' => 'LOC-1']])->assertSessionHasNoErrors();
        $a = Asset::latest('id')->firstOrFail();
        $org = Organisation::create(['name' => 'Gemeente']);
        $l1 = Location::create(['name' => 'Alkmaar', 'organisation_id' => $org->id]);
        $l2 = Location::create(['name' => 'Den Helder', 'organisation_id' => $org->id]);
        $this->post("/assets/{$a->id}/toewijzen", ['kind' => 'location', 'id' => $l1->id])->assertSessionHasNoErrors();
        $this->post("/assets/{$a->id}/toewijzen", ['kind' => 'location', 'id' => $l2->id])->assertSessionHasNoErrors();
        $this->assertSame(2, $a->assignments()->count(), 'Meerdere locaties tegelijk');

        Setting::put('assets.settings', ['status_enabled' => false]);
        $this->assertFalse($this->get("/m/assets/{$a->id}")->viewData('page')['props']['can']['status']);

        $d = MobileDevice::create(['user_id' => $this->me->id, 'token_hash' => hash('sha256', 'x'), 'kind' => 'private', 'pin_hash' => bcrypt('135790')]);
        $this->delete("/settings/apparaten/{$d->id}")->assertRedirect();
        $this->assertModelMissing($d);
    }
}
