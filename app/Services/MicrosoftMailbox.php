<?php

namespace App\Services;

use App\Models\MailAccount;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Microsoft 365-mailbox via Microsoft Graph (app-registratie, client credentials; rechten Mail.ReadWrite als
 * toepassingsmachtiging, eventueel beperkt tot deze mailbox met een Application Access Policy).
 */
class MicrosoftMailbox
{
    public function __construct(protected MailAccount $account) {}

    protected function token(): string
    {
        $a = $this->account;

        return Cache::remember($this->tokenKey(), 3000, function () use ($a) {
            $r = Http::asForm()->timeout(20)->post("https://login.microsoftonline.com/{$a->ms_tenant_id}/oauth2/v2.0/token", [
                'client_id' => $a->ms_client_id, 'client_secret' => (string) $a->ms_client_secret,
                'scope' => 'https://graph.microsoft.com/.default', 'grant_type' => 'client_credentials',
            ]);
            if (! $r->successful() || ! $r->json('access_token')) {
                throw new RuntimeException(__('Signing in to Microsoft failed: :error', ['error' => $r->json('error_description') ?? $r->json('error') ?? $r->status()]));
            }

            return (string) $r->json('access_token');
        });
    }

    protected function graph(): PendingRequest
    {
        return Http::withToken($this->token())->timeout(30)->acceptJson()->baseUrl('https://graph.microsoft.com/v1.0/users/'.rawurlencode((string) $this->account->mailbox));
    }

    protected function tokenKey(): string
    {
        $a = $this->account;

        return 'ms-token:'.sha1($a->ms_tenant_id.'|'.$a->ms_client_id.'|'.$a->ms_client_secret);
    }

    protected function check($r, string $what)
    {
        if (! $r->successful()) {
            // Geen toegang: token vergeten, zodat nieuw toegekende rechten (bv. Mail.ReadWrite) de volgende keer meteen gelden
            if (in_array($r->status(), [401, 403], true)) {
                Cache::forget($this->tokenKey());
            }
            throw new RuntimeException(__(':action failed: :error', ['action' => $what, 'error' => $r->json('error.message') ?? $r->status()]));
        }

        return $r;
    }

    /** Map-ID op naam (Postvak IN = "inbox"); optioneel aanmaken onder de hoofdmap. */
    public function folderId(string $name, bool $create = false): ?string
    {
        // Submap ("Infra/Monitoring"): stap voor stap zoeken (en zo nodig aanmaken) onder de bovenliggende map
        // (Een Graph-ID kan zelf ook een / bevatten, maar bestaat uit lange stukken; een mappad uit korte namen)
        $parts = array_values(array_filter(array_map('trim', explode('/', $name)), fn ($p) => $p !== ''));
        if (count($parts) > 1 && max(array_map('mb_strlen', $parts)) <= 60) {
            $id = $this->folderId(array_shift($parts), $create);
            foreach ($parts as $part) {
                if (! $id) {
                    return null;
                }
                $filter = "displayName eq '".str_replace("'", "''", $part)."'";
                $child = $this->check($this->graph()->get("/mailFolders/{$id}/childFolders", ['$filter' => $filter, '$top' => 5]), __('Search folder :name', ['name' => $part]))->json('value.0.id');
                $id = $child ?: ($create ? $this->check($this->graph()->post("/mailFolders/{$id}/childFolders", ['displayName' => $part]), __('Create folder :name', ['name' => $part]))->json('id') : null);
            }

            return $id;
        }
        // Gekozen uit de mappenlijst: dan is het al een Graph-ID
        if (strlen($name) > 40 && ! str_contains($name, ' ') && ! str_contains($name, '/')) {
            return $name;
        }
        $well = ['inbox' => 'inbox', 'postvak in' => 'inbox', 'archive' => 'archive', 'archief' => 'archive', 'deleteditems' => 'deleteditems',
            'verwijderde items' => 'deleteditems', 'prullenbak' => 'deleteditems', 'ongewenste e-mail' => 'junkemail', 'junkemail' => 'junkemail', 'junk e-mail' => 'junkemail'];
        if (isset($well[mb_strtolower($name)])) {
            return $this->check($this->graph()->get('/mailFolders/'.$well[mb_strtolower($name)]), __('Open folder :name', ['name' => $name]))->json('id');
        }
        $filter = "displayName eq '".str_replace("'", "''", $name)."'";
        foreach (['/mailFolders', '/mailFolders/inbox/childFolders'] as $path) {
            $hit = $this->check($this->graph()->get($path, ['$filter' => $filter, '$top' => 5]), __('Search folder :name', ['name' => $name]))->json('value.0.id');
            if ($hit) {
                return $hit;
            }
        }
        if (! $create) {
            return null;
        }

        return $this->check($this->graph()->post('/mailFolders', ['displayName' => $name]), __('Create folder :name', ['name' => $name]))->json('id');
    }

