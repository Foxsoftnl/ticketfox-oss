<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\KnowledgeFolder;
use App\Models\KnowledgeItem;
use App\Models\Person;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class KnowledgeAttachmentTest extends TestCase
{
    use InteractsWithTenant;

    public function test_operator_adds_pdf_and_requester_downloads_it_only_when_public()
    {
        Storage::fake('local');
        $folder = KnowledgeFolder::create(['name' => 'Websitebeheer']);
        $item = KnowledgeItem::query()->forceCreate(['number' => 'KI 0001', 'title' => 'Bericht plaatsen', 'folder_id' => $folder->id, 'status' => 'in_use', 'ssp' => 'visible']);
        $hidden = KnowledgeItem::query()->forceCreate(['number' => 'KI 0002', 'title' => 'Intern', 'folder_id' => $folder->id, 'status' => 'in_use', 'ssp' => 'hidden']);

        $this->actingAs($this->fullRightsUser());
        $this->post("/kennis/{$item->id}/bijlagen", ['files' => [UploadedFile::fake()->create('handleiding.pdf', 120, 'application/pdf')]])->assertRedirect()->assertSessionMissing('success');
        $this->post("/kennis/{$item->id}/bijlagen", ['files' => [UploadedFile::fake()->create('virus.exe', 1)]])->assertSessionHasErrors('files');
        $a = Attachment::sole();
        $this->assertSame('handleiding.pdf', $a->name);
        $this->get("/kennis/{$item->id}")->assertInertia(fn (Assert $p) => $p->where('item.attachments.0.name', 'handleiding.pdf'));
        $this->get("/kennis/bijlagen/{$a->id}")->assertOk();

        // Portaal: alleen bij een openbaar kennisitem, en alleen de eigen bijlage van dat item
        $this->post("/kennis/{$hidden->id}/bijlagen", ['files' => [UploadedFile::fake()->create('intern.pdf', 10, 'application/pdf')]]);
        $intern = Attachment::where('name', 'intern.pdf')->sole();
        $this->actingAs(Person::create(['last_name' => 'Jansen', 'email' => 'j@example.com', 'ssp_access' => true]), 'portal');
        $this->get("/portaal/kennis/{$item->id}")->assertInertia(fn (Assert $p) => $p->where('attachments.0.url', "/portaal/kennis/{$item->id}/bijlagen/{$a->id}"));
        $this->get("/portaal/kennis/{$item->id}/bijlagen/{$a->id}")->assertOk();
        $this->get("/portaal/kennis/{$item->id}/bijlagen/{$intern->id}")->assertNotFound();
        $this->get("/portaal/kennis/{$hidden->id}/bijlagen/{$intern->id}")->assertNotFound();

        $this->actingAs($this->fullRightsUser())->delete("/kennis/bijlagen/{$a->id}")->assertRedirect();
        $this->assertNull(Attachment::find($a->id));
    }
}
