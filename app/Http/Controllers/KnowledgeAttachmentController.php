<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\KnowledgeItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bijlagen bij kennisitems (bv. een pdf-handleiding). Behandelaars beheren ze op de kaart;
 * aanmelders kunnen ze downloaden als het kennisitem in de selfserviceportal staat (zie PortalController).
 */
class KnowledgeAttachmentController extends Controller
{
    public function store(Request $request, KnowledgeItem $item): RedirectResponse
    {
        abort_unless($request->user()->permits('knowledge.items', 'write') && ! $item->archived_at, 403);
        $request->validate([
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['file', 'max:'.AttachmentController::MAX_KB],
        ], ['files.*.max' => __('A file may be at most 25 MB.')]);

        $names = [];
        foreach ($request->file('files') as $file) {
            $ext = Str::lower($file->getClientOriginalExtension());
            if (in_array($ext, AttachmentController::BLOCKED, true)) {
                throw ValidationException::withMessages(['files' => __('Files of type .:ext are not allowed.', ['ext' => $ext])]);
            }
            $name = Str::limit(trim(preg_replace('/[\x00-\x1F\/\\\\]/', '', $file->getClientOriginalName())) ?: __('attachment'), 200, '');
            $path = $file->storeAs("attachments/knowledge/{$item->id}", Str::uuid().($ext ? ".{$ext}" : ''), 'local');
            $item->attachments()->create([
                'name' => $name, 'path' => $path, 'mime' => $file->getMimeType(), 'size' => $file->getSize(),
                'visible_to_caller' => true, 'uploaded_by' => $request->user()->id,
            ]);
            $names[] = $name;
        }
        $item->forceFill(['updated_by' => $request->user()->id])->touch();

        return back();
    }

    public function show(Request $request, Attachment $attachment): Response
    {
        $this->itemOf($attachment);
        abort_unless($request->user()->permits('knowledge.items', 'read'), 403);

        return self::send($request, $attachment);
    }

    public function destroy(Request $request, Attachment $attachment): RedirectResponse
    {
        $item = $this->itemOf($attachment);
        abort_unless($request->user()->permits('knowledge.items', 'write') && ! $item->archived_at, 403);
        Storage::disk('local')->delete((string) $attachment->path);
        $attachment->delete();
        $item->forceFill(['updated_by' => $request->user()->id])->touch();

        return back();
    }

    /** Pdf's en afbeeldingen in de browser tonen (?bekijken=1), al het andere downloaden; nooit laten raden wat het is. */
    public static function send(Request $request, Attachment $attachment): Response
    {
        abort_unless($attachment->path && Storage::disk('local')->exists($attachment->path), 404);
        $inline = $request->boolean('bekijken') && preg_match('#^(image/(png|jpe?g|gif|webp)|application/pdf)$#', (string) $attachment->mime);
        $headers = ['X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "sandbox; default-src 'none'; img-src 'self'; style-src 'unsafe-inline'"];

        return $inline
            ? Storage::disk('local')->response($attachment->path, $attachment->name, ['Content-Type' => $attachment->mime] + $headers)
            : Storage::disk('local')->download($attachment->path, $attachment->name, $headers);
    }

    protected function itemOf(Attachment $attachment): KnowledgeItem
    {
        $owner = $attachment->attachable;
        abort_unless($owner instanceof KnowledgeItem, 404);

        return $owner;
    }
}
