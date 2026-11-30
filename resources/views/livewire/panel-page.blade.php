<div class="space-y-6">
    <div class="rounded-2xl bg-gradient-to-r from-brand-950 via-brand-900 to-brand-800 p-6 text-white shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-accent-400">CeCap — SURÍ Proyecto Educativo · Costa Rica</p>
                <h2 class="mt-1 text-2xl font-bold">Bienvenida, {{ $user->name }}</h2>
                <p class="mt-1 text-sm text-brand-100">Roles activos: {{ $user->role_labels ?: 'Usuario' }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('inscripcion.publica') }}" class="cecap-btn-accent">Portal de Inscripción</a>
                @if($user->hasEffectivePermission('consultas.view'))
                    <a href="{{ route('consultas') }}" class="inline-flex min-h-11 items-center rounded-xl bg-white/15 px-4 text-sm font-semibold text-white hover:bg-white/25">Expediente Alumnas</a>
                @endif
            </div>
        </div>
    </div>

    @if(! $isAlumnaOnly)
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <button type="button" wire:click="selectMetric('students')"
                class="cecap-card text-left transition hover:border-brand-400 hover:shadow-md cursor-pointer {{ $activeMetric === 'students' ? 'ring-2 ring-brand-700 border-brand-600 bg-brand-50/40' : '' }}">
                <div class="text-xs font-semibold uppercase text-slate-500">Alumnas Registradas</div>
                <div class="mt-2 text-2xl font-bold text-brand-950">{{ $stats['students'] }}</div>
                <div class="mt-1 text-[11px] font-medium text-brand-800">{{ $activeMetric === 'students' ? 'Ocultar detalle ▲' : 'Ver detalle ▼' }}</div>
            </button>

            <button type="button" wire:click="selectMetric('pending_admissions')"
                class="cecap-card text-left transition hover:border-accent-500 hover:shadow-md cursor-pointer {{ $activeMetric === 'pending_admissions' ? 'ring-2 ring-accent-600 border-accent-500 bg-accent-50/40' : '' }}">
                <div class="text-xs font-semibold uppercase text-slate-500">Admisiones Pendientes</div>
                <div class="mt-2 text-2xl font-bold text-accent-600">{{ $stats['pending_admissions'] }}</div>
                <div class="mt-1 text-[11px] font-medium text-accent-700">{{ $activeMetric === 'pending_admissions' ? 'Ocultar detalle ▲' : 'Ver detalle ▼' }}</div>
            </button>

            <button type="button" wire:click="selectMetric('confirmed_enrollments')"
                class="cecap-card text-left transition hover:border-emerald-500 hover:shadow-md cursor-pointer {{ $activeMetric === 'confirmed_enrollments' ? 'ring-2 ring-emerald-600 border-emerald-500 bg-emerald-50/40' : '' }}">
                <div class="text-xs font-semibold uppercase text-slate-500">Matrículas Activas</div>
                <div class="mt-2 text-2xl font-bold text-emerald-700">{{ $stats['confirmed_enrollments'] }}</div>
                <div class="mt-1 text-[11px] font-medium text-emerald-700">{{ $activeMetric === 'confirmed_enrollments' ? 'Ocultar detalle ▲' : 'Ver detalle ▼' }}</div>
            </button>

            <button type="button" wire:click="selectMetric('collected_month')"
                class="cecap-card text-left transition hover:border-brand-500 hover:shadow-md cursor-pointer {{ $activeMetric === 'collected_month' ? 'ring-2 ring-brand-700 border-brand-600 bg-brand-50/40' : '' }}">
                <div class="text-xs font-semibold uppercase text-slate-500">Recaudación Mes (CRC)</div>
                <div class="mt-2 text-2xl font-bold text-brand-900">₡{{ number_format($stats['collected_month'], 0) }}</div>
                <div class="mt-1 text-[11px] font-medium text-brand-800">{{ $activeMetric === 'collected_month' ? 'Ocultar detalle ▲' : 'Ver detalle ▼' }}</div>
            </button>

            <button type="button" wire:click="selectMetric('active_editions')"
                class="cecap-card text-left transition hover:border-slate-400 hover:shadow-md cursor-pointer {{ $activeMetric === 'active_editions' ? 'ring-2 ring-slate-700 border-slate-600 bg-slate-50' : '' }}">
                <div class="text-xs font-semibold uppercase text-slate-500">Cohortes Abiertas/Curso</div>
                <div class="mt-2 text-2xl font-bold text-slate-800">{{ $stats['active_editions'] }}</div>
                <div class="mt-1 text-[11px] font-medium text-slate-600">{{ $activeMetric === 'active_editions' ? 'Ocultar detalle ▲' : 'Ver detalle ▼' }}</div>
            </button>

            <button type="button" wire:click="selectMetric('overdue_charges')"
                class="cecap-card text-left transition hover:border-rose-400 hover:shadow-md cursor-pointer {{ $activeMetric === 'overdue_charges' ? 'ring-2 ring-rose-600 border-rose-500 bg-rose-50/40' : '' }}">
                <div class="text-xs font-semibold uppercase text-slate-500">Cargos en Morosidad</div>
                <div class="mt-2 text-2xl font-bold text-rose-700">{{ $stats['overdue_charges'] }}</div>
                <div class="mt-1 text-[11px] font-medium text-rose-700">{{ $activeMetric === 'overdue_charges' ? 'Ocultar detalle ▲' : 'Ver detalle ▼' }}</div>
            </button>

            <button type="button" wire:click="selectMetric('graduations')"
                class="cecap-card text-left transition hover:border-brand-400 hover:shadow-md cursor-pointer {{ $activeMetric === 'graduations' ? 'ring-2 ring-brand-700 border-brand-600 bg-brand-50/40' : '' }}">
                <div class="text-xs font-semibold uppercase text-slate-500">Graduadas Emitidas</div>
                <div class="mt-2 text-2xl font-bold text-brand-800">{{ $stats['graduations'] }}</div>
                <div class="mt-1 text-[11px] font-medium text-brand-800">{{ $activeMetric === 'graduations' ? 'Ocultar detalle ▲' : 'Ver detalle ▼' }}</div>
            </button>

            <button type="button" wire:click="selectMetric('staff')"
                class="cecap-card text-left transition hover:border-slate-400 hover:shadow-md cursor-pointer {{ $activeMetric === 'staff' ? 'ring-2 ring-slate-700 border-slate-600 bg-slate-50' : '' }}">
                <div class="text-xs font-semibold uppercase text-slate-500">Colaboradores Activos</div>
                <div class="mt-2 text-2xl font-bold text-slate-800">{{ $stats['staff'] }}</div>
                <div class="mt-1 text-[11px] font-medium text-slate-600">{{ $activeMetric === 'staff' ? 'Ocultar detalle ▲' : 'Ver detalle ▼' }}</div>
            </button>
        </div>

        @if($metricDetail)
            <div wire:key="panel-metric-detail-{{ $metricDetail['key'] }}" class="cecap-card border-2 border-brand-300 space-y-4 overflow-x-auto">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-brand-950">{{ $metricDetail['title'] }} ({{ $metricDetail['items']->count() }})</h3>
                        <p class="text-xs text-slate-500">{{ $metricDetail['subtitle'] }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if($metricDetail['route'])
                            <a href="{{ $metricDetail['route'] }}" class="cecap-btn-primary !min-h-8 !px-3 text-xs">{{ $metricDetail['route_label'] }} →</a>
                        @endif
                        <button type="button" wire:click="closeMetricDetail" class="cecap-btn-secondary !min-h-8 !px-3 text-xs">Cerrar</button>
                    </div>
                </div>

                @if(! $metricDetail['authorized'])
                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                        Tu rol actual no tiene permiso para visualizar el detalle de este módulo.
                    </div>
                @elseif($metricDetail['key'] === 'students')
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr><th class="py-2 pr-3">Código</th><th class="py-2 pr-3">Alumna</th><th class="py-2 pr-3">Identificación</th><th class="py-2 pr-3">Teléfono / Correo</th><th class="py-2">Estado</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($metricDetail['items'] as $st)
                                <tr>
                                    <td class="py-2 pr-3 font-mono text-xs font-bold">{{ $st->student_code }}</td>
                                    <td class="py-2 pr-3 font-semibold text-slate-900">
                                        {{ $st->full_name }}
                                        @if($st->sponsorPayer)
                                            <div class="text-[11px] font-normal text-brand-800">Patrocinante: {{ $st->sponsorPayer->name }}</div>
                                        @endif
                                    </td>
                                    <td class="py-2 pr-3 text-xs">{{ $st->identification_number }}</td>
                                    <td class="py-2 pr-3 text-xs text-slate-600">{{ $st->phone }} · {{ $st->email }}</td>
                                    <td class="py-2"><span class="cecap-badge bg-emerald-100 text-emerald-900 uppercase">{{ $st->status }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-4 text-center text-slate-500">Sin alumnas confirmadas aún.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @elseif(in_array($metricDetail['key'], ['pending_admissions', 'confirmed_enrollments'], true))
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr><th class="py-2 pr-3">Matrícula</th><th class="py-2 pr-3">Alumna</th><th class="py-2 pr-3">Curso / Cohorte</th><th class="py-2 pr-3">Fecha</th><th class="py-2">Estado</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($metricDetail['items'] as $enr)
                                <tr>
                                    <td class="py-2 pr-3 font-mono text-xs font-bold">{{ $enr->enrollment_code }}</td>
                                    <td class="py-2 pr-3 font-semibold text-slate-900">{{ $enr->student?->full_name }}<div class="text-[11px] font-normal text-slate-500">{{ $enr->student?->identification_number }}</div></td>
                                    <td class="py-2 pr-3 text-xs">{{ $enr->edition?->course?->name }} — {{ $enr->edition?->name }}</td>
                                    <td class="py-2 pr-3 text-xs text-slate-600">{{ $enr->created_at?->format('d/m/Y') }}</td>
                                    <td class="py-2"><span class="cecap-badge bg-brand-100 text-brand-950 uppercase">{{ str_replace('_', ' ', $enr->status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-4 text-center text-slate-500">Sin registros en esta categoría.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @elseif($metricDetail['key'] === 'collected_month')
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr><th class="py-2 pr-3">Recibo</th><th class="py-2 pr-3">Fecha</th><th class="py-2 pr-3">Alumna / Pagador</th><th class="py-2 pr-3">Método</th><th class="py-2 pr-3 text-right">Monto</th><th class="py-2">PDF</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($metricDetail['items'] as $rec)
                                <tr>
                                    <td class="py-2 pr-3 font-mono text-xs font-bold">{{ $rec->receipt_number }}</td>
                                    <td class="py-2 pr-3 text-xs">{{ $rec->paid_at?->format('d/m/Y') }}</td>
                                    <td class="py-2 pr-3 font-semibold text-slate-900">
                                        {{ $rec->student?->full_name }}
                                        @if($rec->payer)
                                            <div class="text-[11px] font-normal text-brand-800">Pagador: {{ $rec->payer->name }}</div>
                                        @endif
                                    </td>
                                    <td class="py-2 pr-3 text-xs uppercase">{{ str_replace('_', ' ', $rec->payment_method) }}</td>
                                    <td class="py-2 pr-3 text-right font-mono font-bold text-emerald-800">₡{{ number_format((float) $rec->total_amount, 2) }}</td>
                                    <td class="py-2">
                                        <button type="button" data-pdf-modal-url="{{ route('pdf.recibo', $rec) }}" data-pdf-modal-title="Recibo {{ $rec->receipt_number }}" class="cecap-btn-secondary !min-h-7 !px-2.5 text-xs">Ver Recibo</button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-4 text-center text-slate-500">No hay recibos emitidos este mes.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @elseif($metricDetail['key'] === 'active_editions')
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr><th class="py-2 pr-3">Código</th><th class="py-2 pr-3">Curso / Cohorte</th><th class="py-2 pr-3">Fechas</th><th class="py-2 pr-3">Cupo</th><th class="py-2">Profesora</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($metricDetail['items'] as $ed)
                                <tr>
                                    <td class="py-2 pr-3 font-mono text-xs font-bold">{{ $ed->code }}</td>
                                    <td class="py-2 pr-3 font-semibold text-slate-900">{{ $ed->course?->name }}<div class="text-xs font-normal text-slate-500">{{ $ed->name }} · {{ $ed->shift?->name }}</div></td>
                                    <td class="py-2 pr-3 text-xs">{{ $ed->start_date?->format('d/m/Y') }} — {{ $ed->end_date?->format('d/m/Y') }}</td>
                                    <td class="py-2 pr-3 text-xs font-semibold">{{ $ed->activeEnrollmentsCount() }} / {{ $ed->max_capacity }}</td>
                                    <td class="py-2 text-xs text-slate-700">{{ $ed->teacher?->name ?? 'Sin asignar' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-4 text-center text-slate-500">Sin cohortes abiertas o en curso.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @elseif($metricDetail['key'] === 'overdue_charges')
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr><th class="py-2 pr-3">Alumna</th><th class="py-2 pr-3">Concepto / Curso</th><th class="py-2 pr-3">Vencimiento</th><th class="py-2 text-right">Saldo Pendiente</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($metricDetail['items'] as $ch)
                                <tr>
                                    <td class="py-2 pr-3 font-semibold text-slate-900">{{ $ch->student?->full_name }}<div class="text-[11px] font-normal text-slate-500">{{ $ch->student?->identification_number }}</div></td>
                                    <td class="py-2 pr-3 text-xs">{{ $ch->concept }}<div class="text-[11px] text-slate-500">{{ $ch->enrollment?->edition?->course?->name }}</div></td>
                                    <td class="py-2 pr-3 text-xs font-semibold text-rose-700">{{ $ch->due_date?->format('d/m/Y') }}</td>
                                    <td class="py-2 text-right font-mono font-bold text-rose-700">₡{{ number_format((float) $ch->balance, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-4 text-center text-emerald-700 font-medium">No hay cargos vencidos en morosidad.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @elseif($metricDetail['key'] === 'graduations')
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr><th class="py-2 pr-3">Acta / Libro</th><th class="py-2 pr-3">Graduada</th><th class="py-2 pr-3">Curso</th><th class="py-2 pr-3">Nota</th><th class="py-2">Fecha</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($metricDetail['items'] as $grad)
                                <tr>
                                    <td class="py-2 pr-3 font-mono text-xs font-bold">{{ $grad->act_number }}<div class="text-[11px] font-normal text-slate-500">T:{{ $grad->tomo }} F:{{ $grad->folio }} A:{{ $grad->asiento }}</div></td>
                                    <td class="py-2 pr-3 font-semibold text-slate-900">
                                        {{ $grad->student?->full_name }}
                                        @if($grad->is_academic_excellence)
                                            <span class="ml-1 cecap-badge bg-emerald-100 text-emerald-900">★ Excelencia</span>
                                        @endif
                                    </td>
                                    <td class="py-2 pr-3 text-xs">{{ $grad->enrollment?->edition?->course?->name }}</td>
                                    <td class="py-2 pr-3 text-xs font-bold">{{ number_format((float) $grad->final_grade, 1) }} / 100</td>
                                    <td class="py-2 text-xs text-slate-600">{{ $grad->graduation_date?->format('d/m/Y') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-4 text-center text-slate-500">Sin graduaciones emitidas aún.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @elseif($metricDetail['key'] === 'staff')
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr><th class="py-2 pr-3">Colaborador</th><th class="py-2 pr-3">Identificación</th><th class="py-2 pr-3">Vinculación</th><th class="py-2 pr-3">Puesto / Especialidad</th><th class="py-2">Contacto</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($metricDetail['items'] as $sm)
                                <tr>
                                    <td class="py-2 pr-3 font-semibold text-slate-900">{{ $sm->full_name }}</td>
                                    <td class="py-2 pr-3 text-xs">{{ $sm->identification_number }}</td>
                                    <td class="py-2 pr-3 text-xs"><span class="cecap-badge bg-slate-100 text-slate-800">{{ ucfirst(str_replace('_', ' ', $sm->employment_type)) }}</span></td>
                                    <td class="py-2 pr-3 text-xs">{{ $sm->position_title ?: ($sm->specialty ?: '—') }}</td>
                                    <td class="py-2 text-xs text-slate-600">{{ $sm->phone }} · {{ $sm->email }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-4 text-center text-slate-500">Sin colaboradores activos registrados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @endif
            </div>
        @endif
    @endif

    @if($teacherEditions->isNotEmpty())
        <div class="cecap-card space-y-3">
            <h3 class="text-base font-bold text-slate-900">Mis Grupos Asignados como Profesora</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($teacherEditions as $ed)
                    <div class="rounded-xl border border-slate-200 p-4 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-bold text-slate-900">{{ $ed->name }}</div>
                            <div class="text-xs text-slate-500">{{ $ed->course?->name }} · {{ $ed->start_date?->format('d/m/Y') }}</div>
                        </div>
                        <a href="{{ route('seguimiento') }}" class="cecap-btn-secondary !px-3 text-xs">Seguimiento</a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Portal de Alumna (visible para Alumna y también en escenario Multirrol ej. Profesora + Alumna) --}}
    @if($studentProfile)
        <div class="cecap-card space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
                <div>
                    <h3 class="text-lg font-bold text-brand-950">Mi Portal de Alumna — {{ $studentProfile->student_code }}</h3>
                    <p class="text-xs text-slate-500">{{ $studentProfile->full_name }} · {{ $studentProfile->identification_number }}</p>
                </div>
                <button type="button"
                        data-pdf-modal-url="{{ route('pdf.habilidades', $studentProfile) }}"
                        data-pdf-modal-title="Constancia de Habilidades Blandas"
                        class="cecap-btn-secondary text-xs">
                    Ver Constancia Habilidades Blandas PDF
                </button>
            </div>

            <div class="space-y-3">
                <h4 class="text-sm font-bold text-slate-800">Mis Matrículas e Inscripciones</h4>
                @forelse($studentProfile->enrollments as $enr)
                    <div class="rounded-xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="font-bold text-slate-900">{{ $enr->edition?->course?->name }} — {{ $enr->edition?->name }}</div>
                            <div class="text-xs text-slate-600 mt-0.5">
                                Código: <strong>{{ $enr->enrollment_code }}</strong> ·
                                Estado: <span class="uppercase font-semibold text-brand-900">{{ str_replace('_', ' ', $enr->status) }}</span> ·
                                Promedio: <strong>{{ number_format($enr->calculateFinalGrade(), 1) }}</strong> ·
                                Asistencia: <strong>{{ number_format($enr->calculateAttendancePercent(), 0) }}%</strong>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button"
                                    data-pdf-modal-url="{{ route('pdf.planilla', $enr) }}"
                                    data-pdf-modal-title="Planilla {{ $enr->enrollment_code }}"
                                    class="cecap-btn-primary !px-3 text-xs">
                                Ver / Imprimir Planilla PDF
                            </button>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Aún no posee matrículas registradas. Puede iniciar una solicitud en el Portal de Inscripción.</p>
                @endforelse
            </div>

            @if($studentProfile->paymentReceipts->isNotEmpty())
                <div class="space-y-2">
                    <h4 class="text-sm font-bold text-slate-800">Mis Recibos de Pago</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach($studentProfile->paymentReceipts as $rec)
                            <div class="rounded-xl border border-slate-200 p-3 flex items-center justify-between gap-2 text-sm">
                                <div>
                                    <div class="font-bold">{{ $rec->receipt_number }}</div>
                                    <div class="text-xs text-slate-500">{{ $rec->paid_at?->format('d/m/Y') }} · ₡{{ number_format((float) $rec->total_amount, 2) }}</div>
                                </div>
                                <button type="button"
                                        data-pdf-modal-url="{{ route('pdf.recibo', $rec) }}"
                                        data-pdf-modal-title="Recibo {{ $rec->receipt_number }}"
                                        class="cecap-btn-secondary !px-3 text-xs">
                                    Ver Recibo
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

    @if(!empty($canResetPasswords) && $resettableUsers->isNotEmpty())
        <div class="cecap-card border-amber-200 bg-amber-50/30 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-brand-950">Soporte de Acceso: Borrar Clave y Asignar Clave Temporal (CeCap1234*)</h3>
                    <p class="text-xs text-slate-600">
                        Disponible para <strong>Dirección</strong>, <strong>Coordinación Académica</strong> y <strong>Asistente Administrativo</strong>. Al restablecer, la clave anterior se borra y queda en <code>CeCap1234*</code> con cambio obligatorio al ingresar.
                    </p>
                </div>
            </div>

            @if($reset_feedback)
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                    {{ $reset_feedback }}
                </div>
            @endif

            <form wire:submit="resetUserPassword" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3">
                <div class="flex-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Seleccionar Usuario</label>
                    <select wire:model="reset_user_id" class="cecap-input bg-white" required>
                        <option value="">-- Seleccione el usuario al que desea borrar la clave --</option>
                        @foreach($resettableUsers as $ru)
                            <option value="{{ $ru->id }}">{{ $ru->name }} — {{ $ru->email }} ({{ $ru->role_labels }})</option>
                        @endforeach
                    </select>
                    @error('reset_user_id') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                </div>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-amber-600 px-5 text-xs sm:text-sm font-bold text-white hover:bg-amber-700 cursor-pointer">
                    Borrar Clave y Asignar CeCap1234*
                </button>
            </form>
        </div>
    @endif
</div>
