<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Services\MfaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class MfaController extends Controller
{
    public function showSetup(Request $request, MfaService $mfaService): View|RedirectResponse
    {
        $user = $request->user();

        if (! $mfaService->userRequiresMfa($user) && ! $mfaService->hasConfirmedMfa($user)) {
            $request->session()->put('cecap.mfa_verified', true);
            $request->session()->forget('cecap.mfa_pending');

            return redirect()->route('panel');
        }

        if ($mfaService->hasConfirmedMfa($user)) {
            return redirect()->route('mfa.challenge');
        }

        $plainSecret = $mfaService->ensurePendingSecret($user);
        $qrSvgDataUri = $mfaService->qrSvgDataUri($user, $plainSecret);

        return view('auth.mfa-setup', [
            'user' => $user,
            'plainSecret' => $plainSecret,
            'qrSvgDataUri' => $qrSvgDataUri,
            'recoveryCodes' => null,
        ]);
    }

    public function confirmSetup(Request $request, MfaService $mfaService): View|RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'code' => ['required', 'string', 'min:6', 'max:12'],
        ], [
            'code.required' => 'Ingrese el código de 6 dígitos generado por su aplicación autenticadora.',
        ]);

        $codes = $mfaService->confirmSetup($user, $data['code']);
        if ($codes === null) {
            return back()->withErrors([
                'code' => 'El código ingresado no es válido o expiró. Verifique la hora de su dispositivo e intente nuevamente.',
            ]);
        }

        $request->session()->put('cecap.mfa_verified', true);
        $request->session()->forget('cecap.mfa_pending');

        return view('auth.mfa-setup', [
            'user' => $user,
            'plainSecret' => null,
            'qrSvgDataUri' => null,
            'recoveryCodes' => $codes,
        ]);
    }

    public function showChallenge(Request $request, MfaService $mfaService): View|RedirectResponse
    {
        $user = $request->user();

        if (! $mfaService->userRequiresMfa($user)) {
            $request->session()->put('cecap.mfa_verified', true);
            $request->session()->forget('cecap.mfa_pending');

            return redirect()->route('panel');
        }

        if (! $mfaService->hasConfirmedMfa($user)) {
            return redirect()->route('mfa.setup');
        }

        if ($request->session()->get('cecap.mfa_verified', false) === true) {
            return redirect()->route('panel');
        }

        return view('auth.mfa-challenge', [
            'user' => $user,
        ]);
    }

    public function verifyChallenge(Request $request, MfaService $mfaService): RedirectResponse
    {
        $user = $request->user();
        $throttleKey = 'mfa:'.$user->id.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 8)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'code' => "Demasiados intentos de verificación MFA. Intente nuevamente en {$seconds} segundos.",
            ]);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'min:6', 'max:20'],
        ], [
            'code.required' => 'Ingrese el código de 6 dígitos o uno de sus códigos de respaldo.',
        ]);

        if (! $mfaService->verifyChallenge($user, $data['code'])) {
            RateLimiter::hit($throttleKey, 300);

            return back()->withErrors([
                'code' => 'Código MFA incorrecto o expirado. Verifique su app autenticadora o utilice un código de respaldo.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->put('cecap.mfa_verified', true);
        $request->session()->forget('cecap.mfa_pending');

        AuditService::log('auth.mfa_verified', 'seguridad', $user);

        return redirect()->intended(route('panel'));
    }
}
