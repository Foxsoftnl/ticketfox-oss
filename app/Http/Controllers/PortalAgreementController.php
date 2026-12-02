<?php

namespace App\Http\Controllers;

use App\Models\Agreement;
use App\Models\Attachment;
use App\Services\AgreementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/** Selfserviceportal: eigen overeenkomsten lezen en ondertekenen (akkoord, naam, eventueel handtekening). */
class PortalAgreementController extends PortalController
{
    protected function mine(Request $request, Agreement $agreement): Agreement
    {
        abort_unless((int) $agreement->person_id === (int) $this->me($request)->id && ! $agreement->archived_at, 404);

        return $agreement;
    }

    public function agreementList(Request $request): Response
    {
        $p = $this->me($request);

        return Inertia::render('portaal/overeenkomsten', $this->shared($request) + [
            'agreements' => Agreement::query()->active()->where('person_id', $p->id)->with('template', 'attachments')->latest('id')->get()->map(fn (Agreement $a) => [
                'id' => $a->id, 'title' => $a->template?->name ?? __('Agreement'), 'status' => $a->status, 'status_label' => $a->statusLabel(),
                'assets' => $a->linkedAssets()->orderBy('number')->pluck('number')->implode(', '), 'signed_at' => $a->signed_at?->format('d-m-Y H:i'),
                'pdf' => ($f = $a->attachments->firstWhere('mime', 'application/pdf')) ? "/portaal/overeenkomsten/{$a->id}/pdf/{$f->id}" : null,
            ])->values()->all(),
        ]);
    }

    public function agreementShow(Request $request, Agreement $agreement): Response
    {
        $a = $this->mine($request, $agreement);

        return Inertia::render('portaal/overeenkomst', $this->shared($request) + [
            'agreement' => ['id' => $a->id, 'title' => $a->template?->name ?? __('Agreement'), 'status' => $a->status, 'status_label' => $a->statusLabel(),
                'body' => app(AgreementService::class)->render($a), 'signed_at' => $a->signed_at?->format('d-m-Y H:i'), 'signed_name' => $a->signed_name,
                'signed_via' => $a->signed_via,
                'pdf_url' => ($a->document_hash || ($a->status === 'to_sign' && $a->template?->pdf())) ? "/portaal/overeenkomsten/{$a->id}/document" : null,
                'document_hash' => $a->document_hash,
                // Handtekening alleen als afbeelding (data-URL van het tekenvlak)
                'signature' => is_string($a->signature) && str_starts_with($a->signature, 'data:image/') ? $a->signature : null],
        ]);
    }

    public function agreementSign(Request $request, Agreement $agreement): RedirectResponse
    {
        $a = $this->mine($request, $agreement);
        $data = $request->validate([
            'agree' => ['accepted'],
            'name' => ['required', 'string', 'max:150'],
            'signature' => ['nullable', 'string', 'max:400000'],
        ], ['agree.accepted' => __('Tick the box to confirm that you agree.'), 'name.required' => __('Type your name.')]);
        app(AgreementService::class)->sign($a, $data['name'], $data['signature'] ?? null, 'portal');

        return redirect('/portaal/overeenkomsten')->with('success', __('Thank you, the agreement has been signed.'));
    }

    /** Het document van een pdf-overeenkomst in de viewer: vóór ondertekenen het sjabloon, daarna de bewaarde kopie. */
    public function agreementDocument(Request $request, Agreement $agreement): HttpResponse
    {
        $a = $this->mine($request, $agreement);
        $file = $a->document_hash
            ? $a->attachments()->where('mime', 'application/pdf')->where('name', 'not like', 'Ondertekening %')->oldest('id')->first()
            : $a->template?->pdf();
        abort_unless($file, 404);

        return response()->file(Storage::disk('local')->path((string) $file->path), ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.addslashes($file->name).'"']);
    }

    public function agreementPdf(Request $request, Agreement $agreement, Attachment $attachment): HttpResponse
    {
        $a = $this->mine($request, $agreement);
        abort_unless($attachment->attachable_type === Agreement::class && (int) $attachment->attachable_id === $a->id && $attachment->mime === 'application/pdf', 404);

        return KnowledgeAttachmentController::send($request, $attachment);
    }
}
