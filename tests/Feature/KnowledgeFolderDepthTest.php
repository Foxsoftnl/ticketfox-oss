<?php

namespace Tests\Feature;

use App\Models\KnowledgeFolder;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class KnowledgeFolderDepthTest extends TestCase
{
    use InteractsWithTenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->fullRightsUser());
    }

    public function test_folders_go_at_most_three_levels_deep()
    {
        $root = KnowledgeFolder::create(['name' => 'TicketFox']);
        $sub = KnowledgeFolder::create(['name' => 'E-mail', 'parent_id' => $root->id]);

        $this->post('/kennis/mappen', ['name' => 'Microsoft', 'parent_id' => $sub->id])->assertRedirect();
        $third = KnowledgeFolder::where('name', 'Microsoft')->firstOrFail();

        $this->post('/kennis/mappen', ['name' => 'Te diep', 'parent_id' => $third->id])->assertStatus(422);
        $this->assertFalse(KnowledgeFolder::where('name', 'Te diep')->exists());
    }

    public function test_moving_a_folder_respects_the_depth_including_its_subfolders()
    {
        $a = KnowledgeFolder::create(['name' => 'A']);
        $a2 = KnowledgeFolder::create(['name' => 'A2', 'parent_id' => $a->id]);
        $b = KnowledgeFolder::create(['name' => 'B']);
        KnowledgeFolder::create(['name' => 'B2', 'parent_id' => $b->id]);

        // B (met submap) onder A2 → 4 lagen: geweigerd
        $this->put("/kennis/mappen/{$b->id}", ['parent_id' => $a2->id])->assertStatus(422);
        // B (met submap) onder A → 3 lagen: mag
        $this->put("/kennis/mappen/{$b->id}", ['parent_id' => $a->id])->assertRedirect();
        $this->assertSame($a->id, $b->fresh()->parent_id);
    }
}
