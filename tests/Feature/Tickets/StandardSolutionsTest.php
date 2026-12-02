<?php

namespace Tests\Feature\Tickets;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\StandardSolution;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class StandardSolutionsTest extends TestCase
{
    use InteractsWithTenant;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        $this->actingAs($this->fullRightsUser());
    }

    public function test_create_and_update_solution_with_fields()
    {
        $hw = Category::where('name', 'Hardware')->firstOrFail();
        $sub = Category::create(['name' => 'Kassa', 'parent_id' => $hw->id]);
        $group = OperatorGroup::create(['name' => 'Kassabeheer', 'tasks' => ['second_line']]);
        $status = LookupValue::where('list', 'statuses')->value('id');

        $this->post('/standaardoplossingen', [
            'name' => 'Kassa herstarten', 'subcategory_id' => $sub->id, 'lines' => [1],
            'fields' => ['operator_group_id' => $group->id, 'status_id' => $status, 'impact_id' => null, 'bogus' => 'x'],
            'action' => '<p>Herstart de kassa <script>alert(1)</script></p>', 'action_internal' => false,
        ])->assertRedirect();

        $s = StandardSolution::sole();
        $this->assertSame($hw->id, $s->category_id, 'Subcategorie bepaalt de categorie');
        $this->assertEqualsCanonicalizing(['operator_group_id' => $group->id, 'status_id' => $status], $s->fields);
        $this->assertStringNotContainsString('script', $s->action);

        $this->get("/standaardoplossingen/{$s->id}")->assertOk();
        $this->get('/standaardoplossingen')->assertOk();
    }

    public function test_for_ticket_filters_on_category_subcategory_and_line()
    {
        $hw = Category::where('name', 'Hardware')->firstOrFail();
        $sub = Category::create(['name' => 'Kassa', 'parent_id' => $hw->id]);
        $other = Category::create(['name' => 'Printer', 'parent_id' => $hw->id]);
        StandardSolution::create(['name' => 'Algemeen', 'lines' => [1, 2], 'fields' => []]);
        StandardSolution::create(['name' => 'Hardware', 'category_id' => $hw->id, 'lines' => [1, 2], 'fields' => []]);
        StandardSolution::create(['name' => 'Kassa', 'category_id' => $hw->id, 'subcategory_id' => $sub->id, 'lines' => [1], 'fields' => []]);
        StandardSolution::create(['name' => 'Printer', 'category_id' => $hw->id, 'subcategory_id' => $other->id, 'lines' => [1, 2], 'fields' => []]);

        $names = fn ($q) => collect($this->getJson('/standaardoplossingen/voor-melding?'.$q)->assertOk()->json())->pluck('name')->all();

        $this->assertSame(['Kassa', 'Hardware', 'Algemeen'], $names("categorie={$hw->id}&subcategorie={$sub->id}&lijn=1"));
        $this->assertSame(['Hardware', 'Algemeen'], $names("categorie={$hw->id}&subcategorie={$sub->id}&lijn=2"));
        $this->assertSame(['Algemeen'], $names('lijn=1'));
    }

    public function test_used_counter_and_archive()
    {
        $s = StandardSolution::create(['name' => 'Wachtwoord resetten', 'lines' => [1, 2], 'fields' => []]);
        $this->postJson("/standaardoplossingen/{$s->id}/gebruikt")->assertOk();
        $this->assertSame(1, $s->fresh()->used);
        $this->post("/standaardoplossingen/{$s->id}/archiveren")->assertRedirect();
        $this->assertSame([], $this->getJson('/standaardoplossingen/voor-melding?lijn=1')->json());
    }
}
