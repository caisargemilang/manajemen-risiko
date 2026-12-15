<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        $this->renderable(function (TokenMismatchException $e, Request $request) {
            return $this->handleExpiredSession($request);
        });

        $this->renderable(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() === 419) {
                return $this->handleExpiredSession($request);
            }

            return null;
        });
    }

    private function handleExpiredSession(Request $request)
    {
        if ($request->hasSession()) {
            $request->session()->regenerateToken();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Sesi halaman telah berakhir. Silakan muat ulang halaman dan coba lagi.',
                'token' => $request->hasSession() ? $request->session()->token() : csrf_token(),
            ], 419);
        }

        $message = 'Sesi halaman telah berakhir. Formulir telah disegarkan, silakan ulangi atau masuk kembali.';

        if (! auth()->check() || $request->is('login', 'logout', 'forgot-password', 'reset-password')) {
            return redirect()->route('login')
                ->with('status', $message);
        }

        return redirect()->back()
            ->withInput($request->except($this->dontFlash))
            ->withErrors(['session' => $message]);
    }
}
