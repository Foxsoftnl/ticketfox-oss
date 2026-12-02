<?php

namespace App\Support;

use App\Services\ActionService;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Rijke tekst (verzoek/acties) veilig maken: alleen opmaak, links en afbeeldingen via https.
 */
class Html
{
    /** @param  bool  $tables  tabellen toestaan (kennisitems); elders worden tabellen uitgepakt tot tekst */
    public static function clean(?string $html, bool $tables = false): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }
        // Platte tekst (bv. uit mail of oude invoer) netjes omzetten
        if (! preg_match('/<[a-z][\s\S]*>/i', $html)) {
            $html = '<p>'.nl2br(e($html), false).'</p>';
        }

        $config = (new HtmlSanitizerConfig)
            ->allowElement('p')->allowElement('br')->allowElement('strong')->allowElement('b')
            ->allowElement('em')->allowElement('i')->allowElement('u')->allowElement('s')
            ->allowElement('h2')->allowElement('h3')->allowElement('blockquote')
            ->allowElement('ul')->allowElement('ol')->allowElement('li')
            ->allowElement('code')->allowElement('pre')->allowElement('hr')
            ->allowElement('mark', ['data-color'])
            ->allowElement('span', ['data-type', 'data-id', 'data-label']) // @-vermeldingen
            ->allowElement('a', ['href', 'title'])
            ->allowElement('img', ['src', 'alt', 'title', 'width'])
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
            ->allowRelativeLinks() // bijlagen (/bijlagen/123) en kaarten binnen TicketFox
            ->allowMediaSchemes(['https'])
            ->allowRelativeMedias() // ingeplakte schermafbeeldingen (/bijlagen/123?bekijken=1)
            // Opmaakblokken uit mail/Word (div, font, …): het blok weg, de tekst erin blijft staan
            ->blockElement('div')->blockElement('font')->blockElement('center')
            ->blockElement('section')->blockElement('article')->blockElement('header')->blockElement('footer')->blockElement('main')
            ->blockElement('h1')->blockElement('h4')->blockElement('h5')->blockElement('h6')->blockElement('small')->blockElement('big')
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->blockElement('colgroup')->blockElement('col')
            ->forceAttribute('a', 'target', '_blank')
            ->withMaxInputLength(200000);
        foreach (['table', 'thead', 'tbody', 'tfoot', 'tr'] as $el) {
            $config = $tables ? $config->allowElement($el) : $config->blockElement($el);
        }
        foreach (['td', 'th'] as $el) {
            $config = $tables ? $config->allowElement($el, ['colspan', 'rowspan']) : $config->blockElement($el);
        }

        return trim((new HtmlSanitizer($config))->sanitize($html));
    }

    /** HTML uit een e-mail: Outlook/webmail zetten tekst in <div>'s en handtekeningen in tabellen; als alinea's en regels houden. */
    public static function mailBlocks(string $html): string
    {
        return preg_replace(['#<div\b[^>]*>#i', '#</div>#i', '#</t[dh]>#i', '#</tr>#i'], ['<p>', '</p>', ' </td>', '</tr><br>'], $html) ?? $html;
    }

    /**
     * Voor de aanmelder (portaal, mail): een @-vermelding wordt gewone tekst met alleen de voornaam ("@Eva"),
     * zonder naam van een collega, e-mailadres of iets om op te klikken.
     */
    public static function plainMentions(string $html): string
    {
        return preg_replace_callback('#<span\b[^>]*data-type="mention"[^>]*>.*?</span>#is', function ($m) {
            $label = preg_match('/data-label="([^"]*)"/i', $m[0], $l) ? html_entity_decode($l[1], ENT_QUOTES) : trim(strip_tags($m[0]), "@ \t\n");
            $first = ActionService::firstNameOf($label) ?: $label;

            return e('@'.$first);
        }, $html) ?? $html;
    }

    /** Is er echte inhoud (niet alleen lege paragrafen)? */
    public static function isEmpty(?string $html): bool
    {
        return trim(strip_tags((string) $html, '<img>')) === '';
    }
}
