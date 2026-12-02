<?php

namespace App\Console\Commands;

use App\Actions\Tenants\CreateTenant;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Audit;
use App\Support\Demo\DemoSeeder;
use App\Support\Locales;
use Illuminate\Console\Command;

/**
 * Demo-omgeving met nette voorbeeldgegevens (fictief bedrijf "Acme Corporation"), voor schermafdrukken en om
 * TicketFox uit te proberen. Bestaat de omgeving nog niet, dan wordt hij aangemaakt; --fresh begint opnieuw
 * (alleen bij omgevingen waarvan de naam met "demo" begint).
 */
class DemoData extends Command
{
    protected $signature = 'ticketfox:demo
        {tenant=demo : omgeving (wordt aangemaakt als hij niet bestaat)}
        {--locale=en : hoofdtaal van de omgeving en taal van de voorbeeldgegevens}
        {--fresh : bestaande omgeving eerst verwijderen (alleen als de naam met "demo" begint)}
        {--password= : wachtwoord van het demo-account (leeg = willekeurig)}';

    protected $description = 'Demo-omgeving vullen met voorbeeldgegevens (meldingen, wijzigingen, assets, kennis, …)';

    public function handle(): int
    {
        $slug = strtolower((string) $this->argument('tenant'));
        $locale = (string) $this->option('locale');
        if (! Locales::isSupported($locale)) {
            $this->error("Onbekende taal: {$locale}");

            return self::FAILURE;
        }

        // Geen mail, live-updates of wachtrij-taken naar buiten tijdens het vullen (verzonnen adressen)
        config(['mail.default' => 'array', 'broadcasting.default' => 'null', 'queue.default' => 'sync']);

        $tenant = Tenant::find($slug);
        if ($tenant && $this->option('fresh')) {
            if (! str_starts_with($slug, 'demo')) {
                $this->error('--fresh mag alleen bij een omgeving waarvan de naam met "demo" begint.');

                return self::FAILURE;
            }
            $this->line("Omgeving {$slug} verwijderen…");
            $tenant->delete();
            $tenant = null;
        }

        if (! $tenant) {
            $this->line("Omgeving {$slug} aanmaken…");
            $tenant = app(CreateTenant::class)(['slug' => $slug, 'name' => 'Acme Corporation', 'mode' => 'hybrid', 'locale' => $locale])['tenant'];
        }

        if ($tenant->run(fn () => User::query()->where('email', DemoSeeder::LOGIN)->exists())) {
            $this->error("Omgeving {$slug} heeft al voorbeeldgegevens. Gebruik --fresh om opnieuw te beginnen.");

            return self::FAILURE;
        }

        $this->line('Voorbeeldgegevens aanmaken…');
        $result = $tenant->run(fn () => Audit::mute(fn () => app(DemoSeeder::class)->run($locale, $this->option('password') ?: null)));

        $url = parse_url((string) config('app.url'));
        $address = ($url['scheme'] ?? 'http').'://'.$slug.'.'.config('ticketfox.domain').(isset($url['port']) ? ':'.$url['port'] : '');

        $this->newLine();
        $this->info('Demo-omgeving klaar');
        $this->table([], [
            ['URL', $address],
            ['E-mail', DemoSeeder::LOGIN],
            ['Password', $result['password']],
        ]);
        $this->line('Voorbeelden voor schermafdrukken:');
        $this->table(['Soort', 'Nummer'], collect($result['examples'])->map(fn ($v, $k) => [$k, $v])->values()->all());

        return self::SUCCESS;
    }
}
