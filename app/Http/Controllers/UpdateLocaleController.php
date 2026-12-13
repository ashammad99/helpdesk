<?php

namespace App\Http\Controllers;

use App\Actions\Locale\SwitchLocale;
use App\Http\Requests\UpdateLocaleRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class UpdateLocaleController extends Controller
{
    public function __invoke(UpdateLocaleRequest $request, SwitchLocale $switchLocale): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        $switchLocale->handle($request->locale(), $request->session(), $user);

        return back();
    }
}
