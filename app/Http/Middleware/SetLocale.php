<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the interface language for the request.
 *
 * The choice lives in the session (set by LocaleController) and falls back to
 * config('app.locale'). The resolved locale drives PHP translations, the
 * <html lang/dir> attributes and the Inertia props the Vue pages read.
 */
class SetLocale
{
    /** @var array<int, string> */
    public const SUPPORTED = ['en', 'ar'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->hasSession()
            ? $request->session()->get('locale', config('app.locale'))
            : config('app.locale');

        if (! in_array($locale, self::SUPPORTED, true)) {
            $locale = config('app.locale');
        }

        app()->setLocale($locale);
        $request->setLocale($locale);

        return $next($request);
    }
}
