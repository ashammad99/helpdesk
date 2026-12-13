<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the UI language for the request.
 *
 * Priority: the signed-in user's saved preference, then the guest's session choice,
 * then the application default (Arabic).
 */
class SetLocale
{
    public const SESSION_KEY = 'locale';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $locale = $user instanceof User
            ? $user->locale
            : Locale::tryFrom((string) $request->session()->get(self::SESSION_KEY)) ?? Locale::default();

        App::setLocale($locale->value);
        Carbon::setLocale($locale->value);

        return $next($request);
    }
}
