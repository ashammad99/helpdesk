<?php

namespace App\Actions\Users;

use App\Enums\Locale;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Creates an account for someone. The account starts with a random, unknown password; the user
 * chooses their own through the emailed link, so admins never handle passwords.
 */
class CreateUser
{
    public function __construct(private readonly SendPasswordLink $sendPasswordLink) {}

    /**
     * @throws AuthorizationException
     */
    public function handle(User $admin, string $name, string $email, Role $role, Locale $locale, ?int $departmentId = null): User
    {
        Gate::forUser($admin)->authorize('create', User::class);

        $user = DB::transaction(function () use ($name, $email, $role, $locale, $departmentId): User {
            $user = new User([
                'name' => trim($name),
                'email' => Str::lower(trim($email)),
                'password' => Str::random(64),
            ]);
            $user->forceFill([
                'locale' => $locale,
                'department_id' => $departmentId,
                'is_active' => true,
            ])->save();

            $user->assignPrimaryRole($role);

            return $user;
        });

        $this->sendPasswordLink->handle($admin, $user);

        return $user;
    }
}
