<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

class ReactivateUser
{
    /**
     * @throws AuthorizationException
     */
    public function handle(User $admin, User $user): void
    {
        Gate::forUser($admin)->authorize('reactivate', $user);

        $user->forceFill(['is_active' => true])->save();
    }
}
