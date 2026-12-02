<?php

namespace App\Support;

/** Instellingen → Mobiele app (wat de app toestaat naast de rechten van de behandelaar). */
class MobileSettings
{
    /** @return array<string, mixed> */
    public static function get(): array
    {
        $v = SettingsSchema::values('mobiel');

        return array_merge($v, [
            // Aan/uit staat bij Instellingen → Functies
            'enabled' => Modules::enabled('mobile'),
            'lock_minutes' => max(1, (int) ($v['lock_minutes'] ?? 15)),
            'shared_minutes' => max(5, (int) ($v['shared_minutes'] ?? 30)),
        ]);
    }

    public static function on(string $key): bool
    {
        $s = self::get();

        return $s['enabled'] && (bool) ($s[$key] ?? false);
    }
}
