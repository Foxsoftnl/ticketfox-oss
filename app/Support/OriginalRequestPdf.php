<?php

namespace App\Support;

use App\Models\Attachment;
use App\Models\Person;
use App\Models\Ticket;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * "Originele aanvraag": het ingevulde selfserviceportal-formulier als nette pdf (A4), als bijlage bij de melding.
 * Staat onderaan het verzoek, zodat altijd terug te zien is wat de aanvrager precies heeft ingevuld.
 */
class OriginalRequestPdf
{
    /** Bestandsnaam (Engelse brontekst; vertaald in de hoofdtaal via name()). */
    public const NAME = 'Original request.pdf';

    public static function name(): string
    {
        return __(self::NAME, [], Locales::default());
    }

    /**
     * @param  list<array{0: string, 1: string}>  $rows  [vraag, antwoord]; vraag '' = kopje
     * @param  list<string>  $files  namen van meegestuurde bijlagen
     */
    public static function attach(Ticket $ticket, Person $person, string $title, array $rows, array $files = [], ?string $via = null): ?Attachment
    {
        // Voor behandelaars: in de hoofdtaal van de organisatie, niet in de taal van de aanvrager
        $locale = Locales::default();
        try {
            $pdf = App::withLocale($locale, fn () => self::render($ticket, $person, $title, $rows, $files, $via));
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
        $path = "attachments/tickets/{$ticket->id}/".Str::uuid().'.pdf';
        Storage::disk('local')->put($path, $pdf);

        return $ticket->attachments()->create([
            'name' => self::name(), 'path' => $path, 'mime' => 'application/pdf', 'size' => strlen($pdf),
            'description' => __('Original request via the self-service portal', [], $locale), 'visible_to_caller' => false, 'uploaded_by' => null, 'is_original' => true,
        ]);
    }

    public static function render(Ticket $ticket, Person $person, string $title, array $rows, array $files = [], ?string $via = null): string
    {
        $brand = preg_match('/^#[0-9a-fA-F]{6}$/', (string) (tenant()?->primary_color)) ? tenant()->primary_color : '#f26514';
        $company = e(CompanyName::get());
        $person->loadMissing('organisation');
        $via ??= __('Self-service portal');
        $meta = array_filter([
            __('Ticket number') => $ticket->number,
            __('Requester (change)') => $person->display_name,
            __('Email') => $person->email,
            __('Organisation') => $person->organisation?->name,
            __('Requested via') => $title !== '' ? __(':via – form ":form"', ['via' => $via, 'form' => $title]) : $via,
            __('Submitted on') => $ticket->created_at?->format('d-m-Y H:i'),
        ]);
        $metaHtml = collect($meta)->map(fn ($v, $k) => '<tr><td class="k">'.e($k).'</td><td>'.e((string) $v).'</td></tr>')->implode('');
        $rowsHtml = collect($rows)->map(fn ($r) => $r[0] === ''
            ? '<tr><td colspan="2" class="h">'.e($r[1]).'</td></tr>'
            : '<tr><td class="k">'.e($r[0]).'</td><td>'.nl2br(e($r[1]), false).'</td></tr>')->implode('');
        $filesHtml = $files ? '<h2>'.e(__('Attachments')).'</h2><ul>'.collect($files)->map(fn ($f) => '<li>'.e($f).'</li>')->implode('').'</ul>' : '';
        $titleHtml = e($title);
        $portal = e(__('Self-service portal'));
        $heading = e(__('Original request'));
        $footer = e(__('Submitted via the self-service portal of :company', ['company' => CompanyName::get()]));

        $html = <<<HTML
            <html><head><meta charset="utf-8"><style>
              @page { margin: 18mm 16mm 16mm 16mm; }
              body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #1f2937; }
              .top { border-bottom: 3px solid {$brand}; padding-bottom: 6px; margin-bottom: 14px; }
              .top .c { font-size: 9pt; color: #6b7280; }
              h1 { font-size: 16pt; margin: 2px 0 0 0; }
              h2 { font-size: 11pt; margin: 16px 0 6px 0; color: {$brand}; }
              table { width: 100%; border-collapse: collapse; }
              td { padding: 5px 6px; vertical-align: top; border-bottom: 1px solid #e5e7eb; }
              td.k { width: 38%; color: #4b5563; }
              td.h { font-weight: bold; background: #f3f4f6; }
              .meta td { border-bottom: none; padding: 2px 6px; }
              ul { margin: 0; padding-left: 16px; }
              .foot { position: fixed; bottom: -8mm; left: 0; right: 0; font-size: 8pt; color: #9ca3af; text-align: center; }
            </style></head><body>
              <div class="top"><div class="c">{$company} · {$portal}</div><h1>{$heading}</h1></div>
              <table class="meta">{$metaHtml}</table>
              <h2>{$titleHtml}</h2>
              <table>{$rowsHtml}</table>
              {$filesHtml}
              <div class="foot">{$footer}</div>
            </body></html>
            HTML;

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
