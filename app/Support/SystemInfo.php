<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Versie en servergegevens voor Help → Over TicketFox. */
class SystemInfo
{
    /** @return array{version: string, build: ?string, built_at: ?string} */
    public static function version(): array
    {
        // Server: buildnummer zit in het image (TICKETFOX_BUILD); nooit uit de cache, die overleeft een update
        $env = getenv('TICKETFOX_BUILD');
        $build = $env && $env !== 'onbekend' ? ['hash' => substr($env, 0, 7), 'date' => null] : Cache::remember('ticketfox:build', 600, function () {
            try {
                $out = @shell_exec('git -C '.escapeshellarg(base_path()).' log -1 --format=%h%n%cI 2>/dev/null');
                [$hash, $date] = array_pad(explode("\n", trim((string) $out)), 2, null);

                return $hash ? ['hash' => $hash, 'date' => $date] : null;
            } catch (\Throwable) {
                return null;
            }
        });

        return [
            'version' => (string) config('ticketfox.version'),
            'build' => $build['hash'] ?? null,
            'built_at' => ! empty($build['date']) ? date('d-m-Y H:i', strtotime($build['date'])) : null,
        ];
    }

    /** @return list<array{0: string, 1: string}> */
    public static function server(): array
    {
        try {
            $db = (string) DB::selectOne('select version() as v')->v;
            $db = preg_match('/^(PostgreSQL [\d.]+)/', $db, $m) ? $m[1] : strtok($db, ',');
        } catch (\Throwable) {
            $db = DB::getDriverName();
        }

        return [
            [__('Application server'), 'PHP '.PHP_VERSION.' · Laravel '.app()->version()],
            [__('Web server'), (string) ($_SERVER['SERVER_SOFTWARE'] ?? php_sapi_name())],
            [__('Database'), $db],
            [__('Operating system'), php_uname('s').' '.php_uname('r').' ('.php_uname('m').')'],
            [__('Server'), (string) gethostname()],
            [__('Time zone'), __(':zone (server time :time)', ['zone' => (string) config('app.timezone'), 'time' => now()->format('d-m-Y H:i')])],
            [__('Environment'), app()->environment()],
        ];
    }

    /**
     * Belasting van de server (eigen installatie): uptime, processor, geheugen en opslag. Leeg als het besturingssysteem
     * dat niet laat zien (alleen Linux heeft /proc).
     *
     * @return list<array{0: string, 1: string}>
     */
    public static function resources(): array
    {
        $rows = [];
        $gb = fn (float $kb) => number_format($kb / 1048576, 1, ',', '.').' GB';
        if (is_readable('/proc/uptime')) {
            $seconds = (int) explode(' ', (string) file_get_contents('/proc/uptime'))[0];
            $rows[] = [__('Uptime'), trans_choice(':count day|:count days', intdiv($seconds, 86400)).', '.gmdate('G:i', $seconds % 86400)];
        }
        if (is_readable('/proc/loadavg')) {
            $load = explode(' ', (string) file_get_contents('/proc/loadavg'));
            $cores = (int) (shell_exec('nproc 2>/dev/null') ?: 1);
            $rows[] = [__('Processor'), __(':cores cores · load :load', ['cores' => $cores, 'load' => $load[0].' / '.$load[1].' / '.$load[2]])];
        }
        if (is_readable('/proc/meminfo') && preg_match('/MemTotal:\s+(\d+).*MemAvailable:\s+(\d+)/s', (string) file_get_contents('/proc/meminfo'), $m)) {
            $rows[] = [__('Memory'), __(':used of :total in use', ['used' => $gb($m[1] - $m[2]), 'total' => $gb((float) $m[1])])];
        }
        $total = @disk_total_space(base_path());
        $free = @disk_free_space(base_path());
        if ($total && $free !== false) {
            $rows[] = [__('Storage'), __(':used of :total in use', ['used' => $gb(($total - $free) / 1024), 'total' => $gb($total / 1024)])];
        }

        return $rows;
    }

    /**
     * Momentopname voor de live grafieken op de beheerpagina (zoals Prestaties in Taakbeheer): processor in %,
     * geheugen, schijf en netwerkverkeer per seconde. Meet twee keer kort na elkaar voor processor en netwerk.
     *
     * @return array{cpu: ?float, cores: int, load: ?string, memory: ?array{used: int, total: int}, disk: ?array{used: int, total: int}, network: ?array{rx: int, tx: int}, uptime: ?int}
     */
    public static function live(): array
    {
        $cpu = fn () => is_readable('/proc/stat') && preg_match('/^cpu\s+(.+)$/m', (string) file_get_contents('/proc/stat'), $m)
            ? array_map('intval', preg_split('/\s+/', trim($m[1]))) : null;
        $net = function () {
            if (! is_readable('/proc/net/dev')) {
                return null;
            }
            $rx = $tx = 0;
            foreach (array_slice(file('/proc/net/dev') ?: [], 2) as $line) {
                [$iface, $data] = array_map('trim', explode(':', $line, 2)) + [1 => ''];
                if ($iface === 'lo' || $data === '') {
                    continue;
                }
                $f = preg_split('/\s+/', $data);
                $rx += (int) $f[0];
                $tx += (int) $f[8];
            }

            return [$rx, $tx];
        };

        [$c1, $n1, $t1] = [$cpu(), $net(), microtime(true)];
        usleep(250000);
        [$c2, $n2, $t2] = [$cpu(), $net(), microtime(true)];

        $percent = null;
        if ($c1 && $c2) {
            $idle = ($c2[3] + ($c2[4] ?? 0)) - ($c1[3] + ($c1[4] ?? 0));
            $total = array_sum($c2) - array_sum($c1);
            $percent = $total > 0 ? round(100 * (1 - $idle / $total), 1) : 0.0;
        }
        $memory = null;
        if (is_readable('/proc/meminfo') && preg_match('/MemTotal:\s+(\d+).*MemAvailable:\s+(\d+)/s', (string) file_get_contents('/proc/meminfo'), $m)) {
            $memory = ['used' => ((int) $m[1] - (int) $m[2]) * 1024, 'total' => (int) $m[1] * 1024];
        }
        $total = @disk_total_space(base_path());
        $free = @disk_free_space(base_path());
        $seconds = max(0.001, $t2 - $t1);

        return [
            'cpu' => $percent,
            'cores' => (int) (shell_exec('nproc 2>/dev/null') ?: 1),
            'load' => is_readable('/proc/loadavg') ? implode(' / ', array_slice(explode(' ', (string) file_get_contents('/proc/loadavg')), 0, 3)) : null,
            'memory' => $memory,
            'disk' => $total && $free !== false ? ['used' => (int) ($total - $free), 'total' => (int) $total] : null,
            'network' => $n1 && $n2 ? ['rx' => (int) (($n2[0] - $n1[0]) / $seconds), 'tx' => (int) (($n2[1] - $n1[1]) / $seconds)] : null,
            'uptime' => is_readable('/proc/uptime') ? (int) explode(' ', (string) file_get_contents('/proc/uptime'))[0] : null,
        ];
    }
}
