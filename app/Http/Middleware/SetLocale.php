<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Apply the language selected in Settings for this browser.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie('dayflow_locale') ?? $request->session()->get('locale');

        if (! $locale) {
            foreach ($request->getLanguages() as $language) {
                $browserLocale = strtolower(substr($language, 0, 2));

                if (in_array($browserLocale, ['id', 'en'], true)) {
                    $locale = $browserLocale;

                    break;
                }
            }
        }

        $locale ??= config('app.locale');

        app()->setLocale(in_array($locale, ['en', 'id'], true) ? $locale : 'en');

        return $next($request);
    }
}
