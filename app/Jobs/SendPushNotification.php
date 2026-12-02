<?php

namespace App\Jobs;

use App\Models\OperatorNotification;
use App\Models\PushSubscription;
use App\Models\User;
use App\Support\Duty;
use App\Support\Modules;
use App\Support\SettingsSchema;
use App\Support\WebPushKeys;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

/**
 * Notificatie (belletje) ook als pushmelding naar de telefoons/tablets van de behandelaar.
 * Standaard alleen als hij nu dienst heeft op het planbord (aanwezige rol); dat kan hij in de app uitzetten.
 */
class SendPushNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    /** @param  bool  $force  testbericht: ook buiten de dienst */
    public function __construct(public int $notificationId, public bool $force = false) {}

    public function handle(): void
    {
        $n = OperatorNotification::query()->with('user')->find($this->notificationId);
        $user = $n?->user;
        if (! $user || ! Modules::enabled('mobile') || ! (SettingsSchema::values('takennotificaties')['push'] ?? true)) {
            return;
        }
        $subs = PushSubscription::query()->where('user_id', $user->id)->get();
        if ($subs->isEmpty() || (! $this->force && ! self::wanted($user))) {
            return;
        }

        $keys = WebPushKeys::get();
        $push = new WebPush(['VAPID' => [
            'subject' => tenant() ? tenant()->url('/') : (string) config('app.url'),
            'publicKey' => $keys['publicKey'], 'privateKey' => $keys['privateKey'],
        ]], ['TTL' => 3600, 'urgency' => 'high']);
        $payload = json_encode([
            'title' => Str::limit((string) $n->title, 120),
            'body' => Str::limit(strip_tags((string) $n->body), 200),
            // In de app openen (melding of asset), anders de werkplek
            'url' => $n->ticket_id ? '/m/meldingen/'.$n->ticket_id : (preg_match('#^/(meldingen|assets)/(\d+)#', (string) $n->url, $m) ? "/m/{$m[1]}/{$m[2]}" : ($n->url ?: '/m')),
            'tag' => 'tf-'.($n->ticket_id ? 'm'.$n->ticket_id : $n->id),
        ]);
        foreach ($subs as $s) {
            $push->queueNotification(Subscription::create(['endpoint' => $s->endpoint, 'publicKey' => $s->p256dh, 'authToken' => $s->auth]), $payload);
        }
        try {
            foreach ($push->flush() as $report) {
                $hash = hash('sha256', $report->getEndpoint());
                if ($report->isSubscriptionExpired()) {
                    PushSubscription::query()->where('endpoint_hash', $hash)->delete();
                } elseif ($report->isSuccess()) {
                    PushSubscription::query()->where('endpoint_hash', $hash)->update(['last_sent_at' => now()]);
                } else {
                    Log::info('Pushmelding niet afgeleverd: '.$report->getReason());
                }
            }
        } catch (Throwable $e) {
            Log::warning('Pushmelding mislukt: '.$e->getMessage());
        }
    }

    /** Wil deze behandelaar nu een pushmelding? Standaard alleen tijdens een aanwezige dienst. */
    public static function wanted(User $user): bool
    {
        $prefs = (array) $user->preference('push', []);

        return ! ($prefs['shift_only'] ?? true) || Duty::onDuty($user);
    }
}
