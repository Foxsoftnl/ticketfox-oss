<?php

namespace App\Services;

use App\Models\Agreement;
use App\Models\AgreementTemplate;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Attachment;
use App\Models\Person;
use App\Models\User;
use App\Support\Audit;
use App\Support\Html;
use App\Support\Locales;
use App\Support\Modules;
use App\Support\SettingsSchema;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Overeenkomsten bij assets (bv. leenlaptop). Op naam zetten kan altijd; dan maakt TicketFox (als de regel dat vraagt)
 * een overeenkomst "Te ondertekenen" en mailt de persoon via Actiebeheer. Uitreiken is het moment dat telt:
 * Verplicht = pas na ondertekenen, Waarschuwen = melding maar het mag. Innemen van alle assets beëindigt de overeenkomst.
 */
class AgreementService
{
    /** @return array{mode: string, template_id: ?int} De regel voor deze asset bij deze persoon (organisatie gaat voor "alle"). */
    public function ruleFor(Asset $asset, ?Person $person): array
    {
        $none = ['mode' => 'none', 'template_id' => null];
        if (! Modules::enabled('contracts')) {
            return $none;
        }
        $rules = collect((array) (SettingsSchema::values('overeenkomsten')['rules'] ?? []))
            ->filter(fn ($r) => (string) ($r['asset_type'] ?? '') === (string) $asset->asset_type_id);
        $org = (string) ($person?->organisation_id ?? '');
        $rule = ($org !== '' ? $rules->first(fn ($r) => (string) ($r['organisation'] ?? '') === $org) : null)
            ?? $rules->first(fn ($r) => (string) ($r['organisation'] ?? '') === '');
        if (! $rule || ! in_array($rule['mode'] ?? 'none', ['warn', 'required'], true)) {
            return $none;
        }

        return ['mode' => $rule['mode'], 'template_id' => ((int) ($rule['template'] ?? 0)) ?: AgreementTemplate::query()->active()->where('active', true)->orderBy('id')->value('id')];
    }

    /** Na op naam zetten: overeenkomst aanmaken of een net aangemaakte overeenkomst aanvullen (samenvoegen). */
    public function assigned(Asset $asset, Person $person, ?User $user): ?Agreement
    {
        $rule = $this->ruleFor($asset, $person);
        if ($rule['mode'] === 'none' || $this->signedFor($asset, $person)) {
            return null;
        }
        $minutes = (int) (SettingsSchema::values('overeenkomsten')['bundle_minutes'] ?? 15);
        $agreement = Agreement::query()->active()->where('person_id', $person->id)->where('status', 'to_sign')
            ->where('agreement_template_id', $rule['template_id'])
            ->when($minutes > 0, fn ($q) => $q->where('created_at', '>=', now()->subMinutes($minutes)), fn ($q) => $q->whereRaw('false'))->latest('id')->first();
        $new = ! $agreement;
        $agreement ??= Agreement::create(['person_id' => $person->id, 'agreement_template_id' => $rule['template_id'], 'status' => 'to_sign']);
        $agreement->linkedAssets()->syncWithoutDetaching([$asset->id => ['created_at' => now()]]);
        if ($new) {
            app(AssetActionService::class)->handle('agreement_to_sign', $asset, $user, ['target' => $person, 'agreement' => $agreement]);
        }

        return $agreement;
    }

    /** Voor de assetkaart: uitgereikt, regel en overeenkomst van deze persoonstoewijzing. @return array<string, mixed>|null */
    public function handoutInfo(AssetAssignment $as): ?array
    {
        $person = $as->assignable;
        if (! $person instanceof Person) {
            return null;
        }
        $asset = $as->asset;
        $rule = $this->ruleFor($asset, $person);
        $agreement = Agreement::query()->active()->where('person_id', $person->id)->whereIn('status', ['to_sign', 'signed'])
            ->whereHas('linkedAssets', fn ($q) => $q->whereKey($asset->id))->latest('id')->first();

        return ['handed_out_at' => $as->handed_out_at?->format('d-m-Y H:i'), 'mode' => $rule['mode'], 'signed' => $agreement?->status === 'signed',
            'agreement' => $agreement ? ['id' => $agreement->id, 'status' => $agreement->statusLabel()] : null];
    }

    /** Opnieuw de mail sturen ("Overeenkomst versturen"). */
    public function resend(Agreement $agreement, ?User $user): void
    {
        $asset = $agreement->linkedAssets()->orderBy('number')->first();
        abort_unless($asset && $agreement->status === 'to_sign', 422, __('There is nothing to sign.'));
        app(AssetActionService::class)->handle('agreement_to_sign', $asset, $user, ['target' => $agreement->person, 'agreement' => $agreement]);
    }

