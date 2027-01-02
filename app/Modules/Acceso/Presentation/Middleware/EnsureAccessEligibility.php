<?php

namespace App\Modules\Acceso\Presentation\Middleware;

use App\Modules\Identidad\Application\PublicApi\AccessEligibilityContract;
use App\Modules\Acceso\Application\Ports\Politicas\MiddlewareAccessPolicy;
use App\Modules\Identidad\Application\PublicApi\AccessSubject;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsureAccessEligibility
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $fresh = $user instanceof AccessSubject ? $user->refreshedAccessSubject() : null;
        $valid = $fresh !== null && $request->hasSession()
            && app(AccessEligibilityContract::class)->allows($fresh)
            && (string) $request->session()->get('siga_access_version', '')
                === $fresh->institutionalAccessVersion();
        if (!$valid) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
            return response()->json([
                'message' => 'Debe iniciar sesión con una cuenta habilitada.',
                'code' => 'ACCESS_REVOKED',
            ], 401);
        }
        $request->setUserResolver(fn () => $fresh);
        try {
            return $next($request);
        } catch (\Throwable $error) {
            if (app(MiddlewareAccessPolicy::class)->isLastAdminViolation($error)) {
                return response()->json([
                    'message' => 'La operación dejaría SIGA sin administrador habilitado.',
                    'code' => 'LAST_ENABLED_ADMIN',
                ], 409);
            }
            throw $error;
        }
    }
}
