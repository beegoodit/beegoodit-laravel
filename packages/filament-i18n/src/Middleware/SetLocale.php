<?php

namespace BeegoodIT\FilamentI18n\Middleware;

use BeegoodIT\FilamentI18n\Facades\FilamentI18n;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

class SetLocale
{
    /**
     * Sets the app locale: a locale in the URL, else the user's choice, else the one picked in this
     * session, else the browser's (`Accept-Language`), else the app's.
     */
    public function handle(Request $request, Closure $next): mixed
    {
        $locale = $request->segment(1);

        if (is_string($locale) && in_array($locale, FilamentI18n::availableLocales(), true)) {
            session(['locale' => $locale]);
        } else {
            $user = $request->user() ?? Auth::user();
            $chosen = is_object($user) && is_string($user->locale ?? null) && $user->locale !== '' ? $user->locale : null;
            $session = session('locale');

            $locale = FilamentI18n::resolveLocale($chosen ?? (is_string($session) ? $session : null), $request);
        }

        App::setLocale($locale);

        return $next($request);
    }
}
