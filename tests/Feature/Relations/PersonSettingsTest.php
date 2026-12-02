<?php

namespace Tests\Feature\Relations;

use App\Models\Person;
use App\Models\Setting;
use App\Models\User;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Instellingen → Ondersteunende bestanden → Personen: naamweergave, standaardwaarden, velden en controles. */
class PersonSettingsTest extends TestCase
{
    use InteractsWithTenant;

    private array $base = ['type' => 'customer', 'language' => 'nl', 'ssp_visibility_requests' => 'own', 'ssp_visibility_assets' => 'own'];

    protected function setUp(): void
    {
        parent::setUp();
        $person = Person::create(['last_name' => 'Vos', 'first_name' => 'Sam']);
        $this->actingAs($this->fullRightsUser(['person_id' => $person->id]));
    }

    private function save(array $values): void
    {
        $current = $this->get('/instellingen/personen')->assertOk()->viewData('page')['props']['data']['values'];
        $this->put('/instellingen/personen', array_replace($current, $values))->assertSessionHasNoErrors();
    }

    public function test_name_format_can_be_set_under_persons()
    {
        $this->save(['name_format' => 'first_last']);
        $this->assertSame('first_last', Setting::get('general')['name_format']);
        $this->assertSame('Sam Vos', User::whereNotNull('person_id')->first()->name);
        $this->save(['name_format' => 'last_first']);
        $this->assertSame('Vos, Sam', User::whereNotNull('person_id')->first()->name);
    }

    public function test_defaults_for_new_persons()
    {
        $this->save(['default_type' => 'contact', 'default_ssp_access' => true, 'default_ssp_requests' => 'organisation', 'default_is_requester' => false, 'default_language' => 'en']);
        $values = $this->get('/personen/nieuw')->assertOk()->viewData('page')['props']['values'];
        $this->assertSame('contact', $values['type']);
        $this->assertTrue($values['ssp_access']);
        $this->assertSame('organisation', $values['ssp_visibility_requests']);
        $this->assertFalse($values['is_requester']);
        $this->assertSame('en', $values['language']);
    }

    public function test_hidden_and_required_fields_on_person_card()
    {
        $this->save(['fields' => ['fax' => ['visible' => false, 'required' => true], 'department' => ['visible' => true, 'required' => true]],
            'extra_1_label' => 'Kamernummer', 'show_contract' => false]);
        $this->assertSame(['visible' => false, 'required' => false], Setting::get('persons.settings')['fields']['fax']);

        $sections = $this->get('/personen/nieuw')->viewData('page')['props']['sections'];
        $fields = collect($sections)->flatMap(fn ($s) => $s['fields'])->keyBy('name');
        $this->assertFalse($fields->has('fax'));
        $this->assertTrue($fields['department']['required']);
        $this->assertSame('Kamernummer', $fields['extra_1']['label']);
        $this->assertNotContains('Contract', collect($sections)->pluck('tab')->filter()->all());

        $this->post('/personen', $this->base + ['last_name' => 'Jansen', 'number' => 'K1', 'fax' => '0501234567'])->assertSessionHasErrors('department');
        $this->post('/personen', $this->base + ['last_name' => 'Jansen', 'number' => 'K1', 'fax' => '0501234567', 'department' => 'ICT'])->assertSessionHasNoErrors();
        $p = Person::where('last_name', 'Jansen')->sole();
        $this->assertNull($p->fax);
        $this->assertSame('ICT', $p->department);
    }

    public function test_email_must_be_unique_when_enabled()
    {
        Person::create(['last_name' => 'Bakker', 'email' => 'info@example.com']);
        $this->post('/personen', $this->base + ['last_name' => 'Een', 'number' => 'K1', 'email' => 'INFO@example.com'])->assertSessionHasNoErrors();
        $this->save(['email_unique' => true]);
        $this->post('/personen', $this->base + ['last_name' => 'Twee', 'number' => 'K2', 'email' => 'info@example.com'])->assertSessionHasErrors('email');
    }
}
