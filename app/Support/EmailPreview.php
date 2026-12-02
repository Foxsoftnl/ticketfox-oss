<?php

namespace App\Support;

use Webklex\PHPIMAP\Message;

/**
 * Een opgeslagen e-mail (.eml) voor het bestandsvenster: van, aan, cc, datum, onderwerp, de inhoud (opgeschoond)
 * en de bijlagen (los op te vragen met hun volgnummer). Inline afbeeldingen (cid:) wijzen naar die bijlagen.
 */
class EmailPreview
{
    /** @return array{from: string, from_email: ?string, to: string, cc: string, date: ?string, subject: string, body: string, attachments: list<array{index: int, name: string, mime: string, size: int}>}|null */
    public static function data(string $raw, string $partUrl): ?array
    {
        try {
            $m = Message::fromString($raw);
        } catch (\Throwable) {
            return null;
        }
        $list = fn ($v) => collect($v?->toArray() ?? []);
        $name = fn ($a) => trim((string) ($a->personal ?: $a->mail));
        $from = $list($m->getFrom())->first();
        $date = $m->getDate()?->first();

        $parts = self::parts($m);
        $body = $m->hasHTMLBody() ? (string) $m->getHTMLBody() : '<p>'.nl2br(e(trim((string) $m->getTextBody()))).'</p>';
        if (preg_match('#<body[^>]*>(.*)</body>#is', $body, $b)) {
            $body = $b[1];
        }
        $body = preg_replace('#<(style|script|head)[^>]*>.*?</\1>#is', '', $body) ?? $body;
        // Inline afbeeldingen (cid:) naar de bijlage in deze e-mail laten wijzen
        $byCid = collect($parts)->filter(fn ($p) => $p['cid'])->mapWithKeys(fn ($p) => [$p['cid'] => $p['index']]);
        $body = preg_replace_callback('/src=(["\'])cid:([^"\']+)\1/i', fn ($x) => isset($byCid[$x[2]]) ? 'src="'.$partUrl.'/'.$byCid[$x[2]].'?bekijken=1"' : $x[0], $body) ?? $body;

        return [
            'from' => $from ? $name($from) : __('Unknown sender'),
            'from_email' => $from && $from->personal ? (string) $from->mail : null,
            'to' => $list($m->getTo())->map($name)->implode('; '),
            'cc' => $list($m->getCc())->map($name)->implode('; '),
            'date' => $date ? $date->timezone(config('app.timezone'))->locale(app()->getLocale())->isoFormat('dd D-M-YYYY HH:mm') : null,
            'subject' => trim((string) $m->getSubject()) ?: __('(no subject)'),
            'body' => Html::clean(Html::mailBlocks($body)),
            'attachments' => collect($parts)->reject(fn ($p) => $p['inline'])
                ->map(fn ($p) => ['index' => $p['index'], 'name' => $p['name'], 'mime' => $p['mime'], 'size' => $p['size']])->values()->all(),
        ];
    }

    /** Eén bijlage uit de e-mail: [naam, mime, inhoud] of null. @return array{0: string, 1: string, 2: string}|null */
    public static function part(string $raw, int $index): ?array
    {
        try {
            $p = self::parts(Message::fromString($raw), true)[$index] ?? null;
        } catch (\Throwable) {
            return null;
        }

        return $p ? [$p['name'], $p['mime'], $p['content']] : null;
    }

    /** @return list<array{index: int, name: string, mime: string, size: int, cid: string, inline: bool, content?: string}> */
    protected static function parts(Message $m, bool $withContent = false): array
    {
        $out = [];
        foreach ($m->getAttachments()->values() as $i => $a) {
            $content = (string) $a->content;
            $out[] = [
                'index' => $i, 'name' => (string) ($a->name ?: 'bijlage'), 'mime' => strtolower((string) ($a->getMimeType() ?: 'application/octet-stream')),
                'size' => strlen($content), 'cid' => trim((string) $a->id, '<> '), 'inline' => mb_strtolower((string) $a->disposition) === 'inline',
            ] + ($withContent ? ['content' => $content] : []);
        }

        return $out;
    }
}
