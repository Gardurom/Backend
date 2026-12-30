<?php

namespace App\Modules\Acceso\Presentation\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceAbsoluteSessionTimeout
{
    private const MAX_SESSION_AGE_SECONDS = 8 * 60 * 60;

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            return $next($request);
        }

        $authenticatedAt = $request->session()->get(
            'siga_authenticated_at'
        );

        $now = now()->timestamp;

        if (
            ! is_int($authenticatedAt)
            || $authenticatedAt > $now
            || $now - $authenticatedAt
                >= self::MAX_SESSION_AGE_SECONDS
        ) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json(
                ['message' => 'Unauthenticated.'],
                Response::HTTP_UNAUTHORIZED
            );
        }

        return $next($request);
    }
}
