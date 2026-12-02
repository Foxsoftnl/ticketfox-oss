<?php

namespace App\Support;

/**
 * Donkere modus voor alle uitgaande mails (opmaak én eigen HTML-sjablonen), toegepast bij het versturen.
 *
 * Mailprogramma's met een donkere modus (Apple Mail, Outlook-apps, Outlook.com, nieuwe Outlook) draaien anders zelf
 * kleuren om, en dat wordt rommelig. Daarom: aangeven dat de mail licht én donker kan, en per lichte kleur uit onze
 * sjablonen een bijpassende donkere kleur (via @media prefers-color-scheme en de [data-ogsc]/[data-ogsb]-varianten
 * die Outlook.com gebruikt). Het TicketFox-logo krijgt een variant met lichte tekst.
 */
class MailDarkMode
{
    /** Achtergronden: licht → donker */
    public const BACKGROUNDS = [
        '#f4f4f5' => '#0f1115', '#ffffff' => '#1a1d23', '#f9fafb' => '#21252c', '#f3f4f6' => '#21252c',
        '#fdf1ea' => '#3a2417', '#eaf2fb' => '#15273b', '#fdecec' => '#3a1919', '#e9f6ec' => '#142d1d', '#fff6e0' => '#382c0f',
    ];

    /** Tekstkleuren: licht → donker */
    public const TEXT = [
        '#111827' => '#f3f4f6', '#374151' => '#d4d7dd', '#6b7280' => '#9ca3af', '#9ca3af' => '#848b96',
        '#9a3c06' => '#ffb489', '#1d4f86' => '#a3c8f2', '#9b1c1c' => '#f5a5a5', '#1f6b36' => '#9fdfb2', '#7a5600' => '#f0cd76',
    ];

    /** Randen: licht → donker */
    public const BORDERS = ['#e5e7eb' => '#2e333c', '#f0f0f0' => '#2a2e36', '#eeeeee' => '#2a2e36'];

    public static function apply(string $html): string
    {
        if (! str_contains($html, '<head')) {
            return $html;
        }
        $html = preg_replace('#<meta\s+name="(?:color-scheme|supported-color-schemes)"[^>]*>\s*#i', '', $html) ?? $html;
        $html = self::logo($html);
        $html = self::forInvertingClients($html);

        return preg_replace('#</head>#i', self::head().'</head>', $html, 1) ?? $html;
    }

    /**
     * Mailprogramma's die onze donkere stijl negeren en zelf kleuren omdraaien (Outlook voor Mac, iOS en Android):
     * - knoppen en kleurvlakken (huisstijl, rood): de kleur ook als achtergrondafbeelding, die laten ze ongemoeid
     *   (anders wordt het oranje baksteenrood);
     * - lichte randen half-doorzichtig, anders blijven ze lichtgrijs en ogen ze op donker als witte lijnen.
     */
    protected static function forInvertingClients(string $html): string
    {
        $light = array_map('strtolower', array_keys(self::BACKGROUNDS));

        return preg_replace_callback('#\bstyle="([^"]*)"#i', function ($m) use ($light) {
            $style = $m[1];
            if (preg_match('/background(?:-color)?\s*:\s*(#[0-9a-f]{6})\b/i', $style, $bg) && ! in_array(strtolower($bg[1]), $light, true)
                && ! str_contains($style, 'background-image')) {
                $style = rtrim($style, '; ').";background-image:linear-gradient({$bg[1]},{$bg[1]})";
            }
            $style = preg_replace('/(border(?:-top|-bottom|-left|-right)?\s*:[^;"]*?)#(?:e5e7eb|f0f0f0|eeeeee)\b/i', '$1rgba(17,24,39,0.12)', $style) ?? $style;

            return 'style="'.$style.'"';
        }, $html) ?? $html;
    }

