<?php

namespace App\Http\Middleware;

use App\Models\SystemSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAppMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! SystemSetting::isMaintenanceEnabled()) {
            return $next($request);
        }

        // Administrator tetap memiliki akses penuh untuk mengelola & menonaktifkan maintenance
        if ($request->user()?->isAdmin()) {
            return $next($request);
        }

        // Jalur autentikasi tetap dibuka agar Administrator selalu dapat masuk kembali
        if ($request->is('login', 'logout', 'forgot-password', 'reset-password', 'reset-password/*')) {
            return $next($request);
        }

        $meta = SystemSetting::maintenanceMeta();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $meta['message'],
                'maintenance' => true,
                'until' => $meta['until'],
            ], 503);
        }

        return response()
            ->view('errors.503', [
                'maintenanceMessage' => $meta['message'],
                'maintenanceUntil' => $meta['until'],
            ], 503)
            ->header('Retry-After', '300')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
