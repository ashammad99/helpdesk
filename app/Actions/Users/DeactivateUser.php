<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Blocks a user from signing in. Nothing is deleted: their tickets, comments and audit history
 * stay as they are. Their open tickets go back to the queue and their sessions are ended.
 */
class DeactivateUser
{
    public function __construct(private readonly ReleaseAssignedTickets $releaseTickets) {}

    /**
     * @return int the number of tickets returned to the queue
     *
     * @throws AuthorizationException
     */
    public function handle(User $admin, User $user): int
    {
        Gate::forUser($admin)->authorize('deactivate', $user);

        return DB::transaction(function () use ($admin, $user): int {
            $user->forceFill(['is_active' => false, 'remember_token' => null])->save();

            $released = $this->releaseTickets->handle($admin, $user);

            // EnsureUserIsActive also signs them out on their next request; this ends it now.
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }

            return $released;
        });
    }
}
