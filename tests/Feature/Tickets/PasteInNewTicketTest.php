<?php

namespace Tests\Feature\Tickets;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Person;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Schermafdruk plakken in een nieuwe melding (nog geen nummer): tijdelijk bewaren, bij opslaan koppelen. */
class PasteInNewTicketTest extends TestCase
{
    use InteractsWithTenant;

    public function test_pasted_image_in_a_new_ticket_becomes_an_attachment_on_save()
    {
        Storage::fake('local');
        app(SeedTicketDefaults::class)();
        $group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        $me = $this->fullRightsUser();
        $this->actingAs($me);

        $staged = $this->post('/meldingen/bijlagen/tijdelijk', ['files' => [UploadedFile::fake()->image('image.png', 40, 20)]], ['Accept' => 'application/json'])
            ->assertOk()->json();
        $this->assertCount(1, $staged);
        $url = $staged[0]['url'];
        $this->assertStringStartsWith('/bijlagen/tijdelijk/', $url);
        // Voorbeeld alleen voor wie het uploadde
        $this->get($url)->assertOk();
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->actingAs($me);

        $this->post('/meldingen', [
            'request' => '<p>Zie schermafdruk:</p><img src="'.$url.'?bekijken=1" alt="image.png">',
            'line' => 1, 'caller_id' => Person::create(['last_name' => 'Jansen', 'number' => uniqid()])->id, 'subject' => 'Met schermafdruk',
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'operator_group_id' => $group->id,
            'impact_id' => LookupValue::query()->list('impacts')->value('id'), 'urgency_id' => LookupValue::query()->list('urgencies')->value('id'),
            'staged_attachments' => [$staged[0]['id']],
        ])->assertSessionHasNoErrors();

        $t = Ticket::where('subject', 'Met schermafdruk')->firstOrFail();
        $att = $t->attachments()->sole();
        $this->assertSame('image.png', $att->name);
        Storage::disk('local')->assertExists($att->path);
        $body = (string) $t->actions()->where('type', 'request')->value('body');
        $this->assertStringContainsString('src="/bijlagen/'.$att->id.'?bekijken', $body);
        $this->assertStringNotContainsString('/bijlagen/tijdelijk/', $body);
        // Tijdelijke link werkt daarna niet meer
        $this->get($url)->assertNotFound();
    }

    public function test_upload_on_an_existing_ticket_returns_the_new_revision_only_when_the_tab_was_up_to_date()
    {
        Storage::fake('local');
        app(SeedTicketDefaults::class)();
        $this->actingAs($this->fullRightsUser());
        $t = Ticket::forceCreate(['line' => 1, 'subject' => 'Bestaand', 'number' => '26 11 30 901']);
        $rev = $t->fresh()->updated_at->getTimestamp();
        $this->travel(5)->seconds();

        // Tabblad had de laatste versie: nieuwe versie terug, opslaan daarna geeft geen conflict
        $res = $this->post("/meldingen/{$t->id}/bijlagen", ['files' => [UploadedFile::fake()->image('a.png')]], ['Accept' => 'application/json', 'X-TF-Rev' => (string) $rev])->assertOk();
        $this->assertSame((string) $t->fresh()->updated_at->getTimestamp(), $res->headers->get('X-TF-Rev-New'));

        // Verouderde versie (iemand anders wijzigde tussendoor): geen nieuwe versie, het conflict blijft zichtbaar
        $this->travel(5)->seconds();
        $res = $this->post("/meldingen/{$t->id}/bijlagen", ['files' => [UploadedFile::fake()->image('b.png')]], ['Accept' => 'application/json', 'X-TF-Rev' => (string) $rev])->assertOk();
        $this->assertNull($res->headers->get('X-TF-Rev-New'));
    }
}
