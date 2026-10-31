<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Language of the screens: the user's own choice (saved on their account), else the
 * choice made before logging in (session), else the app default.
 */
class SetLocale
{
    public const LOCALES = ['en' => 'English', 'my' => 'မြန်မာ'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale ?: $request->session()->get('locale');

        if (array_key_exists((string) $locale, self::LOCALES)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
