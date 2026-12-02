<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Reports\ReportCatalog;
use App\Reports\ReportEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rapportages: overzicht met standaard- en eigen rapporten, een rapport instellen en bekijken
 * (grafiek + tabel), doorklikken naar de kaarten, exporteren en opslaan.
 */
class ReportController extends Controller
{
    protected function can(Request $request, string $action = 'read'): void
    {
        abort_unless($request->user()->permits('reports.reports', $action), 403, __('You do not have permission for reports.'));
    }

    public function index(Request $request): Response
    {
        $this->can($request);
        $user = $request->user();
        $sources = ReportEngine::sourcesFor($user);

        $standard = collect(ReportCatalog::all())
            ->filter(fn ($r) => isset($sources[$r['definition']['source']]))
            ->map(fn ($r, $key) => ['key' => $key, 'url' => '/rapportages/standaard/'.$key, 'name' => $r['name'], 'description' => $r['description'],
                'source' => $r['definition']['source'], 'kind' => 'standard', 'owner' => null, 'shared' => false])
            ->values();
        $saved = Report::query()->visibleTo($user)->with('user:id,name')->orderBy('name')->get()
            ->filter(fn (Report $r) => isset($sources[$r->source]))
            ->map(fn (Report $r) => ['key' => (string) $r->id, 'url' => '/rapportages/'.$r->id, 'name' => $r->name, 'description' => $r->description,
                'source' => $r->source, 'kind' => $r->user_id === $user->id ? 'mine' : 'shared', 'owner' => $r->user?->name, 'shared' => $r->shared])
            ->values();

        return Inertia::render('rapportages/index', [
            'reports' => [...$standard, ...$saved],
            'sources' => collect($sources)->map(fn ($s, $k) => ['value' => $k, 'label' => $s['label']])->values(),
            'can' => ['create' => $user->permits('reports.reports', 'create')],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->can($request);
        $def = ReportEngine::normalize(['source' => $request->query('bron', 'tickets')], $request->user());

        return $this->page($request, $def, null, ['name' => __('New report'), 'description' => null]);
    }

    public function standard(Request $request, string $key): Response
    {
        $this->can($request);
        $r = ReportCatalog::all()[$key] ?? abort(404);
        // Rapport van een bron die je niet mag zien of een functie die uit staat (bv. Taken)
        abort_unless(isset(ReportEngine::sourcesFor($request->user())[$r['definition']['source']]), 404);

        return $this->page($request, ReportEngine::normalize($r['definition'], $request->user()), null, ['name' => $r['name'], 'description' => $r['description'], 'standard' => $key]);
    }

    public function show(Request $request, Report $report): Response
    {
        $this->can($request);
        abort_unless($report->user_id === $request->user()->id || $report->shared, 404);

        return $this->page($request, ReportEngine::normalize(['source' => $report->source] + $report->definition, $request->user()), $report, ['name' => $report->name, 'description' => $report->description]);
    }

    protected function page(Request $request, array $def, ?Report $report, array $meta): Response
    {
        $user = $request->user();

        return Inertia::render('rapportages/report', [
            'report' => $report ? ['id' => $report->id, 'name' => $report->name, 'description' => $report->description, 'shared' => $report->shared,
                'owner' => $report->user?->name, 'mine' => $report->user_id === $user->id] : null,
            'meta' => $meta,
            'definition' => $def,
            'result' => ReportEngine::run($def, $user),
            'schema' => ReportEngine::schema($user),
            'options' => [
                'periods' => collect(ReportEngine::PERIODS)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values(),
                'time' => collect(ReportEngine::TIME)->map(fn ($l, $v) => ['value' => 'time:'.$v, 'label' => __($l)])->values(),
                'charts' => collect(ReportEngine::CHARTS)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values(),
            ],
            'can' => [
                'create' => $user->permits('reports.reports', 'create'),
                'update' => $report && $this->mayEdit($request, $report),
                'share' => $user->permits('reports.reports', 'write'),
            ],
        ]);
    }

    protected function definition(Request $request): array
    {
        $raw = $request->input('definition');
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }

        return ReportEngine::normalize(is_array($raw) ? $raw : [], $request->user());
    }

    /** Rapport opnieuw uitvoeren met een aangepaste instelling (zonder op te slaan). */
    public function run(Request $request): JsonResponse
    {
        $this->can($request);
        $def = $this->definition($request);

        return response()->json(['definition' => $def, 'result' => ReportEngine::run($def, $request->user())]);
    }

    public function options(Request $request): JsonResponse
    {
        $this->can($request);

        return response()->json(ReportEngine::options($this->definition($request), (string) $request->query('dimensie'), $request->user()));
    }

    /** Doorklikken: de kaarten achter een staaf of cel, als eigen tabblad. */
    public function details(Request $request): Response
    {
        $this->can($request);
        $def = $this->definition($request);
        $user = $request->user();
        $g = $request->query('g');
        $s = $request->query('s');
        $labels = fn (?string $dim, ?string $key) => $dim && $key !== null && $key !== '' ? (ReportEngine::groupLabel($def, $dim).': '.($key === '__other' ? __('Other') : (ReportEngine::labels($def, $dim, [$key])[$key] ?? $key))) : null;

        return Inertia::render('rapportages/details', [
            'title' => (string) $request->query('titel', __('Report')),
            'context' => array_values(array_filter([$labels($def['group'], $g), $labels($def['split'], $s)])),
            'source' => ReportEngine::sources()[$def['source']]['label'],
            'rows' => ReportEngine::details($def, $user, $g, $s),
        ]);
    }

    /** Exporteren naar CSV (Excel, puntkomma-gescheiden, met BOM). */
    public function export(Request $request): StreamedResponse
    {
        $this->can($request);
        $def = $this->definition($request);
        $result = ReportEngine::run($def, $request->user());
        $name = preg_replace('/[^\w\- ]+/u', '', (string) $request->input('naam', __('report'))) ?: __('report');
        $num = fn ($v) => $v === null ? '' : str_replace('.', ',', (string) $v);

        return response()->streamDownload(function () use ($result, $num) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $splits = $result['splits'];
            fputcsv($out, [$result['groupLabel'], ...($splits ? array_column($splits, 'label') : []), ($splits ? __(':label (total)', ['label' => $result['measure']['label']]) : $result['measure']['label'])], ';');
            foreach ($result['rows'] as $row) {
                fputcsv($out, [$row['label'], ...array_map(fn ($s) => $num($row['values'][$s['key']] ?? null), $splits), $num($row['total'])], ';');
            }
            fputcsv($out, [__('Total'), ...array_fill(0, count($splits), ''), $num($result['total'])], ';');
            fclose($out);
        }, trim($name).' '.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function mayEdit(Request $request, Report $report): bool
    {
        $user = $request->user();

        return $report->user_id === $user->id ? $user->permits('reports.reports', 'create') : ($report->shared && $user->permits('reports.reports', 'write'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->can($request, 'create');
        $data = $request->validate(['name' => ['required', 'string', 'max:150'], 'description' => ['nullable', 'string', 'max:500'], 'shared' => ['boolean']]);
        $def = $this->definition($request);
        $report = Report::create([
            'name' => $data['name'], 'description' => $data['description'] ?? null, 'source' => $def['source'], 'definition' => $def,
            'user_id' => $request->user()->id, 'shared' => ($data['shared'] ?? false) && $request->user()->permits('reports.reports', 'write'),
        ]);

        return redirect('/rapportages/'.$report->id)->with('replaced_tab', $request->input('from'));
    }

    public function update(Request $request, Report $report): RedirectResponse
    {
        $this->can($request);
        abort_unless($this->mayEdit($request, $report), 403, __('You may not change this report.'));
        $data = $request->validate(['name' => ['required', 'string', 'max:150'], 'description' => ['nullable', 'string', 'max:500'], 'shared' => ['boolean']]);
        $def = $this->definition($request);
        $report->update([
            'name' => $data['name'], 'description' => $data['description'] ?? null, 'source' => $def['source'], 'definition' => $def,
            'shared' => $request->user()->permits('reports.reports', 'write') ? ($data['shared'] ?? $report->shared) : $report->shared,
        ]);

        return back();
    }

    public function destroy(Request $request, Report $report): RedirectResponse
    {
        $this->can($request);
        $user = $request->user();
        abort_unless($report->user_id === $user->id || ($report->shared && $user->permits('reports.reports', 'delete')), 403, __('You may not delete this report.'));
        $report->delete();

        return redirect('/rapportages');
    }
}
