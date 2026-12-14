<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;

/**
 * Emails a user a link to choose a password: used for new accounts (public registration is
 * disabled, so admins create them) and when an admin resends it.
 */
class SendPasswordLink
{
    /**
     * @throws AuthorizationException
     */
    public function handle(User $admin, User $user): void
    {
        Gate::forUser($admin)->authorize('update', $user);

        $this->send($user);
    }

    /**
     * Sends the link without an authorization check: only for already-authorized callers and the
     * `users:create-admin` console command, which runs before any admin exists.
     */
    public function send(User $user): void
    {
        Password::broker()->sendResetLink(['email' => $user->email]);
    }
}
