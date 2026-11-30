@php
    $settings = \App\Models\InstitutionSetting::current();
    $openCoursesCount = \App\Models\CourseEdition::query()->where('status', 'abierta')->count();
@endphp
<!DOCTYPE html>
<html lang="es-CR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="{{ $settings->theme_color ?: '#107050' }}">
    <title>Bienvenido a SIGECAP · {{ $settings->institution_name }}</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" href="/icons/icon-192.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-[#F4FAF6] via-white to-[#EEF7F2] text-slate-900 flex flex-col">
    {{-- Barra Superior Institucional --}}
    <header class="border-b border-slate-200/80 bg-white/95 backdrop-blur">
        <div class="mx-auto flex h-20 max-w-6xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-3 min-w-0">
                <img src="{{ $settings->logoUrl() }}" alt="SURÍ Proyecto Educativo" class="h-14 w-auto max-h-14 shrink-0 rounded-md object-contain">
                <div class="truncate">
                    <div class="text-sm sm:text-base font-bold text-brand-950 truncate">{{ $settings->institution_name }}</div>
                    <div class="text-xs text-slate-500 truncate">{{ $settings->country }} · Plataforma Educativa SIGECAP</div>
                </div>
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ route('inscripcion.publica') }}" class="cecap-btn-secondary !min-h-10 !px-3.5 text-xs sm:text-sm">
                    Inscripción en Línea
                </a>
                @auth
                    <a href="{{ route('panel') }}" class="cecap-btn-primary !min-h-10 !px-4 text-xs sm:text-sm">
                        Ir al Panel
                    </a>
                @else
                    <a href="{{ route('login') }}" class="cecap-btn-primary !min-h-10 !px-4 text-xs sm:text-sm">
                        Iniciar Sesión
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Hero de Bienvenida SIGECAP --}}
    <main class="flex-1 mx-auto w-full max-w-6xl px-4 py-10 sm:px-6 sm:py-14 space-y-12">
        <section class="relative overflow-hidden rounded-3xl border border-emerald-200/80 bg-white shadow-xl shadow-brand-950/5">
            <div class="absolute inset-x-0 top-0 h-2 bg-gradient-to-r from-[#107050] via-[#68A040] to-[#E5A94C]"></div>

            <div class="grid gap-8 lg:grid-cols-12 items-center p-8 sm:p-12">
                {{-- Columna Logo Principal SIGECAP --}}
                <div class="lg:col-span-5 flex flex-col items-center justify-center">
                    <div class="rounded-3xl bg-[#F9F8F5] border border-slate-200/80 p-6 sm:p-8 shadow-inner w-full max-w-sm flex flex-col items-center justify-center">
                        <img src="/images/logo-sigecap.png"
                             alt="SIGECAP — Sistema Integral de Gestión Educativa y Capacitación"
                             class="w-full max-w-[300px] h-auto object-contain">
                    </div>
                    <div class="mt-4 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3.5 py-1 text-xs font-semibold text-emerald-900">
                        <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                        Edición Institucional · {{ $settings->short_name }}
                    </div>
                </div>

                {{-- Columna Mensaje de Bienvenida y Accesos --}}
                <div class="lg:col-span-7 space-y-6 text-center lg:text-left">
                    <div class="space-y-3">
                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#107050]">
                            Bienvenida a la Plataforma Oficial
                        </p>
                        <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900 leading-tight">
                            Gestión Educativa Moderna para el Crecimiento y la Capacitación
                        </h1>
                        <p class="text-sm sm:text-base text-slate-600 leading-relaxed max-w-2xl mx-auto lg:mx-0">
                            <strong>SIGECAP</strong> centraliza las admisiones en línea, el seguimiento académico y de habilidades blandas, el control financiero con <strong>Xero</strong> e <strong>IMAS</strong>, y la emisión oficial de diplomas con verificación QR para <strong>{{ $settings->institution_name }}</strong>.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center justify-center lg:justify-start gap-3 pt-1">
                        @auth
                            <a href="{{ route('panel') }}" class="cecap-btn-primary !min-h-12 !px-6 text-sm shadow-md shadow-brand-900/15">
                                Ingresar al Panel Principal →
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="cecap-btn-primary !min-h-12 !px-6 text-sm shadow-md shadow-brand-900/15">
                                Ingresar a la Plataforma →
                            </a>
                        @endauth

                        <a href="{{ route('inscripcion.publica') }}" class="inline-flex min-h-12 items-center justify-center rounded-xl border-2 border-[#107050] bg-emerald-50/70 px-6 text-sm font-bold text-[#107050] hover:bg-emerald-100 transition">
                            Inscripción en Línea @if($openCoursesCount > 0) ({{ $openCoursesCount }} abiertos) @endif
                        </a>

                        @guest
                            <a href="{{ route('register') }}" class="cecap-btn-secondary !min-h-12 !px-5 text-sm">
                                Soy Alumna · Registrarme
                            </a>
                        @endguest
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 text-left text-xs text-slate-600 border-t border-slate-100">
                        <div class="flex items-start gap-2.5 pt-3">
                            <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800 font-bold">✓</span>
                            <div>
                                <div class="font-bold text-slate-800">Horario de Atención</div>
                                <div>{{ $settings->attention_hours }}</div>
                            </div>
                        </div>
                        <div class="flex items-start gap-2.5 pt-3">
                            <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-800 font-bold">☎</span>
                            <div>
                                <div class="font-bold text-slate-800">Contacto Institucional</div>
                                <div>{{ $settings->phone }} · {{ $settings->email }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 4 Pilares de SIGECAP --}}
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="cecap-card space-y-2 border-t-4 border-t-[#107050]">
                <h2 class="text-sm font-bold text-brand-950">Admisiones y Oferta Académica</h2>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Inscripción pública 24/7 con Planilla PDF firmada, control de cupos, lista de espera inteligente y horarios anti-choque.
                </p>
            </div>
            <div class="cecap-card space-y-2 border-t-4 border-t-[#68A040]">
                <h2 class="text-sm font-bold text-brand-950">Seguimiento y Habilidades Blandas</h2>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Asistencia móvil por materia, calificaciones auditadas y cartas oficiales de Habilidades Blandas por alumna o curso.
                </p>
            </div>
            <div class="cecap-card space-y-2 border-t-4 border-t-[#E5A94C]">
                <h2 class="text-sm font-bold text-brand-950">Finanzas, Xero y Control IMAS</h2>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Caja con prelación estricta, importación directa de pagos desde Xero, control mensual IMAS en 9 rubros y cartas de asistencia.
                </p>
            </div>
            <div class="cecap-card space-y-2 border-t-4 border-t-slate-700">
                <h2 class="text-sm font-bold text-brand-950">Graduación QR y Gobernanza</h2>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Actas oficiales por curso, Diplomas de Egreso y Excelencia con QR verificable, auditoría inmutable y App PWA universal.
                </p>
            </div>
        </section>
    </main>

    {{-- Pie de Página Propiedad Intelectual Soluciones EMGB, Ltda. --}}
    <footer class="mx-auto w-full max-w-6xl px-4 pb-8 pt-2 sm:px-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-slate-200/80 pt-5 text-xs text-slate-500">
            <div class="flex items-center gap-3">
                <img src="/images/logo-emgb.png" alt="Soluciones EMGB, Ltda." class="h-9 w-auto object-contain">
                <span><strong class="text-slate-700">SIGECAP</strong> · Sistema Integral de Gestión Educativa y Capacitación</span>
            </div>
            <div>© {{ date('Y') }} <strong>Soluciones EMGB, Ltda.</strong> Todos los derechos reservados.</div>
        </div>
    </footer>
</body>
</html>
