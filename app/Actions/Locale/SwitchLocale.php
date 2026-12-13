<?php

namespace App\Actions\Locale;

use App\Enums\Locale;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use Illuminate\Contracts\Session\Session;

class SwitchLocale
{
    /**
     * Remember the chosen language for this session and, for a signed-in user, on their profile
     * so it follows them across devices and is used for their e-mail notifications.
     */
    public function handle(Locale $locale, Session $session, ?User $user = null): void
    {
        $session->put(SetLocale::SESSION_KEY, $locale->value);

        if ($user !== null && $user->locale !== $locale) {
            $user->locale = $locale;
            $user->save();
        }
    }
}
