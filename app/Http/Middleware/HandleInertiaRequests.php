<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * `translations` carries every supported language's lang/{locale}/app.php
     * tree keyed by locale, so the switcher can re-render the page without a
     * request; `direction` keeps the Vue side in step with the dir attribute
     * the Blade layout renders.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            'locale' => fn () => app()->getLocale(),
            'locales' => fn () => SetLocale::SUPPORTED,
            'direction' => fn () => app()->getLocale() === 'ar' ? 'rtl' : 'ltr',
            'translations' => function (): array {
                $trees = [];

                foreach (SetLocale::SUPPORTED as $locale) {
                    $messages = trans('app', [], $locale);
                    $trees[$locale] = is_array($messages) ? $messages : [];
                }

                return $trees;
            },
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
            ],
        ];
    }
}