    /** Is er een ondertekende (lopende) overeenkomst voor deze asset bij deze persoon? */
    public function signedFor(Asset $asset, Person $person): bool
    {
        return Agreement::query()->active()->where('person_id', $person->id)->where('status', 'signed')
            ->whereHas('linkedAssets', fn ($q) => $q->whereKey($asset->id))->exists();
    }

    /**
     * Uitreiken (overhandigen). Verplicht zonder handtekening: geweigerd. Waarschuwen: alleen met $confirmed.
     *
     * @return array{warning: ?string}
     */
    public function handOut(AssetAssignment $assignment, User $user, bool $confirmed = false): array
    {
        $person = $assignment->assignable;
        abort_unless($person instanceof Person, 422, __('An asset can only be handed out to a person.'));
        $asset = $assignment->asset;
        $rule = $this->ruleFor($asset, $person);
        $signed = $this->signedFor($asset, $person);
        if (! $signed && $rule['mode'] === 'required') {
            throw ValidationException::withMessages(['handout' => __('The asset can only be handed out once the agreement has been signed.')]);
        }
        if (! $signed && $rule['mode'] === 'warn' && ! $confirmed) {
            return ['warning' => __('The agreement has not been signed yet. Hand out anyway?')];
        }
        $assignment->forceFill(['handed_out_at' => now(), 'handed_out_by' => $user->id])->save();
        $asset->history()->create(['user_id' => $user->id, 'event' => 'handed_out', 'new' => ! $signed && $rule['mode'] === 'warn'
            ? __('Handed out to :name (agreement not signed yet)', ['name' => $person->display_name])
            : __('Handed out to :name', ['name' => $person->display_name])]);

        return ['warning' => null];
    }

    /** Innemen: toewijzing aan de persoon vervalt; zijn er geen assets van de overeenkomst meer bij de persoon, dan Beëindigd. */
    public function takeBack(AssetAssignment $assignment, User $user): void
    {
        $person = $assignment->assignable;
        abort_unless($person instanceof Person, 422);
        $asset = $assignment->asset;
        DB::transaction(function () use ($assignment, $person, $asset, $user) {
            $asset->history()->create(['user_id' => $user->id, 'event' => 'returned', 'new' => __('Taken back from :name', ['name' => $person->display_name])]);
            app(AssetService::class)->unassign($asset, $assignment, $user);
            $held = AssetAssignment::query()->where('assignable_type', Person::class)->where('assignable_id', $person->id)->pluck('asset_id');
            Agreement::query()->active()->where('person_id', $person->id)->whereIn('status', ['to_sign', 'signed'])
                ->whereHas('linkedAssets', fn ($q) => $q->whereKey($asset->id))->get()
                ->each(function (Agreement $a) use ($held) {
                    if (! $a->linkedAssets()->whereIn('assets.id', $held)->exists()) {
                        $a->forceFill(['status' => 'ended', 'ended_at' => now()])->save();
                        Audit::record('updated', $a, [], __('Ended: all assets have been taken back'));
                    }
                });
        });
    }

    /** Tekst van de overeenkomst met de plaatsaanduidingen ingevuld (vastgelegd bij ondertekenen). */
    public function render(Agreement $agreement): string
    {
        if ($agreement->body) {
            return $agreement->body;
        }
        $person = $agreement->person;
        $assets = $agreement->linkedAssets()->with('type')->orderBy('number')->get();
        $first = $assets->first();
        $serial = fn (?Asset $a) => (string) ($a?->data['serienummer'] ?? $a?->data['serial'] ?? $a?->data['serial_number'] ?? '');
        $list = '<ul>'.$assets->map(fn (Asset $a) => '<li>'.e(trim($a->number.' '.($a->type?->name ? '('.$a->type->name.')' : '').' '.$a->summary.($serial($a) ? ', '.__('serial number :serial', ['serial' => $serial($a)]) : ''))).'</li>')->implode('').'</ul>';

        return strtr((string) ($agreement->template?->body ?? ''), [
            '{naam}' => e((string) $person?->display_name), '{organisatie}' => e((string) $person?->organisation?->name),
            '{asset}' => e(trim(($first?->number ?? '').' '.($first?->summary ?? ''))), '{serienummer}' => e($serial($first)),
            '{assets-lijst}' => $list, '{datum}' => now()->format('d-m-Y'),
        ]);
    }

