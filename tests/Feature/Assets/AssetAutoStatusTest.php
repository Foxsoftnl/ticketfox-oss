<?php

namespace Tests\Feature\Assets;

use App\Actions\Tenants\SeedAssetDefaults;
use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Ticket;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class AssetAutoStatusTest extends TestCase
{
    use InteractsWithTenant;

    private OperatorGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        app(SeedAssetDefaults::class)();
        $this->group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line', 'second_line']]);
        $u = $this->fullRightsUser();
        $u->operatorGroups()->attach($this->group);
        $this->actingAs($u);
    }

    private function asset(): Asset
    {
        $this->post('/assets', ['asset_type_id' => AssetType::where('name', 'PC / laptop')->value('id'),
            'data' => ['merk' => 'Lenovo', 'type' => 'T14', 'serienummer' => uniqid()]])->assertSessionHasNoErrors();

        return Asset::latest('id')->firstOrFail();
    }

    private function ticket(string $type, array $extra = []): Ticket
    {
        $this->post('/meldingen', array_merge([
            'line' => 1, 'caller_id' => Person::create(['last_name' => 'Jansen'])->id, 'subject' => 'Laptop start niet',
            'ticket_type_id' => LookupValue::where('name', $type)->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'impact_id' => LookupValue::query()->list('impacts')->value('id'), 'urgency_id' => LookupValue::query()->list('urgencies')->value('id'),
            'operator_group_id' => $this->group->id, 'request' => '<p>Kapot</p>',
        ], $extra))->assertSessionHasNoErrors();

        return Ticket::latest('id')->firstOrFail();
    }

    private function complete(Ticket $t): void
    {
        $this->put("/meldingen/{$t->id}", ['line' => 1, 'caller_id' => $t->caller_id, 'subject' => $t->subject, 'ticket_type_id' => $t->ticket_type_id,
            'category_id' => $t->category_id, 'impact_id' => $t->impact_id, 'urgency_id' => $t->urgency_id, 'operator_group_id' => $t->operator_group_id,
            'asset_id' => $t->asset_id, 'completed' => true, 'action' => '<p>Opgelost</p>'])->assertSessionHasNoErrors();
    }

    public function test_open_outage_ticket_makes_asset_non_operational_until_completed()
    {
        $a = $this->asset();
        $this->assertTrue($a->operational);

        // Een vraag telt niet, een storing wel
        $this->ticket('Vraag', ['asset_id' => $a->id]);
        $this->assertTrue($a->fresh()->operational);
        $t = $this->ticket('Storing', ['asset_id' => $a->id]);
        $this->assertFalse($a->fresh()->operational);
        $this->assertTrue($a->history()->where('field', 'Status')->where('new', "Niet operationeel door melding {$t->number}")->exists());

        $this->complete($t);
        $this->assertTrue($a->fresh()->operational);
        $this->assertTrue($a->history()->where('new', 'Operationeel (storing opgelost)')->exists());

        // Via Koppelingen → Middelen telt ook
        $t2 = $this->ticket('Storing');
        $this->post("/meldingen/{$t2->id}/koppelingen/middelen", ['ids' => [$a->id]])->assertRedirect();
        $this->assertFalse($a->fresh()->operational);
    }

    public function test_manual_status_and_disabled_setting_are_respected()
    {
        $manual = $this->asset();
        $this->put("/assets/{$manual->id}", ['auto_status' => false, 'operational' => true])->assertSessionHasNoErrors();
        $this->ticket('Storing', ['asset_id' => $manual->id]);
        $this->assertTrue($manual->fresh()->operational, 'Status handmatig gaat voor');

        Setting::put('assets.settings', ['auto_status_enabled' => false]);
        $a = $this->asset();
        $this->ticket('Storing', ['asset_id' => $a->id]);
        $this->assertTrue($a->fresh()->operational, 'Uitgezet voor de omgeving');

        // Eigen keuze van meldingsoorten
        Setting::put('assets.settings', ['auto_status_enabled' => true, 'auto_status_types' => [(string) LookupValue::where('name', 'Vraag')->value('id')]]);
        $b = $this->asset();
        $this->ticket('Storing', ['asset_id' => $b->id]);
        $this->assertTrue($b->fresh()->operational);
        $this->ticket('Vraag', ['asset_id' => $b->id]);
        $this->assertFalse($b->fresh()->operational);
    }
}
