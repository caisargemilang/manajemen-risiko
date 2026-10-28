<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectUnitFromDashboard
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->isAdmin()) {
            return redirect()->route('risks.index');
        }

        return $next($request);
    }
}
