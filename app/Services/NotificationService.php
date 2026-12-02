<?php

namespace App\Services;

use App\Jobs\SendPushNotification;
use App\Models\OperatorGroup;
use App\Models\OperatorNotification;
use App\Models\PushSubscription;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Locales;
use App\Support\SettingsSchema;
use Closure;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;

/**
 * Notificaties voor behandelaars (belletje rechtsboven): "takennotificaties".
 *
 * Titel en tekst mogen een closure zijn: die wordt per ontvanger in diens taal uitgevoerd (Locales::forUser). De
 * notificatie wordt zo vertaald opgeslagen; een latere taalwissel verandert bestaande notificaties niet.
 */
class NotificationService
{
    public static function preferencesFor(User $user): array
    {
        // Standaard volgens Instellingen → Takennotificaties; behandelaar kan zelf afwijken
        $cfg = SettingsSchema::values('takennotificaties');
        $defaults = array_replace(OperatorNotification::DEFAULT_PREFERENCES, [
            'assigned' => (bool) $cfg['default_assigned'], 'updated' => (bool) $cfg['default_updated'],
            'group' => (bool) $cfg['default_group'], 'mention' => (bool) $cfg['default_mention'],
        ]);

        $prefs = array_merge($defaults, $user->preference('notifications', []) ?? []);
        // Instellingen → Takennotificaties: browsernotificaties niet toegestaan → uit en niet aan te zetten
        $prefs['browser_allowed'] = (bool) ($cfg['browser'] ?? true);
        if (! $prefs['browser_allowed']) {
            $prefs['browser'] = false;
        }

        return $prefs;
    }

    /**
     * Na opslaan van een melding: bepaal wie een notificatie krijgt.
     *
     * @param  array<string, mixed>  $before  attributen vóór opslaan (leeg bij nieuw)
     * @param  list<string>  $changes  leesbare beschrijving van wijzigingen
     * @param  string|Closure|null  $actionText  closure = per ontvanger in diens taal
     */
    public function ticketSaved(Ticket $ticket, array $before, ?User $actor, array $changes, string|Closure|null $actionText, bool $isNew): void
    {
        $sent = [];
        $label = $ticket->number.' '.$ticket->subject;
        $url = '/meldingen/'.$ticket->id;

        // 1. Toegewezen aan een (andere) behandelaar
        $newOperator = $ticket->operator_id;
        if ($newOperator && $newOperator !== $actor?->id && (int) ($before['operator_id'] ?? 0) !== (int) $newOperator) {
            $this->send($newOperator, 'assigned', $actor, $ticket, fn () => __(':name assigned a ticket to you', ['name' => $this->actorName($actor)]), $label, $url);
            $sent[] = $newOperator;
        }

        // 1b. Melding van je naam gehaald door iemand anders
        $oldOperator = (int) ($before['operator_id'] ?? 0);
        if (! $isNew && $oldOperator && $oldOperator !== (int) $newOperator && $oldOperator !== $actor?->id) {
            $toName = $newOperator ? User::find($newOperator)?->name : $ticket->operatorGroup?->name;
            $to = fn () => match (true) {
                $toName !== null => __('Transferred to :name', ['name' => $toName]),
                (bool) $newOperator => __('Transferred to another operator'),
                default => __('Transferred to no operator'),
            };
            $this->send($oldOperator, 'unassigned', $actor, $ticket, fn () => __(':name removed a ticket from your name', ['name' => $this->actorName($actor)]), fn () => $label."\n".$to(), $url);
            $sent[] = $oldOperator;
        }

        // 2. Melding in jouw bak (zonder specifieke behandelaar)
        $newGroup = $ticket->operator_group_id;
        if ($newGroup && ! $newOperator && (int) ($before['operator_group_id'] ?? 0) !== (int) $newGroup) {
            $group = OperatorGroup::find($newGroup);
            foreach ($group?->operators()->pluck('users.id') ?? [] as $memberId) {
                if ($memberId !== $actor?->id && ! in_array($memberId, $sent, true)) {
                    $this->send($memberId, 'group', $actor, $ticket, fn () => __('New ticket in :group', ['group' => $group->name]), $label, $url);
                    $sent[] = $memberId;
                }
            }
        }

        // 3. Jouw melding is door iemand anders bijgewerkt
        if (! $isNew && $newOperator && $newOperator !== $actor?->id && ! in_array($newOperator, $sent, true) && ($changes || $actionText)) {
            $what = $this->what($actionText, $changes);
            $this->send($newOperator, $actionText ? 'action' : 'updated', $actor, $ticket, fn () => __(':name updated your ticket', ['name' => $this->actorName($actor)]), fn () => $label."\n".$what(), $url);
            $sent[] = $newOperator;
        }

        // 4. Melding met jouw bladwijzer (ster) door iemand anders bijgewerkt
        if (! $isNew && ($changes || $actionText)) {
            $what = $this->what($actionText, $changes);
            $this->bookmarkUpdated($ticket->bookmarkedBy()->pluck('users.id')->all(), $actor, 'melding', $label, $url, $what, $sent, $ticket);
        }
    }

