<?php

namespace App\Http\Controllers;

use App\Models\MailAction;
use App\Models\Person;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ActionService;
use App\Support\Audit;
use App\Support\Locales;
use App\Support\MailHtml;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Mail;
use Inertia\Response;

/**
 * Mailen vanaf de persoons- of behandelaarskaart (Meer → E-mail versturen): een lege mail of een handmatig mailsjabloon
 * uit Actiebeheer, als tabblad in TicketFox (aanpassen, versturen of weggooien; nooit Outlook). Komt in het logboek.
 */
class CardMailController extends LinkMailController
{
    /**
     * Submenu "E-mail versturen" voor de kaart: nieuwe e-mail, eventueel de inlog-/resetlink, dan de sjablonen.
     *
     * @return list<array{label: string, url: string}>
     */
    public static function menu(string $base, ?string $linkLabel = null, ?string $linkUrl = null): array
    {
        $items = [['label' => __('New email'), 'url' => "{$base}/mail"]];
        if ($linkLabel && $linkUrl) {
            $items[] = ['label' => $linkLabel, 'url' => $linkUrl];
        }
        foreach (self::templates() as $t) {
            $items[] = ['label' => $t->name, 'url' => "{$base}/mail?sjabloon={$t->id}"];
        }

        return $items;
    }

    /** Handmatige mailsjablonen met opgemaakte tekst (eigen HTML-documenten horen bij meldingen). @return Collection<int, MailAction> */
    protected static function templates(): Collection
    {
        return MailAction::query()->whereNull('archived_at')->where('manual', true)->where('active', true)
            ->where('format', '!=', 'html')->orderBy('name')->get();
    }

    public static function allowed(?User $actor): bool
    {
        return (bool) $actor?->permits('tickets.mail', 'write');
    }

    public function person(Request $request, Person $person): Response|RedirectResponse
    {
        abort_unless(self::allowed($request->user()) && $request->user()->permits('relations.persons', 'read'), 403);
        if (blank($person->email)) {
            return back()->with('notice', ['title' => __('No email address'), 'message' => __('This person has no email address. First enter an email address, save the card and try again.')]);
        }

        return $this->compose($request, $person, $person->display_name, (string) $person->email, "/personen/{$person->id}/mail", Locales::forPerson($person));
    }

    public function operator(Request $request, User $user): Response
    {
        abort_unless(self::allowed($request->user()) && $request->user()->permits('admin.operators', 'read'), 403);

        return $this->compose($request, $user->person, $user->name, (string) $user->email, "/behandelaars/{$user->id}/mail", Locales::forUser($user));
    }

    public function sendPerson(Request $request, Person $person, ActionService $svc): JsonResponse
    {
        abort_unless(self::allowed($request->user()) && $request->user()->permits('relations.persons', 'read'), 403);
        abort_if((bool) $person->archived_at, 422, __('This person is archived: no more email can be sent to them.'));

        return $this->deliver($request, $svc, $person);
    }

    public function sendOperator(Request $request, User $user, ActionService $svc): JsonResponse
    {
        abort_unless(self::allowed($request->user()) && $request->user()->permits('admin.operators', 'read'), 403);
        abort_if((bool) $user->archived_at, 422, __('This operator is archived: no more email can be sent to them.'));

        return $this->deliver($request, $svc, $user);
    }

    protected function compose(Request $request, ?Person $person, string $name, string $email, string $postUrl, string $locale): Response
    {
        $template = $request->integer('sjabloon') ? self::templates()->firstWhere('id', $request->integer('sjabloon')) : null;
        $first = trim((string) $person?->first_name) ?: ActionService::firstNameOf($name);
        $subject = '';
        // Begroeting en ondertekening in de taal van de ontvanger
        $body = App::withLocale($locale, fn () => '<p>'.__('Dear :name,', ['name' => e($first)]).'</p><p></p>'.$this->signature($request));
        if ($template) {
            $svc = app(ActionService::class);
            $values = $this->values($person, $name, $email);
            $t = new Ticket;
            $subject = trim((string) preg_replace('/\s+/', ' ', $svc->render((string) $template->subject, $t, false, $values)));
            $body = $svc->body('editor', (string) $template->body, $t, $values);
        }

        return $this->page($request, __('Send email'), $name, $postUrl, $email, $subject, $body, '', '');
    }

    /** Sjabloonvelden zonder melding: de gegevens van de ontvanger; meldingvelden blijven leeg. @return array<string, string> */
    protected function values(?Person $person, string $name, string $email): array
    {
        $t = new Ticket;
        if ($person) {
            $t->setRelation('caller', $person->loadMissing(['organisation', 'location']));
        }
        $values = array_map(fn ($v) => is_string($v) && preg_match('#/meldingen/$#', $v) ? '' : $v, app(ActionService::class)->values($t));

        return array_merge($values, [
            'Naam_aanmelder' => $name,
            'Volledige_naam_aanmelder' => $person ? trim((string) $person->display_name) : $name,
            'E-mail_aanmelder' => $email,
            'Voornaam_aanmelder' => trim((string) $person?->first_name) ?: ActionService::firstNameOf($name),
            'Voornaam_behandelaar' => ActionService::firstName(auth()->user()),
            'Behandelaar' => (string) auth()->user()?->name,
        ]);
    }

    protected function deliver(Request $request, ActionService $svc, Person|User $to): JsonResponse
    {
        $data = $this->validated($request);
        // Opmaak (huisstijl) in de taal van de ontvanger
        App::withLocale($to instanceof Person ? Locales::forPerson($to) : Locales::forUser($to), function () use ($svc, $data) {
            $html = ActionService::finalize(str_replace('[Omgeving]', e((string) tenant('name')), $svc->layout(MailHtml::clean($data['body']))));
            Mail::html($html, fn ($m) => $m->to($data['to'])->subject($data['subject']));
        });
        Audit::record('mail_sent', $to, [], __('Email sent to :to: :subject', ['to' => $data['to'], 'subject' => $data['subject']]));

        return response()->json(['message' => __('Email sent to :to.', ['to' => $data['to']])]);
    }
}
