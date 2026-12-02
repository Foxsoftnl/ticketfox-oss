<?php

namespace App\Environments;

use App\Contracts\TenantHosting;
use App\Models\Tenant;
use App\Support\Locales;
use App\Support\RetiredMigrations;
use App\Support\TenantFiles;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Een volledige omgeving als één versleuteld bestand (.tfx), om te verhuizen tussen ticketfox.cloud en een eigen
 * server (of tussen twee servers). Inhoud (tar, daarna versleuteld met het wachtwoord van wie exporteert):
 *
 *   manifest.json   versie van TicketFox, migraties, gegevens van de omgeving (naam, modus, kleur, taal)
 *   secret.json     de sleutel waarmee de bron gevoelige velden versleutelde (APP_KEY), om ze bij het importeren
 *                   om te zetten naar de sleutel van de nieuwe server
 *   database.dump   pg_dump (custom format) van de database van de omgeving
 *   files/          alle bestanden (bijlagen, logo's, afbeeldingen)
 *
 * Versleuteling: Argon2id (wachtwoord → sleutel) + XChaCha20-Poly1305 secretstream in blokken van 1 MB,
 * dus ook grote omgevingen zonder alles in het geheugen te laden. Een fout wachtwoord of een beschadigd bestand
 * wordt herkend (authenticatie per blok).
 */
class EnvironmentPackage
{
    public const FORMAT = 1;

    public const EXTENSION = 'tfx';

    protected const MAGIC = "TFX\x01";

    protected const CHUNK = 1048576;

    /**
     * Exporteert een omgeving van deze server naar $target.
     *
     * @return array<string, mixed> het manifest
     */
    public function export(Tenant $tenant, string $password, string $target): array
    {
        if (! app(TenantHosting::class)->managesDatabase($tenant)) {
            throw new RuntimeException(__('This environment runs on another server. Export it on that server.'));
        }
        self::assertPassword($password);

        $dir = $this->tempDir('tf-export');
        try {
            Process::env($this->pgEnv())->timeout(7200)
                ->run(['pg_dump', '--format=custom', '--no-owner', '--no-privileges', '--file='.$dir.'/database.dump', $tenant->database()->getName()])
                ->throw();

            $source = TenantFiles::path($tenant->id);
            File::ensureDirectoryExists($dir.'/files');
            if (File::isDirectory($source)) {
                File::copyDirectory($source, $dir.'/files');
            }

            $manifest = $this->manifest($tenant);
            File::put($dir.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            File::put($dir.'/secret.json', json_encode(['app_key' => config('app.key')]));

            $tar = $dir.'.tar';
            Process::timeout(7200)->run(['tar', '-c', '-f', $tar, '-C', $dir, 'manifest.json', 'secret.json', 'database.dump', 'files'])->throw();
            try {
                File::ensureDirectoryExists(dirname($target));
                $this->encrypt($tar, $target, $password);
            } finally {
                File::delete($tar);
            }

            return $manifest;
        } finally {
            File::deleteDirectory($dir);
        }
    }

    /**
     * Leest alleen het manifest (controle vóór het importeren: klopt het wachtwoord, welke omgeving, welke versie).
     *
     * @return array<string, mixed>
     */
    public function inspect(string $file, string $password): array
    {
        $dir = $this->open($file, $password, onlyManifest: true);
        try {
            return $this->readManifest($dir);
        } finally {
            File::deleteDirectory($dir);
        }
    }

    /**
     * Maakt een nieuwe omgeving op deze server uit een pakket.
     *
     * @param  array{id: string, name?: string|null, kind?: string|null, domain?: string|null}  $target
     */
    public function importAsNew(string $file, string $password, array $target): Tenant
    {
        $id = Str::lower(trim($target['id']));
        if (! preg_match('/^[a-z0-9]([a-z0-9-]{0,40}[a-z0-9])?$/', $id)) {
            throw new RuntimeException(__('Use only lowercase letters, digits and hyphens for the environment name.'));
        }
        if (Tenant::find($id)) {
            throw new RuntimeException(__('An environment named :id already exists.', ['id' => $id]));
        }

        $dir = $this->open($file, $password);
        try {
            $manifest = $this->readManifest($dir);
            $this->assertCompatible($manifest);
            $source = $manifest['environment'] ?? [];

            // Database + migraties via de tenancy-events (lege database), daarna vervangen door het pakket
            $tenant = Tenant::create([
                'id' => $id,
                'name' => $target['name'] ?? $source['name'] ?? $id,
                'mode' => $source['mode'] ?? 'internal',
                'status' => 'importing',
                'primary_color' => $source['primary_color'] ?? '#f26514',
                'kind' => $target['kind'] ?? 'production',
            ]);

            try {
                $tenant->domains()->create(['domain' => $target['domain'] ?? $id]);
                $notes = $this->restore($tenant, $dir, $manifest);
                $tenant->update(['status' => 'active']);
                $tenant->setAttribute('import_notes', $notes)->save();
            } catch (\Throwable $e) {
                $tenant->delete();

                throw $e;
            }

            return $tenant;
        } finally {
            File::deleteDirectory($dir);
        }
    }

    /**
     * Bestaande omgeving vervangen door een pakket (back-up terugzetten op dezelfde installatie).
     *
     * @return list<string>
     */
    public function replace(Tenant $tenant, string $file, string $password): array
    {
        $dir = $this->open($file, $password);
        try {
            $manifest = $this->readManifest($dir);
            $this->assertCompatible($manifest);

            return $this->restore($tenant, $dir, $manifest, sameInstallation: true);
        } finally {
            File::deleteDirectory($dir);
        }
    }

    /**
     * Wat de beheerder na het importeren nog moet doen, als leesbare tekst.
     *
     * @param  list<string>  $notes
     * @return list<string>
     */
    public static function noteTexts(array $notes): array
    {
        $texts = [
            'mail_import_off' => __('Mail import has been switched off, so mail does not arrive in two places. Switch it on again (Settings → Mail import) once the old environment no longer imports mail.'),
            'passkeys_removed' => __('Passkeys only work on the address where they were created. Users sign in with their password and can add a new passkey.'),
        ];

        return array_values(array_filter(array_map(fn ($n) => $texts[$n] ?? null, $notes)));
    }

    /* ------------------------------------------------------------------ */

    /**
     * Zet database en bestanden van het pakket in $tenant en maakt de omgeving klaar voor gebruik op deze server.
     *
     * @return list<string> wat de beheerder na het importeren nog moet doen
     */
    protected function restore(Tenant $tenant, string $dir, array $manifest, bool $sameInstallation = false): array
    {
        $db = $tenant->database()->getName();
        $central = DB::connection(config('tenancy.database.central_connection'));
        DB::purge('tenant');
        $central->select('SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE datname = ? AND pid <> pg_backend_pid()', [$db]);
        $quoted = '"'.str_replace('"', '""', $db).'"';
        $central->statement('DROP DATABASE IF EXISTS '.$quoted);
        $central->statement('CREATE DATABASE '.$quoted);
        Process::env($this->pgEnv())->timeout(7200)
            ->run(['pg_restore', '--no-owner', '--no-privileges', '--exit-on-error', '--dbname='.$db, $dir.'/database.dump'])
            ->throw();

        // Nieuwere versie op deze server: ontbrekende migraties uitvoeren
        Artisan::call('tenants:migrate', ['--tenants' => [$tenant->id], '--force' => true]);

        $target = TenantFiles::path($tenant->id);
        File::deleteDirectory($target);
        if (File::isDirectory($dir.'/files')) {
            File::moveDirectory($dir.'/files', $target);
        }

        $secret = json_decode((string) @file_get_contents($dir.'/secret.json'), true) ?: [];

        return $tenant->run(fn () => $this->prepare($tenant, (string) ($secret['app_key'] ?? ''), $manifest, $sameInstallation));
    }

    /**
     * Binnen de geïmporteerde omgeving: versleutelde velden omzetten, sessies weg, mailimport uit (anders komt
     * dezelfde mail op twee plekken binnen zolang de oude omgeving nog draait), passkeys weg bij een ander domein.
     *
     * @return list<string>
     */
    protected function prepare(Tenant $tenant, string $sourceKey, array $manifest, bool $sameInstallation = false): array
    {
        $notes = [];
        if ($sourceKey !== '' && $sourceKey !== config('app.key')) {
            $this->rekey($sourceKey);
        }

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->delete();
        }
        // Back-up terugzetten op dezelfde installatie: zelfde adres en zelfde mailboxen, dus niets uitzetten
        if ($sameInstallation) {
            return $notes;
        }

        if (Schema::hasTable('mail_accounts') && DB::table('mail_accounts')->where('active', true)->update(['active' => false]) > 0) {
            $notes[] = 'mail_import_off';
        }

        // Passkeys horen bij het domein waarop ze zijn aangemaakt
        $oldHost = (string) ($manifest['source']['host'] ?? '');
        if (Schema::hasTable('passkeys') && $oldHost !== '' && DB::table('passkeys')->exists()) {
            DB::table('passkeys')->delete();
            $notes[] = 'passkeys_removed';
        }

        return $notes;
    }

    /**
     * Alles wat met de sleutel van de bron versleuteld is (versleutelde kolommen, geheimen in instellingen,
     * tweestapsverificatie) opnieuw versleutelen met de sleutel van deze server. Zoekt in alle tekstkolommen naar
     * Laravel-versleutelde waarden, ook binnen JSON.
     */
    public function rekey(string $sourceKey): int
    {
        $old = new Encrypter($this->keyBytes($sourceKey), config('app.cipher'));
        $new = app('encrypter');
        $count = 0;

        $columns = DB::select("SELECT table_name, column_name, data_type FROM information_schema.columns
            WHERE table_schema = current_schema() AND data_type IN ('text', 'character varying', 'json', 'jsonb')");
        $byTable = collect($columns)->groupBy('table_name');

        foreach ($byTable as $table => $cols) {
            foreach ($cols as $col) {
                // Per rij via ctid (Postgres): werkt ook voor tabellen zonder id-kolom (bv. settings)
                $c = $this->ident($col->column_name);
                $t = $this->ident($table);
                $rows = DB::select("SELECT ctid::text AS row_ref, {$c} AS v FROM {$t} WHERE CAST({$c} AS text) LIKE ?", ['%eyJpdiI6%']);
                foreach ($rows as $row) {
                    $changed = $this->rekeyValue($row->v, $old, $new, in_array($col->data_type, ['json', 'jsonb'], true));
                    if ($changed !== $row->v) {
                        DB::update("UPDATE {$t} SET {$c} = ? WHERE ctid = ?::tid", [$changed, $row->row_ref]);
                        $count++;
                    }
                }
            }
        }

        return $count;
    }

    protected function rekeyValue(?string $value, Encrypter $old, $new, bool $json): ?string
    {
        if ($value === null) {
            return null;
        }
        $convert = function (string $s) use ($old, $new): string {
            if (! str_starts_with($s, 'eyJpdiI6')) {
                return $s;
            }
            try {
                return $new->encrypt($old->decrypt($s, false), false);
            } catch (\Throwable) {
                return $s; // niet van de bron (of al omgezet): laten staan
            }
        };

        $decoded = $json || str_starts_with(ltrim($value), '{') || str_starts_with(ltrim($value), '[') ? json_decode($value, true) : null;
        if (is_array($decoded)) {
            array_walk_recursive($decoded, function (&$v) use ($convert) {
                if (is_string($v)) {
                    $v = $convert($v);
                }
            });

            return json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        return $convert($value);
    }

    /** @return array<string, mixed> */
    protected function manifest(Tenant $tenant): array
    {
        return $tenant->run(fn () => [
            'format' => self::FORMAT,
            'ticketfox_version' => (string) config('ticketfox.version'),
            'exported_at' => now()->toIso8601String(),
            'source' => [
                'host' => (string) ($tenant->domains()->value('domain') ?? $tenant->id),
                'id' => $tenant->id,
            ],
            'environment' => [
                'name' => $tenant->name,
                'mode' => $tenant->mode,
                'primary_color' => $tenant->primary_color,
                'language' => Locales::default(),
            ],
            'migrations' => DB::table('migrations')->orderBy('id')->pluck('migration')->all(),
            'counts' => array_filter([
                'tickets' => Schema::hasTable('tickets') ? DB::table('tickets')->count() : null,
                'persons' => Schema::hasTable('persons') ? DB::table('persons')->count() : null,
                'operators' => Schema::hasTable('users') ? DB::table('users')->count() : null,
                'assets' => Schema::hasTable('assets') ? DB::table('assets')->count() : null,
                'knowledge_items' => Schema::hasTable('knowledge_items') ? DB::table('knowledge_items')->count() : null,
            ], fn ($v) => $v !== null),
        ]);
    }

    /** Pakket uit een nieuwere versie van TicketFox kan hier niet: eerst deze server bijwerken. */
    public function checkCompatible(array $manifest): void
    {
        $this->assertCompatible($manifest);
    }

    protected function assertCompatible(array $manifest): void
    {
        if (($manifest['format'] ?? 0) > self::FORMAT) {
            throw new RuntimeException(__('This export was made with a newer version of TicketFox. Update this server first.'));
        }
        $known = collect(File::files(database_path('migrations/tenant')))
            ->map(fn ($f) => pathinfo($f->getFilename(), PATHINFO_FILENAME))->all();
        $unknown = array_filter(array_diff((array) ($manifest['migrations'] ?? []), $known), fn ($m) => ! RetiredMigrations::isRetired($m));
        if ($unknown !== []) {
            throw new RuntimeException(__('This export was made with a newer version of TicketFox (:version). Update this server first.', ['version' => $manifest['ticketfox_version'] ?? '?']));
        }
    }

    /** @return array<string, mixed> */
    protected function readManifest(string $dir): array
    {
        $manifest = json_decode((string) @file_get_contents($dir.'/manifest.json'), true);
        if (! is_array($manifest) || ! isset($manifest['format'])) {
            throw new RuntimeException(__('This file is not a TicketFox export.'));
        }

        return $manifest;
    }

    /* --------------------------- versleuteling ------------------------ */

    public static function assertPassword(string $password): void
    {
        if (mb_strlen($password) < 12) {
            throw new RuntimeException(__('Use a password of at least 12 characters.'));
        }
    }

    protected function encrypt(string $plainFile, string $target, string $password): void
    {
        $salt = random_bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES);
        $key = $this->deriveKey($password, $salt);
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);

        $in = fopen($plainFile, 'rb');
        $out = fopen($target, 'wb');
        try {
            fwrite($out, self::MAGIC.$salt.$header);
            $size = filesize($plainFile);
            $read = 0;
            do {
                $chunk = (string) fread($in, self::CHUNK);
                $read += strlen($chunk);
                $tag = $read >= $size ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE;
                $cipher = sodium_crypto_secretstream_xchacha20poly1305_push($state, $chunk, '', $tag);
                fwrite($out, pack('N', strlen($cipher)).$cipher);
            } while ($tag !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);
        } finally {
            fclose($in);
            fclose($out);
            sodium_memzero($key);
        }
    }

    /** Ontsleutelt en pakt uit in een tijdelijke map; geeft die map terug (opruimen = aanroeper). */
    protected function open(string $file, string $password, bool $onlyManifest = false): string
    {
        if (! is_file($file)) {
            throw new RuntimeException(__('The file could not be found.'));
        }
        $in = fopen($file, 'rb');
        $dir = $this->tempDir('tf-import');
        $tar = $dir.'/package.tar';
        $out = fopen($tar, 'wb');
        try {
            $head = (string) fread($in, 4 + SODIUM_CRYPTO_PWHASH_SALTBYTES + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
            if (! str_starts_with($head, self::MAGIC)) {
                throw new RuntimeException(__('This file is not a TicketFox export.'));
            }
            $salt = substr($head, 4, SODIUM_CRYPTO_PWHASH_SALTBYTES);
            $header = substr($head, 4 + SODIUM_CRYPTO_PWHASH_SALTBYTES);
            $key = $this->deriveKey($password, $salt);
            $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $key);
            sodium_memzero($key);

            $final = false;
            while (! $final && ($len = fread($in, 4)) !== false && strlen($len) === 4) {
                $cipher = (string) fread($in, unpack('N', $len)[1]);
                $res = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $cipher);
                if ($res === false) {
                    throw new RuntimeException(__('The password is incorrect, or the file is damaged.'));
                }
                [$plain, $tag] = $res;
                fwrite($out, $plain);
                $final = $tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL;
            }
            if (! $final) {
                throw new RuntimeException(__('The file is incomplete. Download or copy it again.'));
            }
        } catch (\Throwable $e) {
            fclose($out);
            File::deleteDirectory($dir);

            throw $e;
        } finally {
            fclose($in);
        }
        fclose($out);

        $args = ['tar', '-x', '-f', $tar, '-C', $dir];
        if ($onlyManifest) {
            $args[] = 'manifest.json';
        }
        Process::timeout(7200)->run($args)->throw();
        File::delete($tar);

        return $dir;
    }

    protected function deriveKey(string $password, string $salt): string
    {
        return sodium_crypto_pwhash(
            SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES, $password, $salt,
            SODIUM_CRYPTO_PWHASH_OPSLIMIT_MODERATE, SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE, SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13,
        );
    }

    /* ------------------------------ hulp ------------------------------ */

    protected function keyBytes(string $key): string
    {
        return str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7)) : $key;
    }

    protected function ident(string $name): string
    {
        return '"'.str_replace('"', '""', $name).'"';
    }

    protected function tempDir(string $prefix): string
    {
        // storage_path() kan binnen een omgeving al naar die omgeving wijzen: altijd de centrale map gebruiken
        $dir = base_path('storage/app/'.$prefix.'-'.Str::random(12));
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    /** @return array<string, string> */
    protected function pgEnv(): array
    {
        $c = DB::connection(config('tenancy.database.central_connection'))->getConfig();

        return ['PGPASSWORD' => (string) $c['password'], 'PGHOST' => (string) $c['host'], 'PGPORT' => (string) $c['port'], 'PGUSER' => (string) $c['username']];
    }
}
