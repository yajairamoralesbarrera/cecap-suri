<div class="space-y-6">
    @if($feedback)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
            {{ $feedback }}
        </div>
    @endif

    {{-- Barra Superior de Período y Acciones Globales --}}
    <div class="cecap-card space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold text-brand-950">Control Mensual IMAS — {{ $periodLabel }}</h2>
                <p class="text-xs text-slate-500">
                    Seguimiento mensual por alumna patrocinada de los abonos IMAS a cuenta SURÍ (9 rubros) y emisión de Cartas Mensuales de Asistencia.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ $excelUrl }}" class="cecap-btn-secondary !min-h-10 text-xs">
                    Descargar Excel Mensual (.xlsx)
                </a>
                @if($matrix['kpis']['students_count'] > 0)
                    <button type="button"
                            data-pdf-modal-url="{{ $batchLettersUrl }}"
                            data-pdf-modal-title="Cartas Mensuales de Asistencia IMAS — {{ $periodLabel }}"
                            class="cecap-btn-primary !min-h-10 text-xs">
                        Ver Todas las Cartas del Mes (PDF)
                    </button>
                    <a href="{{ $batchLettersUrl }}&descargar=1"
                       class="inline-flex min-h-10 items-center justify-center rounded-xl border border-emerald-500 bg-emerald-50 px-3.5 text-xs font-bold text-emerald-950 hover:bg-emerald-100">
                        Descargar Lote PDF
                    </a>
                @endif
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label class="cecap-label">Mes</label>
                <select wire:model.live="filter_month" class="cecap-input bg-white">
                    @foreach($months as $mNum => $mName)
                        <option value="{{ $mNum }}">{{ $mName }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="cecap-label">Año</label>
                <select wire:model.live="filter_year" class="cecap-input bg-white">
                    @foreach($years as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="cecap-label">Curso / Programa</label>
                <select wire:model.live="filter_course_id" class="cecap-input bg-white">
                    <option value="">Todos los cursos</option>
                    @foreach($courses as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="cecap-label">Firmante Carta IMAS</label>
                <select wire:model.live="letter_signer" class="cecap-input bg-white">
                    @foreach($signatoryOptions as $sigKey => $sigOpt)
                        <option value="{{ $sigKey }}">{{ $sigOpt['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="cecap-label">Buscar alumna</label>
                <input type="text" wire:model.live.debounce.300ms="filter_search" class="cecap-input" placeholder="Nombre, cédula o código...">
            </div>
        </div>
    </div>

    {{-- KPIs del Período --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="cecap-card">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Alumnas Patrocinadas IMAS</div>
            <div class="mt-1 text-2xl font-bold text-brand-950">{{ $matrix['kpis']['students_count'] }}</div>
            <div class="mt-1 text-xs text-slate-500">{{ $matrix['kpis']['movements_count'] }} movimiento(s) en {{ $periodLabel }}</div>
        </div>
        <div class="cecap-card border-emerald-200 bg-emerald-50/40">
            <div class="text-xs font-semibold uppercase tracking-wide text-emerald-800">Abonado en Cuenta SURÍ</div>
            <div class="mt-1 text-2xl font-bold text-emerald-900">₡{{ number_format((float) $matrix['kpis']['deposited_total'], 2) }}</div>
            <div class="mt-1 text-xs text-emerald-700">Total efectivamente depositado en el mes</div>
        </div>
        <div class="cecap-card border-amber-200 bg-amber-50/40">
            <div class="text-xs font-semibold uppercase tracking-wide text-amber-800">Pendiente por Recibir</div>
            <div class="mt-1 text-2xl font-bold text-amber-900">₡{{ number_format((float) $matrix['kpis']['pending_total'], 2) }}</div>
            <div class="mt-1 text-xs text-amber-700">Aprobado total: ₡{{ number_format((float) $matrix['kpis']['approved_total'], 2) }}</div>
        </div>
        <div class="cecap-card border-sky-200 bg-sky-50/40">
            <div class="text-xs font-semibold uppercase tracking-wide text-sky-800">Cartas de Asistencia</div>
            <div class="mt-1 text-2xl font-bold text-sky-900">{{ $matrix['kpis']['letters_delivered'] }} / {{ $matrix['kpis']['students_count'] }}</div>
            <div class="mt-1 text-xs text-sky-700">{{ $matrix['kpis']['letters_issued'] }} emitida(s) · {{ $matrix['kpis']['letters_delivered'] }} entregada(s)</div>
        </div>
    </div>

    {{-- Navegación por Pestañas --}}
    <div class="flex flex-wrap gap-2">
        <button type="button" wire:click="setTab('matrix')"
                class="{{ $tab === 'matrix' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }} !min-h-10 text-xs">
            Matriz Mensual por Alumna
        </button>
        @if($canManage)
            <button type="button" wire:click="setTab('register')"
                    class="{{ $tab === 'register' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }} !min-h-10 text-xs">
                + Registrar Abono IMAS (9 Rubros)
            </button>
        @endif
        <button type="button" wire:click="setTab('history')"
                class="{{ $tab === 'history' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }} !min-h-10 text-xs">
            Historial de Abonos ({{ $matrix['disbursements']->count() }})
        </button>
        <button type="button" wire:click="setTab('letters')"
                class="{{ $tab === 'letters' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }} !min-h-10 text-xs">
            Cartas Mensuales de Asistencia IMAS
        </button>
    </div>

    {{-- TAB 1: MATRIZ MENSUAL POR ALUMNA X 9 RUBROS --}}
    @if($tab === 'matrix')
        <div class="cecap-card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-bold text-brand-950">Control Mensual por Alumna y Rubro — {{ $periodLabel }}</h3>
                    <p class="text-xs text-slate-500">Montos abonados por el IMAS a cuenta de CeCap SURÍ desglosados por los 9 rubros.</p>
                </div>
                @if($canManage && $nonImasStudents->isNotEmpty())
                    <form wire:submit="linkStudentToImas" class="flex flex-wrap items-center gap-2">
                        <select wire:model="sponsor_student_id" class="cecap-input !min-h-9 !py-1.5 text-xs bg-white min-w-[220px]">
                            <option value="">+ Vincular alumna al control IMAS...</option>
                            @foreach($nonImasStudents as $st)
                                <option value="{{ $st->id }}">{{ $st->full_name }} ({{ $st->identification_number }})</option>
                            @endforeach
                        </select>
                        <button type="submit" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">Vincular IMAS</button>
                    </form>
                @endif
            </div>
            @error('sponsor_student_id') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

            {{-- Resumen rápido por los 9 rubros --}}
            <div class="grid gap-2 grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 xl:grid-cols-9">
                @foreach($shortCategories as $catKey => $shortLabel)
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-2.5 py-2">
                        <div class="text-[11px] font-semibold text-slate-600 truncate" title="{{ $categories[$catKey] }}">{{ $shortLabel }}</div>
                        <div class="mt-0.5 text-xs font-bold text-brand-950">₡{{ number_format((float) ($matrix['categoryTotals'][$catKey] ?? 0), 0) }}</div>
                    </div>
                @endforeach
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-brand-950 text-white">
                        <tr>
                            <th class="px-3 py-2.5 text-left font-semibold whitespace-nowrap">Alumna / Curso</th>
                            @foreach($shortCategories as $catKey => $shortLabel)
                                <th class="px-2 py-2.5 text-right font-semibold whitespace-nowrap" title="{{ $categories[$catKey] }}">{{ $shortLabel }}</th>
                            @endforeach
                            <th class="px-2.5 py-2.5 text-right font-semibold whitespace-nowrap bg-brand-900">Total Abonado</th>
                            <th class="px-2.5 py-2.5 text-center font-semibold whitespace-nowrap">Asist. Mes</th>
                            <th class="px-3 py-2.5 text-right font-semibold whitespace-nowrap">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($matrix['rows'] as $row)
                            @php
                                $st = $row['student'];
                                $att = $row['attendance'];
                                $badgeClass = match ($att['level_badge']) {
                                    'emerald' => 'bg-emerald-100 text-emerald-900',
                                    'green' => 'bg-green-100 text-green-900',
                                    'amber' => 'bg-amber-100 text-amber-900',
                                    'rose' => 'bg-rose-100 text-rose-900',
                                    default => 'bg-slate-100 text-slate-600',
                                };
                                $studentLetterUrl = route('pdf.imas.carta-asistencia', ['student' => $st, 'year' => $filter_year, 'month' => $filter_month, 'signer' => $letter_signer]);
                                $studentExcelUrl = route('imas.export.excel', ['year' => $filter_year, 'month' => $filter_month, 'student_id' => $st->id]);
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    <div class="font-semibold text-slate-900">{{ $st->full_name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $st->identification_number }} · {{ $row['course_name'] }}</div>
                                    @if($row['other_descriptions'])
                                        <div class="text-[10px] text-amber-700 mt-0.5">Otros: {{ $row['other_descriptions'] }}</div>
                                    @endif
                                </td>
                                @foreach(array_keys($shortCategories) as $catKey)
                                    @php $val = (float) ($row['by_category'][$catKey] ?? 0); @endphp
                                    <td class="px-2 py-2.5 text-right whitespace-nowrap {{ $val > 0 ? 'font-semibold text-slate-900' : 'text-slate-300' }}">
                                        {{ $val > 0 ? '₡'.number_format($val, 0) : '—' }}
                                    </td>
                                @endforeach
                                <td class="px-2.5 py-2.5 text-right whitespace-nowrap font-bold text-emerald-900 bg-emerald-50/40">
                                    ₡{{ number_format((float) $row['deposited_total'], 2) }}
                                    @if($row['pending_total'] > 0)
                                        <div class="text-[10px] font-medium text-amber-700">Pend: ₡{{ number_format((float) $row['pending_total'], 0) }}</div>
                                    @endif
                                </td>
                                <td class="px-2.5 py-2.5 text-center whitespace-nowrap">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-bold {{ $badgeClass }}">
                                        {{ $att['total_sessions'] > 0 ? number_format((float) $att['attendance_percent'], 1).'%' : 'Sin reg.' }}
                                    </span>
                                    <div class="text-[10px] text-slate-500 mt-0.5">{{ $att['effective_attended'] }}/{{ $att['total_sessions'] }} ses.</div>
                                </td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if($canManage)
                                            <button type="button"
                                                    wire:click="openRegisterForStudent({{ $st->id }})"
                                                    class="cecap-btn-secondary !min-h-8 !px-2.5 text-[11px]">
                                                + Abono
                                            </button>
                                        @endif
                                        <a href="{{ $studentExcelUrl }}"
                                           title="Descargar Excel IMAS de {{ $st->full_name }}"
                                           class="inline-flex min-h-8 items-center rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                            Excel
                                        </a>
                                        <button type="button"
                                                data-pdf-modal-url="{{ $studentLetterUrl }}"
                                                data-pdf-modal-title="Carta Asistencia IMAS — {{ $st->full_name }} ({{ $periodLabel }})"
                                                class="inline-flex min-h-8 items-center rounded-lg border border-emerald-400 bg-emerald-50 px-2 text-[11px] font-semibold text-emerald-950 hover:bg-emerald-100 cursor-pointer">
                                            Ver Carta
                                        </button>
                                        <a href="{{ $studentLetterUrl }}&descargar=1"
                                           title="Descargar Carta PDF de {{ $st->full_name }}"
                                           class="inline-flex min-h-8 items-center rounded-lg bg-brand-900 px-2 text-[11px] font-semibold text-white hover:bg-brand-800">
                                            Descargar PDF
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="px-4 py-8 text-center text-sm text-slate-500">
                                    No se encontraron alumnas patrocinadas por IMAS para el filtro actual. Puede vincular cualquier alumna activa con el selector superior.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($matrix['rows']->isNotEmpty())
                        <tfoot class="bg-slate-100 font-bold text-slate-900">
                            <tr>
                                <td class="px-3 py-2.5 text-left">TOTALES {{ mb_strtoupper($periodLabel) }}</td>
                                @foreach(array_keys($shortCategories) as $catKey)
                                    <td class="px-2 py-2.5 text-right whitespace-nowrap">
                                        ₡{{ number_format((float) ($matrix['categoryTotals'][$catKey] ?? 0), 0) }}
                                    </td>
                                @endforeach
                                <td class="px-2.5 py-2.5 text-right whitespace-nowrap text-emerald-950">
                                    ₡{{ number_format((float) $matrix['kpis']['deposited_total'], 2) }}
                                </td>
                                <td colspan="2" class="px-3 py-2.5 text-right text-[11px] text-slate-600">
                                    {{ $matrix['kpis']['students_count'] }} alumna(s) IMAS
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 2: REGISTRAR ABONO IMAS (MULTI-RUBRO) --}}
    @if($tab === 'register' && $canManage)
        <div class="cecap-card space-y-5">
            <div>
                <h3 class="text-base font-bold text-brand-950">Registrar Abono Mensual IMAS — {{ $periodLabel }}</h3>
                <p class="text-xs text-slate-500">
                    Registre en un solo paso uno o varios rubros abonados por el IMAS a cuenta de CeCap SURÍ para una alumna en <strong>{{ $periodLabel }}</strong>.
                </p>
            </div>

            <form wire:submit="saveDisbursements" class="space-y-5">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="cecap-label">Alumna Beneficiaria IMAS *</label>
                        <select wire:model.live="form_student_id" class="cecap-input bg-white" required>
                            <option value="">Seleccione alumna...</option>
                            @foreach($allImasStudents as $st)
                                <option value="{{ $st->id }}">{{ $st->full_name }} — {{ $st->identification_number }}</option>
                            @endforeach
                        </select>
                        @error('form_student_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="cecap-label">Curso / Matrícula Asociada</label>
                        <select wire:model="form_enrollment_id" class="cecap-input bg-white">
                            <option value="">Automática (matrícula principal)</option>
                            @foreach($selectedStudentEnrollments as $enr)
                                <option value="{{ $enr->id }}">{{ $enr->edition?->course?->name ?? 'Curso' }} ({{ $enr->enrollment_code }} · {{ $enr->status }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="cecap-label">Estado del Abono *</label>
                        <select wire:model="form_status" class="cecap-input bg-white">
                            <option value="abonado">Abonado en cuenta SURÍ</option>
                            <option value="pendiente">Aprobado / Pendiente de abono</option>
                            <option value="parcial">Abono parcial</option>
                        </select>
                        @error('form_status') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="cecap-label">Fecha de Depósito Bancario</label>
                        <input type="date" wire:model="form_deposit_date" class="cecap-input">
                        @error('form_deposit_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="cecap-label">Referencia Bancaria / Oficio IMAS</label>
                        <input type="text" wire:model="form_bank_reference" class="cecap-input" placeholder="Ej. TRF-IMAS-2026-88412">
                        @error('form_bank_reference') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="cecap-label">N.° Expediente / Boleta IMAS</label>
                        <input type="text" wire:model="form_imas_file_number" class="cecap-input" placeholder="Ej. EXP-IMAS-10452 (opcional)">
                        @error('form_imas_file_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Grilla de los 9 Rubros IMAS --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="text-sm font-bold text-brand-950">Desglose por Rubro IMAS (en colones ₡)</h4>
                        <span class="text-xs text-slate-500">Complete solo los rubros que correspondan a este depósito. Si deja "Aprobado" vacío, se asume igual al "Abonado".</span>
                    </div>
                    @error('items') <p class="text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror

                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($categories as $catKey => $catLabel)
                            <div class="rounded-xl border border-slate-200 bg-white p-3 space-y-2">
                                <div class="text-xs font-bold text-brand-950">{{ $catLabel }}</div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[11px] font-medium text-slate-500">Abonado (₡)</label>
                                        <input type="number" step="0.01" min="0"
                                               wire:model="rubro_deposited.{{ $catKey }}"
                                               class="cecap-input !min-h-9 !py-1 text-xs" placeholder="0.00">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-medium text-slate-500">Aprobado (₡)</label>
                                        <input type="number" step="0.01" min="0"
                                               wire:model="rubro_approved.{{ $catKey }}"
                                               class="cecap-input !min-h-9 !py-1 text-xs" placeholder="Opcional">
                                    </div>
                                </div>
                                @if($catKey === 'otros')
                                    <div>
                                        <label class="block text-[11px] font-medium text-slate-500">Detalle del rubro "Otros" *</label>
                                        <input type="text" wire:model="form_other_concept"
                                               class="cecap-input !min-h-9 !py-1 text-xs"
                                               placeholder="Ej. Uniforme, transporte, póliza adicional...">
                                        @error('other_concept') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 items-start">
                    <div>
                        <label class="cecap-label">Observaciones generales</label>
                        <textarea wire:model="form_notes" rows="2" class="cecap-input" placeholder="Notas adicionales del depósito o resolución IMAS..."></textarea>
                    </div>

                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3.5 space-y-1.5">
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input type="checkbox" wire:model="form_apply_to_finance" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-900">
                            <span class="text-xs text-slate-800">
                                <strong class="text-emerald-950">Aplicar Matrícula y Mensualidades en Finanzas y Caja</strong><br>
                                <span class="text-slate-600">Si marca esta opción, el sistema también emitirá un recibo automático en Caja rebajando los cargos pendientes de la alumna. Déjela desmarcada si ya importó el pago desde Xero.</span>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="flex flex-wrap justify-end gap-2">
                    <button type="button" wire:click="setTab('matrix')" class="cecap-btn-secondary">Cancelar</button>
                    <button type="submit" class="cecap-btn-primary">Guardar Abonos IMAS</button>
                </div>
            </form>
        </div>
    @endif

    {{-- TAB 3: HISTORIAL DE ABONOS Y ANULACIONES AUDITADAS --}}
    @if($tab === 'history')
        <div class="cecap-card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-brand-950">Historial Detallado de Abonos IMAS — {{ $periodLabel }}</h3>
                    <p class="text-xs text-slate-500">Registro trazable con política de cero borrado físico (solo anulación con motivo).</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <select wire:model.live="filter_category" class="cecap-input !min-h-9 !py-1 text-xs bg-white">
                        <option value="">Todos los rubros</option>
                        @foreach($categories as $catKey => $catLabel)
                            <option value="{{ $catKey }}">{{ $catLabel }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="filter_status" class="cecap-input !min-h-9 !py-1 text-xs bg-white">
                        <option value="">Todos los estados</option>
                        @foreach($statusLabels as $stKey => $stLabel)
                            <option value="{{ $stKey }}">{{ $stLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if($voidingDisbursementId)
                <div class="rounded-xl border border-rose-300 bg-rose-50 p-4 space-y-3">
                    <div class="text-sm font-bold text-rose-900">Anular Movimiento IMAS #{{ $voidingDisbursementId }}</div>
                    <p class="text-xs text-rose-800">El movimiento permanecerá en bitácora como <strong>Anulado</strong> (cero borrado físico). Indique el motivo:</p>
                    <input type="text" wire:model="void_reason" class="cecap-input bg-white" placeholder="Ej. Error de digitación en monto o depósito duplicado...">
                    @error('void_reason') <p class="text-xs text-rose-700 font-semibold">{{ $message }}</p> @enderror
                    <div class="flex gap-2">
                        <button type="button" wire:click="confirmVoidDisbursement" class="inline-flex min-h-9 items-center rounded-xl bg-rose-700 px-3.5 text-xs font-semibold text-white hover:bg-rose-800 cursor-pointer">
                            Confirmar Anulación
                        </button>
                        <button type="button" wire:click="cancelVoidDisbursement" class="cecap-btn-secondary !min-h-9 text-xs">Cancelar</button>
                    </div>
                </div>
            @endif

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-100 text-slate-700">
                        <tr>
                            <th class="px-3 py-2 text-left font-semibold">Fecha Dep.</th>
                            <th class="px-3 py-2 text-left font-semibold">Alumna</th>
                            <th class="px-3 py-2 text-left font-semibold">Rubro / Concepto</th>
                            <th class="px-3 py-2 text-right font-semibold">Aprobado</th>
                            <th class="px-3 py-2 text-right font-semibold">Abonado</th>
                            <th class="px-3 py-2 text-left font-semibold">Ref. / Expediente</th>
                            <th class="px-3 py-2 text-left font-semibold">Estado</th>
                            @if($canManage)
                                <th class="px-3 py-2 text-right font-semibold">Acción</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($filteredDisbursements as $d)
                            <tr class="{{ $d->status === 'anulado' ? 'bg-rose-50/40 text-slate-400 line-through' : 'hover:bg-slate-50/70' }}">
                                <td class="px-3 py-2 whitespace-nowrap">{{ $d->deposit_date?->format('d/m/Y') ?? 'Pendiente' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">
                                    <div class="font-semibold text-slate-900">{{ $d->student?->full_name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $d->enrollment?->edition?->course?->name ?? '—' }}</div>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex rounded-md bg-brand-50 px-2 py-0.5 text-[11px] font-bold text-brand-900">{{ $d->category_label }}</span>
                                    <div class="text-[11px] text-slate-600 mt-0.5">{{ $d->concept }}</div>
                                    @if($d->linkedReceipt)
                                        <div class="text-[10px] text-emerald-700">Recibo Caja: {{ $d->linkedReceipt->receipt_number }}</div>
                                    @endif
                                    @if($d->void_reason)
                                        <div class="text-[10px] text-rose-700 no-underline">Anulado: {{ $d->void_reason }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-right whitespace-nowrap">₡{{ number_format((float) $d->approved_amount, 2) }}</td>
                                <td class="px-3 py-2 text-right whitespace-nowrap font-bold text-emerald-900">₡{{ number_format((float) $d->deposited_amount, 2) }}</td>
                                <td class="px-3 py-2 whitespace-nowrap text-[11px]">
                                    <div>{{ $d->bank_reference ?: '—' }}</div>
                                    @if($d->imas_file_number)
                                        <div class="text-slate-500">Exp: {{ $d->imas_file_number }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-2 whitespace-nowrap">
                                    @php
                                        $stBadge = match ($d->status) {
                                            'abonado' => 'bg-emerald-100 text-emerald-900',
                                            'pendiente' => 'bg-amber-100 text-amber-900',
                                            'parcial' => 'bg-sky-100 text-sky-900',
                                            'anulado' => 'bg-rose-100 text-rose-900',
                                            default => 'bg-slate-100 text-slate-700',
                                        };
                                    @endphp
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $stBadge }}">
                                        {{ $d->status_label }}
                                    </span>
                                </td>
                                @if($canManage)
                                    <td class="px-3 py-2 text-right whitespace-nowrap">
                                        @if($d->status !== 'anulado')
                                            <button type="button"
                                                    wire:click="startVoidDisbursement({{ $d->id }})"
                                                    class="inline-flex min-h-8 items-center rounded-lg border border-rose-300 bg-rose-50 px-2.5 text-[11px] font-semibold text-rose-800 hover:bg-rose-100 cursor-pointer">
                                                Anular
                                            </button>
                                        @else
                                            <span class="text-[11px] text-slate-400">—</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? 8 : 7 }}" class="px-4 py-8 text-center text-sm text-slate-500">
                                    No hay abonos IMAS registrados para {{ $periodLabel }} con los filtros seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 4: CARTAS MENSUALES DE ASISTENCIA IMAS --}}
    @if($tab === 'letters')
        <div class="cecap-card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-brand-950">Cartas Mensuales de Asistencia IMAS — {{ $periodLabel }}</h3>
                    <p class="text-xs text-slate-500">
                        Constancia oficial mensual firmada por <strong>{{ $signatoryOptions[$letter_signer]['label'] ?? 'Directora' }}</strong> (puede elegir entre Directora, Coordinadora Académica o Asistente Administrativo en el selector superior). 1 hoja tamaño Carta por alumna.
                    </p>
                </div>
                @if($matrix['kpis']['students_count'] > 0)
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                data-pdf-modal-url="{{ $batchLettersUrl }}"
                                data-pdf-modal-title="Todas las Cartas IMAS — {{ $periodLabel }}"
                                class="cecap-btn-secondary !min-h-10 text-xs">
                            Ver Lote ({{ $matrix['kpis']['students_count'] }} hoja(s))
                        </button>
                        <a href="{{ $batchLettersUrl }}&descargar=1"
                           class="cecap-btn-primary !min-h-10 text-xs">
                            Descargar Lote Completo del Mes (PDF)
                        </a>
                    </div>
                @endif
            </div>

            @if($editingLetterStudentId)
                <div class="rounded-xl border border-brand-200 bg-brand-50/40 p-4 space-y-3">
                    <div class="text-sm font-bold text-brand-950">Observaciones Institucionales para la Carta de {{ $periodLabel }}</div>
                    <textarea wire:model="letter_observations" rows="2" class="cecap-input bg-white" placeholder="Ej. La estudiante mantiene excelente puntualidad y desempeño académico..."></textarea>
                    <div class="flex gap-2">
                        <button type="button" wire:click="saveLetterObservations" class="cecap-btn-primary !min-h-9 text-xs">Guardar Observación</button>
                        <button type="button" wire:click="cancelLetterObservations" class="cecap-btn-secondary !min-h-9 text-xs">Cancelar</button>
                    </div>
                </div>
            @endif

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-brand-950 text-white">
                        <tr>
                            <th class="px-3 py-2.5 text-left font-semibold">Alumna / Curso</th>
                            <th class="px-2 py-2.5 text-center font-semibold">Sesiones</th>
                            <th class="px-2 py-2.5 text-center font-semibold">Pres. / Tard. / Just.</th>
                            <th class="px-2 py-2.5 text-center font-semibold">Ausentes</th>
                            <th class="px-2.5 py-2.5 text-center font-semibold">% Asistencia / Nivel</th>
                            <th class="px-2.5 py-2.5 text-center font-semibold">Hab. Blandas</th>
                            <th class="px-2.5 py-2.5 text-left font-semibold">Estado Carta</th>
                            <th class="px-3 py-2.5 text-right font-semibold">Acciones por Alumna</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($matrix['rows'] as $row)
                            @php
                                $st = $row['student'];
                                $att = $row['attendance'];
                                $letter = $row['letter'];
                                $badgeClass = match ($att['level_badge']) {
                                    'emerald' => 'bg-emerald-100 text-emerald-900',
                                    'green' => 'bg-green-100 text-green-900',
                                    'amber' => 'bg-amber-100 text-amber-900',
                                    'rose' => 'bg-rose-100 text-rose-900',
                                    default => 'bg-slate-100 text-slate-600',
                                };
                                $studentLetterUrl = route('pdf.imas.carta-asistencia', ['student' => $st, 'year' => $filter_year, 'month' => $filter_month, 'signer' => $letter_signer]);
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-3 py-2.5">
                                    <div class="font-semibold text-slate-900">{{ $st->full_name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $st->identification_number }} · {{ $row['course_name'] }}</div>
                                    @if($letter?->observations)
                                        <div class="text-[10px] text-brand-800 mt-0.5">Obs: {{ $letter->observations }}</div>
                                    @endif
                                </td>
                                <td class="px-2 py-2.5 text-center font-bold">{{ $att['total_sessions'] }}</td>
                                <td class="px-2 py-2.5 text-center whitespace-nowrap">
                                    {{ $att['present'] }} / {{ $att['late'] }} / {{ $att['excused'] }}
                                </td>
                                <td class="px-2 py-2.5 text-center font-semibold {{ $att['absent'] > 0 ? 'text-rose-700' : 'text-slate-400' }}">
                                    {{ $att['absent'] }}
                                </td>
                                <td class="px-2.5 py-2.5 text-center whitespace-nowrap">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $badgeClass }}">
                                        {{ $att['total_sessions'] > 0 ? number_format((float) $att['attendance_percent'], 1).'%' : 'N/A' }} · {{ $att['level_label'] }}
                                    </span>
                                </td>
                                <td class="px-2.5 py-2.5 text-center whitespace-nowrap text-slate-600">
                                    @if($att['soft_skills_total'] > 0)
                                        {{ $att['soft_skills_attended'] }}/{{ $att['soft_skills_total'] }} ({{ number_format((float) $att['soft_skills_percent'], 0) }}%)
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-2.5 py-2.5 whitespace-nowrap">
                                    @if($letter?->delivered_at)
                                        <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-900">
                                            Entregada {{ $letter->delivered_at->format('d/m/Y') }}
                                        </span>
                                        <div class="text-[10px] text-slate-500">{{ $letter->letter_number }}@if($letter->signer_title) · {{ $letter->signer_title }}@endif</div>
                                    @elseif($letter)
                                        <span class="inline-flex rounded-full bg-sky-100 px-2 py-0.5 text-[11px] font-semibold text-sky-900">
                                            Emitida ({{ $letter->letter_number }})
                                        </span>
                                        @if($letter->signer_title)
                                            <div class="text-[10px] text-slate-500">Firma: {{ $letter->signer_title }}</div>
                                        @endif
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-600">
                                            Pendiente de emisión
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if($canManage)
                                            <button type="button"
                                                    wire:click="openLetterObservations({{ $st->id }})"
                                                    class="cecap-btn-secondary !min-h-8 !px-2 text-[11px]">
                                                Obs.
                                            </button>
                                            @if(! $letter?->delivered_at)
                                                <button type="button"
                                                        wire:click="markMonthlyLetterDelivered({{ $st->id }})"
                                                        class="inline-flex min-h-8 items-center rounded-lg border border-sky-300 bg-sky-50 px-2 text-[11px] font-semibold text-sky-900 hover:bg-sky-100 cursor-pointer">
                                                    Entregada
                                                </button>
                                            @endif
                                        @endif
                                        <button type="button"
                                                data-pdf-modal-url="{{ $studentLetterUrl }}"
                                                data-pdf-modal-title="Carta Mensual IMAS — {{ $st->full_name }} ({{ $periodLabel }})"
                                                class="inline-flex min-h-8 items-center rounded-lg border border-emerald-400 bg-emerald-50 px-2 text-[11px] font-semibold text-emerald-950 hover:bg-emerald-100 cursor-pointer">
                                            Ver Carta
                                        </button>
                                        <a href="{{ $studentLetterUrl }}&descargar=1"
                                           class="inline-flex min-h-8 items-center rounded-lg bg-brand-900 px-2.5 text-[11px] font-semibold text-white hover:bg-brand-800">
                                            Descargar PDF
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">
                                    No hay alumnas patrocinadas por IMAS para el filtro seleccionado.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
