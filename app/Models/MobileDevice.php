<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

/** Apparaat van een behandelaar in TicketFox Mobiel: eigen (blijft ingelogd, pincode) of gedeeld (uitloggen bij niet gebruiken). */
class MobileDevice extends Model
{
    public const COOKIE = 'tf_device';

    protected $fillable = ['user_id', 'token_hash', 'kind', 'pin_hash', 'failed_attempts', 'name', 'last_used_at'];

    protected $hidden = ['token_hash', 'pin_hash'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Het apparaat van dit verzoek (cookie) voor deze behandelaar. */
    public static function current(Request $request): ?self
    {
        $token = (string) $request->cookie(self::COOKIE, '');
        $user = $request->user();
        if ($token === '' || ! $user instanceof User) {
            return null;
        }

        return self::query()->where('token_hash', hash('sha256', $token))->where('user_id', $user->id)->first();
    }

    public function isPrivate(): bool
    {
        return $this->kind === 'private';
    }
}