    /** Verbinding testen: token + map. */
    public function test(): ?string
    {
        $id = $this->folderId($this->account->folder ?: 'inbox');

        return $id ? null : __('Connected, but the folder ":folder" does not exist.', ['folder' => $this->account->folder]);
    }

    /**
     * Alle mappen van de mailbox (tot drie niveaus diep), om er in TicketFox een te kiezen.
     *
     * @return list<array{value: string, label: string}>
     */
    public function folders(): array
    {
        $out = [];
        $walk = function (string $path, string $prefix, int $depth) use (&$walk, &$out) {
            $items = $this->check($this->graph()->get($path, ['$top' => 100, '$select' => 'id,displayName,childFolderCount']), __('Fetch folders'))->json('value') ?? [];
            foreach ($items as $f) {
                $label = $prefix.$f['displayName'];
                $out[] = ['value' => $f['id'], 'label' => $label];
                if (($f['childFolderCount'] ?? 0) > 0 && $depth < 3) {
                    $walk("/mailFolders/{$f['id']}/childFolders", $label.' / ', $depth + 1);
                }
            }
        };
        $walk('/mailFolders', '', 1);

        return $out;
    }

    /** @return list<array{id: string, mime: string}> oudste eerst */
    public function fetch(int $limit, ?string $folderName = null): array
    {
        $name = $folderName ?: ($this->account->folder ?: 'inbox');
        $folder = $this->folderId($name) ?? throw new RuntimeException(__('Folder ":folder" does not exist.', ['folder' => $name]));
        $query = ['$select' => 'id', '$orderby' => 'receivedDateTime asc', '$top' => $limit];
        if ($this->account->after_import === 'read') {
            $query['$filter'] = 'isRead eq false';
        }
        $ids = $this->check($this->graph()->get("/mailFolders/{$folder}/messages", $query), __('Fetch mail'))->json('value.*.id') ?? [];
        $out = [];
        foreach ($ids as $id) {
            $out[] = ['id' => $id, 'mime' => $this->check($this->graph()->accept('*/*')->get("/messages/{$id}/\$value"), __('Read mail'))->body()];
        }

        return $out;
    }

    /** Na verwerken: naar de map van de adresregel (als die er is), anders zoals ingesteld bij de mailbox. */
    public function done(string $id, ?string $folder = null, bool $markRead = false): void
    {
        $read = fn () => $this->check($this->graph()->patch("/messages/{$id}", ['isRead' => true]), __('Mark mail as read'));
        $move = fn (string $to) => $this->check($this->graph()->post("/messages/{$id}/move", ['destinationId' => $this->folderId($to, true)]), __('Move mail'));
        if (filled($folder)) {
            // Map van de adresregel; gelezen markeren als de mailbox dat ook doet
            if ($markRead || in_array($this->account->after_import, ['moveread', 'read'], true)) {
                $read();
            }
            $move($folder);

            return;
        }
        // Niet geïmporteerd (spam): altijd als gelezen, en daarna wat de mailbox doet (verplaatsen; nooit verwijderen)
        if ($markRead) {
            $read();
            if (in_array($this->account->after_import, ['move', 'moveread'], true)) {
                $move($this->account->processed_folder ?: 'Verwerkt');
            }

            return;
        }
        match ($this->account->after_import) {
            'move' => $move($this->account->processed_folder ?: 'Verwerkt'),
            'moveread' => [$read(), $move($this->account->processed_folder ?: 'Verwerkt')],
            'delete' => $this->check($this->graph()->delete("/messages/{$id}"), __('Delete mail')),
            default => $this->check($this->graph()->patch("/messages/{$id}", ['isRead' => true]), __('Mark mail as read')),
        };
    }
}
