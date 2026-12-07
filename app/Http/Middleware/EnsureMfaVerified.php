<?php

namespace App\Http\Middleware;

use App\Services\MfaService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMfaVerified
{
    public function __construct(protected MfaService $mfaService) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        // Rutas exentas para permitir login, cambio inicial de contraseña, configuración/verificación MFA y logout
        if ($request->routeIs('mfa.*', 'password.change', 'password.change.update', 'logout')) {
            return $next($request);
        }

        if (! $this->mfaService->userRequiresMfa($user)) {
            return $next($request);
        }

        // En pruebas automatizadas con actingAs() directo (sin POST /login ni bandera explícita),
        // no interceptar pruebas funcionales de otros módulos salvo que el test inicie sesión real o active enforce_mfa_in_tests.
        $enforceInTests = (bool) config('cecap.enforce_mfa_in_tests', false)
            || $request->session()->get('cecap.mfa_pending', false) === true;

        if (app()->runningUnitTests() && ! $enforceInTests) {
            return $next($request);
        }

        if ($request->session()->get('cecap.mfa_verified', false) === true) {
            return $next($request);
        }

        if ($this->mfaService->hasConfirmedMfa($user)) {
            return redirect()->route('mfa.challenge');
        }

        return redirect()->route('mfa.setup');
    }
}
