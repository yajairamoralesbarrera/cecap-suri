@component('layouts.guest', ['title' => 'Configurar Verificación en Dos Pasos (MFA)'])
<div class="mx-auto max-w-lg py-6 px-4">
    <div class="cecap-card space-y-5">
        <div class="text-center space-y-2">
            <img src="{{ \App\Models\InstitutionSetting::current()->logoUrl() }}" alt="CeCap SURÍ" class="mx-auto h-24 w-auto object-contain">
            <div class="inline-flex items-center rounded-full bg-brand-100 px-3 py-1 text-xs font-bold text-brand-900">
                Seguridad Reforzada · MFA (2FA)
            </div>
            <h1 class="text-xl font-extrabold text-brand-950">
                {{ $recoveryCodes ? 'MFA Activado — Guarde sus Códigos de Respaldo' : 'Configurar Verificación en Dos Pasos (MFA)' }}
            </h1>
            <p class="text-xs text-slate-600">{{ $user->name }} ({{ $user->email }})</p>
        </div>

        @if($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
                <ul class="list-disc pl-4 space-y-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        @if($recoveryCodes)
            <div class="rounded-xl border-2 border-emerald-300 bg-emerald-50 p-4 space-y-3">
                <p class="text-xs text-emerald-950 leading-relaxed">
                    Su verificación en dos pasos quedó activa. <strong>Guarde estos 8 códigos de respaldo en un lugar seguro</strong> (cada código sirve una sola vez si pierde o cambia su celular; si los extravía, Dirección o Super Admin puede restablecer su MFA):
                </p>
                <div class="grid grid-cols-2 gap-2">
                    @foreach($recoveryCodes as $rc)
                        <div class="rounded-lg border border-emerald-300 bg-white px-3 py-1.5 text-center font-mono text-sm font-bold text-brand-950">{{ $rc }}</div>
                    @endforeach
                </div>
            </div>
            <a href="{{ route('panel') }}" class="cecap-btn-primary w-full text-center">Continuar al Panel de EMGB Campus</a>
        @else
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3 text-center">
                <p class="text-xs text-slate-700 leading-relaxed">
                    <strong>Paso 1:</strong> Escanee este código QR con <strong>Google Authenticator</strong>, <strong>Microsoft Authenticator</strong> o <strong>Authy</strong>.
                </p>
                @if($qrSvgDataUri)
                    <img src="{{ $qrSvgDataUri }}" alt="Código QR MFA" class="mx-auto h-48 w-48 rounded-xl border border-slate-200 bg-white p-2">
                @endif
                <div class="text-[11px] text-slate-600">
                    Si no puede escanear, ingrese esta clave manual en su app:
                    <div class="mt-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-mono text-xs font-bold tracking-wider text-brand-950 select-all">{{ $plainSecret }}</div>
                </div>
            </div>

            <form method="POST" action="{{ route('mfa.setup.confirm') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="mfa-setup-code" class="block text-sm font-semibold text-slate-700 mb-1">
                        Paso 2: Código de 6 dígitos de su app *
                    </label>
                    <input
                        id="mfa-setup-code"
                        name="code"
                        type="text"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="12"
                        required
                        autofocus
                        class="cecap-input text-center font-mono text-lg tracking-widest"
                        placeholder="000000"
                    >
                </div>
                <button type="submit" class="cecap-btn-primary w-full">Confirmar y Activar MFA</button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="text-center">
                @csrf
                <button type="submit" class="text-xs font-semibold text-slate-500 hover:text-slate-700 underline cursor-pointer">Cerrar sesión</button>
            </form>
        @endif
    </div>
</div>
@endcomponent
