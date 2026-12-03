<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecoveryPrivacy
{
    public static function isSensitive(Request $request): bool
    {
        return $request->is('reset/*') || $request->routeIs('password.*', 'staff.customers.recovery.*', 'owner.staff.recovery.*', 'owner.staff.create', 'owner.staff.store');
    }

    public static function headers(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Content-Security-Policy', "default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");

        return $response;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        return self::isSensitive($request) ? self::headers($response) : $response;
    }
}