    /**
     * Wat er veranderd is, voor in de notificatie (per ontvanger vertaald). De wijzigingen zelf zijn al tekst in de
     * taal van wie opsloeg.
     *
     * @param  list<string>  $changes
     */
    protected function what(string|Closure|null $actionText, array $changes): Closure
    {
        return function () use ($actionText, $changes) {
            $text = $actionText instanceof Closure ? $actionText() : $actionText;

            return $text ? __('New action: :text', ['text' => Str::limit($text, 140)]) : implode(', ', array_slice($changes, 0, 4));
        };
    }

    /**
     * Kaart met een bladwijzer (ster) is door iemand anders bijgewerkt: notificatie aan wie hem volgt (niet aan de
     * actor zelf en niet dubbel als iemand al een notificatie kreeg).
     *
     * $kind is 'melding', 'wijziging' of 'probleem' (vaste waarden, geen tekst).
     *
     * @param  list<int>  $userIds
     * @param  list<int>  $skip
     */
    public function bookmarkUpdated(array $userIds, ?User $actor, string $kind, string $label, string $url, string|Closure $what, array $skip = [], ?Ticket $ticket = null): void
    {
        $title = fn () => match ($kind) {
            'melding' => __(':name updated a ticket you bookmarked', ['name' => $this->actorName($actor)]),
            'wijziging' => __(':name updated a change you bookmarked', ['name' => $this->actorName($actor)]),
            'probleem' => __(':name updated a problem you bookmarked', ['name' => $this->actorName($actor)]),
            default => __(':name updated a card you bookmarked', ['name' => $this->actorName($actor)]),
        };
        $body = function () use ($label, $what) {
            $text = $what instanceof Closure ? $what() : $what;

            return $label.($text !== '' ? "\n".$text : '');
        };
        foreach (array_unique($userIds) as $id) {
            if ($id !== $actor?->id && ! in_array($id, $skip, true)) {
                $this->send($id, 'bookmark', $actor, $ticket, $title, $body, $url);
            }
        }
    }

    /**
     * Behandelaars die in een verzoek/actie getagd zijn (@naam) krijgen een notificatie.
     *
     * @param  list<int>  $userIds
     */
    public function mentioned(Ticket $ticket, ?User $actor, array $userIds, string $html): void
    {
        $excerpt = Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html)))), 160);
        foreach (array_unique($userIds) as $id) {
            if ($id !== $actor?->id) {
                $this->send($id, 'mention', $actor, $ticket, fn () => __(':name tagged you in ticket :number', ['name' => $this->actorName($actor), 'number' => $ticket->number]), $ticket->subject."\n".$excerpt, '/meldingen/'.$ticket->id);
            }
        }
    }

    /**
     * Notificatie zonder melding (bv. wijzigingsactiviteit): naar een behandelaar of alle leden van een groep.
     *
     * @param  list<int>  $skip  al genotificeerd of de actor zelf
     * @param  string|Closure  $title  closure = per ontvanger in diens taal
     */
    public function notify(?int $userId, ?int $groupId, string $type, ?User $actor, string|Closure $title, string|Closure $body, string $url, array $skip = []): array
    {
        $ids = $userId ? [$userId] : (OperatorGroup::find($groupId)?->operators()->pluck('users.id')->all() ?? []);
        $sent = [];
        foreach ($ids as $id) {
            if ($id !== $actor?->id && ! in_array($id, $skip, true)) {
                $this->send($id, $type, $actor, null, $title, $body, $url);
                $sent[] = $id;
            }
        }

        return $sent;
    }

    protected function send(int $userId, string $type, ?User $actor, ?Ticket $ticket, string|Closure $title, string|Closure $body, string $url): void
    {
        $user = User::find($userId);
        if (! $user || $user->isArchived() || ! SettingsSchema::values('takennotificaties')['enabled']) {
            return;
        }
        $prefs = self::preferencesFor($user);
        $prefKey = match ($type) {
            'assigned', 'unassigned' => 'assigned',
            'group' => 'group',
            'mention' => 'mention',
            'bookmark' => 'bookmark',
            default => 'updated',
        };
        if (! ($prefs[$prefKey] ?? false)) {
            return;
        }

        // Tekst in de taal van de ontvanger; zo opgeslagen
        [$title, $body] = App::withLocale(Locales::forUser($user), fn () => [
            $title instanceof Closure ? $title() : $title,
            $body instanceof Closure ? $body() : $body,
        ]);
        $n = OperatorNotification::create([
            'user_id' => $userId, 'actor_id' => $actor?->id, 'ticket_id' => $ticket?->id,
            'type' => $type, 'title' => $title, 'body' => $body, 'url' => $url,
        ]);
        // Ook als pushmelding op de telefoon (alleen als er een abonnement is; dienst wordt in de taak bekeken)
        if (PushSubscription::query()->where('user_id', $userId)->exists()) {
            SendPushNotification::dispatch($n->id)->afterCommit();
        }
    }

    /** Naam voor in de notificatie (geen behandelaar = automatisch, bv. via e-mail). */
    protected function actorName(?User $actor): string
    {
        return $actor?->name ?? __('Email');
    }
}
