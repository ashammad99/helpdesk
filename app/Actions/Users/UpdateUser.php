<?php

namespace App\Actions\Users;

use App\Enums\Locale;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class UpdateUser
{
    /**
     * @throws AuthorizationException
     */
    public function handle(User $admin, User $user, string $name, string $email, Locale $locale, ?int $departmentId = null): void
    {
        Gate::forUser($admin)->authorize('update', $user);

        $user->forceFill([
            'name' => trim($name),
            'email' => Str::lower(trim($email)),
            'locale' => $locale,
            'department_id' => $departmentId,
        ])->save();
    }
}
