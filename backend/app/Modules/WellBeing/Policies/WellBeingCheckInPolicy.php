<?php

namespace App\Modules\WellBeing\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Shared\Policies\OwnedResourcePolicy;
use Illuminate\Database\Eloquent\Model;

/**
 * Scheduled well-being check-ins are strictly private to the owning regular user.
 */
class WellBeingCheckInPolicy extends OwnedResourcePolicy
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