    /** Ondertekenen (selfserviceportal of op papier): tekst vastleggen, pdf maken en bewaren bij de overeenkomst. */
    public function sign(Agreement $agreement, string $name, ?string $signature, string $via, ?User $by = null): Attachment
    {
        abort_unless($agreement->status === 'to_sign', 422, __('This agreement has already been signed or ended.'));
        if ($signature !== null && ! preg_match('#^data:image/png;base64,[A-Za-z0-9+/=]+$#', $signature)) {
            $signature = null; // alleen een getekende afbeelding, niets anders
        }
        // Sjabloon als pdf: het origineel ongewijzigd bij de overeenkomst bewaren, met een vingerafdruk (SHA-256) in het bewijs
        $pdf = $agreement->template?->pdf();
        $hash = null;
        if ($pdf && Storage::disk('local')->exists((string) $pdf->path)) {
            $content = (string) Storage::disk('local')->get((string) $pdf->path);
            $hash = hash('sha256', $content);
            $copy = "attachments/agreements/{$agreement->id}/".Str::uuid().'.pdf';
            Storage::disk('local')->put($copy, $content);
            $agreement->attachments()->create(['name' => $pdf->name, 'path' => $copy, 'mime' => 'application/pdf', 'size' => strlen($content), 'visible_to_caller' => true]);
        }
        $agreement->forceFill(['body' => $pdf ? '<p>Document: '.e($pdf->name).'</p>' : Html::clean($this->render($agreement)), 'document_hash' => $hash,
            'signed_at' => now(), 'signed_name' => Str::limit(trim($name), 150, ''),
            'signature' => $signature, 'signed_via' => $via, 'signed_by_user_id' => $by?->id, 'status' => 'signed'])->save();
        Audit::record('updated', $agreement, [], $via === 'paper'
            ? __('Signed on paper by :name', ['name' => $agreement->signed_name])
            : __('Signed in the self-service portal by :name', ['name' => $agreement->signed_name]));

        return $this->storePdf($agreement);
    }

    public function storePdf(Agreement $agreement): Attachment
    {
        $person = $agreement->person;

        // Bewijs voor de persoon: in diens taal
        return App::withLocale(Locales::forPerson($person), fn () => $this->writePdf($agreement, $person));
    }

    protected function writePdf(Agreement $agreement, ?Person $person): Attachment
    {
        $title = e((string) ($agreement->template?->name ?? __('Agreement')));
        $html = '<html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:11pt;line-height:1.45;color:#222}h1{font-size:16pt}'
            .'.meta{margin-top:24px;border-top:1px solid #999;padding-top:10px;font-size:10pt}</style></head><body>'
            .'<h1>'.($agreement->document_hash ? __('Proof of signature: :name', ['name' => $title]) : $title).'</h1>'.$agreement->body
            .($agreement->document_hash ? '<p>'.e(__('Fingerprint (SHA-256) of the signed document:')).'<br><span style="font-family:DejaVu Sans Mono,monospace;font-size:9pt">'.$agreement->document_hash.'</span></p>'
                .'<p>Assets: '.e($agreement->linkedAssets()->orderBy('number')->pluck('number')->implode(', ')).'</p>' : '')
            .'<div class="meta"><p><strong>'.e(__('Signed by:')).'</strong> '.e((string) $agreement->signed_name).' ('.e((string) $person?->display_name).')<br>'
            .'<strong>'.e(__('Date and time:')).'</strong> '.$agreement->signed_at?->format('d-m-Y H:i').'<br>'
            .'<strong>'.e(__('Method:')).'</strong> '.($agreement->signed_via === 'paper'
                ? e(__('on paper (registered by :name)', ['name' => (string) User::find($agreement->signed_by_user_id)?->name]))
                : e(__('self-service portal, logged in as :login', ['login' => (string) ($person?->email ?: $person?->ssp_login)]))).'</p>'
            .($agreement->signature ? '<p><img src="'.$agreement->signature.'" style="max-width:260px;max-height:110px"></p>' : '')
            .'</div></body></html>';
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html);
        $pdf->render();
        $content = (string) $pdf->output();
        $name = ($agreement->document_hash ? __('Signing') : __('Agreement')).' '.Str::slug((string) $person?->display_name, ' ').' '.$agreement->signed_at?->format('Y-m-d').'.pdf';
        $path = "attachments/agreements/{$agreement->id}/".Str::uuid().'.pdf';
        Storage::disk('local')->put($path, $content);

        return $agreement->attachments()->create(['name' => $name, 'path' => $path, 'mime' => 'application/pdf', 'size' => strlen($content),
            'visible_to_caller' => true, 'uploaded_by' => $agreement->signed_by_user_id]);
    }
}
