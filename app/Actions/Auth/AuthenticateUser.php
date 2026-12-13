<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

/**
 * Fortify login callback (used for both password and two-factor logins).
 *
 * Unknown e-mail or wrong password returns null, so Fortify shows its generic "credentials do not
 * match" error and accounts cannot be enumerated. Only someone who knows the correct password of a
 * deactivated account is told that it has been deactivated.
 */
class AuthenticateUser
{
    /**
     * @throws ValidationException
     */
    public function __invoke(Request $request): ?User
    {
        $user = User::query()->where('email', $request->string(Fortify::username())->toString())->first();

        if ($user === null || ! Hash::check($request->string('password')->toString(), $user->password)) {
            return null;
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                Fortify::username() => trans('auth.inactive'),
            ]);
        }

        return $user;
    }
}
