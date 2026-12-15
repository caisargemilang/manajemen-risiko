<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $redirectResponse = redirect()->intended(RouteServiceProvider::HOME);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect' => $redirectResponse->getTargetUrl(),
            ]);
        }

        return $redirectResponse;
    }

    /**
     * Handle direct GET /logout visits gracefully without returning 405.
     */
    public function showLogoutConfirmation(Request $request): View|RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->route('login')
                ->with('status', 'Sesi Anda telah berakhir. Silakan masuk kembali.');
        }

        return view('auth.logout-confirm');
    }

    /**
     * Destroy an authenticated session thoroughly, including remember-me tokens.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $guard = Auth::guard('web');
        $user = $guard->user();
        $recallerName = $guard->getRecallerName();

        if ($user) {
            $user->setRememberToken(Str::random(60));
            $user->save();
        }

        $guard->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Cookie::queue(Cookie::forget(
            $recallerName,
            config('session.path', '/'),
            config('session.domain')
        ));

        return redirect()->route('login')
            ->with('status', 'Anda berhasil keluar dari sistem.')
            ->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => 'Sat, 01 Jan 2000 00:00:00 GMT',
            ]);
    }
}
