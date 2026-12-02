<?php

namespace App\Manager;

use Illuminate\Support\Facades\File;

/** Laatste regels uit het logboek van de app (storage/logs), nieuwste onderaan. */
class Logs
{
    /** @return list<array{at: string, level: string, message: string}> */
    public static function recent(int $limit = 200, bool $errorsOnly = false): array
    {
        $file = collect(File::glob(base_path('storage/logs/*.log')))->sortByDesc(fn ($f) => filemtime($f))->first();
        if (! $file) {
            return [];
        }
        // Alleen het einde van het bestand lezen (logs kunnen groot zijn)
        $size = filesize($file);
        $h = fopen($file, 'r');
        fseek($h, max(0, $size - 512 * 1024));
        $text = (string) stream_get_contents($h);
        fclose($h);

        preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[ T][\d:.+\-]+)\] \w+\.(\w+): (.*)$/m', $text, $m, PREG_SET_ORDER);
        $rows = array_map(fn ($x) => ['at' => $x[1], 'level' => strtolower($x[2]), 'message' => mb_substr($x[3], 0, 500)], $m);
        if ($errorsOnly) {
            $rows = array_values(array_filter($rows, fn ($r) => in_array($r['level'], ['error', 'critical', 'alert', 'emergency'], true)));
        }

        return array_slice($rows, -$limit);
    }
}
