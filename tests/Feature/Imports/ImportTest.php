<?php

namespace Tests\Feature\Imports;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetField;
use App\Models\AssetType;
use App\Models\AuditLog;
use App\Models\ImportBatch;
use App\Models\Location;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\Supplier;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use InteractsWithTenant;

    /** Regels zoals de frontend ze stuurt: regelnummer + waarde per veld. */
    protected function rows(array $rows): array
    {
        return array_map(fn ($values, $i) => ['row' => $i + 2, 'values' => $values], $rows, array_keys($rows));
    }

    /** Importeren zoals het tabblad doet: starten, regels in één stuk, afronden. */
    protected function import(string $kind, array $rows, string $match, string $mode = 'both', array $extra = []): ImportBatch
    {
        $batch = $this->postJson("/importeren/{$kind}/starten", ['match' => $match, 'mode' => $mode, 'file_name' => 'test.csv'] + $extra)
            ->assertOk()->json('batch');
        $this->postJson("/importeren/batch/{$batch}/regels", ['rows' => $this->rows($rows)])->assertOk();
        $this->postJson("/importeren/batch/{$batch}/afronden")->assertOk();

        return ImportBatch::findOrFail($batch);
    }

    protected function undo(ImportBatch $batch): array
    {
        do {
            $res = $this->postJson("/importeren/batch/{$batch->id}/ongedaan-maken")->assertOk()->json();
        } while (! $res['done']);

        return $res['result'];
    }

    public function test_page_shows_fields_with_example_and_match_options()
    {
        $this->actingAs($this->fullRightsUser());

        $this->get('/importeren/personen')->assertOk()->assertInertia(fn ($page) => $page
            ->component('importeren/index')
            ->where('definitions.0.slug', 'personen')
            ->where('definitions.0.match.0.key', 'email')
            ->has('definitions.0.fields')
            ->has('definitions.0.example'));
        $this->get('/importeren/behandelaars')->assertNotFound();
    }

    public function test_preview_recognises_records_and_reports_errors_without_writing()
    {
        $this->actingAs($this->fullRightsUser());
        $org = Organisation::create(['name' => 'Voorbeeld BV']);
        Location::create(['name' => 'Hoofdkantoor', 'organisation_id' => $org->id]);
        Person::create(['last_name' => 'Jansen', 'number' => '1', 'email' => 'jan@voorbeeld.nl', 'phone' => '010']);
        Person::create(['last_name' => 'Klaassen', 'number' => '9', 'email' => 'klaas@voorbeeld.nl', 'phone' => '030']);
        $logs = AuditLog::count();

        $results = $this->postJson('/importeren/personen/voorbeeld', ['match' => 'email', 'mode' => 'both', 'rows' => $this->rows([
            ['email' => 'JAN@voorbeeld.nl ', 'phone' => '020', 'last_name' => 'Jansen'],
            ['email' => 'piet@voorbeeld.nl', 'last_name' => 'Pietersen', 'number' => '2', 'organisation_id' => 'voorbeeld bv', 'location_id' => 'Hoofdkantoor'],
            ['email' => 'kees@voorbeeld.nl', 'last_name' => 'Kees', 'number' => '3', 'organisation_id' => 'Bestaat Niet BV'],
            ['email' => 'leeg@voorbeeld.nl', 'number' => '4'],
            ['email' => 'klaas@voorbeeld.nl', 'last_name' => 'Klaassen', 'phone' => '030'],
        ])])->assertOk()->json('results');

        $this->assertSame(['updated', 'created', 'error', 'error', 'unchanged'], array_column($results, 'status'));
        $this->assertSame([['Telefoon', '010', '020']], $results[0]['changes']);
        $this->assertStringContainsString("Onbekende organisatie 'Bestaat Niet BV'", $results[2]['message']);
        $this->assertStringContainsString('Achternaam', $results[3]['message']);
        $this->assertSame([2, 3, 4, 5, 6], array_column($results, 'row'));

        // Niets opgeslagen of gelogd
        $this->assertSame(2, Person::count());
        $this->assertSame('010', Person::where('number', '1')->value('phone'));
        $this->assertSame($logs, AuditLog::count());
    }

    public function test_import_creates_and_updates_with_log_and_undo_restores()
    {
        $this->actingAs($this->fullRightsUser());
        $org = Organisation::create(['name' => 'Voorbeeld BV']);
        $jan = Person::create(['last_name' => 'Jansen', 'number' => '1', 'email' => 'jan@voorbeeld.nl', 'phone' => '010']);

        $batch = $this->import('personen', [
            ['email' => 'jan@voorbeeld.nl', 'phone' => '020'],
            ['email' => 'piet@voorbeeld.nl', 'last_name' => 'Pietersen', 'number' => '2', 'organisation_id' => 'Voorbeeld BV'],
            ['email' => 'fout@voorbeeld.nl', 'last_name' => 'Fout', 'number' => '3', 'organisation_id' => 'Onbekend BV'],
        ], 'email');

        $this->assertSame([1, 1, 1, 'done'], [$batch->created, $batch->updated, $batch->failed, $batch->status]);
        $piet = Person::where('email', 'piet@voorbeeld.nl')->sole();
        $this->assertSame($org->id, $piet->organisation_id);
        $this->assertSame('020', $jan->fresh()->phone);
        $this->assertFalse(Person::where('email', 'fout@voorbeeld.nl')->exists(), 'Foutregel blokkeert alleen die regel');

        // Logboek met bron Import
        $log = AuditLog::where('subject_type', 'Person')->where('subject_id', (string) $jan->id)->where('event', 'updated')->latest('id')->first();
        $this->assertSame('import', $log->source);
        $this->assertSame('Import: test.csv', $log->description);

        // Eerdere imports
        $this->get('/importeren/personen')->assertInertia(fn ($page) => $page->where('history.0.id', $batch->id)->where('history.0.canUndo', true));

        $result = $this->undo($batch);
        $this->assertEquals(['deleted' => 1, 'restored' => 1], $result['counts']);
        $this->assertNull(Person::find($piet->id));
        $this->assertSame('010', $jan->fresh()->phone);
        $this->assertSame('undone', $batch->fresh()->status);
        $this->postJson("/importeren/batch/{$batch->id}/ongedaan-maken")->assertStatus(409);
    }

    public function test_undo_archives_linked_records_and_keeps_fields_changed_since()
    {
        $this->actingAs($this->fullRightsUser());
        $jan = Person::create(['last_name' => 'Jansen', 'number' => '1', 'email' => 'jan@voorbeeld.nl', 'phone' => '010', 'job_title' => 'Medewerker']);

        $batch = $this->import('personen', [
            ['email' => 'jan@voorbeeld.nl', 'phone' => '020', 'job_title' => 'Teamleider'],
            ['email' => 'piet@voorbeeld.nl', 'last_name' => 'Pietersen', 'number' => '2'],
        ], 'email');
        $piet = Person::where('email', 'piet@voorbeeld.nl')->sole();

        // Sindsdien: Piet is manager van Jan geworden, en iemand wijzigde Jans functie
        $jan->refresh()->forceFill(['manager_id' => $piet->id, 'job_title' => 'Afdelingshoofd'])->save();

        $result = $this->undo($batch);
        $this->assertEquals(['archived' => 1, 'partial' => 1], $result['counts']);
        $this->assertNotNull($piet->fresh()->archived_at, 'Gekoppeld: gearchiveerd in plaats van verwijderd');
        $jan->refresh();
        $this->assertSame('010', $jan->phone);
        $this->assertSame('Afdelingshoofd', $jan->job_title, 'Sindsdien gewijzigd veld blijft staan');
        $this->assertCount(2, $result['notes']);
    }

    public function test_modes_only_new_or_only_update_and_duplicate_names_in_lookups()
    {
        $this->actingAs($this->fullRightsUser());
        Organisation::create(['name' => 'Bestaand BV', 'number' => 'K1']);
        $a = Organisation::create(['name' => 'Noord']);
        $b = Organisation::create(['name' => 'Zuid']);
        Location::create(['name' => 'Kantoor', 'organisation_id' => $a->id]);
        Location::create(['name' => 'Kantoor', 'organisation_id' => $b->id]);

        $results = $this->postJson('/importeren/organisaties/voorbeeld', ['match' => 'number', 'mode' => 'new', 'rows' => $this->rows([
            ['number' => 'K1', 'name' => 'Bestaand BV'], ['number' => 'K2', 'name' => 'Nieuw BV', 'parent_id' => 'Bestaand BV'],
        ])])->json('results');
        $this->assertSame(['skipped', 'created'], array_column($results, 'status'));

        $results = $this->postJson('/importeren/organisaties/voorbeeld', ['match' => 'number', 'mode' => 'update', 'rows' => $this->rows([
            ['number' => 'K2', 'name' => 'Nieuw BV'],
        ])])->json('results');
        $this->assertSame(['skipped'], array_column($results, 'status'));

        // Twee vestigingen "Kantoor": zonder organisatie niet te kiezen, met organisatie wel
        $results = $this->postJson('/importeren/personen/voorbeeld', ['match' => 'email', 'mode' => 'both', 'rows' => $this->rows([
            ['email' => 'a@x.nl', 'last_name' => 'A', 'number' => 'A1', 'location_id' => 'Kantoor'],
            ['email' => 'b@x.nl', 'last_name' => 'B', 'number' => 'B1', 'location_id' => 'Kantoor', 'organisation_id' => 'Zuid'],
        ])])->json('results');
        $this->assertSame(['error', 'created'], array_column($results, 'status'));
        $this->assertStringContainsString('Meerdere vestigingen', $results[0]['message']);

        // Onbekende manier van herkennen
        $this->postJson('/importeren/organisaties/voorbeeld', ['match' => 'city', 'mode' => 'both', 'rows' => $this->rows([['name' => 'X']])])
            ->assertJsonValidationErrors('match');
    }

    public function test_asset_import_per_type_with_own_fields_assignment_and_undo()
    {
        $user = $this->fullRightsUser();
        $this->actingAs($user);
        AssetField::create(['key' => 'merk', 'label' => 'Merk', 'type' => 'lookup', 'options' => ['Dell', 'HP']]);
        AssetField::create(['key' => 'serienummer', 'label' => 'Serienummer', 'type' => 'text', 'unique' => 'type']);
        AssetField::create(['key' => 'leverancier', 'label' => 'Leverancier', 'type' => 'supplier']);
        $type = AssetType::create(['name' => 'Laptop', 'icon' => 'laptop', 'number_prefix' => 'LAP-', 'auto_number' => true, 'number_length' => 3, 'number_next' => 1,
            'layout' => AssetType::normalizeLayout([['kind' => 'fields', 'title' => 'Details', 'fields' => [['key' => 'merk'], ['key' => 'serienummer'], ['key' => 'leverancier']]]])]);
        $supplier = Supplier::create(['name' => 'Leverancier BV']);
        $location = Location::create(['name' => 'Hoofdkantoor']);
        $existing = Asset::create(['asset_type_id' => $type->id, 'number' => 'LAP-900', 'data' => ['merk' => 'HP', 'serienummer' => 'S2']]);

        $this->get('/importeren/assets')->assertOk()->assertInertia(fn ($page) => $page
            ->where('definitions.0.name', 'Laptop')->where('definitions.0.match.1.key', 'data:serienummer'));

        $batch = $this->import('assets', [
            ['data:serienummer' => 'S1', 'data:merk' => 'dell', 'data:leverancier' => 'Leverancier BV', '__assigned' => 'Hoofdkantoor', '__type' => 'Laptop'],
            ['data:serienummer' => 'S2', 'data:merk' => 'Dell', 'operational' => 'Niet operationeel'],
            ['data:serienummer' => 'S3', 'data:merk' => 'Acer'],
            ['data:serienummer' => 'S4', '__type' => 'Telefoon'],
        ], 'data:serienummer', extra: ['type_id' => $type->id]);

        $this->assertSame([1, 1, 1, 1], [$batch->created, $batch->updated, $batch->failed, $batch->skipped]);
        $new = Asset::where('number', 'LAP-001')->sole();
        $this->assertEquals(['merk' => 'Dell', 'serienummer' => 'S1', 'leverancier' => $supplier->id], $new->data);
        $this->assertTrue(AssetAssignment::where('asset_id', $new->id)->where('assignable_id', $location->id)->exists());
        $existing->refresh();
        $this->assertSame('Dell', $existing->data['merk']);
        $this->assertFalse($existing->operational);
        $this->assertTrue($existing->history()->where('event', 'imported')->where('new', 'test.csv')->exists());

        $result = $this->undo($batch);
        $this->assertEquals(['deleted' => 1, 'restored' => 1], $result['counts']);
        $this->assertNull(Asset::find($new->id));
        $existing->refresh();
        $this->assertSame('HP', $existing->data['merk']);
        $this->assertTrue($existing->operational);
    }
}
