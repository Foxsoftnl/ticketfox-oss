<?php

namespace Tests\Feature\Changes;

use App\Models\Change;
use App\Models\Problem;
use App\Models\Setting;
use App\Support\Mentions;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Nummers van wijzigingen, activiteiten en problemen in een tijdlijn worden aanklikbaar. */
class TimelineLinksTest extends TestCase
{
    use InteractsWithTenant;

    public function test_change_activity_and_problem_numbers_become_links()
    {
        $c = Change::create(['kind' => 'simple', 'subject' => 'Update', 'phase' => 'request']);
        $p = Problem::create(['subject' => 'Storing']);
        $links = Mentions::autoLinks(["Wordt opgelost met wijziging {$c->number}: Update", "<p>Gekoppeld aan probleem {$p->number}</p>", 'W9999 999 bestaat niet']);

        $this->assertSame("/wijzigingen/{$c->id}", $links[$c->number]);
        $this->assertSame("/problemen/{$p->id}", $links[$p->number]);
        $this->assertArrayNotHasKey('W9999 999', $links);
    }

    public function test_only_the_set_number_format_is_clickable_after_changing_the_numbering()
    {
        $old = Change::create(['kind' => 'simple', 'subject' => 'Oud', 'phase' => 'request']);
        Setting::put('changes.numbering', ['format' => 'CHG-{YYYY}-{####}', 'reset' => 'never']);
        $new = Change::create(['kind' => 'simple', 'subject' => 'Nieuw', 'phase' => 'request']);
        $this->assertStringStartsWith('CHG-', $new->number);

        // Alleen het ingestelde formaat is klikbaar
        $links = Mentions::autoLinks(["Zie {$old->number} en {$new->number}"]);
        $this->assertSame("/wijzigingen/{$new->id}", $links[$new->number]);
        $this->assertArrayNotHasKey($old->number, $links);
    }
}
