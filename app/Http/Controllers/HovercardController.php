<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\KnowledgeItem;
use App\Models\Person;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AssetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Basisinfo voor de tooltip bij @vermeldingen en automatische koppelingen in meldingtekst
 * (persoon, behandelaar, middel, melding). Alleen wat de behandelaar mag lezen.
 */
class HovercardController extends Controller
{
    public function __invoke(Request $request, AssetService $assets): JsonResponse
    {
        $user = $request->user();
        abort_unless(preg_match('#^/(personen|behandelaars|assets|meldingen|kennis)/(\d+)$#', (string) $request->query('url'), $m), 404);
        [, $kind, $id] = $m;

        $card = match ($kind) {
            'personen' => $user->permits('relations.persons', 'read') ? $this->person(Person::with(['organisation', 'location'])->findOrFail($id)) : null,
            'behandelaars' => $this->operator(User::with(['operatorGroups', 'person'])->findOrFail($id)),
            'assets' => ($a = Asset::with(['type', 'assignments'])->findOrFail($id)) && $user->permitsAssetType($a->asset_type_id, 'read') ? $this->asset($a, $assets) : null,
            'kennis' => $user->permits('knowledge.items', 'read') ? $this->knowledge(KnowledgeItem::with('folder')->findOrFail($id)) : null,
            'meldingen' => $this->ticket(Ticket::with(['status', 'operatorGroup', 'operator', 'caller'])->findOrFail($id), $user),
        };
        abort_if($card === null, 403);

        return response()->json($card);
    }

    private function person(Person $p): array
    {
        return [
            'icon' => 'person', 'title' => $p->display_name, 'subtitle' => $p->number,
            'lines' => array_values(array_filter([
                [__('Organisation'), $p->organisation?->name],
                [__('Site'), $p->location?->name],
                [__('Department'), $p->department],
                [__('Job title'), $p->job_title],
                [__('Phone'), $p->phone ?: $p->mobile],
                [__('Email'), $p->email],
            ], fn ($l) => filled($l[1]))),
        ];
    }

    private function operator(User $u): array
    {
        return [
            'icon' => 'operator', 'title' => $u->name, 'subtitle' => __('Operator'),
            'lines' => array_values(array_filter([
                [__('Groups'), $u->operatorGroups->pluck('name')->join(', ')],
                [__('Phone'), $u->person?->phone ?: $u->person?->mobile],
                [__('Email'), $u->email],
            ], fn ($l) => filled($l[1]))),
        ];
    }

    private function asset(Asset $a, AssetService $assets): array
    {
        return [
            'icon' => 'asset', 'title' => $a->number, 'subtitle' => $a->type?->name,
            'lines' => array_values(array_filter([
                [__('Description'), $a->summary],
                [__('Assigned to'), $a->assignments->map(fn ($x) => $assets->assignmentLabel($x))->join(', ')],
                [__('Status'), $a->operational ? __('Operational') : __('Not operational')],
                [__('Archived'), $a->archived_at ? __('Yes') : null],
            ], fn ($l) => filled($l[1]))),
        ];
    }

    private function knowledge(KnowledgeItem $k): array
    {
        return [
            'icon' => 'knowledge', 'title' => $k->number, 'subtitle' => $k->title,
            'lines' => array_values(array_filter([
                [__('Folder'), $k->folder?->path()],
                [__('Description'), Str::limit(trim(html_entity_decode(strip_tags((string) $k->description))), 120)],
                [__('Status'), isset(KnowledgeItem::STATUSES[$k->status]) ? __(KnowledgeItem::STATUSES[$k->status]) : null],
            ], fn ($l) => filled($l[1]))),
        ];
    }

    private function ticket(Ticket $t, User $user): ?array
    {
        if (! $user->permits($t->line === 2 ? 'tickets.second_line' : 'tickets.first_line', 'read')) {
            return null;
        }

        return [
            'icon' => 'ticket', 'title' => $t->number, 'subtitle' => $t->subject,
            'lines' => array_values(array_filter([
                [__('Requester'), $t->callerDisplayName()],
                [__('Status'), $t->status?->name],
                [__('Operator group'), $t->operatorGroup?->name],
                [__('Operator'), $t->operator?->name],
            ], fn ($l) => filled($l[1]))),
        ];
    }
}
