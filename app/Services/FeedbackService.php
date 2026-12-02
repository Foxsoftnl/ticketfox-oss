<?php

namespace App\Services;

use App\Models\ActionEvent;
use App\Models\MailAction;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Locales;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Feedback (klanttevredenheid): X dagen na gereedmelden krijgt de aanmelder een mail met
 * 1–5 sterren. Elke ster opent een openbare pagina (zonder inloggen) waar hij de sterren nog kan aanpassen en een
 * toelichting geeft. Per melding één keer; de beoordeling gaat naar de behandelaar van dat moment.
 */
class FeedbackService
{
    /** Hoe lang de link in de mail werkt (na versturen). */
    public const VALID_DAYS = 7;

    public static function settings(): array
    {
        $s = app(TicketService::class)->settings();

        return [
            'enabled' => (bool) ($s['feedback_enabled'] ?? false),
            'comment_required_max' => max(0, min(5, (int) ($s['feedback_comment_required_max'] ?? 3))),
        ];
    }

    /** Plek van de sterren in de mailtekst; wordt na het opschonen vervangen door de sterrentabel. */
    public const MARKER = '%%FEEDBACK_STERREN%%';

    /**
     * Namen waaronder TicketFox de e-mailactie en gebeurtenis aanmaakt. De constanten zijn de oorspronkelijke
     * (Nederlandse) namen, zodat bestaande omgevingen ze terugvinden; nieuwe krijgen de naam in de hoofdtaal.
     */
    public const ACTION_NAME = 'Feedbackverzoek';

    public const EVENT_NAME = 'Feedback vragen';

    /** Naam van de e-mailactie in de hoofdtaal. */
    public static function actionName(): string
    {
        return __('Feedback request', [], Locales::default());
    }

    /** Naam van de gebeurtenis in de hoofdtaal. */
    public static function eventName(): string
    {
        return __('Ask for feedback', [], Locales::default());
    }

    /** E-mailadres van de aanmelder (persoonskaart, anders het adres op de melding). */
    public static function recipient(Ticket $t): ?string
    {
        $email = $t->caller?->email ?: $t->caller_email;

        return filled($email) && filter_var($email, FILTER_VALIDATE_EMAIL) ? trim($email) : null;
    }

    /**
     * Velden [Feedback_sterren] en [Feedback_link] voor een mail uit Actiebeheer. Maakt (één keer per melding) de
     * unieke link aan en legt vast voor welke behandelaar de feedback is. Met $preview geen link opslaan (voorbeeld).
     */
    public static function addValues(Ticket $t, array $values, bool $preview = false): array
    {
        if ($preview) {
            $url = self::url(str_repeat('x', 40));
        } else {
            $token = Str::random(40);
            $t->forceFill(['feedback_requested_at' => now(), 'feedback_token_hash' => hash('sha256', $token), 'feedback_operator_id' => $t->operator_id])->saveQuietly();
            $url = self::url($token);
        }

        return $values + ['Feedback_link' => $url, '__Feedback_sterren' => self::starsHtml($url)];
    }

    public static function starsHtml(string $url): string
    {
        $cells = '';
        foreach (range(1, 5) as $n) {
            $href = e($url.'?sterren='.$n);
            $cells .= "<td align=\"center\" style=\"padding:0 4px\"><a href=\"{$href}\" style=\"text-decoration:none;color:#f5a400;font-size:34px;line-height:40px\" title=\"".e(trans_choice(':count star|:count stars', $n)).'">&#9733;</a>'
                ."<div style=\"font-size:12px;color:#6b7280\">{$n}</div></td>";
        }

        return "<table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" style=\"margin:16px 0\"><tr>{$cells}</tr></table>";
    }

    public static function url(string $token, ?int $stars = null): string
    {
        $path = '/feedback/'.$token.($stars ? '?sterren='.$stars : '');

        return tenant() ? tenant()->url($path) : url($path);
    }

    /** Standaardtekst van de e-mailactie Feedbackverzoek (aanpasbaar in Actiebeheer), in de gegeven taal (standaard de hoofdtaal). */
    public static function defaultBody(?string $locale = null): string
    {
        $locale ??= Locales::default();

        return '<p>'.__('Dear [Voornaam_aanmelder],', [], $locale).'</p>'
            .'<p>'.__('On [Datum_gereed] we completed your ticket <strong>[Meldingnummer]</strong>:<br>[Korte_omschrijving]', [], $locale).'</p>'
            .'<p>'.__('We would like to hear how you experienced the handling. Click the number of stars that matches your experience.', [], $locale).'</p>'
            .'<p>[Feedback_sterren]</p>'
            .'<p>'.__('1 star = very dissatisfied, 5 stars = very satisfied. You do not need to log in and you can add a comment on the page.', [], $locale).'</p>'
            .'<p>'.__('Kind regards,<br>[Omgeving]', [], $locale).'</p>';
    }

