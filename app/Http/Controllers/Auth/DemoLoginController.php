<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * One-click sign-in for the demo accounts (config app.demo_accounts). Only exists while
 * DEMO_MODE is on: otherwise every request gets a 404, as if the route did not exist.
 * It can only open those configured accounts, and only while they are active and still
 * have the matching role.
 */
class DemoLoginController extends Controller
{
    public function __invoke(Request $request, string $role): RedirectResponse
    {
        abort_unless(config('app.demo_mode'), 404);

        $role = Role::tryFrom($role);
        $email = $role ? config("app.demo_accounts.{$role->value}") : null;
        abort_unless(is_string($email), 404);

        $user = User::query()->where('email', $email)->where('is_active', true)->first();
        abort_unless($user !== null && $user->primaryRole() === $role, 404);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
