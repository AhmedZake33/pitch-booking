<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LocaleController extends Controller
{
    /**
     * Switch the interface language and return to the page the visitor was on.
     *
     * The switcher changes the page instantly on the client, so its request is
     * a background one: it only needs to know the session was saved. A normal
     * form post (JavaScript off) still redirects back and re-renders.
     */
    public function __invoke(Request $request, string $locale): Response
    {
        abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);

        $request->session()->put('locale', $locale);
        app()->setLocale($locale);

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return back();
    }
}
