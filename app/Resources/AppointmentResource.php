<?php

namespace App\Resources;

use App\Models\Appointment;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Modules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Afspraak op het planbord (AP 00001). */
class AppointmentResource extends Resource
{
    public static function slug(): string
    {
        return 'afspraken';
    }

    public static function model(): string
    {
        return Appointment::class;
    }

    public static function permission(): string
    {
        return 'planning.appointments';
    }

    public static function singular(): string
    {
        return __('Appointment');
    }

    public static function plural(): string
    {
        return __('Appointments');
    }

    public static function icon(): string
    {
        return 'planning';
    }

    public function query(): Builder
    {
        return Appointment::query()->with(['user:id,name', 'ticket:id,number']);
    }

    public function search(Builder $query, string $term): void
    {
        $normalized = preg_replace('/\s+/', '', $term);
        $query->where(fn ($q) => $q->where('title', 'ilike', "%{$term}%")->orWhereRaw("replace(number, ' ', '') ilike ?", ["%{$normalized}%"]));
    }

    public function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('starts_at');
    }

    public function columns(): array
    {
        return [
            ['key' => 'number', 'label' => __('Appointment number')],
            ['key' => 'title', 'label' => __('Subject')],
            ['key' => 'user', 'label' => __('Operator')],
            ['key' => 'starts_at', 'label' => __('Starts at')],
            ['key' => 'ends_at', 'label' => __('End')],
            ['key' => 'ticket', 'label' => __('Ticket')],
        ];
    }

    public function sorts(): array
    {
        return [
            'number' => 'number', 'title' => 'title', 'starts_at' => 'starts_at', 'ends_at' => 'ends_at',
            'user' => self::sortByRelated('users', 'user_id'),
        ];
    }

    public function row(Model $m): array
    {
        return [
            'number' => $m->number,
            'title' => $m->title,
            'user' => $m->user?->name,
            'starts_at' => $m->starts_at?->format('d-m-Y H:i'),
            'ends_at' => $m->ends_at?->format('d-m-Y H:i'),
            'ticket' => $m->ticket?->number,
        ];
    }

    public function preview(Model $m): array
    {
        return [[__('Description'), $m->description]];
    }

    public function sections(): array
    {
        // Afspraakkaart: Aanmelder, Korte omschrijving, Planning, Afhandeling; rechts de omschrijving
        return [
            ['title' => __('Requester'), 'fields' => [
                self::relation('person_id', __('Contact person'), 'personen'),
                self::relation('location_id', __('Site'), 'vestigingen'),
                self::relation('room_id', __('Location'), 'locaties', ['dependsOn' => 'location_id']),
            ]],
            ['title' => __('Brief description'), 'fields' => [
                self::text('title', __('Brief description'), ['required' => true, 'autofocus' => true]),
            ]],
            ['title' => __('Planning'), 'fields' => [
                self::text('starts_at', __('Starts at'), ['required' => true, 'inputType' => 'datetime-local']),
                self::text('ends_at', __('End'), ['required' => true, 'inputType' => 'datetime-local']),
            ]],
            ['title' => __('Handling'), 'fields' => [
                self::relation('user_id', __('Operator'), 'behandelaars', ['required' => true]),
                ['name' => '_shift', 'label' => __('Shift'), 'type' => 'shift', 'readonly' => true, 'userField' => 'user_id', 'startField' => 'starts_at', 'endField' => 'ends_at'],
                self::relation('ticket_id', __('Ticket'), 'meldingen'),
            ]],
            ['title' => __('Description'), 'side' => 'right', 'fields' => [
                ['name' => 'description', 'label' => __('Description'), 'type' => 'textarea', 'rows' => 14, 'hideLabel' => true],
            ]],
        ];
    }

    public function virtualFields(): array
    {
        return ['_shift'];
    }

    public function values(Model $m): array
    {
        return array_replace(parent::values($m), [
            'starts_at' => $m->starts_at?->format('Y-m-d\TH:i'),
            'ends_at' => $m->ends_at?->format('Y-m-d\TH:i'),
        ]);
    }

    public function rules(?Model $model): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'ticket_id' => ['nullable', 'integer', Rule::exists('tickets', 'id')],
            'person_id' => ['nullable', 'integer', Rule::exists('persons', 'id')],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')],
            'room_id' => ['nullable', 'integer', Rule::exists('rooms', 'id')],
            'description' => ['nullable', 'string', 'max:20000'],
        ];
    }

    public function fill(Model $model, array $data): void
    {
        $isNew = ! $model->exists;
        $oldTicket = $model->ticket_id;
        if ($isNew) {
            $model->created_by = request()->user()?->id;
        }
        parent::fill($model, $data);

        // In de melding laten zien dat er een afspraak is ingepland (subtiele regel in de tijdlijn)
        if ($model->ticket_id && ($isNew || (int) $oldTicket !== (int) $model->ticket_id) && ($t = Ticket::find($model->ticket_id))) {
            $t->actions()->create([
                'type' => 'system', 'visible_to_caller' => false, 'author_id' => request()->user()?->id,
                'body' => __('Appointment :number scheduled: :title on :date (:operator)', ['number' => $model->number, 'title' => $model->title, 'date' => $model->starts_at->format('d-m-Y H:i'), 'operator' => $model->user?->name ?? '']),
            ]);
        }
    }

    /** Lezen mag ook wie het planbord mag bekijken; wijzigen alleen met het recht Afspraken. */
    public static function allows(User $user, string $action): bool
    {
        return parent::allows($user, $action) || ($action === 'read' && $user->permits('planning.board', 'read'));
    }

    public function title(Model $m): string
    {
        return trim($m->number.' '.$m->title);
    }

    public function subtitle(Model $m): ?string
    {
        return trim(($m->user?->name ?? '').' · '.$m->starts_at?->format('d-m-Y H:i').' – '.$m->ends_at?->format('H:i'), ' ·');
    }

    public function defaults(): array
    {
        $start = Carbon::now()->addHour()->startOfHour();

        $defaults = ['user_id' => request()->user()?->id, 'starts_at' => $start->format('Y-m-d\TH:i'), 'ends_at' => $start->addHour()->format('Y-m-d\TH:i')];
        // Afspraak inplannen vanuit een melding: onderwerp, aanmelder en diens vestiging alvast invullen
        if ($t = Ticket::find(request()->integer('ticket_id'))) {
            $defaults += ['title' => $t->subject, 'person_id' => $t->caller_id, 'location_id' => $t->caller_location_id ?? $t->caller?->location_id];
        }

        return $defaults;
    }

    /** Tabblad Koppelingen: meldingen, problemen, wijzigingen, activiteiten, kennisitems, personen en objecten (koppelen en ontkoppelen). */
    public function tabs(Model $m): array
    {
        $user = request()->user();
        $tabs = [];
        $add = function (string $key, string $label, string $relation, string $resource, bool $allowed) use (&$tabs, $m) {
            if ($allowed) {
                $tabs[] = RelatedList::make($key, $label, $m->{$relation}()->get(), $resource, pivot: $relation, group: __('Links'));
            }
        };
        $tickets = $user?->permits('tickets.first_line', 'read') || $user?->permits('tickets.second_line', 'read');
        $add('meldingen', __('Tickets'), 'linkedTickets', TicketResource::class, (bool) $tickets);
        $add('problemen', __('Problems'), 'linkedProblems', ProblemResource::class, Modules::enabled('problems') && (bool) $user?->permits('problems.problems', 'read'));
        $add('wijzigingen', __('Changes'), 'linkedChanges', ChangeResource::class, Modules::enabled('changes') && (bool) $user?->permits('changes.changes', 'read'));
        $add('activiteiten', __('Activities'), 'linkedActivities', ChangeActivityResource::class, Modules::enabled('changes') && (bool) $user?->permits('changes.activities', 'read'));
        $add('personen', __('Persons'), 'linkedPersons', PersonResource::class, (bool) $user?->permits('relations.persons', 'read'));

        return $tabs;
    }
}
