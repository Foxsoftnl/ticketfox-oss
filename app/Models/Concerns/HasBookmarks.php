<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/** Bladwijzer (ster) op een kaart: wie hem volgt krijgt een notificatie als iemand anders hem bijwerkt. */
trait HasBookmarks
{
    public function bookmarkedBy(): MorphToMany
    {
        return $this->morphToMany(User::class, 'bookmarkable', 'bookmarks')->withPivot('created_at');
    }

    /** Ster aan/uit voor deze gebruiker. */
    public function toggleBookmark(User $user): bool
    {
        if ($this->bookmarkedBy()->whereKey($user->id)->exists()) {
            $this->bookmarkedBy()->detach($user->id);

            return false;
        }
        $this->bookmarkedBy()->attach($user->id, ['created_at' => now()]);

        return true;
    }
}