    /** TicketFox-logo: in de donkere modus de variant met lichte tekst. */
    protected static function logo(string $html): string
    {
        return preg_replace_callback('#<img\b([^>]*?)src="([^"]*/images/mail/ticketfox)\.png"([^>]*)>#i', function ($m) {
            $light = '<img'.$m[1].'class="tf-logo-light" src="'.$m[2].'.png"'.$m[3].'>';
            $dark = '<!--[if !mso]><!--><img'.$m[1].'class="tf-logo-dark" src="'.$m[2].'-dark.png"'
                .preg_replace('#style="([^"]*)"#i', 'style="$1;display:none;max-height:0;overflow:hidden;mso-hide:all;"', $m[3], 1).'><!--<![endif]-->';

            return $light.$dark;
        }, $html) ?? $html;
    }

    protected static function head(): string
    {
        $rules = [];
        foreach (self::BACKGROUNDS as $light => $dark) {
            $rules[] = [self::sel(['bgcolor'], $light, true).', '.self::sel(['background', 'background-color'], $light), "background:{$dark} !important; background-color:{$dark} !important;"];
        }
        foreach (self::TEXT as $light => $dark) {
            $rules[] = [self::sel(['color'], $light), "color:{$dark} !important;"];
        }
        foreach (self::BORDERS as $light => $dark) {
            $rules[] = [self::sel(['border', 'border-top', 'border-bottom', 'border-left', 'border-right'], $light, false, true), "border-color:{$dark} !important;"];
        }
        $media = '';
        $ogsc = '';
        foreach ($rules as [$sel, $decl]) {
            $media .= "  {$sel} { {$decl} }\n";
            // Outlook.com / nieuwe Outlook: zet [data-ogsc] (tekst) of [data-ogsb] (achtergrond) voor de selector
            $prefix = str_contains($decl, 'background') ? '[data-ogsb]' : '[data-ogsc]';
            $ogsc .= implode(', ', array_map(fn ($s) => $prefix.' '.trim($s), explode(',', $sel)))." { {$decl} }\n";
        }
        // Knoppen (link met eigen achtergrond): witte tekst houden
        $button = 'a[style*="background"], [bgcolor] a[style*="color:#ffffff"], a[style*="color:#ffffff"], a[style*="color: #ffffff"] { color:#ffffff !important; }';
        $logo = ".tf-logo-dark { display:block !important; max-height:none !important; margin:6px auto 0 !important; }\n  .tf-logo-light { display:none !important; }\n";

        return "<meta name=\"color-scheme\" content=\"light dark\">\n<meta name=\"supported-color-schemes\" content=\"light dark\">\n"
            ."<style>\n:root { color-scheme: light dark; supported-color-schemes: light dark; }\n"
            ."@media (prefers-color-scheme: dark) {\n  body { background:#0f1115 !important; }\n  a { color:#ff9a5c !important; }\n{$media}  {$button}\n  {$logo}}\n"
            .$ogsc
            .'[data-ogsc] a[style*="background"], [data-ogsc] a[style*="color:#ffffff"], [data-ogsc] a[style*="color: #ffffff"] { color:#ffffff !important; }'."\n"
            ."[data-ogsc] .tf-logo-dark { display:block !important; max-height:none !important; margin:6px auto 0 !important; }\n[data-ogsc] .tf-logo-light { display:none !important; }\n"
            ."</style>\n";
    }

    /**
     * Selector voor elementen met deze kleur in hun inline stijl (met en zonder spatie na de dubbele punt).
     *
     * @param  list<string>  $props
     */
    protected static function sel(array $props, string $hex, bool $attr = false, bool $loose = false): string
    {
        if ($attr) {
            return "[bgcolor=\"{$hex}\"], [bgcolor=\"".strtoupper($hex).'"]';
        }
        $out = [];
        foreach ($props as $p) {
            foreach ([':', ': '] as $sep) {
                // Randen: "border:1px solid #e5e7eb" — kleur staat achteraan, dus alleen op de kleur zoeken binnen die eigenschap
                $out[] = $loose ? "[style*=\"{$p}{$sep}\"][style*=\"{$hex}\"]" : "[style*=\"{$p}{$sep}{$hex}\"]";
            }
        }

        return implode(', ', array_unique($out));
    }
}
