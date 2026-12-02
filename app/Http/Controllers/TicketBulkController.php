<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use App\Support\Html;
use App\Support\LoginBranding;
use App\Support\Modules;
use App\Support\Terminology;
use App\Support\TicketFields;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Bulkacties vanuit het meldingenoverzicht ("Meer"-menu) en de afdrukopmaak van meldingen.
 * Elke melding gaat afzonderlijk door TicketService::save, zodat rechten, verplichte velden,
 * historie, notificaties en actiebeheer gewoon gelden. Per melding komt terug of het gelukt is.
 */
class TicketBulkController extends Controller
{
    public const ACTIONS = ['gereed', 'afmelden', 'archiveren', 'mandje'];

    public function __construct(protected TicketService $tickets) {}

    protected static function linePermission(int $line): string
    {
        return $line === 2 ? 'tickets.second_line' : 'tickets.first_line';
    }

    public function bulk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(self::ACTIONS)],
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer'],
            'text' => ['nullable', 'string', 'max:50000'],
            'internal' => ['boolean'],
        ]);
        $user = $request->user();
        $tickets = Ticket::query()->whereKey($data['ids'])->get()->keyBy('id');

        $results = [];
        foreach (array_unique($data['ids']) as $id) {
            $ticket = $tickets->get($id);
            if (! $ticket || ! $user->permits(self::linePermission($ticket->line), 'read')) {
                $results[] = ['id' => $id, 'number' => null, 'ok' => false, 'reason' => __('Ticket not found or no read permission.')];

                continue;
            }
            try {
                $reason = DB::transaction(fn () => $this->apply($ticket, $data['action'], $data, $user));
            } catch (ValidationException $e) {
                $reason = collect($e->errors())->flatten()->first() ?? __('Saving failed.');
            }
            $results[] = ['id' => $ticket->id, 'number' => $ticket->number, 'ok' => $reason === null, 'reason' => $reason];
        }

        return response()->json([
            'done' => collect($results)->where('ok', true)->count(),
            'skipped' => collect($results)->where('ok', false)->count(),
            'results' => $results,
        ]);
    }

    /** Eén melding verwerken. Geeft null bij succes, anders de reden van overslaan. */
    protected function apply(Ticket $ticket, string $action, array $data, User $user): ?string
    {
        $permission = self::linePermission($ticket->line);

        if ($action === 'mandje') {
            if ($ticket->bookmarkedBy()->whereKey($user->id)->exists()) {
                return __('Already in your basket.');
            }
            $ticket->bookmarkedBy()->attach($user->id);

            return null;
        }

        if ($action === 'archiveren') {
            if (! $user->permits($permission, 'archive')) {
                return __('No permission to archive this ticket.');
            }
            if ($ticket->isArchived()) {
                return __('Already archived.');
            }
            $ticket->archive();
            $ticket->history()->create(['user_id' => $user->id, 'field' => 'archief', 'old' => null, 'new' => __('Archived')]);

            return null;
        }

        // Gereed melden / afmelden
        $closing = $action === 'afmelden';
        if (! $user->permits($permission, 'write')) {
            return __('No permission to change this ticket.');
        }
        if ($ticket->isArchived()) {
            return __('Archived ticket.');
        }
        if ($closing && ! $user->permits('tickets.close', 'write')) {
            return __('No permission to close tickets.');
        }
        if ($closing ? $ticket->closed_at : $ticket->completed_at) {
            return $closing ? __('Already closed.') : __('Already resolved.');
        }
        // Bulk afmelden mag met lege verplichte velden (opruimen, bv. spam of testmeldingen); gereedmelden niet
        if (! $closing && ($missing = $this->missingRequired($ticket, $closing, $data['text'] ?? null))) {
            return __('First fill in: :fields.', ['fields' => implode(', ', $missing)]);
        }

        $this->tickets->save($ticket, array_filter([
            $closing ? 'closed' : 'completed' => true,
            'action' => Html::isEmpty($data['text'] ?? null) ? null : $data['text'],
            'action_internal' => (bool) ($data['internal'] ?? false),
        ], fn ($v) => $v !== null), $user);

        return null;
    }

    /**
     * Verplichte velden bij gereed-/afmelden (Instellingen → Meldingenbeheer) die op deze melding leeg zijn.
     *
     * @return list<string>
     */
    protected function missingRequired(Ticket $ticket, bool $closing, ?string $text): array
    {
        $missing = [];
        foreach (TicketFields::catalog() as $field => $def) {
            if ($field === 'request' || ! TicketFields::isRequired($ticket->line, $field, true, $closing)) {
                continue;
            }
            $empty = match ($field) {
                'action' => Html::isEmpty($text) && ! $ticket->actions()->where('type', 'action')->exists(),
                'time_spent' => (bool) ($this->tickets->settings()['time_registration'] ?? false),
                'asset_id' => Modules::enabled('assets') && blank($ticket->asset_id) && blank($ticket->object_value_id),
                default => blank($ticket->getAttribute($field)),
            };
            if ($empty) {
                $missing[] = $def['label'];
            }
        }

        return $missing;
    }

    /** Printvriendelijke opmaak van één of meer meldingen (elk op een eigen pagina). */
    public function print(Request $request): View
    {
        $ids = collect(explode(',', (string) $request->query('ids')))->map(fn ($v) => (int) trim($v))->filter()->unique()->take(200);
        abort_if($ids->isEmpty(), 404);
        $user = $request->user();

        $tickets = Ticket::query()->whereKey($ids)
            ->with(['caller.organisation', 'caller.location', 'callerOrganisation', 'callerLocation', 'ticketType', 'entryType',
                'category', 'subcategory', 'asset', 'impact', 'urgency', 'priority', 'duration', 'status', 'closureCode',
                'operatorGroup', 'operator', 'majorTicket', 'actions.author', 'actions.authorPerson'])
            ->get()
            ->filter(fn (Ticket $t) => $user->permits(self::linePermission($t->line), 'read'))
            ->sortBy(fn (Ticket $t) => $ids->search($t->id))
            ->values();
        abort_if($tickets->isEmpty(), 403, __('You do not have permission for these tickets.'));

        return view('print.tickets', [
            'tickets' => $tickets,
            'tenantName' => tenant('name') ?? config('app.name'),
            'logo' => LoginBranding::url('logo'),
            'primary' => tenant('primary_color') ?: '#1f6feb',
            'personNumberLabel' => Terminology::personNumber(),
            'printedBy' => $user->name,
            'useClosureCode' => (bool) ($this->tickets->settings()['use_closure_code'] ?? true),
            'externalNumber' => (bool) ($this->tickets->settings()['show_external_number'] ?? true),
            'autoPrint' => ! $request->boolean('geen_print'),
        ]);
    }
}
