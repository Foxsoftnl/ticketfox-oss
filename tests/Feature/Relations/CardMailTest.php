<?php

namespace Tests\Feature\Relations;

use App\Models\MailAction;
use App\Models\Person;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Mailen vanaf de persoons-/behandelaarskaart (Meer → E-mail versturen), als tabblad in TicketFox. */
class CardMailTest extends TestCase
{
    use InteractsWithTenant;

    public function test_person_card_offers_mail_submenu_and_mail_opens_as_tab_and_sends()
    {
        Mail::fake();
        $this->actingAs($this->fullRightsUser());
        $p = Person::create(['first_name' => 'Els', 'last_name' => 'Jansen', 'email' => 'els@example.com']);
        $tpl = MailAction::create(['name' => 'Algemene mail', 'lines' => [1, 2], 'active' => true, 'manual' => true, 'to' => '[E-mail_aanmelder]',
            'subject' => 'Hallo [Voornaam_aanmelder]', 'format' => 'editor', 'body' => '<p>Beste [Voornaam_aanmelder] van [Organisatie_aanmelder]</p>']);

        $this->get("/personen/{$p->id}")->assertOk()->assertInertia(fn ($a) => $a->where('record.actions', fn ($actions) => collect($actions)
            ->contains(fn ($x) => $x['label'] === 'E-mail versturen' && collect($x['children'])->pluck('label')->contains('Algemene mail')
                && collect($x['children'])->pluck('label')->contains('Nieuwe e-mail'))));

        $this->get("/personen/{$p->id}/mail")->assertOk()
            ->assertInertia(fn ($a) => $a->component('mail/link-mail')->where('draft.to', 'els@example.com')->where('hint', ''));
        $this->get("/personen/{$p->id}/mail?sjabloon={$tpl->id}")->assertOk()
            ->assertInertia(fn ($a) => $a->where('draft.subject', 'Hallo Els')->where('draft.body', fn ($b) => str_contains($b, 'Beste Els')));

        $this->postJson("/personen/{$p->id}/mail", ['to' => 'els@example.com', 'subject' => 'Test', 'body' => '<p>Hoi</p>'])->assertOk();
        $this->assertDatabaseHas('audit_logs', ['event' => 'mail_sent']);
    }

    public function test_operator_mail_and_rights()
    {
        Mail::fake();
        $op = User::factory()->create();
        $this->actingAs(User::factory()->create());
        $this->get("/behandelaars/{$op->id}/mail")->assertForbidden();

        $this->actingAs($this->fullRightsUser());
        $this->get("/behandelaars/{$op->id}/mail")->assertOk()->assertInertia(fn ($a) => $a->where('draft.to', $op->email));
        $this->postJson("/behandelaars/{$op->id}/mail", ['to' => $op->email, 'subject' => 'Test', 'body' => '<p>Hoi</p>'])->assertOk();
    }
}
