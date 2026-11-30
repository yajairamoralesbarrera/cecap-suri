@component('layouts.guest', ['title' => 'Restablecer Contraseña'])
<div class="mx-auto max-w-md">
    <div class="cecap-card space-y-5">
        <div class="text-center space-y-3 border-b border-slate-100 pb-4">
            <div class="flex items-center justify-center gap-4">
                <img src="{{ \App\Models\InstitutionSetting::current()->logoUrl() }}" alt="SURÍ Proyecto Educativo" class="h-16 w-auto max-h-16 object-contain">
                <span class="h-12 w-px bg-slate-200"></span>
                <img src="/images/logo-sigecap.png" alt="SIGECAP" class="h-16 w-auto max-h-16 rounded-lg object-contain">
            </div>
            <div>
                <h1 class="text-xl font-bold text-brand-950">Definir Nueva Contraseña</h1>
                <p class="text-sm text-slate-600 mt-1">Ingrese su nueva contraseña institucional (mínimo 8 caracteres).</p>
            </div>
        </div>

        @if($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('password.reset.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-1">Correo electrónico</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required class="cecap-input">
            </div>
            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">Nueva contraseña</label>
                <div class="relative">
                    <input id="password" name="password" type="password" required class="cecap-input pr-12">
                    @include('partials.password-toggle', ['target' => 'password'])
                </div>
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-1">Confirmar nueva contraseña</label>
                <div class="relative">
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="cecap-input pr-12">
                    @include('partials.password-toggle', ['target' => 'password_confirmation'])
                </div>
            </div>
            <button type="submit" class="cecap-btn-primary w-full">Restablecer Contraseña</button>
        </form>
    </div>
</div>
@endcomponent
