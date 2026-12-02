<?php

namespace Tests\Feature\Settings;

use App\Models\Person;
use App\Models\Setting;
use App\Models\User;
use App\Support\Locales;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Hoofdtaal en beschikbare talen van de organisatie; eigen keuze van behandelaar en persoon. */
class LanguageTest extends TestCase
{
    use InteractsWithTenant;

    private function languages(string $main, array $extra = []): void
    {
        Setting::put('locale.settings', ['language' => $main, 'languages' => $extra]);
    }

    private function props(string $url = '/settings/profile'): array
    {
        return $this->get($url)->assertOk()->viewData('page')['props'];
    }

    public function test_one_language_means_no_choice_and_the_main_language_for_everyone()
    {
        $this->languages('en');
        $user = User::factory()->create(['can_login' => true, 'preferences' => ['language' => 'nl']]);

        $props = $this->actingAs($user, 'web')->props();
        $this->assertSame('en', $props['locale'], 'Eigen keuze telt niet als de organisatie die taal niet aanbiedt');
        $this->assertSame([], $props['languages']);

        $this->post('/taal', ['language' => 'nl'])->assertSessionHasErrors('language');
    }

    public function test_operator_chooses_own_language_within_the_offered_languages()
    {
        $this->languages('nl', ['en']);
        $user = User::factory()->create(['can_login' => true]);

        $props = $this->actingAs($user, 'web')->props();
        $this->assertSame('nl', $props['locale']);
        $this->assertSame([['value' => 'nl', 'label' => 'Nederlands'], ['value' => 'en', 'label' => 'English']], $props['languages']);

        $this->post('/taal', ['language' => 'en'])->assertRedirect();
        $this->assertSame('en', $user->fresh()->preference('language'));
        $this->assertSame('en', $this->props()['locale']);
    }

    public function test_portal_person_choice_is_stored_on_the_person_card()
    {
        $this->languages('nl', ['en']);
        $eva = Person::create(['first_name' => 'Eva', 'last_name' => 'Jansen', 'email' => 'eva@acme.test', 'ssp_access' => true, 'language' => 'nl']);

        $this->actingAs($eva, 'portal')->post('/taal', ['language' => 'en'])->assertRedirect();
        $this->assertSame('en', $eva->fresh()->language);
        $this->assertSame('en', Locales::forPerson($eva->fresh()));
    }

    public function test_guest_gets_browser_language_and_can_choose_for_the_session()
    {
        $this->languages('nl', ['en']);

        $this->assertSame('en', $this->withHeader('Accept-Language', 'en-GB,en;q=0.9')->get('/login')->viewData('page')['props']['locale']);

        $this->post('/taal', ['language' => 'nl']);
        $this->assertSame('nl', $this->withHeader('Accept-Language', 'en-GB')->get('/login')->viewData('page')['props']['locale']);
    }

    public function test_mail_language_of_a_person_falls_back_to_the_main_language()
    {
        $this->languages('nl');
        $fr = new Person(['language' => 'fr']);
        $this->assertSame('nl', Locales::forPerson($fr));
        $this->assertSame('nl', Locales::forPerson(null));
    }
}
