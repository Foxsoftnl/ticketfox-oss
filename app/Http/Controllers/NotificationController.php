<?php

namespace App\Http\Controllers;

use App\Models\OperatorNotification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = OperatorNotification::query()->where('user_id', $user->id)->with('actor')->latest('created_at')->latest('id');
        if ($request->query('filter') === 'ongelezen') {
            $query->whereNull('read_at');
        }

        return response()->json([
            'unread' => OperatorNotification::where('user_id', $user->id)->whereNull('read_at')->count(),
            'latest_id' => (int) OperatorNotification::where('user_id', $user->id)->max('id'),
            'items' => $request->boolean('alleen_aantal') ? [] : $query->limit(50)->get()->map(fn (OperatorNotification $n) => [
                'id' => $n->id, 'type' => $n->type, 'title' => $n->title, 'body' => $n->body, 'url' => $n->url,
                'ticket_id' => $n->ticket_id, 'read' => (bool) $n->read_at, 'actor' => $n->actor?->name,
                'at' => $n->created_at->toIso8601String(),
            ]),
            'preferences' => NotificationService::preferencesFor($user),
        ]);
    }

    public function read(Request $request, OperatorNotification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
        $notification->update(['read_at' => $request->boolean('ongelezen') ? null : now()]);

        return response()->json(['ok' => true]);
    }

    public function readAll(Request $request): JsonResponse
    {
        OperatorNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }

    /** Eén notificatie wissen (kruisje bij de notificatie). */
    public function destroy(Request $request, OperatorNotification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
        $notification->delete();

        return response()->json(['ok' => true]);
    }

    public function clear(Request $request): JsonResponse
    {
        OperatorNotification::where('user_id', $request->user()->id)->delete();

        return response()->json(['ok' => true]);
    }

    public function preferences(Request $request): JsonResponse
    {
        $data = $request->validate([
            'assigned' => ['boolean'], 'updated' => ['boolean'], 'group' => ['boolean'], 'mention' => ['boolean'], 'bookmark' => ['boolean'], 'browser' => ['boolean'],
        ]);
        $user = $request->user();
        $prefs = $user->preferences ?? [];
        if (! NotificationService::preferencesFor($user)['browser_allowed']) {
            unset($data['browser']); // niet toegestaan in deze omgeving; eigen keuze blijft bewaard voor later
        }
        // Alleen eigen keuzes opslaan (niet de standaardwaarden of wat de omgeving afdwingt)
        $prefs['notifications'] = array_merge($user->preference('notifications', []) ?? [], $data);
        $user->preferences = $prefs;
        $user->save();

        return response()->json(['preferences' => NotificationService::preferencesFor($user)]);
    }
}
