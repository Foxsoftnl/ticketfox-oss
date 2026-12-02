<?php

namespace App\Support;

use App\Models\Setting;
use Minishlink\WebPush\VAPID;

/** Sleutels voor Web Push (VAPID), per omgeving één keer aangemaakt en bewaard in de instellingen. */
class WebPushKeys
{
    /** @return array{publicKey: string, privateKey: string} */
    public static function get(): array
    {
        $keys = (array) Setting::get('push.vapid', []);
        if (empty($keys['publicKey']) || empty($keys['privateKey'])) {
            $keys = VAPID::createVapidKeys();
            Setting::put('push.vapid', $keys);
        }

        return ['publicKey' => (string) $keys['publicKey'], 'privateKey' => (string) $keys['privateKey']];
    }
}
