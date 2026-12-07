@component('layouts.guest', ['title' => 'Verificación en Dos Pasos (MFA)'])
<div class="mx-auto max-w-md py-8 px-4">
    <div class="cecap-card space-y-5">
        <div class="text-center space-y-2">
            <img src="{{ \App\Models\InstitutionSetting::current()->logoUrl() }}" alt="CeCap SURÍ" class="mx-auto h-24 w-auto object-contain">
            <div class="inline-flex items-center rounded-full bg-brand-100 px-3 py-1 text-xs font-bold text-brand-900">
                Verificación en Dos Pasos (MFA)
            </div>
            <h1 class="text-xl font-extrabold text-brand-950">Confirme su Identidad</h1>
            <p class="text-xs text-slate-600">{{ $user->name }} ({{ $user->email }})</p>
        </div>

        @if($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
                <ul class="list-disc pl-4 space-y-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('mfa.challenge.verify') }}" class="space-y-4">
            @csrf
            <div>
                <label for="mfa-code" class="block text-sm font-semibold text-slate-700 mb-1">
                    Código de 6 dígitos (o código de respaldo) *
                </label>
                <input
                    id="mfa-code"
                    name="code"
                    type="text"
                    autocomplete="one-time-code"
                    maxlength="20"
                    required
                    autofocus
                    class="cecap-input text-center font-mono text-lg tracking-widest"
                    placeholder="123456"
                >
                <p class="mt-1.5 text-[11px] text-slate-500">
                    Abra Google Authenticator, Microsoft Authenticator o Authy e ingrese el código vigente, o use uno de sus códigos de respaldo (formato <span class="font-mono">XXXX-XXXX</span>).
                </p>
            </div>
            <button type="submit" class="cecap-btn-primary w-full">Verificar e Ingresar</button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="text-center">
            @csrf
            <button type="submit" class="text-xs font-semibold text-slate-500 hover:text-slate-700 underline cursor-pointer">Salir y cambiar de cuenta</button>
        </form>
    </div>
</div>
@endcomponent
