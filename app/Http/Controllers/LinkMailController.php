<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Models\Setting;
use App\Models\User;
use App\Resources\OperatorResource;
use App\Services\ActionService;
use App\Support\Locales;
use App\Support\MailHtml;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mails met een persoonlijke link (uitnodiging of resetlink voor een behandelaar, inloglink voor het portaal) gaan nooit
 * vanzelf: ze openen als eigen tabblad om iets bij te typen en dan te versturen of weg te gooien. [Link] wordt bij
 * versturen de knop met de link; die link wordt pas dan aangemaakt.
 */
class LinkMailController extends Controller
{
    public const PLACEHOLDER = '[Link]';

    protected function authorizeOperator(Request $request, User $user, bool $reset): void
    {
        $actor = $request->user();
        if ($reset) {
            abort_unless($actor->permits('admin.operator_passwords', 'write'), 403);
            abort_if($user->isSaasAdmin() && ! $actor->isSaasAdmin(), 403, __('Only a SaaS Admin can change the password of a SaaS Admin.'));
        } else {
            abort_unless(OperatorResource::allows($actor, 'write') || OperatorResource::allows($actor, 'create'), 403);
        }
        abort_unless($user->can_login && ! $user->archived_at, 422, __('This operator cannot sign in.'));
    }

    public function operator(Request $request, User $user): Response
    {
        $reset = $request->boolean('reset');
        $this->authorizeOperator($request, $user, $reset);
        $tenant = tenant();
        $first = e(trim((string) ($user->person?->first_name ?: $user->name)));
        $env = e($tenant->name);
        // De mail zelf in de taal van de ontvanger; het scherm in de taal van wie hem verstuurt
        [$subject, $body, $button] = App::withLocale(Locales::forUser($user), fn () => [
            $reset ? __('Set a new password for TicketFox – :environment', ['environment' => $tenant->name]) : __('You have been invited to TicketFox – :environment', ['environment' => $tenant->name]),
            ($reset
                ? '<p>'.__('Dear :name,', ['name' => $first]).'</p><p>'.__('Use the button below to choose a new password for the TicketFox environment of :environment.', ['environment' => "<strong>{$env}</strong>"]).'</p>'
                : '<h2>'.__('Welcome to TicketFox, :name!', ['name' => $first]).'</h2><p>'.__('An account is ready for you in the TicketFox environment of :environment. Use the button below to choose a password and sign in.', ['environment' => "<strong>{$env}</strong>"]).'</p>')
                .'<p>'.self::PLACEHOLDER.'</p>'
                .'<p>'.__('Your username is :username. The environment is at :url. The link is valid for 60 minutes.', ['username' => '<strong>'.e($user->email).'</strong>', 'url' => e($tenant->url())]).'</p>'
                .$this->signature($request),
            __('Set password'),
        ]);

        return $this->page($request, $reset ? __('Send reset link') : __('Send invitation'), $user->name,
            "/behandelaars/{$user->id}/uitnodiging".($reset ? '?reset=1' : ''), $user->email,
            $subject, $body, $button, __('60 minutes'));
    }

    public function sendOperator(Request $request, User $user, ActionService $svc): JsonResponse
    {
        $reset = $request->boolean('reset');
        $this->authorizeOperator($request, $user, $reset);
        $data = $this->validated($request);
        $url = tenant()->url('/reset-password/'.Password::broker()->createToken($user).'?email='.urlencode($user->email));
        $this->send($svc, $data, $url, 'Set password', Locales::forUser($user));

        return response()->json(['message' => $reset ? __('Reset link sent to :to.', ['to' => $data['to']]) : __('Invitation sent to :to.', ['to' => $data['to']])]);
    }

