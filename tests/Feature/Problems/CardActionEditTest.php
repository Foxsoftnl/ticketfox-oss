<?php

namespace Tests\Feature\Problems;

use App\Models\OperatorGroup;
use App\Models\PermissionGroup;
use App\Models\Problem;
use App\Models\User;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Acties op problemen/wijzigingen/activiteiten: markeren, eigen actie bewerken en verwijderen (zoals bij meldingen). */
class CardActionEditTest extends TestCase
{
    use InteractsWithTenant;

    public function test_flag_edit_and_delete_own_action_but_not_someone_elses()
    {
        $me = $this->fullRightsUser();
        $this->actingAs($me);
        $p = Problem::create(['subject' => 'Wifi valt weg']);
        $mine = $p->logAction('<p>Mijn actie</p>', $me->id);
        $other = $p->logAction('<p>Van een collega</p>', User::factory()->create()->id);

        $this->patch("/kaartacties/{$other->id}", ['flagged' => true])->assertRedirect();
        $this->assertTrue($other->fresh()->flagged, 'Markeren mag bij elke actie');
        $this->patch("/kaartacties/{$mine->id}", ['body' => '<p>Mijn actie, verbeterd</p>'])->assertRedirect();
        $this->assertStringContainsString('verbeterd', $mine->fresh()->body);
        $this->assertNotNull($mine->fresh()->edited_at);

        $timeline = collect($p->fresh()->timeline());
        $this->assertTrue($timeline->firstWhere('id', $mine->id)['can_edit']);

        $this->delete("/kaartacties/{$mine->id}")->assertRedirect();
        $this->assertNull($mine->fresh());
        $this->assertTrue($p->cardActions()->where('type', 'system')->where('body', 'Actie verwijderd')->exists());
        $this->assertTrue($other->fresh()->exists());
    }

    public function test_cannot_edit_or_delete_someone_elses_action_without_admin()
    {
        $p = Problem::create(['subject' => 'Printer']);
        $other = $p->logAction('<p>Van een collega</p>', User::factory()->create()->id);
        // Gewone behandelaar met schrijfrechten op problemen, geen applicatiebeheerder
        $me = User::factory()->create(['can_login' => true]);
        $rights = PermissionGroup::create(['name' => 'Problemen', 'permissions' => ['problems.problems' => ['read', 'write']]]);
        $group = OperatorGroup::create(['name' => 'Tweede lijn', 'tasks' => []]);
        $group->permissionGroups()->attach($rights);
        $group->operators()->attach($me);
        $this->actingAs($me);
        $this->patch("/kaartacties/{$other->id}", ['flagged' => true])->assertRedirect();

        $this->patch("/kaartacties/{$other->id}", ['body' => '<p>Overschreven</p>'])->assertForbidden();
        $this->delete("/kaartacties/{$other->id}")->assertForbidden();
    }

    public function test_decision_note_can_be_edited_but_the_decision_not_deleted()
    {
        $me = $this->fullRightsUser();
        $this->actingAs($me);
        $p = Problem::create(['subject' => 'Akkoord']);
        $d = $p->logDecision(true, 'Akkoord "direct live"', $me->id);
        $this->assertSame('<p>Akkoord &quot;direct live&quot;</p>', $d->body);

        $this->patch("/kaartacties/{$d->id}", ['body' => '<p>Akkoord, direct live</p>'])->assertRedirect();
        $this->assertSame('<p>Akkoord, direct live</p>', $d->fresh()->body);
        $this->assertSame('approved', $d->fresh()->meta['decision']);
        $this->delete("/kaartacties/{$d->id}")->assertForbidden();
        $this->patch("/kaartacties/{$d->id}", ['flagged' => true])->assertForbidden();
    }
}
