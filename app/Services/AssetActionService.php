<?php

namespace App\Services;

use App\Models\ActionEvent;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Location;
use App\Models\MailAction;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\User;
use App\Support\CompanyName;
use App\Support\Html;
use App\Support\Locales;
use App\Support\MailHtml;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Actiebeheer voor assets: gebeurtenissen bij aanmaken, wijzigen, toewijzen en ontkoppelen van een asset voeren
 * e-mailacties uit (met dezelfde ALS-voorwaarde per koppeling als bij meldingen). De mail komt in de geschiedenis van de asset.
 */
class AssetActionService
{
    /** Velden voor in mailsjablonen bij een asset (Engelse brontekst; vertaald via placeholders()). */
    public const PLACEHOLDERS = [
        'Asset_ID' => 'Asset: ID (e.g. FC4V01)',
        'Middelsoort' => 'Asset: asset type (template)',
        'Samenvatting' => 'Asset: summary',
        'Toegewezen_aan' => 'Asset: assigned to (person, site or organisation)',
        'Naam_persoon' => 'Asset: name of the assigned person',
        'E-mail_persoon' => 'Asset: email address of the assigned person',
        'Organisatie_asset' => 'Asset: organisation',
        'Link_asset' => 'Asset: link to the asset card (operators)',
        'Gewijzigd_door' => 'Asset: by whom (operator)',
        'Link_overeenkomst' => 'Agreement: link to sign in the self-service portal',
    ];

    /** @return array<string, string> PLACEHOLDERS met vertaalde omschrijving */
    public static function placeholders(): array
    {
        return array_map(fn (string $label) => __($label), self::PLACEHOLDERS);
    }

    /** Kenmerken voor voorwaarden bij assets: sleutel → [label, soort]. */
    public static function conditionFields(): array
    {
        return [
            'asset_type' => ['label' => __('Kind of asset'), 'column' => 'asset_type_id', 'type' => 'lookup'],
            'operational' => ['label' => __('Operational'), 'column' => 'operational', 'type' => 'bool'],
            'assignment_kind' => ['label' => __('Assigned to (type)'), 'column' => null, 'type' => 'kind'],
        ];
    }

    public static function conditionOptions(): array
    {
        return [
            'asset_type' => AssetType::query()->whereNull('archived_at')->orderBy('name')->get(['id', 'name'])->map(fn ($t) => ['value' => (string) $t->id, 'label' => $t->name])->all(),
            'operational' => [['value' => '1', 'label' => __('True')], ['value' => '0', 'label' => __('False')]],
            'assignment_kind' => [['value' => 'person', 'label' => __('Person')], ['value' => 'location', 'label' => __('Site')], ['value' => 'organisation', 'label' => __('Organisation')]],
        ];
    }

    /**
     * Gebeurtenis op een asset. $context = ['target' => Person|Location|Organisation] bij (ont)toewijzen,
     * $before = attributen vóór een wijziging (voor "is gewijzigd").
     */
    public function handle(string $trigger, Asset $asset, ?User $user, array $context = [], array $before = []): void
    {
        if (ActionService::$muted) {
            return;
        }
        $events = ActionEvent::query()->whereNull('archived_at')->where('active', true)->where('subject', 'asset')->where('trigger', $trigger)->with('actions')->get();
        foreach ($events as $event) {
            if (! $this->matches($event->conditions ?? [], (string) $event->match, $asset, $context, $before)) {
                continue;
            }
            foreach ($event->actions as $action) {
                $conds = $action->pivot?->conditions;
                $conds = is_string($conds) ? (json_decode($conds, true) ?: []) : ($conds ?? []);
                if ($action->pivot?->auto_mode === 'skip') {
                    continue;
                }
                if ($action->active && ! $action->archived_at && $this->matches($conds, (string) ($action->pivot?->match ?? 'all'), $asset, $context, $before)) {
                    $this->send($asset, $action, $user, $context, __('Trigger: :name', ['name' => $event->name]));
                }
            }
        }
    }

    public function matches(array $conditions, string $match, Asset $asset, array $context, array $before): bool
    {
        $fields = self::conditionFields();
        $conds = collect($conditions)->filter(fn ($c) => isset($fields[$c['field'] ?? '']));
        if ($conds->isEmpty()) {
            return true;
        }
        $results = $conds->map(function ($c) use ($fields, $asset, $context, $before) {
            $f = $fields[$c['field']];
            $now = match ($f['type']) {
                'kind' => $this->kind($context['target'] ?? null),
                'bool' => $asset->{$f['column']} ? '1' : '0',
                default => (string) ($asset->{$f['column']} ?? ''),
            };
            $was = $f['column'] && array_key_exists($f['column'], $before) ? ($f['type'] === 'bool' ? ($before[$f['column']] ? '1' : '0') : (string) $before[$f['column']]) : $now;
            $value = (string) ($c['value'] ?? '');

            return match ($c['op'] ?? 'is') {
                'is' => $now === $value,
                'is_not' => $now !== $value,
                'changed' => $now !== $was,
                'changed_to' => $now !== $was && $now === $value,
                'not_changed_to' => ! ($now !== $was && $now === $value),
                'set' => $now !== '' && $now !== '0',
                'empty' => $now === '' || $now === '0',
                default => false,
            };
        });

        return $match === 'any' ? $results->contains(true) : ! $results->contains(false);
    }

