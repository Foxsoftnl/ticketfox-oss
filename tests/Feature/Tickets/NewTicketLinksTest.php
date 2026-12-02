<?php

namespace Tests\Feature\Tickets;

use App\Actions\Tenants\SeedAssetDefaults;
use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Category;
use App\Models\KnowledgeFolder;
use App\Models\KnowledgeItem;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Person;
use App\Models\Ticket;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class NewTicketLinksTest extends TestCase
{
    use InteractsWithTenant;

    public function test_links_chosen_before_the_first_save_are_made_on_save()
    {
        app(SeedTicketDefaults::class)();
        app(SeedAssetDefaults::class)();
        $group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        $this->actingAs($this->fullRightsUser());
        $person = Person::create(['last_name' => 'Collega', 'number' => uniqid()]);
        $asset = Asset::forceCreate(['asset_type_id' => AssetType::where('name', 'PC / laptop')->value('id'), 'number' => 'PC-9001', 'data' => []]);
        $ki = KnowledgeItem::forceCreate(['title' => 'Printer resetten', 'folder_id' => KnowledgeFolder::create(['name' => 'Hardware'])->id, 'status' => 'in_use', 'ssp' => 'hidden', 'number' => 'KI 9001']);

        $this->post('/meldingen', ['request' => '<p>Verzoek</p>',
            'line' => 1, 'caller_id' => Person::create(['last_name' => 'Jansen', 'number' => uniqid()])->id, 'subject' => 'Met koppelingen',
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'operator_group_id' => $group->id,
            'impact_id' => LookupValue::query()->list('impacts')->value('id'), 'urgency_id' => LookupValue::query()->list('urgencies')->value('id'),
            'pending_links' => ['personen' => [$person->id], 'middelen' => [$asset->id], 'kennisitems' => [$ki->id]],
        ])->assertSessionHasNoErrors();

        $t = Ticket::where('subject', 'Met koppelingen')->firstOrFail();
        $this->assertSame([$person->id], $t->persons()->pluck('persons.id')->all());
        $this->assertSame([$asset->id], $t->assets()->pluck('assets.id')->all());
        $this->assertSame([$ki->id], $t->knowledgeItems()->pluck('knowledge_items.id')->all());

        // Dashboardwidget "Kennisitem"
        $this->getJson("/kennis/{$ki->id}/widget")->assertOk()->assertJsonPath('title', 'Printer resetten');
    }
}
