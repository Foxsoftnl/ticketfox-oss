<?php

namespace App\Http\Controllers;

use App\Models\ActionEvent;
use App\Models\LookupValue;
use App\Models\MailAction;
use App\Models\Setting;
use App\Models\Ticket;
use App\Services\ActionService;
use App\Services\AssetActionService;
use App\Support\Audit;
use App\Support\Html;
use App\Support\MailHtml;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Actiebeheer: actieverkenner (e-mailacties) en gebeurtenisverkenner. */
class ActionManagementController extends Controller
{
    protected function can(Request $request, string $action = 'read'): void
    {
        abort_unless($request->user()->permits('admin.actions', $action), 403);
    }

    public function index(Request $request): Response
    {
        $this->can($request);
        $archived = $request->boolean('gearchiveerd');
        $scope = fn ($q) => $archived ? $q->whereNotNull('archived_at') : $q->whereNull('archived_at');

        $statusNames = LookupValue::query()->list('statuses')->pluck('name', 'id');

        return Inertia::render('actiebeheer/index', [
            'archived' => $archived,
            'archivedCount' => MailAction::query()->whereNotNull('archived_at')->count() + ActionEvent::query()->whereNotNull('archived_at')->count(),
            'actions' => MailAction::query()->tap($scope)->with('events')->withCount('events')->orderBy('name')->get()
                ->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'active' => $a->active, 'manual' => $a->manual, 'lines' => $a->lines, 'events' => $a->events_count,
                    'groups' => $this->groups($a, $statusNames)]),
            'events' => ActionEvent::query()->tap($scope)->with('actions:id,name')->orderBy('name')->get()
                ->map(fn ($e) => ['id' => $e->id, 'name' => $e->name, 'active' => $e->active, 'lines' => $e->lines, 'trigger' => isset(ActionEvent::TRIGGERS[$e->trigger]) ? __(ActionEvent::TRIGGERS[$e->trigger]) : $e->trigger, 'actions' => $e->actions->pluck('name')]),
            'tab' => $request->query('tab', 'acties'),
            'layout' => (string) Setting::get(ActionService::LAYOUT_SETTING, ''),
            'defaultLayout' => ActionService::defaultLayout(),
            'canWrite' => $request->user()->permits('admin.actions', 'write'),
        ]);
    }

    /**
     * Snellijst in de actieverkenner: bij welke status, ontvanger en gebeurtenis een mailactie hoort, of handmatig/los.
     *
     * @return list<array{group: string, label: string}>
     */
    protected function groups(MailAction $a, $statusNames): array
    {
        $out = [];
        $conds = fn ($c) => is_string($c) ? (json_decode($c, true) ?: []) : ($c ?? []);
        foreach ($a->events as $e) {
            $out[] = ['group' => __('Trigger'), 'label' => isset(ActionEvent::TRIGGERS[$e->trigger]) ? __(ActionEvent::TRIGGERS[$e->trigger]) : $e->trigger];
            // Status uit de voorwaarden van de gebeurtenis én van deze koppeling (ALS-voorwaarde)
            foreach ([...$conds($e->conditions), ...$conds($e->pivot?->conditions)] as $c) {
                if (($c['field'] ?? null) === 'status' && in_array($c['op'] ?? '', ['is', 'changed_to'], true) && isset($statusNames[$c['value'] ?? ''])) {
                    $out[] = ['group' => __('Status'), 'label' => $statusNames[$c['value']]];
                }
            }
            if (in_array($e->trigger, ['completed', 'closed', 'reopened'], true)) {
                $out[] = ['group' => __('Status'), 'label' => ['completed' => __('Resolved'), 'closed' => __('Closed'), 'reopened' => __('Reopened')][$e->trigger]];
            }
        }
        $to = (string) $a->to.' '.(string) $a->cc;
        foreach (['E-mail_aanmelder' => __('Requester'), 'E-mail_behandelaar' => __('Operator'), 'E-mail_persoon' => __('Person (asset)')] as $ph => $label) {
            if (str_contains($to, "[{$ph}]")) {
                $out[] = ['group' => __('Recipient'), 'label' => $label];
            }
        }
        if (preg_match('/[^\s,;\[]+@[^\s,;\]]+/', $to)) {
            $out[] = ['group' => __('Recipient'), 'label' => __('Fixed address')];
        }
        if ($a->manual) {
            $out[] = ['group' => __('Other'), 'label' => __('Manual (Mail to)')];
        }
        if ($a->events->isEmpty()) {
            $out[] = ['group' => __('Other'), 'label' => __('Not linked')];
        }

        return collect($out)->unique(fn ($g) => $g['group'].'|'.$g['label'])->values()->all();
    }

    /* ------------------------------------------------------------------ E-mailacties */

    public function createAction(Request $request): Response
    {
        $this->can($request, 'create');

        return $this->actionCard($request, null, ['name' => '', 'lines' => [1, 2], 'active' => true, 'manual' => false, 'from_address' => '', 'to' => '[E-mail_aanmelder]', 'cc' => '', 'subject' => '', 'format' => 'editor', 'body' => '', 'description' => '']);
    }

    public function showAction(Request $request, MailAction $action): Response
    {
        $this->can($request);

        return $this->actionCard($request, $action, $action->only(['name', 'lines', 'active', 'manual', 'from_address', 'to', 'cc', 'subject', 'format', 'body', 'description']));
    }

    public function storeAction(Request $request): RedirectResponse
    {
        $this->can($request, 'create');
        $action = MailAction::create($this->actionData($request));

        return redirect("/actiebeheer/acties/{$action->id}")->with('replaced_tab', '/actiebeheer/acties/nieuw');
    }

    public function updateAction(Request $request, MailAction $action): RedirectResponse
    {
        $this->can($request, 'write');
        $action->update($this->actionData($request));

        return back();
    }

    public function archiveAction(Request $request, MailAction $action): RedirectResponse
    {
        $this->can($request, 'archive');
        $action->archive(MailAction::archiveReasonFrom($request));

        return redirect('/actiebeheer');
    }

    public function restoreAction(Request $request, MailAction $action): RedirectResponse
    {
        $this->can($request, 'archive');
        $action->restore();

        return back();
    }

    /** Voorbeeld van het sjabloon, ingevuld met een melding naar keuze (of de nieuwste). */
    public function preview(Request $request, ActionService $svc): JsonResponse
    {
        $this->can($request);
        $data = $request->validate(['subject' => ['nullable', 'string', 'max:500'], 'body' => ['nullable', 'string', 'max:'.MailHtml::MAX], 'to' => ['nullable', 'string', 'max:500'],
            'ticket' => ['nullable', 'string', 'max:30'], 'format' => ['nullable', Rule::in(['editor', 'html'])]]);
        $t = ! empty($data['ticket']) ? Ticket::query()->whereRaw("replace(number, ' ', '') = ?", [preg_replace('/\s+/', '', $data['ticket'])])->first() : null;
        $t ??= Ticket::query()->latest('id')->first();
        if (! $t) {
            return response()->json(['ticket' => null]);
        }

        return response()->json([
            'ticket' => $t->number,
            'to' => $svc->render((string) ($data['to'] ?? ''), $t, false),
            'subject' => $svc->render((string) ($data['subject'] ?? ''), $t, false),
            'body' => Html::clean($svc->render((string) ($data['body'] ?? ''), $t, true)),
            'document' => $svc->document($data['format'] ?? 'editor', (string) ($data['body'] ?? ''), $t),
        ]);
    }

    /** Huisstijl voor alle mails in de editor-opmaak: eigen HTML met [Inhoud] (leeg = standaardopmaak TicketFox). */
    public function saveLayout(Request $request): RedirectResponse
    {
        $this->can($request, 'write');
        $data = $request->validate(['layout' => ['nullable', 'string', 'max:'.MailHtml::MAX]]);
        $layout = trim((string) ($data['layout'] ?? ''));
        if ($layout !== '' && ! str_contains($layout, '[Inhoud]')) {
            return back()->withErrors(['layout' => __('Put :placeholder in the layout where the message should go.', ['placeholder' => '[Inhoud]'])]);
        }
        Setting::put(ActionService::LAYOUT_SETTING, $layout === '' ? null : MailHtml::clean($layout));

        return back();
    }

    protected function actionCard(Request $request, ?MailAction $action, array $values): Response
    {
        return Inertia::render('actiebeheer/action', [
            'canRestore' => (bool) $action?->archived_at && $request->user()->permits('admin.actions', 'archive'),
            'action' => $action ? ['id' => $action->id, 'archived_at' => $action->archived_at?->format('d-m-Y'), 'archive_reason' => $action->archiveReasonName(),
                'events' => $action->events()->orderBy('name')->get()->map(fn ($e) => $this->linkRow($e, $e->pivot, 'event'))] : null,
            'linkEditor' => $this->linkEditor(),
            'values' => $values,
            'template' => ActionService::template(),
            'placeholders' => collect(ActionService::placeholders() + AssetActionService::placeholders())->map(fn ($l, $k) => ['key' => $k, 'label' => $l])->values(),
            'canWrite' => $request->user()->permits('admin.actions', $action ? 'write' : 'create'),
        ]);
    }

    protected function actionData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'lines' => ['required', 'array', 'min:1'], 'lines.*' => [Rule::in([1, 2])],
            'active' => ['boolean'], 'manual' => ['boolean'],
            'from_address' => ['nullable', 'email', 'max:190'],
            'to' => ['required', 'string', 'max:500'],
            'cc' => ['nullable', 'string', 'max:500'],
            'subject' => ['required', 'string', 'max:300'],
            'format' => ['nullable', Rule::in(['editor', 'html'])],
            'body' => ['required', 'string', 'max:'.MailHtml::MAX],
            'description' => ['nullable', 'string', 'max:2000'],
        ], ['body.required' => __('The message cannot be empty.')]);
        $data['format'] ??= 'editor';
        $data['body'] = $data['format'] === 'html' ? MailHtml::clean($data['body']) : Html::clean($data['body']);
        $data['lines'] = array_values(array_unique(array_map('intval', $data['lines'])));

        return $data;
    }

    /* ------------------------------------------------------------------ Gebeurtenissen */

    public function createEvent(Request $request): Response
    {
        $this->can($request, 'create');

        return $this->eventCard($request, null, ['name' => '', 'lines' => [1, 2], 'active' => true, 'review' => false, 'trigger' => 'created', 'match' => 'all', 'conditions' => [], 'date_field' => 'completed_at', 'date_offset' => 7, 'description' => '', 'subject' => 'ticket']);
    }

    public function showEvent(Request $request, ActionEvent $event): Response
    {
        $this->can($request);

        return $this->eventCard($request, $event, $event->only(['name', 'lines', 'active', 'review', 'trigger', 'match', 'conditions', 'date_field', 'date_offset', 'description', 'subject']));
    }

    public function storeEvent(Request $request): RedirectResponse
    {
        $this->can($request, 'create');
        $data = $this->eventData($request);
        $event = ActionEvent::create($data);

        return redirect("/actiebeheer/gebeurtenissen/{$event->id}")->with('replaced_tab', '/actiebeheer/gebeurtenissen/nieuw');
    }

    public function updateEvent(Request $request, ActionEvent $event): RedirectResponse
    {
        $this->can($request, 'write');
        $event->update($this->eventData($request));

        return back();
    }

    public function archiveEvent(Request $request, ActionEvent $event): RedirectResponse
    {
        $this->can($request, 'archive');
        $event->archive(ActionEvent::archiveReasonFrom($request));

        return redirect('/actiebeheer?tab=gebeurtenissen');
    }

    public function restoreEvent(Request $request, ActionEvent $event): RedirectResponse
    {
        $this->can($request, 'archive');
        $event->restore();

        return back();
    }

    protected function eventCard(Request $request, ?ActionEvent $event, array $values): Response
    {
        return Inertia::render('actiebeheer/event', [
            'event' => $event ? ['id' => $event->id, 'archived_at' => $event->archived_at?->format('d-m-Y'), 'archive_reason' => $event->archiveReasonName()] : null,
            'canRestore' => (bool) $event?->archived_at && $request->user()->permits('admin.actions', 'archive'),
            'values' => $values,
            'triggers' => collect(ActionEvent::TRIGGERS)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l), 'subject' => isset(ActionEvent::TRIGGERS_BY_SUBJECT['asset'][$v]) ? 'asset' : 'ticket'])->values(),
            'subjects' => collect(ActionEvent::SUBJECTS)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values(),
            // Voorwaarden-editor per onderwerp (melding of asset)
            'editors' => self::editors(),
            'dateFields' => collect(ActionEvent::DATE_FIELDS)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values(),
            'links' => $event ? $event->actions()->get()->map(fn ($a) => $this->linkRow($a, $a->pivot, 'action')) : [],
            'linkEditor' => $this->linkEditor(),
            'canWrite' => $request->user()->permits('admin.actions', $event ? 'write' : 'create'),
        ]);
    }

    /** @return array{0: array<string, mixed>, 1: list<int>} */
    protected function eventData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'lines' => ['required', 'array', 'min:1'], 'lines.*' => [Rule::in([1, 2])],
            'active' => ['boolean'],
            'review' => ['boolean'],
            'subject' => ['nullable', Rule::in(array_keys(ActionEvent::SUBJECTS))],
            'trigger' => ['required', Rule::in(array_keys(ActionEvent::TRIGGERS_BY_SUBJECT[$request->input('subject', 'ticket')] ?? ActionEvent::TRIGGERS))],
            'match' => ['required', Rule::in(['all', 'any'])],
            'conditions' => ['array', 'max:30'],
            'conditions.*.field' => ['required', Rule::in(self::conditionKeys())],
            'conditions.*.op' => ['required', Rule::in(array_keys(ActionService::OPERATORS))],
            'conditions.*.value' => ['nullable', 'string', 'max:50'],
            'date_field' => ['nullable', 'required_if:trigger,date', Rule::in(array_keys(ActionEvent::DATE_FIELDS))],
            'date_offset' => ['nullable', 'integer', 'min:-365', 'max:365'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['lines'] = array_values(array_unique(array_map('intval', $data['lines'])));
        $data['conditions'] = array_values($data['conditions'] ?? []);
        $data['date_offset'] = (int) ($data['date_offset'] ?? 0);
        $data['subject'] = $data['subject'] ?? 'ticket';

        return $data;
    }

    /* ------------------------------------------------------------------ Koppelingen gebeurtenis ↔ mailactie */

    /** Mailacties koppelen aan een gebeurtenis (achteraan in de volgorde). */
    public function linkActions(Request $request, ActionEvent $event): RedirectResponse
    {
        $this->can($request, 'write');
        $ids = $request->validate(['ids' => ['required', 'array', 'max:200'], 'ids.*' => ['integer', Rule::exists('mail_actions', 'id')]])['ids'];
        $pos = (int) DB::table('action_event_mail_action')->where('action_event_id', $event->id)->max('position');
        $actions = MailAction::whereIn('id', $ids)->get()->keyBy('id');
        Audit::relation($event, 'actions', 'Mail actions', function () use ($event, $ids, $actions, &$pos) {
            foreach (array_map('intval', $ids) as $id) {
                if ($event->actions()->whereKey($id)->exists()) {
                    continue;
                }
                $event->actions()->attach($id, ['position' => ++$pos, ...$actions[$id]->defaultLinkModes()]);
            }
        });

        return back();
    }

    /** Gebeurtenissen koppelen aan een mailactie (vanaf de kaart van de mailactie). */
    public function linkEvents(Request $request, MailAction $action): RedirectResponse
    {
        $this->can($request, 'write');
        $ids = $request->validate(['ids' => ['required', 'array', 'max:200'], 'ids.*' => ['integer', Rule::exists('action_events', 'id')]])['ids'];
        foreach (ActionEvent::whereIn('id', $ids)->get() as $event) {
            $pos = (int) DB::table('action_event_mail_action')->where('action_event_id', $event->id)->max('position') + 1;
            if ($event->actions()->whereKey($action->id)->exists()) {
                continue;
            }
            Audit::relation($event, 'actions', 'Mail actions', fn () => $event->actions()->attach($action->id, ['position' => $pos, ...$action->defaultLinkModes()]));
        }

        return back();
    }

    public function unlink(Request $request, ActionEvent $event, MailAction $action): RedirectResponse
    {
        $this->can($request, 'write');
        Audit::relation($event, 'actions', 'Mail actions', fn () => $event->actions()->detach($action->id));

        return back();
    }

    /** ALS-voorwaarde van één koppeling: deze mail alleen als … */
    public function updateLink(Request $request, ActionEvent $event, MailAction $action): RedirectResponse
    {
        $this->can($request, 'write');
        $v = $request->validate([
            'match' => ['required', Rule::in(['all', 'any'])],
            'conditions' => ['array', 'max:30'],
            'conditions.*.field' => ['required', Rule::in(self::conditionKeys())],
            'conditions.*.op' => ['required', Rule::in(array_keys(ActionService::OPERATORS))],
            'conditions.*.value' => ['nullable', 'string', 'max:50'],
            'operator_mode' => ['sometimes', Rule::in(array_keys(ActionEvent::OPERATOR_MODES))],
            'auto_mode' => ['sometimes', Rule::in(array_keys(ActionEvent::AUTO_MODES))],
        ]);
        abort_unless($event->actions()->whereKey($action->id)->exists(), 404);
        $event->actions()->updateExistingPivot($action->id, ['match' => $v['match'], 'conditions' => json_encode(array_values($v['conditions'] ?? [])),
            ...array_intersect_key($v, array_flip(['operator_mode', 'auto_mode']))]);

        return back();
    }

    /** Volgorde van de mailacties bij een gebeurtenis. */
    public function orderLinks(Request $request, ActionEvent $event): RedirectResponse
    {
        $this->can($request, 'write');
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']])['ids'];
        foreach (array_values($ids) as $i => $id) {
            DB::table('action_event_mail_action')->where('action_event_id', $event->id)->where('mail_action_id', (int) $id)->update(['position' => $i]);
        }

        return back();
    }

    /** Zoeken voor het koppelvenster (tabel met kolommen, zoals de andere koppelvensters). */
    public function search(Request $request, string $kind): JsonResponse
    {
        $this->can($request);
        $q = trim((string) $request->query('q', ''));
        $like = '%'.mb_strtolower($q).'%';
        $lines = fn ($l) => collect($l ?? [1, 2])->map(fn ($x) => (int) $x === 2 ? __('2nd') : __('1st'))->implode(' + ');
        if ($kind === 'acties') {
            $rows = MailAction::query()->whereNull('archived_at')->when($q !== '', fn ($w) => $w->whereRaw('lower(name) like ? or lower(coalesce(subject, \'\')) like ?', [$like, $like]))
                ->withCount('events')->orderBy('name')->limit(200)->get()
                ->map(fn ($a) => ['id' => $a->id, 'title' => $a->name, 'name' => $a->name, 'subject' => (string) $a->subject, 'lines' => $lines($a->lines),
                    'active' => $a->active ? __('Yes') : __('No'), 'events' => $a->events_count]);
            $columns = [['key' => 'name', 'label' => __('Name')], ['key' => 'subject', 'label' => __('Subject')], ['key' => 'lines', 'label' => __('Line')],
                ['key' => 'active', 'label' => __('Active')], ['key' => 'events', 'label' => __('Triggers')]];
        } else {
            $rows = ActionEvent::query()->whereNull('archived_at')->when($q !== '', fn ($w) => $w->whereRaw('lower(name) like ?', [$like]))
                ->withCount('actions')->orderBy('name')->limit(200)->get()
                ->map(fn ($e) => ['id' => $e->id, 'title' => $e->name, 'name' => $e->name, 'trigger' => isset(ActionEvent::TRIGGERS[$e->trigger]) ? __(ActionEvent::TRIGGERS[$e->trigger]) : $e->trigger,
                    'lines' => $lines($e->lines), 'active' => $e->active ? __('Yes') : __('No'), 'actions' => $e->actions_count]);
            $columns = [['key' => 'name', 'label' => __('Name')], ['key' => 'trigger', 'label' => __('Type')], ['key' => 'lines', 'label' => __('Line')],
                ['key' => 'active', 'label' => __('Active')], ['key' => 'actions', 'label' => __('Mail actions')]];
        }

        return response()->json(['columns' => $columns, 'rows' => $rows->values()]);
    }

    /** Regel in de lijst gekoppelde mailacties / gebeurtenissen, met de ALS-voorwaarde van de koppeling. */
    protected function linkRow(ActionEvent|MailAction $m, $pivot, string $kind): array
    {
        $conds = $pivot?->conditions;
        $conds = is_string($conds) ? (json_decode($conds, true) ?: []) : ($conds ?? []);
        $match = (string) ($pivot?->match ?? 'all');

        return [
            'id' => $m->id, 'name' => $m->name, 'active' => (bool) $m->active,
            'lines' => collect($m->lines ?? [1, 2])->map(fn ($x) => (int) $x)->values(),
            'detail' => $kind === 'action' ? (string) $m->subject : (isset(ActionEvent::TRIGGERS[$m->trigger]) ? __(ActionEvent::TRIGGERS[$m->trigger]) : $m->trigger),
            'event_id' => $kind === 'action' ? $pivot?->action_event_id : $m->id,
            'action_id' => $kind === 'action' ? $m->id : $pivot?->mail_action_id,
            'match' => $match, 'conditions' => array_values($conds),
            'summary' => $conds ? self::summary($conds, $match, $kind === 'event' ? $m->subject : ($pivot?->pivotParent?->subject ?? 'ticket')) : null,
            'subject' => $kind === 'event' ? (string) $m->subject : (string) ($pivot?->pivotParent?->subject ?? 'ticket'),
            // Leeg = standaard: aanmelder → tabblad, intern → direct
            'operator_mode' => (string) ($pivot?->operator_mode ?: (($kind === 'action' ? $m : MailAction::find($pivot?->mail_action_id))?->defaultLinkModes()['operator_mode'] ?? 'review')),
            'auto_mode' => (string) ($pivot?->auto_mode ?: 'send'),
        ];
    }

    /** Voorwaarden-editor per onderwerp: kenmerken, operatoren en keuzes voor meldingen en voor assets. */
    protected static function editors(): array
    {
        $ops = collect(ActionService::operators())->map(fn ($l, $v) => ['value' => $v, 'label' => $l])->values();

        return [
            'ticket' => ['fields' => collect(ActionService::conditionFields())->map(fn ($f, $k) => ['value' => $k, 'label' => $f['label'], 'type' => $f['type']])->values(),
                'operators' => $ops, 'options' => ActionService::conditionOptions()],
            'asset' => ['fields' => collect(AssetActionService::conditionFields())->map(fn ($f, $k) => ['value' => $k, 'label' => $f['label'], 'type' => $f['type']])->values(),
                'operators' => $ops, 'options' => AssetActionService::conditionOptions()],
        ];
    }

    protected function linkEditor(): array
    {
        return self::editors();
    }

    /** @return list<string> */
    protected static function conditionKeys(): array
    {
        return [...array_keys(ActionService::conditionFields()), ...array_keys(AssetActionService::conditionFields())];
    }

    /** Samenvatting van voorwaarden, met de kenmerken van het juiste onderwerp. */
    protected static function summary(array $conds, string $match, string $subject): string
    {
        if ($subject !== 'asset') {
            return ActionService::conditionSummary($conds, $match);
        }
        $fields = AssetActionService::conditionFields();
        $options = AssetActionService::conditionOptions();

        return collect($conds)->filter(fn ($c) => isset($fields[$c['field'] ?? '']))->map(function ($c) use ($fields, $options) {
            $value = collect($options[$c['field']] ?? [])->firstWhere('value', (string) ($c['value'] ?? ''))['label'] ?? ($c['value'] ?? '');

            return trim(__($fields[$c['field']]['label']).' '.(ActionService::operators()[$c['op'] ?? 'is'] ?? '').' '.(in_array($c['op'] ?? 'is', ['changed', 'set', 'empty'], true) ? '' : $value));
        })->implode(' '.($match === 'any' ? __('or') : __('and')).' ');
    }
}
