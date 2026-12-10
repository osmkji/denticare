<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    /**
     * Change la langue active de l'utilisateur (FR, AR, EN) et met à jour la session + BDD.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(['fr', 'ar', 'en'])],
        ]);

        $locale = $validated['locale'];

        Session::put('locale', $locale);
        App::setLocale($locale);

        if ($request->user()) {
            $request->user()->forceFill([
                'locale' => $locale,
            ])->save();
        }

        return back();
    }
}
