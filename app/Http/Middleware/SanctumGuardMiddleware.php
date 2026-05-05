<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class SanctumGuardMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        Auth::setDefaultDriver('sanctum');

        return $next($request);
    }
}