    public function person(Request $request, Person $person): Response|RedirectResponse
    {
        abort_unless($request->user()->permits('relations.persons', 'write'), 403);
        if (blank($person->email)) {
            return back()->with('notice', ['title' => __('No email address'), 'message' => __('This person has no email address. First enter an email address, save the card and try again.')]);
        }
        $org = e((string) tenant('name'));
        // De mail zelf in de taal van de ontvanger; het scherm in de taal van wie hem verstuurt
        [$subject, $body, $button] = App::withLocale(Locales::forPerson($person), fn () => [
            __('Sign in to the self-service portal of :organisation', ['organisation' => $org]),
            '<p>'.__('Dear :name,', ['name' => e($person->first_name ?: $person->display_name)]).'</p>'
                .'<p>'.__('Use the button below to sign in to the self-service portal of :organisation. The link works for 20 minutes and only once.', ['organisation' => $org]).'</p>'
                .'<p>'.self::PLACEHOLDER.'</p>'
                .$this->signature($request),
            __('Sign in'),
        ]);

        return $this->page($request, __('Send sign-in link'), $person->display_name, "/personen/{$person->id}/inloglink", $person->email,
            $subject, $body, $button, __('20 minutes, once'));
    }

    public function sendPerson(Request $request, Person $person, ActionService $svc): JsonResponse
    {
        abort_unless($request->user()->permits('relations.persons', 'write'), 403);
        $data = $this->validated($request);
        $this->send($svc, $data, PortalController::loginUrl($person, $request->ip()), 'Sign in', Locales::forPerson($person));

        return response()->json(['message' => __('Sign-in link sent to :to.', ['to' => $data['to']])]);
    }

    protected function signature(Request $request): string
    {
        return '<p>'.__('Kind regards,').'<br>'.e($request->user()->name).'</p>';
    }

    protected function page(Request $request, string $title, string $name, string $postUrl, ?string $to, string $subject, string $body, string $button, string $valid): Response
    {
        $settings = (array) Setting::get('mail.settings', []);

        return Inertia::render('mail/link-mail', [
            'title' => $title, 'name' => $name, 'postUrl' => $postUrl,
            'draft' => ['to' => (string) $to, 'subject' => $subject, 'body' => $body],
            'from' => ($settings['from_address'] ?? null) ?: config('mail.from.address'),
            'hint' => $button !== '' ? __(':placeholder becomes the button ":button" with a personal link when sent (valid for :valid).', ['placeholder' => self::PLACEHOLDER, 'button' => $button, 'valid' => $valid]) : '',
            // Huisstijl van de mail, net als bij Mail naar klant (wat je typt staat in het kader zoals het aankomt)
            'layout' => str_replace('[Omgeving]', e((string) tenant('name')), app(ActionService::class)->layout('<!--TF-CONTENT-->')),
        ]);
    }

    /** @return array{to: string, subject: string, body: string} */
    protected function validated(Request $request): array
    {
        return $request->validate([
            'to' => ['required', 'email', 'max:250'], 'subject' => ['required', 'string', 'max:250'],
            'body' => ['required', 'string', 'max:'.MailHtml::MAX],
        ], ['to.required' => __('Enter a recipient.'), 'body.required' => __('The message is empty.')]);
    }

    /**
     * @param  array{to: string, subject: string, body: string}  $data
     * @param  string  $label  Engelse brontekst van de knop; vertaald in de taal van de ontvanger ($locale)
     */
    protected function send(ActionService $svc, array $data, string $url, string $label, ?string $locale = null): void
    {
        App::withLocale($locale ?? App::getLocale(), fn () => $this->deliverWithButton($svc, $data, $url, __($label)));
    }

    /** @param  array{to: string, subject: string, body: string}  $data */
    private function deliverWithButton(ActionService $svc, array $data, string $url, string $label): void
    {
        $color = preg_match('/^#[0-9a-f]{3,8}$/i', (string) tenant('primary_color')) ? tenant('primary_color') : '#f26514';
        $button = '<a href="'.e($url).'" style="display:inline-block;background:'.$color.';color:#ffffff;text-decoration:none;font-weight:600;padding:10px 18px;border-radius:6px">'.e($label).'</a>';
        $body = MailHtml::clean($data['body']);
        $body = str_contains($body, self::PLACEHOLDER) ? str_replace(self::PLACEHOLDER, $button, $body) : $body.'<p>'.$button.'</p>';
        $html = ActionService::finalize(str_replace('[Omgeving]', e((string) tenant('name')), $svc->layout($body)));

        Mail::html($html, fn ($m) => $m->to($data['to'])->subject($data['subject']));
    }
}
