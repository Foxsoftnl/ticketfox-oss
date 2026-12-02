<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Support\Audit;
use App\Support\AuditLogQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Hoofdmenu → Auditlog: alle acties van iedereen, alleen met het recht Beheer → Auditlog inzien. */
class AuditLogController extends Controller
{
    public const PER_PAGE = 100;

    public function index(Request $request): Response
    {
        $this->authorizeAudit($request);
        $page = $this->filtered($request)->orderByDesc('id')->simplePaginate(self::PER_PAGE)->withQueryString();

        return Inertia::render('auditlog/index', [
            'rows' => collect($page->items())->map(fn (AuditLog $l) => $this->row($l))->values(),
            'page' => ['current' => $page->currentPage(), 'hasMore' => $page->hasMorePages(), 'perPage' => self::PER_PAGE],
            'filters' => $this->filtersWithLabel($request),
            'options' => AuditLogQuery::options(),
        ]);
    }

    /** Exporteren naar CSV (Excel), met dezelfde filters. Het exporteren wordt zelf ook vastgelegd. */
    public function export(Request $request): StreamedResponse
    {
        $this->authorizeAudit($request);
        $query = $this->filtered($request)->orderByDesc('id')->limit(100000);
        $count = (clone $query)->count();
        Audit::record('exported', null, [], trans_choice('Audit log (:count line)|Audit log (:count lines)', $count));

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 voor Excel
            fputcsv($out, [__('Timestamp'), __('Who'), __('Action'), __('Type'), __('Card'), __('Belongs to'), __('Field'), __('Old value'), __('New value'), __('Clarification'), __('Source'), __('IP address')], ';');
            $query->lazyById(1000, 'id')->each(function (AuditLog $l) use ($out) {
                $r = $this->row($l);
                $base = [$r['at'], $r['actor']['name'], $r['event_label'], $r['type'], $r['subject']['label'] ?? '', $r['parent']['label'] ?? ''];
                $tail = [$r['description'] ?? '', $r['source'], $r['ip'] ?? ''];
                if (! $r['changes']) {
                    fputcsv($out, [...$base, '', '', '', ...$tail], ';');
                }
                foreach ($r['changes'] as $c) {
                    fputcsv($out, [...$base, $c['f'], $c['o'] ?? '', $c['n'] ?? '', ...$tail], ';');
                }
            });
            fclose($out);
        }, 'auditlog-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function authorizeAudit(Request $request): void
    {
        abort_unless($request->user()->permits('admin.audit', 'read'), 403, __('You do not have permission to view the audit log.'));
    }

    /** @return array<string, string|null> */
    protected function filters(Request $request): array
    {
        return AuditLogQuery::filters($request->query());
    }

    /** @return array<string, string|null> */
    protected function filtersWithLabel(Request $request): array
    {
        return AuditLogQuery::withLabel(AuditLogQuery::filters($request->query()));
    }

    protected function filtered(Request $request): Builder
    {
        return AuditLogQuery::query(AuditLogQuery::filters($request->query()));
    }

    /** @return array<string, mixed> */
    protected function row(AuditLog $l): array
    {
        return AuditLogQuery::row($l);
    }
}
