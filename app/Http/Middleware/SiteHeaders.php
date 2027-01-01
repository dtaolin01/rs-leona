<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Memilih bahasa (ID/EN) dan memasang header keamanan di setiap halaman. */
class SiteHeaders
{
    public function handle(Request $request, Closure $next)
    {
        // Panel admin selalu berbahasa Indonesia.
        if (! $request->is('admin*') && $request->session()->get('locale') === 'en') {
            app()->setLocale('en');
        }

        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        if (config('leona.prototype')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
