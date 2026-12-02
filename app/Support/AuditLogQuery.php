<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Auditlog opvragen en weergeven: filters, regels en keuzelijsten. Gedeeld door Hoofdmenu → Auditlog in de omgeving
 * en het tabblad Logboek klant in het beheerportaal (via TenantOperations), zodat beide precies hetzelfde tonen.
 */
class AuditLogQuery
{
    public const PER_PAGE = 100;

    /** @return array<string, list<array{value: string, label: string}>> */
    public static function options(): array
    {
        return [
            'actors' => [
                ['value' => 'system', 'label' => __('System (automatic)')],
                ['value' => 'person', 'label' => __('Persons (self-service portal)')],
                ['value' => 'unknown', 'label' => __('Unknown (failed login attempt)')],
                ...User::query()->orderBy('name')->get(['id', 'name'])
                    ->map(fn ($u) => ['value' => "operator:{$u->id}", 'label' => $u->name])->all(),
            ],
            'events' => collect(Audit::events())->map(fn ($l, $v) => ['value' => $v, 'label' => $l])->values()->all(),
            'types' => AuditLog::query()->whereNotNull('subject_type')->distinct()->pluck('subject_type')
                ->map(fn ($t) => ['value' => $t, 'label' => Audit::typeName($t)])->sortBy('label')->values()->all(),
        ];
    }

    /**
     * Eén pagina (nieuwste eerst) met alles wat het scherm nodig heeft.
     *
     * @return array<string, mixed>
     */
    public static function page(array $in, int $page = 1, bool $links = true): array
    {
        $f = self::filters($in);
        $page = max(1, $page);
        $rows = self::query($f)->orderByDesc('id')->offset(($page - 1) * self::PER_PAGE)->limit(self::PER_PAGE + 1)->get();

        return [
            'rows' => $rows->take(self::PER_PAGE)->map(fn (AuditLog $l) => self::row($l, $links))->values()->all(),
            'page' => ['current' => $page, 'hasMore' => $rows->count() > self::PER_PAGE, 'perPage' => self::PER_PAGE],
            'filters' => self::withLabel($f),
            'options' => self::options(),
        ];
    }

    /** @return array<string, string|null> */
    public static function filters(array $in): array
    {
        $get = fn (string $k) => is_string($in[$k] ?? null) && trim($in[$k]) !== '' ? trim($in[$k]) : null;

        return [
            'q' => $get('q'), 'wie' => $get('wie'), 'actie' => $get('actie'), 'soort' => $get('soort'),
            'van' => $get('van'), 'tot' => $get('tot'), 'kaart' => $get('kaart'), 'kaart_label' => null,
        ];
    }

    /** @return array<string, string|null> */
    public static function withLabel(array $f): array
    {
        if ($f['kaart']) {
            [$type, $id] = array_pad(explode(':', $f['kaart'], 2), 2, null);
            $label = AuditLog::query()->where('subject_type', $type)->where('subject_id', (string) $id)->orderByDesc('id')->value('subject_label');
            $f['kaart_label'] = trim(Audit::typeName($type).' '.($label ?? "#{$id}"));
        }

        return $f;
    }

    public static function query(array $f): Builder
    {
        $query = AuditLog::query();

        if ($f['q']) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']).'%';
            $query->where(fn ($q) => $q->where('subject_label', 'ilike', $like)->orWhere('parent_label', 'ilike', $like)
                ->orWhere('actor_name', 'ilike', $like)->orWhere('description', 'ilike', $like)
                ->orWhere('ip', 'ilike', $like)->orWhereRaw('changes::text ilike ?', [$like]));
        }
        if ($f['wie']) {
            [$type, $id] = array_pad(explode(':', $f['wie'], 2), 2, null);
            $query->where('actor_type', $type)->when($id, fn ($q) => $q->where('actor_id', (int) $id));
        }
        if ($f['actie']) {
            $query->where('event', $f['actie']);
        }
        if ($f['soort']) {
            $query->where('subject_type', $f['soort']);
        }
        if ($f['kaart']) {
            // Alles van één kaart: de kaart zelf én wat eronder hangt (acties, bijlagen, …)
            [$type, $id] = array_pad(explode(':', $f['kaart'], 2), 2, null);
            $query->where(fn ($q) => $q->where(fn ($w) => $w->where('subject_type', $type)->where('subject_id', (string) $id))
                ->orWhere(fn ($w) => $w->where('parent_type', $type)->where('parent_id', (string) $id)));
        }
        foreach (['van' => '>=', 'tot' => '<='] as $key => $op) {
            if ($f[$key]) {
                try {
                    $date = Carbon::parse($f[$key]);
                    $query->where('created_at', $op, $key === 'van' ? $date->startOfDay() : $date->endOfDay());
                } catch (\Throwable) {
                    // ongeldige datum: filter negeren
                }
            }
        }

        return $query;
    }

    /** @return array<string, mixed> */
    public static function row(AuditLog $l, bool $links = true): array
    {
        $deleted = $l->event === 'deleted';

        return [
            'id' => $l->id,
            'at' => $l->created_at->format('d-m-Y H:i:s'),
            'iso' => $l->created_at->toIso8601String(),
            'actor' => [
                'type' => $l->actor_type,
                'name' => Audit::actorLabel($l->actor_type, $l->actor_name),
                'url' => ! $links ? null : ($l->actor_type === 'operator' && $l->actor_id ? Audit::url('User', $l->actor_id) : ($l->actor_type === 'person' && $l->actor_id ? Audit::url('Person', $l->actor_id) : null)),
            ],
            'event' => $l->event,
            'event_label' => Audit::eventLabel($l->event),
            'type' => Audit::typeName($l->subject_type) ?? '',
            'subject' => $l->subject_type ? [
                'key' => "{$l->subject_type}:{$l->subject_id}",
                'label' => $l->subject_label,
                'url' => $deleted || ! $links ? null : Audit::url($l->subject_type, $l->subject_id),
            ] : null,
            'parent' => $l->parent_type ? [
                'key' => "{$l->parent_type}:{$l->parent_id}",
                'type' => Audit::typeName($l->parent_type),
                'label' => $l->parent_label ?? "#{$l->parent_id}",
                'url' => $links ? Audit::url($l->parent_type, $l->parent_id) : null,
            ] : null,
            'changes' => array_values(array_map(fn ($c) => [
                'f' => Audit::fieldLabel((string) ($c['f'] ?? '')),
                'o' => Audit::valueLabel(isset($c['o']) ? (string) $c['o'] : null),
                'n' => Audit::valueLabel(isset($c['n']) ? (string) $c['n'] : null),
            ], $l->changes ?? [])),
            'description' => Audit::descriptionLabel($l->description),
            'source' => $l->source,
            'ip' => $l->ip,
            'url' => $l->url,
        ];
    }
}