    protected function kind(mixed $target): string
    {
        return match (true) {
            $target instanceof Person => 'person', $target instanceof Location => 'location', $target instanceof Organisation => 'organisation', default => '',
        };
    }

    /** @return array<string, string> */
    public function values(Asset $asset, array $context = [], ?User $user = null): array
    {
        $asset->loadMissing('type');
        $target = $context['target'] ?? null;
        // Zonder context: de (eerste) persoon aan wie de asset is toegewezen
        $person = $target instanceof Person ? $target : ($target ? null : $asset->assignments()->where('assignable_type', Person::class)->first()?->assignable);
        $org = match (true) {
            $target instanceof Organisation => $target,
            $target instanceof Location => $target->organisation,
            $person instanceof Person => $person->organisation,
            default => null,
        };

        return [
            'Asset_ID' => (string) $asset->number, 'Middelsoort' => (string) $asset->type?->name, 'Samenvatting' => (string) $asset->summary,
            'Toegewezen_aan' => (string) ($target ? app(AssetService::class)->label($target) : ($person?->display_name ?? '')),
            'Naam_persoon' => (string) ($person?->display_name ?? ''), 'E-mail_persoon' => (string) ($person?->email ?? ''),
            'Organisatie_asset' => (string) ($org?->name ?? ''), 'Link_asset' => tenant() ? tenant()->url('/assets/'.$asset->id) : url('/assets/'.$asset->id),
            'Gewijzigd_door' => (string) ($user?->name ?? __('System')), 'Omgeving' => CompanyName::get(),
            'Link_overeenkomst' => isset($context['agreement']) ? (tenant() ? tenant()->url('/portaal/overeenkomsten/'.$context['agreement']->id) : url('/portaal/overeenkomsten/'.$context['agreement']->id)) : '',
        ];
    }

    public function render(string $template, array $values, bool $html): string
    {
        return preg_replace_callback('/\[([A-Za-z_\-]+)\]/u', fn ($m) => array_key_exists($m[1], $values) ? ($html ? e($values[$m[1]]) : $values[$m[1]]) : $m[0], $template) ?? $template;
    }

    /** Mail versturen bij een asset en vastleggen in de geschiedenis van de asset. */
    public function send(Asset $asset, MailAction $action, ?User $user, array $context = [], ?string $reason = null): string
    {
        // Vaste teksten in de mail in de taal van de toegewezen persoon (anders de hoofdtaal)
        $target = $context['target'] ?? null;
        $mailLocale = $target instanceof Person ? Locales::forPerson($target) : Locales::default();
        $values = App::withLocale($mailLocale, fn () => $this->values($asset, $context, $user));
        $addresses = fn (?string $s) => collect(preg_split('/[,;\s]+/', $this->render((string) $s, $values, false)))
            ->map(fn ($a) => trim($a))->filter(fn ($a) => filter_var($a, FILTER_VALIDATE_EMAIL))->unique()->values()->all();
        $to = $addresses($action->to);
        $cc = $addresses($action->cc);
        $subject = Str::limit(trim(preg_replace('/\s+/', ' ', $this->render((string) $action->subject, $values, false))), 250, '');
        $html = $action->format === 'html';
        $body = $this->render((string) $action->body, $values, true);
        $body = $html ? MailHtml::clean($body) : Html::clean($body);
        if (! $html) {
            $layout = App::withLocale($mailLocale, fn () => $this->render(ActionService::template(), $values, true));
            $body = str_replace('[Inhoud]', $body, MailHtml::clean($layout));
        }

        $status = 'sent';
        if (! $to) {
            $status = 'failed';
        } else {
            try {
                $sent = Mail::html(ActionService::finalize($body), function ($m) use ($to, $cc, $subject, $action) {
                    $m->to($to)->subject($subject);
                    if ($cc) {
                        $m->cc($cc);
                    }
                    if ($action->from_address) {
                        $m->from($action->from_address);
                    }
                });
                if ($sent === null) {
                    $status = 'blocked';
                }
            } catch (Throwable $e) {
                Log::warning('Mail bij asset niet verstuurd: '.$e->getMessage());
                $status = 'failed';
            }
        }
        // Geschiedenisregel: vertaald opgeslagen in de huidige taal
        $params = ['what' => "'{$action->name}'", 'who' => $to ? implode(', ', $to) : __('unknown (no email address)')];
        $asset->history()->create(['user_id' => $user?->id, 'event' => 'mail', 'field' => $reason,
            'new' => match ($status) {
                'sent' => __(':what sent to :who', $params), 'blocked' => __(':what blocked for :who', $params), default => __(':what not sent to :who', $params),
            }]);

        return $status;
    }
}
