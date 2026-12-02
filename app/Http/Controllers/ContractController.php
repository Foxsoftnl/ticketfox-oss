<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Contract;
use App\Models\LookupValue;
use App\Services\ContractService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/** Contracten: verlengen (venster met voorgestelde einddatum) en bijlagen. */
class ContractController extends Controller
{
    public function renew(Request $request, Contract $contract, ContractService $service): RedirectResponse
    {
        $this->authorizeWrite($request, $contract);
        $data = $request->validate(['end_date' => ['required', 'date']], [], ['end_date' => __('New end date')]);
        $to = CarbonImmutable::parse($data['end_date']);
        if ($contract->end_date && $to->lessThanOrEqualTo(CarbonImmutable::parse($contract->end_date->format('Y-m-d')))) {
            throw ValidationException::withMessages(['end_date' => __('Choose a date after the current end date (:date).', ['date' => $contract->end_date->format('d-m-Y')])]);
        }
        $service->renew($contract, $to, $request->user());

        return back()->with('success', __('Extended until :date.', ['date' => $to->format('d-m-Y')]));
    }

    public function storeAttachments(Request $request, Contract $contract): RedirectResponse
    {
        $this->authorizeWrite($request, $contract);
        $category = $request->validate(['category_id' => ['nullable', 'integer', Rule::exists('lookup_values', 'id')->where('list', 'contract_attachment_types')]])['category_id']
            ?? LookupValue::query()->list('contract_attachment_types')->active()->orderBy('position')->value('id');
        $request->validate([
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['file', 'max:'.AttachmentController::MAX_KB],
        ], ['files.*.max' => __('A file may be at most 25 MB.')]);
        foreach ($request->file('files') as $file) {
            $ext = Str::lower($file->getClientOriginalExtension());
            if (in_array($ext, AttachmentController::BLOCKED, true)) {
                throw ValidationException::withMessages(['files' => __('Files of type .:ext are not allowed.', ['ext' => $ext])]);
            }
            $name = Str::limit(trim(preg_replace('/[\x00-\x1F\/\\\\]/', '', $file->getClientOriginalName())) ?: __('attachment'), 200, '');
            $path = $file->storeAs("attachments/contracts/{$contract->id}", Str::uuid().($ext ? ".{$ext}" : ''), 'local');
            $contract->attachments()->create(['name' => $name, 'path' => $path, 'mime' => $file->getMimeType(), 'size' => $file->getSize(),
                'visible_to_caller' => false, 'uploaded_by' => $request->user()->id, 'category_id' => $category]);
        }
        $contract->touch();

        return back();
    }

    public function showAttachment(Request $request, Attachment $attachment): Response
    {
        $this->contractOf($attachment);
        abort_unless($request->user()->permits('contracts.contracts', 'read'), 403);

        return KnowledgeAttachmentController::send($request, $attachment);
    }

    /** Soort van een bijlage wijzigen (Contract, Factuur, Overig). */
    public function updateAttachment(Request $request, Attachment $attachment): RedirectResponse
    {
        $this->authorizeWrite($request, $this->contractOf($attachment));
        $attachment->forceFill($request->validate(['category_id' => ['required', 'integer', Rule::exists('lookup_values', 'id')->where('list', 'contract_attachment_types')]]))->save();

        return back();
    }

    public function destroyAttachment(Request $request, Attachment $attachment): RedirectResponse
    {
        $contract = $this->contractOf($attachment);
        $this->authorizeWrite($request, $contract);
        Storage::disk('local')->delete((string) $attachment->path);
        $attachment->delete();

        return back();
    }

    protected function authorizeWrite(Request $request, Contract $contract): void
    {
        abort_unless($request->user()->permits('contracts.contracts', 'write') && ! $contract->archived_at, 403);
    }

    protected function contractOf(Attachment $attachment): Contract
    {
        $owner = $attachment->attachable;
        abort_unless($owner instanceof Contract, 404);

        return $owner;
    }
}
