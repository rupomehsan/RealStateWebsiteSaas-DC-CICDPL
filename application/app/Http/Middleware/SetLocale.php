<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Language of what a visitor gets back from the server.
 *
 * "locale" (public storefront and signup API): the page sends its language in the
 * X-Lang header and keeps it in the "lang" cookie.
 *
 * "locale:url" (the platform's own pages: marketing, signup, policies, help): ?lang=en
 * in the address wins and is remembered in the same cookie, so an English link can be shared.
 *
 * "locale:admin" (every API call; the public routes choose again afterwards): the admin panels
 * send their own EN / বাং choice in X-Lang. English when there is none.
 *
 * Only the languages we actually have are accepted; anything else — or nothing — means
 * the shop's own language (Site Settings → Basic), or English. The texts are written in
 * Bangla; English comes from lang/en.json, where the Bangla sentence is the key.
 */
class SetLocale
{
    public const LOCALES = ['bn', 'en'];

    public function handle(Request $request, Closure $next, string $source = '')
    {
        if ($source === 'admin') {
            app()->setLocale($request->header('X-Lang') === 'bn' ? 'bn' : 'en');

            return $next($request);
        }

        $fromUrl = $source === 'url' ? $request->query('lang') : null;
        $fromUrl = in_array($fromUrl, self::LOCALES, true) ? $fromUrl : null;
        $wanted  = $fromUrl ?: $request->header('X-Lang') ?: $request->cookie('lang');

        app()->setLocale(in_array($wanted, self::LOCALES, true) ? $wanted : self::fallback());

        $response = $next($request);

        if ($fromUrl) {
            // Not http-only: the storefront's i18n.js reads the same cookie
            $response->headers->setCookie(cookie('lang', $fromUrl, 60 * 24 * 365, '/', null, null, false, false, 'lax'));
        }

        return $response;
    }

    /** For someone who never chose a language: what the shop owner has set, else English */
    public static function fallback(): string
    {
        return tenancy()->check() && get_website_setting('default_language') === 'bn' ? 'bn' : 'en';
    }
}
