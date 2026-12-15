<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StripPollGuestCookie
{
    /**
     * Mencegah respons polling latar (baik 200 yang terlambat setelah logout maupun 401)
     * menimpa cookie sesi halaman aktif / halaman /login dan memicu error 419 transien.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is('notifications/poll', 'dashboard/freshness')) {
            $response->headers->remove('Set-Cookie');
        }

        return $response;
    }
}
