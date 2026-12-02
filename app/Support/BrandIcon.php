<?php

namespace App\Support;

/**
 * App-icoon (beginscherm, PWA) met het TicketFox-logo in de huisstijlkleur van de omgeving, als PNG (iOS kent geen
 * SVG-icoon). Zelfde vorm als het favicon: schuine bovenbalk (iets lichter) en de "F"-vorm eronder.
 * Getekend op 4× en verkleind, voor gladde randen.
 */
class BrandIcon
{
    public const SIZES = [180, 192, 512];

    public static function png(int $size, string $brand, bool $maskable = false): string
    {
        $brand = preg_match('/^#[0-9a-fA-F]{6}$/', $brand) ? $brand : '#f26514';
        [$r, $g, $b] = array_map('hexdec', str_split(substr($brand, 1), 2));
        // Bovenbalk 22% lichter (zoals het favicon)
        $light = array_map(fn ($c) => (int) round($c + (255 - $c) * 0.22), [$r, $g, $b]);

        $s = $size * 4;
        $img = imagecreatetruecolor($s, $s);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        $cBrand = imagecolorallocate($img, $r, $g, $b);
        $cLight = imagecolorallocate($img, ...$light);

        // Logo (viewBox 7 3 58 58) in het midden; maskable iconen houden meer rand (veilige zone)
        $content = $s * ($maskable ? 0.56 : 0.72);
        $scale = $content / 58;
        $ox = ($s - $content) / 2;
        $oy = ($s - $content) / 2;
        $map = function (array $pts) use ($scale, $ox, $oy): array {
            $out = [];
            foreach ($pts as [$x, $y]) {
                // translate(7 0) skewX(-12), daarna viewBox-oorsprong (7, 3)
                $sx = $x + tan(deg2rad(-12)) * $y + 7;
                $out[] = (int) round($ox + ($sx - 7) * $scale);
                $out[] = (int) round($oy + ($y - 3) * $scale);
            }

            return $out;
        };

        imagefilledpolygon($img, $map(self::roundedRect(6, 6, 52, 16, 5)), $cLight);
        imagefilledpolygon($img, $map(self::fShape()), $cBrand);

        $out = imagecreatetruecolor($size, $size);
        imagecopyresampled($out, $img, 0, 0, 0, 0, $size, $size, $s, $s);
        ob_start();
        imagepng($out);
        $png = (string) ob_get_clean();
        imagedestroy($img);
        imagedestroy($out);

        return $png;
    }

    /** @return list<array{0: float, 1: float}> */
    protected static function roundedRect(float $x, float $y, float $w, float $h, float $r): array
    {
        $pts = [];
        $corners = [[$x + $w - $r, $y + $r, -90], [$x + $w - $r, $y + $h - $r, 0], [$x + $r, $y + $h - $r, 90], [$x + $r, $y + $r, 180]];
        foreach ($corners as [$cx, $cy, $start]) {
            for ($i = 0; $i <= 8; $i++) {
                $a = deg2rad($start + $i * 90 / 8);
                $pts[] = [$cx + $r * cos($a), $cy + $r * sin($a)];
            }
        }

        return $pts;
    }

    /** Pad: M24 22 H40 V31 H51 Q56 31 56 36 V41 Q56 46 51 46 H40 V53 Q40 58 35 58 H29 Q24 58 24 53 Z */
    protected static function fShape(): array
    {
        $q = function (array $p0, array $c, array $p1): array {
            $pts = [];
            for ($i = 1; $i <= 8; $i++) {
                $t = $i / 8;
                $pts[] = [(1 - $t) ** 2 * $p0[0] + 2 * (1 - $t) * $t * $c[0] + $t ** 2 * $p1[0], (1 - $t) ** 2 * $p0[1] + 2 * (1 - $t) * $t * $c[1] + $t ** 2 * $p1[1]];
            }

            return $pts;
        };

        return [
            [24, 22], [40, 22], [40, 31], [51, 31],
            ...$q([51, 31], [56, 31], [56, 36]),
            [56, 41],
            ...$q([56, 41], [56, 46], [51, 46]),
            [40, 46], [40, 53],
            ...$q([40, 53], [40, 58], [35, 58]),
            [29, 58],
            ...$q([29, 58], [24, 58], [24, 53]),
        ];
    }
}