    /**
     * Feedback aan/uit (Instellingen → Meldingenbeheer → Algemeen): bij aanzetten de e-mailactie "Feedbackverzoek" en de
     * gebeurtenis "Feedback vragen" (Kaartdatum: 7 dagen na Gereed) in Actiebeheer aanmaken of weer aanzetten; bij
     * uitzetten de gebeurtenis uitzetten. Tekst, moment en voorwaarden beheer je daarna in Actiebeheer.
     */
    public static function syncAction(bool $enabled): void
    {
        $event = ActionEvent::query()->whereNull('archived_at')->whereIn('name', array_unique([self::EVENT_NAME, self::eventName()]))->where('trigger', 'date')->first();
        if (! $enabled) {
            $event?->update(['active' => false]);

            return;
        }
        $locale = Locales::default();
        $action = MailAction::query()->whereNull('archived_at')->whereIn('name', array_unique([self::ACTION_NAME, self::actionName()]))->first()
            ?? MailAction::create(['name' => self::actionName(), 'lines' => [1, 2], 'active' => true, 'manual' => false, 'to' => '[E-mail_aanmelder]',
                'subject' => __('How satisfied are you with ticket [Meldingnummer]?', [], $locale), 'format' => 'editor', 'body' => self::defaultBody($locale),
                'description' => __('Asks the requester for 1 to 5 stars. The stars open the feedback page (no login needed).', [], $locale)]);
        if (! $event) {
            $event = ActionEvent::create(['name' => self::eventName(), 'subject' => 'ticket', 'trigger' => 'date', 'date_field' => 'completed_at', 'date_offset' => 7,
                'lines' => [1, 2], 'active' => true, 'match' => 'all', 'conditions' => []]);
            $event->actions()->attach($action->id, ['match' => 'all', 'conditions' => json_encode([]), 'position' => 0]);
        } else {
            $event->update(['active' => true]);
        }
    }

    /** Melding bij een token uit de mail; null als hij niet (meer) geldig is. */
    public static function ticketFor(string $token): ?Ticket
    {
        $t = Ticket::query()->where('feedback_token_hash', hash('sha256', $token))->first();
        if (! $t || ! $t->feedback_requested_at) {
            return null;
        }

        return $t;
    }

    public static function expired(Ticket $t): bool
    {
        return ! $t->feedback_at && $t->feedback_requested_at->lt(now()->subDays(self::VALID_DAYS));
    }

    /** Feedback vastleggen (één keer). */
    public function submit(Ticket $t, int $rating, ?string $comment): void
    {
        DB::transaction(function () use ($t, $rating, $comment) {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($t->id);
            abort_if($locked->feedback_at, 409, __('Feedback has already been given for this ticket.'));
            $locked->forceFill(['feedback_rating' => $rating, 'feedback_comment' => filled($comment) ? trim($comment) : null, 'feedback_at' => now()])->saveQuietly();
            // Regel voor behandelaars: in de hoofdtaal (de aanmelder kan een andere taal hebben)
            $params = ['rating' => $rating];
            $locale = Locales::default();
            $locked->actions()->create(['type' => 'system', 'visible_to_caller' => false,
                'body' => filled($comment) ? __('Feedback received: :rating of 5 stars (with comment)', $params, $locale) : __('Feedback received: :rating of 5 stars', $params, $locale)]);
        });
    }

    /** Gemiddelde en aantal beoordelingen van een behandelaar. @return array{average: ?float, count: int} */
    public static function ratingFor(User $u): array
    {
        $row = Ticket::query()->where('feedback_operator_id', $u->id)->whereNotNull('feedback_at')
            ->selectRaw('avg(feedback_rating) as a, count(*) as c')->first();

        return ['average' => $row?->c ? round((float) $row->a, 1) : null, 'count' => (int) ($row?->c ?? 0)];
    }

    /** "4,3 ★ (12 beoordelingen)" */
    public static function label(array $r): ?string
    {
        if (! $r['count']) {
            return null;
        }

        $average = number_format($r['average'], 1, app()->getLocale() === 'en' ? '.' : ',', '');

        return trans_choice(':average ★ (:count rating)|:average ★ (:count ratings)', $r['count'], ['average' => $average]);
    }
}
