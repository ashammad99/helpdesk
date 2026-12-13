<?php

namespace App\Policies;

use App\Models\User;

/**
 * User management is admin-only. Users are never deleted (their tickets and history must remain):
 * they are deactivated instead. Admins cannot deactivate themselves or change their own role,
 * so the system can never be left without an active admin by accident.
 */
class UserPolicy
{
    public function before(User $user): ?bool
    {
        return $user->is_active ? null : false;
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function changeRole(User $user, User $model): bool
    {
        return $user->isAdmin() && ! $user->is($model);
    }

    public function deactivate(User $user, User $model): bool
    {
        return $user->isAdmin() && ! $user->is($model) && $model->is_active;
    }

    public function reactivate(User $user, User $model): bool
    {
        return $user->isAdmin() && ! $model->is_active;
    }

    public function delete(User $user, User $model): bool
    {
        return false;
    }
}
