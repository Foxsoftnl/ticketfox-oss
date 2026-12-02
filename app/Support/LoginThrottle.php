<?php

namespace App\Support;

use App\Models\Person;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Mislukte inlogpogingen per account: na X mislukte pogingen is het account een paar minuten geblokkeerd.
 * Behandelaar en selfserviceportal delen dezelfde teller, want het is hetzelfde account (Instellingen → Inloginstellingen).
 * Op de persoons- en behandelaarskaart kan een beheerder de pogingen resetten.
 */
class LoginThrottle
{
    /** @return array{max: int, minutes: int} */
    public static function settings(): array
    {
        $s = tenant() ? SettingsSchema::values('inloggen') : [];

        return ['max' => max(3, (int) ($s['max_attempts'] ?? 5)), 'minutes' => max(1, (int) ($s['lockout_minutes'] ?? 3))];
    }

    public static function key(string $login): string
    {
        return 'login-block:'.(tenant('id') ?? 'central').':'.Str::lower(trim($login));
    }

    /** Seconden tot de blokkade voorbij is (null = niet geblokkeerd). */
    public static function blockedFor(string $login): ?int
    {
        if (trim($login) === '') {
            return null;
        }
        $key = self::key($login);

        return RateLimiter::tooManyAttempts($key, self::settings()['max']) ? max(1, RateLimiter::availableIn($key)) : null;
    }

    public static function hit(string $login): void
    {
        RateLimiter::hit(self::key($login), self::settings()['minutes'] * 60);
    }

    public static function clear(string $login): void
    {
        RateLimiter::clear(self::key($login));
    }

    public static function message(int $seconds): string
    {
        $min = (int) ceil($seconds / 60);

        return trans_choice('Too many failed login attempts. Try again in :count minute, or ask the service desk to reset your login attempts.|Too many failed login attempts. Try again in :count minutes, or ask the service desk to reset your login attempts.', $min);
    }

    /** Alle inlognamen van een account (behandelaar + gekoppelde persoon). @return list<string> */
    public static function identifiers(?User $user, ?Person $person): array
    {
        $person ??= $user?->person;
        $user ??= $person?->operator;

        return array_values(array_unique(array_filter(array_map(fn ($v) => Str::lower(trim((string) $v)), [
            $user?->email, $person?->number, $person?->ssp_login, $person?->email,
        ]))));
    }

    /** Hoe lang dit account nog geblokkeerd is (langste van alle inlognamen), in seconden. */
    public static function accountBlockedFor(?User $user, ?Person $person): ?int
    {
        $max = null;
        foreach (self::identifiers($user, $person) as $login) {
            $s = self::blockedFor($login);
            $max = $s !== null ? max($max ?? 0, $s) : $max;
        }

        return $max;
    }

    /** Pogingen van dit account resetten (alle inlognamen, behandelaar én portaal). */
    public static function reset(?User $user, ?Person $person): void
    {
        foreach (self::identifiers($user, $person) as $login) {
            self::clear($login);
        }
    }
}
