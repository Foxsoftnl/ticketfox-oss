<?php

namespace App\Support;

use Dom\Element;
use Dom\HTMLDocument;

/**
 * Volledig eigen HTML voor e-mails (zoals organisaties die zelf ontwerpen): tabellen, inline stijlen,
 * <style> in de head, afbeeldingen via https/data. Weg gaat alles wat code kan uitvoeren of gegevens kan
 * wegsturen: scripts, frames, formulieren, event-attributen (onclick…), javascript:-links en CSS-expressies.
 * In TicketFox zelf wordt het daarnaast altijd in een afgeschermd iframe (sandbox) getoond.
 */
class MailHtml
{
    protected const BLOCKED = ['script', 'noscript', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'form', 'input',
        'button', 'select', 'textarea', 'option', 'base', 'svg', 'math', 'template', 'portal', 'dialog', 'audio', 'video', 'source', 'track'];

    protected const URL_ATTRS = ['href', 'src', 'background', 'action', 'formaction', 'poster', 'cite', 'longdesc', 'lowsrc', 'dynsrc', 'xlink:href'];

    public const MAX = 500000;

    public static function clean(?string $html): string
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return '';
        }
        $html = mb_substr($html, 0, self::MAX);
        $doc = HTMLDocument::createFromString(str_contains(strtolower($html), '<html') ? $html : "<!doctype html><html><head><meta charset=\"utf-8\"></head><body>{$html}</body></html>", LIBXML_NOERROR);

        foreach (self::BLOCKED as $tag) {
            foreach (iterator_to_array($doc->getElementsByTagName($tag)) as $el) {
                $el->remove();
            }
        }
        foreach (iterator_to_array($doc->getElementsByTagName('meta')) as $el) {
            if (strtolower((string) $el->getAttribute('http-equiv')) === 'refresh') {
                $el->remove();
            }
        }
        foreach (iterator_to_array($doc->getElementsByTagName('link')) as $el) {
            if (! in_array(strtolower((string) $el->getAttribute('rel')), ['stylesheet'], true) || ! self::safeUrl((string) $el->getAttribute('href'), false)) {
                $el->remove();
            }
        }
        foreach (iterator_to_array($doc->getElementsByTagName('style')) as $el) {
            $el->textContent = self::safeCss((string) $el->textContent);
        }

        /** @var Element $el */
        foreach (iterator_to_array($doc->getElementsByTagName('*')) as $el) {
            foreach (iterator_to_array($el->attributes) as $attr) {
                $name = strtolower($attr->name);
                $value = (string) $attr->value;
                if (str_starts_with($name, 'on') || in_array($name, ['srcdoc', 'formaction', 'http-equiv'], true) && $el->localName !== 'meta') {
                    $el->removeAttribute($attr->name);
                } elseif (in_array($name, self::URL_ATTRS, true) && ! self::safeUrl($value, $name === 'src' && $el->localName === 'img')) {
                    $el->removeAttribute($attr->name);
                } elseif ($name === 'style') {
                    $el->setAttribute('style', self::safeCss($value));
                }
            }
            if ($el->localName === 'a' && $el->hasAttribute('href')) {
                $el->setAttribute('rel', 'noopener noreferrer');
            }
        }

        return "<!doctype html>\n".$doc->saveHtml($doc->documentElement);
    }

    /** Is de URL veilig? (http(s), mailto, tel, relatief, anker; data: alleen voor afbeeldingen) */
    protected static function safeUrl(string $url, bool $image): bool
    {
        $u = strtolower(preg_replace('/[\x00-\x20]+/', '', html_entity_decode($url)));
        if ($u === '' || str_starts_with($u, '#') || str_starts_with($u, '/') || ! preg_match('/^[a-z][a-z0-9+.\-]*:/', $u)) {
            return true;
        }
        if ($image && preg_match('#^data:image/(png|jpe?g|gif|webp);base64,#', $u)) {
            return true;
        }

        return (bool) preg_match('#^(https?|mailto|tel):#', $u);
    }

    protected static function safeCss(string $css): string
    {
        return preg_replace(['/expression\s*\(/i', '/(java|vb)script\s*:/i', '/behaviou?r\s*:/i', '/-moz-binding/i', '/@import\s+(?!url\(\s*[\'"]?https:)[^;]+;?/i'], ['(', '', '', '', ''], $css) ?? '';
    }

    /** Tekstversie zonder head/stijlen (voor zoeken e.d.). */
    public static function text(string $html): string
    {
        $html = preg_replace('#<(head|style)[^>]*>.*?</\1>#is', '', $html) ?? $html;

        return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html))) ?? '');
    }
}
