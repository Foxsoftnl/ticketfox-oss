<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\User;
use App\Support\EmailPreview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bijlagen bij meldingen (tabblad Bijlagen → Documenten, en het paperclipje in een actie).
 * Bestanden staan op de tenant-schijf onder een willekeurige naam; downloaden altijd via deze controller met rechtencheck.
 */
class AttachmentController extends Controller
{
    public const MAX_KB = 25 * 1024;

    /** Uitvoerbare bestanden weigeren we (zoals de meeste servicedesks). */
    public const BLOCKED = ['exe', 'bat', 'cmd', 'com', 'scr', 'msi', 'ps1', 'vbs', 'vbe', 'jse', 'wsf', 'jar', 'sh', 'dll', 'cpl', 'reg', 'lnk', 'hta', 'app', 'pif'];

    protected function authorizeTicket(Request $request, Ticket $ticket, string $action): void
    {
        abort_unless($request->user()->permits($ticket->line === 2 ? 'tickets.second_line' : 'tickets.first_line', $action), 403);
    }

    public function store(Request $request, Ticket $ticket): RedirectResponse|JsonResponse
    {
        $this->authorizeTicket($request, $ticket, 'write');
        $data = $request->validate([
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['file', 'max:'.self::MAX_KB],
            'visible' => ['boolean'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], ['files.*.max' => __('A file may be at most 25 MB.')]);

        $user = $request->user();
        $revBefore = $ticket->updated_at?->getTimestamp();
        $names = [];
        $created = [];
        foreach ($request->file('files') as $file) {
            $ext = Str::lower($file->getClientOriginalExtension());
            if (in_array($ext, self::BLOCKED, true)) {
                throw ValidationException::withMessages(['files' => __('Files of type .:ext are not allowed.', ['ext' => $ext])]);
            }
            $name = Str::limit(trim(preg_replace('/[\x00-\x1F\/\\\\]/', '', $file->getClientOriginalName())) ?: __('attachment'), 200, '');
            $path = $file->storeAs("attachments/tickets/{$ticket->id}", Str::uuid().($ext ? ".{$ext}" : ''), 'local');
            $created[] = $ticket->attachments()->create([
                'name' => $name, 'path' => $path, 'mime' => $file->getMimeType(), 'size' => $file->getSize(),
                'description' => $data['description'] ?? null, 'visible_to_caller' => $data['visible'] ?? true, 'uploaded_by' => $user->id,
            ]);
            $names[] = $name;
        }
        $ticket->history()->create(['user_id' => $user->id, 'field' => 'bijlage', 'old' => null, 'new' => implode(', ', $names)]);
        $ticket->forceFill(['updated_by' => $user->id])->touch();

        // Paperclip in de actie-editor: JSON terug zodat er links in de tekst gezet kunnen worden
        if ($request->wantsJson()) {
            $response = response()->json(collect($created)->map(fn (Attachment $a) => ['id' => $a->id, 'name' => $a->name, 'url' => '/bijlagen/'.$a->id])->all());
            // Eigen wijziging: had het tabblad de laatste versie, dan krijgt het de nieuwe versie terug (geen "gewijzigd door een ander")
            if ($revBefore && (int) $request->header('X-TF-Rev') === $revBefore) {
                $response->headers->set('X-TF-Rev-New', (string) $ticket->fresh()->updated_at->getTimestamp());
            }

            return $response;
        }

        return back();
    }

    public function link(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeTicket($request, $ticket, 'write');
        $data = $request->validate([
            'url' => ['required', 'url:http,https', 'max:2000'],
            'name' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $ticket->attachments()->create([
            'name' => $data['name'] ?: parse_url($data['url'], PHP_URL_HOST), 'url' => $data['url'],
            'description' => $data['description'] ?? null, 'uploaded_by' => $request->user()->id,
        ]);
        $ticket->history()->create(['user_id' => $request->user()->id, 'field' => 'bijlage', 'old' => null, 'new' => $data['url']]);
        $ticket->forceFill(['updated_by' => $request->user()->id])->touch();

        return back();
    }

    /**
     * Plakken of slepen in een nieuwe melding (nog geen nummer): bestand tijdelijk bewaren en direct een voorbeeld
     * geven; bij opslaan van de melding koppelt adoptStaged() het aan de melding en zet de links in de tekst om.
     */
    public function stage(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->permits('tickets.first_line', 'create') || $user->permits('tickets.second_line', 'create'), 403);
        $request->validate(['files' => ['required', 'array', 'max:20'], 'files.*' => ['file', 'max:'.self::MAX_KB]],
            ['files.*.max' => __('A file may be at most 25 MB.')]);
        // Oude tijdelijke bestanden van deze behandelaar opruimen (melding nooit opgeslagen)
        foreach (Storage::disk('local')->files("attachments/staged/{$user->id}") as $old) {
            if (Storage::disk('local')->lastModified($old) < now()->subDay()->getTimestamp()) {
                Storage::disk('local')->delete($old);
            }
        }
        $out = [];
        foreach ($request->file('files') as $file) {
            $ext = Str::lower($file->getClientOriginalExtension());
            if (in_array($ext, self::BLOCKED, true)) {
                throw ValidationException::withMessages(['files' => __('Files of type .:ext are not allowed.', ['ext' => $ext])]);
            }
            $id = (string) Str::uuid();
            $name = Str::limit(trim(preg_replace('/[\x00-\x1F\/\\\\]/', '', $file->getClientOriginalName())) ?: __('attachment'), 200, '');
            $path = $file->storeAs("attachments/staged/{$user->id}", $id.($ext ? ".{$ext}" : ''), 'local');
            Cache::put(self::stagedKey($id), ['path' => $path, 'name' => $name, 'mime' => $file->getMimeType(), 'size' => $file->getSize(), 'user' => $user->id], now()->addDay());
            $out[] = ['id' => $id, 'name' => $name, 'url' => "/bijlagen/tijdelijk/{$id}"];
        }

        return response()->json($out);
    }

    /** Voorbeeld van een tijdelijk bestand (alleen voor wie het uploadde). */
    public function showStaged(Request $request, string $id): Response
    {
        $m = Cache::get(self::stagedKey($id));
        abort_unless($m && (int) $m['user'] === (int) $request->user()->id && Storage::disk('local')->exists($m['path']), 404);

        return Storage::disk('local')->response($m['path'], $m['name'], ['Content-Type' => $m['mime']]);
    }

    /**
     * Tijdelijke bestanden aan een net aangemaakte melding koppelen: de genoemde id's (bv. "Als bijlage") en alle
     * /bijlagen/tijdelijk/{id}-links in de tekst. Links in verzoek en actie worden omgezet naar de echte bijlage.
     *
     * @param  list<string>  $ids
     */
    public static function adoptStaged(Ticket $ticket, User $user, array $ids, bool $visible = true): void
    {
        $actions = $ticket->actions()->get(['id', 'body']);
        foreach ($actions as $a) {
            preg_match_all('#/bijlagen/tijdelijk/([0-9a-f-]{36})#', (string) $a->body, $m);
            $ids = [...$ids, ...$m[1]];
        }
        $map = [];
        $names = [];
        foreach (array_unique(array_filter($ids, fn ($id) => is_string($id) && preg_match('/^[0-9a-f-]{36}$/', $id))) as $id) {
            $m = Cache::pull(self::stagedKey($id));
            if (! $m || (int) $m['user'] !== (int) $user->id || ! Storage::disk('local')->exists($m['path'])) {
                continue;
            }
            $path = "attachments/tickets/{$ticket->id}/".basename($m['path']);
            Storage::disk('local')->move($m['path'], $path);
            $att = $ticket->attachments()->create(['name' => $m['name'], 'path' => $path, 'mime' => $m['mime'], 'size' => $m['size'],
                'visible_to_caller' => $visible, 'uploaded_by' => $user->id]);
            $map["/bijlagen/tijdelijk/{$id}"] = "/bijlagen/{$att->id}";
            $names[] = $m['name'];
        }
        if (! $map) {
            return;
        }
        foreach ($actions as $a) {
            $body = strtr((string) $a->body, $map);
            if ($body !== $a->body) {
                $a->forceFill(['body' => $body])->saveQuietly();
            }
        }
        $ticket->history()->create(['user_id' => $user->id, 'field' => 'bijlage', 'old' => null, 'new' => implode(', ', $names)]);
    }

    protected static function stagedKey(string $id): string
    {
        return 'staged-attachment:'.(tenant('id') ?? 'central').':'.$id;
    }

    public function show(Request $request, Attachment $attachment): Response
    {
        $ticket = $this->ticketOf($attachment);
        $this->authorizeTicket($request, $ticket, 'read');
        if ($attachment->isUrl()) {
            return redirect()->away($attachment->url);
        }
        abort_unless($attachment->path && Storage::disk('local')->exists($attachment->path), 404);

        [$inline, $headers] = self::delivery($request, (string) $attachment->mime);

        return $inline
            ? Storage::disk('local')->response($attachment->path, $attachment->name, ['Content-Type' => $attachment->mime] + $headers)
            : Storage::disk('local')->download($attachment->path, $attachment->name, $headers);
    }

    /**
     * Bekijken in het venster: afbeeldingen, pdf, video en audio; al het andere downloaden (nooit laten "raden" wat het is).
     * Pdf-weergave van de browser werkt niet in een sandbox; voor de rest wel de strenge sandbox.
     *
     * @return array{0: bool, 1: array<string, string>}
     */
    protected static function delivery(Request $request, string $mime): array
    {
        $inline = $request->boolean('bekijken') && preg_match('#^(image/(png|jpe?g|gif|webp)|application/pdf|video/(mp4|webm|quicktime)|audio/(mpeg|mp4|wav|x-wav|ogg|webm))$#', $mime);

        return [(bool) $inline, ['X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => $mime === 'application/pdf' && $inline
            ? "default-src 'none'; object-src 'self'; plugin-types application/pdf"
            : "sandbox; default-src 'none'; img-src 'self'; media-src 'self'; style-src 'unsafe-inline'"]];
    }

    /** Originele e-mail (.eml): koppen, opgeschoonde inhoud en bijlagen voor het bestandsvenster. */
    public function email(Request $request, Attachment $attachment): JsonResponse
    {
        $raw = $this->emailRaw($request, $attachment);

        return response()->json(EmailPreview::data($raw, "/bijlagen/{$attachment->id}/email") ?? abort(422, __('This email could not be read.')));
    }

    /** Eén bijlage uit de originele e-mail (bekijken of downloaden, zoals gewone bijlagen). */
    public function emailPart(Request $request, Attachment $attachment, int $index): Response
    {
        [$name, $mime, $content] = EmailPreview::part($this->emailRaw($request, $attachment), $index) ?? abort(404);
        abort_if(in_array(mb_strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::BLOCKED, true) && $request->boolean('bekijken'), 404);
        [$inline, $headers] = self::delivery($request, $mime);

        return response($content, 200, [
            'Content-Type' => $inline ? $mime : 'application/octet-stream',
            'Content-Disposition' => HeaderUtils::makeDisposition($inline ? 'inline' : 'attachment', str_replace(['/', '\\'], '_', $name), preg_replace('/[^\x20-\x7e]|[\/\\\\%"]/', '_', Str::ascii($name)) ?: 'bijlage'),
        ] + $headers);
    }

    protected function emailRaw(Request $request, Attachment $attachment): string
    {
        $this->authorizeTicket($request, $this->ticketOf($attachment), 'read');
        abort_unless($attachment->mime === 'message/rfc822' && $attachment->path && Storage::disk('local')->exists($attachment->path), 404);

        return (string) Storage::disk('local')->get($attachment->path);
    }

    public function update(Request $request, Attachment $attachment): RedirectResponse
    {
        $ticket = $this->ticketOf($attachment);
        $this->authorizeTicket($request, $ticket, 'write');
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'visible' => ['sometimes', 'boolean'],
            'flagged' => ['sometimes', 'boolean'],
        ]);
        if (array_key_exists('visible', $data)) {
            $data['visible_to_caller'] = $data['visible'];
            unset($data['visible']);
        }
        $attachment->update($data);

        return back();
    }

    public function destroy(Request $request, Attachment $attachment): RedirectResponse
    {
        $ticket = $this->ticketOf($attachment);
        $this->authorizeTicket($request, $ticket, 'write');
        $ticket->history()->create(['user_id' => $request->user()->id, 'field' => 'bijlage', 'old' => $attachment->name, 'new' => null]);
        $attachment->delete();
        $ticket->forceFill(['updated_by' => $request->user()->id])->touch();

        return back();
    }

    protected function ticketOf(Attachment $attachment): Ticket
    {
        $owner = $attachment->attachable;
        abort_unless($owner instanceof Ticket, 404);

        return $owner;
    }
}
