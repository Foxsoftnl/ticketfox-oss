<?php

namespace App\Http\Controllers;

use App\Models\Agreement;
use App\Models\AgreementTemplate;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Attachment;
use App\Services\AgreementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/** Overeenkomsten (behandelaar): uitreiken/innemen op de assetkaart, opnieuw versturen, op papier registreren en bijlagen. */
class AgreementController extends Controller
{
    public function __construct(protected AgreementService $agreements) {}

    protected function assignment(Request $request, Asset $asset, AssetAssignment $assignment): AssetAssignment
    {
        abort_unless($assignment->asset_id === $asset->id, 404);
        abort_unless($request->user()->permitsAnyAsset('write'), 403);

        return $assignment;
    }

    /** Uitreiken: bij Waarschuwen alleen met bevestigd=1 (de kaart vraagt het eerst), bij Verplicht pas na ondertekenen. */
    public function handOut(Request $request, Asset $asset, AssetAssignment $assignment): RedirectResponse
    {
        $r = $this->agreements->handOut($this->assignment($request, $asset, $assignment), $request->user(), $request->boolean('bevestigd'));
        if ($r['warning']) {
            throw ValidationException::withMessages(['handout' => $r['warning']]);
        }

        return back();
    }

    public function takeBack(Request $request, Asset $asset, AssetAssignment $assignment): RedirectResponse
    {
        $this->agreements->takeBack($this->assignment($request, $asset, $assignment), $request->user());

        return back();
    }

    public function resend(Request $request, Agreement $agreement): RedirectResponse
    {
        abort_unless($request->user()->permits('contracts.agreements', 'write'), 403);
        $this->agreements->resend($agreement, $request->user());

        return back()->with('success', __('The email has been sent again.'));
    }

    /** Ondertekend op papier: naam van wie tekende; upload de scan als bijlage. */
    public function paper(Request $request, Agreement $agreement): RedirectResponse
    {
        abort_unless($request->user()->permits('contracts.agreements', 'write'), 403);
        $data = $request->validate(['signed_name' => ['required', 'string', 'max:150']], [], ['signed_name' => __('Name of the signatory')]);
        $this->agreements->sign($agreement, $data['signed_name'], null, 'paper', $request->user());

        return back()->with('success', __('Recorded as signed on paper.'));
    }

    /** Ondertekende overeenkomst met de hand beëindigen. */
    public function end(Request $request, Agreement $agreement): RedirectResponse
    {
        abort_unless($request->user()->permits('contracts.agreements', 'write'), 403);
        $this->abortIfArchived($agreement);
        abort_unless($agreement->status === 'signed', 422, __('Only a signed agreement can be ended.'));
        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $agreement->update(['status' => 'ended', 'ended_at' => now()]);

        return back()->with('success', __('The agreement has been ended.'));
    }

    /** Beëindigde overeenkomst weer actief maken (status Ondertekend). */
    public function reopen(Request $request, Agreement $agreement): RedirectResponse
    {
        abort_unless($request->user()->permits('contracts.agreements', 'write'), 403);
        $this->abortIfArchived($agreement);
        abort_unless($agreement->status === 'ended' && $agreement->signed_at, 422, __('Only an ended, previously signed agreement can be reopened.'));
        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $agreement->update(['status' => 'signed', 'ended_at' => null]);

        return back()->with('success', __('The agreement is active again.'));
    }

    /** Pdf-bestand van een overeenkomstsjabloon uploaden (alleen pdf). */
    public function storeTemplatePdf(Request $request, AgreementTemplate $template): RedirectResponse
    {
        abort_unless($request->user()->permits('contracts.settings', 'write') && ! $template->archived_at, 403);
        $request->validate(['files' => ['required', 'array', 'max:1'], 'files.*' => ['file', 'mimes:pdf', 'max:'.AttachmentController::MAX_KB]],
            ['files.*.mimes' => __('Upload a PDF file.')]);
        foreach ($request->file('files') as $file) {
            $path = $file->storeAs("attachments/agreement-templates/{$template->id}", Str::uuid().'.pdf', 'local');
            $template->attachments()->create(['name' => Str::limit(trim(preg_replace('/[\x00-\x1F\/\\\\]/', '', $file->getClientOriginalName())) ?: 'overeenkomst.pdf', 200, ''),
                'path' => $path, 'mime' => 'application/pdf', 'size' => $file->getSize(), 'visible_to_caller' => false, 'uploaded_by' => $request->user()->id]);
        }

        return back();
    }

    public function showTemplatePdf(Request $request, Attachment $attachment): Response
    {
        abort_unless($attachment->attachable instanceof AgreementTemplate && $request->user()->permits('contracts.settings', 'read'), 404);

        return KnowledgeAttachmentController::send($request, $attachment);
    }

    public function destroyTemplatePdf(Request $request, Attachment $attachment): RedirectResponse
    {
        abort_unless($attachment->attachable instanceof AgreementTemplate && $request->user()->permits('contracts.settings', 'write'), 404);
        Storage::disk('local')->delete((string) $attachment->path);
        $attachment->delete();

        return back();
    }

    public function storeAttachments(Request $request, Agreement $agreement): RedirectResponse
    {
        abort_unless($request->user()->permits('contracts.agreements', 'write') && ! $agreement->archived_at, 403);
        $request->validate(['files' => ['required', 'array', 'max:10'], 'files.*' => ['file', 'max:'.AttachmentController::MAX_KB]]);
        foreach ($request->file('files') as $file) {
            $ext = Str::lower($file->getClientOriginalExtension());
            if (in_array($ext, AttachmentController::BLOCKED, true)) {
                throw ValidationException::withMessages(['files' => __('Files of type .:ext are not allowed.', ['ext' => $ext])]);
            }
            $path = $file->storeAs("attachments/agreements/{$agreement->id}", Str::uuid().($ext ? ".{$ext}" : ''), 'local');
            $agreement->attachments()->create(['name' => Str::limit(trim(preg_replace('/[\x00-\x1F\/\\\\]/', '', $file->getClientOriginalName())) ?: 'scan', 200, ''),
                'path' => $path, 'mime' => $file->getMimeType(), 'size' => $file->getSize(), 'visible_to_caller' => false, 'uploaded_by' => $request->user()->id]);
        }

        return back();
    }

    public function showAttachment(Request $request, Attachment $attachment): Response
    {
        abort_unless($attachment->attachable instanceof Agreement && $request->user()->permits('contracts.agreements', 'read'), 404);

        return KnowledgeAttachmentController::send($request, $attachment);
    }

    public function destroyAttachment(Request $request, Attachment $attachment): RedirectResponse
    {
        abort_unless($attachment->attachable instanceof Agreement && $request->user()->permits('contracts.agreements', 'write'), 404);
        Storage::disk('local')->delete((string) $attachment->path);
        $attachment->delete();

        return back();
    }
}
