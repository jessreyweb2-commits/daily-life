<?php

namespace App\Modules\WellBeing\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Shared\Policies\OwnedResourcePolicy;
use Illuminate\Database\Eloquent\Model;

/**
 * Mood and mood-note data is strictly private: only the owning regular user may read or write it.
 */
class MoodEntryPolicy extends OwnedResourcePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === Role::User;
    }

    public function view(User $user, Model $model): bool
    {
        return $user->role === Role::User && $this->owns($user, $model);
    }
}
