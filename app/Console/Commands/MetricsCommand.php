<?php

namespace App\Console\Commands;

use App\Support\SystemInfo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Eigen installatie: elke 5 seconden een meting van processor, geheugen, schijf en netwerk (zie de planner), zodat de
 * beheerpagina bij het openen meteen de afgelopen minuten laat zien. Het laatste uur blijft bewaard.
 */
class MetricsCommand extends Command
{
    public const KEY = 'manager:metrics';

    public const KEEP = 720; // 1 uur bij één meting per 5 seconden

    protected $signature = 'ticketfox:metrics';

    protected $description = 'Meet de belasting van de server voor de beheerpagina (eigen installatie)';

    public function handle(): int
    {
        $list = Cache::get(self::KEY, []);
        $list[] = SystemInfo::live() + ['at' => now()->getTimestamp()];
        Cache::forever(self::KEY, array_slice($list, -self::KEEP));

        return self::SUCCESS;
    }

    /** @return list<array<string, mixed>> metingen van de afgelopen $minutes minuten, oudste eerst */
    public static function history(int $minutes = 10): array
    {
        $since = now()->subMinutes($minutes)->getTimestamp();

        return array_values(array_filter(Cache::get(self::KEY, []), fn ($s) => ($s['at'] ?? 0) >= $since));
    }
}
