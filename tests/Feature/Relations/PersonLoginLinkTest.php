<?php

namespace Tests\Feature\Relations;

use App\Models\Person;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class PersonLoginLinkTest extends TestCase
{
    use InteractsWithTenant;

    public function test_login_link_without_email_gives_a_clear_message()
    {
        $this->actingAs($this->fullRightsUser());
        $p = Person::create(['last_name' => 'Zonder Mail', 'number' => 'ZM1']);

        $this->from("/personen/{$p->id}")->get("/personen/{$p->id}/inloglink")
            ->assertRedirect("/personen/{$p->id}")
            ->assertSessionHas('notice', fn ($n) => str_contains($n['message'], 'geen e-mailadres'));

        $p->update(['email' => 'jan@example.com']);
        $this->get("/personen/{$p->id}/inloglink")->assertOk()->assertInertia(fn ($page) => $page->component('mail/link-mail')->where('draft.to', 'jan@example.com'));
    }
}
