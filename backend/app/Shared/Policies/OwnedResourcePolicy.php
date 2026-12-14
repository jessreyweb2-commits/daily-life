<?php

namespace App\Shared\Policies;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Base policy for records personally owned by a user.
 *
 * Administrators are intentionally read-only: they may inspect records for
 * verification and reporting, but every write ability is denied in `before`.
 * Future planner policies should extend this class and call `owns()`.
 */
abstract class OwnedResourcePolicy
{
    /**
     * @var list<string>
     */
    protected array $writeAbilities = [
        'create',
        'update',
        'delete',
        'restore',
        'forceDelete',
    ];

    public function before(User $user, string $ability): ?bool
    {
        if ($user->role === Role::Admin && in_array($ability, $this->writeAbilities, true)) {
            return false;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Model $model): bool
    {
        return $user->role === Role::Admin || $this->owns($user, $model);
    }

    public function create(User $user): bool
    {
        return $user->role === Role::User;
    }

    public function update(User $user, Model $model): bool
    {
        return $user->role === Role::User && $this->owns($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->role === Role::User && $this->owns($user, $model);
    }

    public function restore(User $user, Model $model): bool
    {
        return $this->update($user, $model);
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return $this->delete($user, $model);
    }

    protected function owns(User $user, Model $model): bool
    {
        return (int) $model->getAttribute('user_id') === $user->id;
    }
}
