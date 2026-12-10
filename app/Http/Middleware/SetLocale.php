<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    private const SUPPORTED_LOCALES = ['fr', 'ar', 'en'];

    /**
     * Définit la locale active (utilisateur connecté -> session -> défaut 'fr').
     */
    public function handle(Request $request, Closure $next): Response
    {
        $userLocale = $request->user()?->locale;
        $sessionLocale = $request->session()->get('locale');

        $locale = in_array($userLocale, self::SUPPORTED_LOCALES, true)
            ? $userLocale
            : (in_array($sessionLocale, self::SUPPORTED_LOCALES, true) ? $sessionLocale : 'fr');

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
