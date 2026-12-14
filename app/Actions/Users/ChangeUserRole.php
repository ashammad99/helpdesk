<?php

namespace App\Actions\Users;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Gives a user exactly one role. Someone who stops being staff hands back their open tickets.
 * Admins cannot change their own role (UserPolicy), so there is always an admin left.
 */
class ChangeUserRole
{
    public function __construct(private readonly ReleaseAssignedTickets $releaseTickets) {}

    /**
     * @throws AuthorizationException
     */
    public function handle(User $admin, User $user, Role $role): void
    {
        Gate::forUser($admin)->authorize('changeRole', $user);

        if ($user->primaryRole() === $role) {
            return;
        }

        DB::transaction(function () use ($admin, $user, $role): void {
            $user->assignPrimaryRole($role);

            if (! $role->isStaff()) {
                $this->releaseTickets->handle($admin, $user);
            }
        });
    }
}
