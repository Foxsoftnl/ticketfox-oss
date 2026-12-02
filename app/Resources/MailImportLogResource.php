<?php

namespace App\Resources;

use App\Models\MailImportLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Logboek van de mailimport (alleen lezen; regels verschijnen op de mailbox). */
class MailImportLogResource extends Resource
{
    public static function slug(): string
    {
        return 'mailimport-logboek';
    }

    public static function model(): string
    {
        return MailImportLog::class;
    }

    public static function permission(): string
    {
        return 'admin.mail_import';
    }

    public static function singular(): string
    {
        return __('Log entry');
    }

    public static function plural(): string
    {
        return __('Mail import log');
    }

    public static function icon(): string
    {
        return 'mail';
    }

    public function columns(): array
    {
        return [
            ['key' => 'at', 'label' => __('Time (log)')],
            ['key' => 'result', 'label' => __('Result')],
            ['key' => 'from', 'label' => __('From')],
            ['key' => 'subject', 'label' => __('Subject')],
            ['key' => 'target', 'label' => __('Card')],
            ['key' => 'note', 'label' => __('Explanatory note')],
        ];
    }

    public function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    public function search(Builder $query, string $term): void
    {
        $query->where(fn ($q) => $q->where('subject', 'ilike', "%{$term}%")->orWhere('from', 'ilike', "%{$term}%"));
    }

    public function row(Model $m): array
    {
        return [
            'at' => $m->created_at?->format('d-m-Y H:i'), 'result' => match ($m->result) {
                'created' => __('New ticket'), 'appended' => __('Added'), 'ignored' => __('Ignored'), default => __('Error'),
            },
            'from' => $m->from, 'subject' => $m->subject, 'target' => $m->target, 'note' => $m->note,
        ];
    }

    public function sections(): array
    {
        return [['title' => __('Mail'), 'fields' => [
            self::text('subject', __('Subject'), ['readonly' => true]), self::text('from', __('From'), ['readonly' => true]),
            self::text('result', __('Result'), ['readonly' => true]), self::text('target', __('Card'), ['readonly' => true]),
            ['name' => 'note', 'label' => __('Explanatory note'), 'type' => 'textarea', 'readonly' => true],
        ]]];
    }

    public function rules(?Model $model): array
    {
        return [];
    }

    public static function allows(User $user, string $action): bool
    {
        return $action === 'read' && $user->permits('admin.mail_import', 'read');
    }

    public function title(Model $m): string
    {
        return (string) $m->subject;
    }
}
