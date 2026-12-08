<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StripPollGuestCookie
{
    /**
     * Mencegah respons 401 dari polling notifikasi latar (saat pengguna baru saja keluar)
     * menimpa cookie sesi halaman /login dengan sesi tamu baru yang memicu error 419.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is('notifications/poll', 'dashboard/freshness') && $response->getStatusCode() === 401) {
            $response->headers->remove('Set-Cookie');
        }

        return $response;
    }
}
