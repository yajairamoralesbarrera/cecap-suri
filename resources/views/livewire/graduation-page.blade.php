<div class="space-y-6">
    @if($feedback)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">{{ $feedback }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc pl-4 space-y-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="setTab('issue')" class="{{ $tab === 'issue' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Elegibilidad y Emisión ({{ $graduations->count() }})</button>
            <button type="button" wire:click="setTab('soft_skills')" class="{{ $tab === 'soft_skills' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Carta Habilidades Blandas</button>
            <button type="button" wire:click="setTab('templates')" class="{{ $tab === 'templates' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Plantillas Gráficas por Curso ({{ $templates->count() }})</button>
        </div>
        @if($tab === 'issue' && auth()->user()->hasEffectivePermission('graduacion.manage'))
            <button type="button" wire:click="toggleConsecutivesPanel" class="inline-flex min-h-9 items-center justify-center rounded-xl border border-brand-300 bg-brand-50 px-3 py-1.5 text-xs font-bold text-brand-950 hover:bg-brand-100 cursor-pointer">
                {{ $showConsecutivesPanel ? 'Ocultar Consecutivos del Libro' : 'Actualizar Consecutivos (Tomo / Folio / Asiento / Acta)' }}
            </button>
        @endif
    </div>

    @if($tab === 'issue')
        {{-- PANEL OPCIONAL: ACTUALIZACIÓN DE CONSECUTIVOS HISTÓRICOS DEL LIBRO --}}
        @if($showConsecutivesPanel && auth()->user()->hasEffectivePermission('graduacion.manage'))
            <form wire:submit="saveBookConsecutives" class="cecap-card border-2 border-brand-300 bg-brand-50/50 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-brand-950">Actualización de Consecutivos del Libro de Graduaciones</h2>
                        <p class="text-xs text-slate-600">Configure aquí el Tomo, Folio, siguiente Asiento y siguiente N.° de Acta para continuar la numeración de sus libros físicos existentes antes del sistema.</p>
                    </div>
                    <button type="button" wire:click="toggleConsecutivesPanel" class="cecap-btn-secondary !min-h-8 !px-3 text-xs">Cerrar</button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tomo Actual *</label>
                        <input wire:model="cfg_tomo" type="text" required class="cecap-input bg-white" placeholder="Ej. IV o 04">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Folio Actual *</label>
                        <input wire:model="cfg_folio" type="text" required class="cecap-input bg-white" placeholder="Ej. 28">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Próximo Asiento (N.°) *</label>
                        <input wire:model="cfg_next_asiento" type="number" min="1" required class="cecap-input bg-white" placeholder="Ej. 145">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Prefijo de Acta *</label>
                        <input wire:model="cfg_act_prefix" type="text" required class="cecap-input bg-white" placeholder="Ej. ACTA">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Próximo Consecutivo Acta *</label>
                        <input wire:model="cfg_next_act_number" type="number" min="1" required class="cecap-input bg-white" placeholder="Ej. 145">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="text-xs text-slate-600">
                        Próximo sugerido actual: <strong>Tomo {{ $bookConsecutives['tomo'] }}</strong> · <strong>Folio {{ $bookConsecutives['folio'] }}</strong> · <strong>Asiento {{ $bookConsecutives['asiento'] }}</strong> · <strong>{{ $nextActPreview }}</strong>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="cecap-btn-primary text-xs">Guardar Consecutivos del Libro</button>
                        <button type="button" wire:click="toggleConsecutivesPanel" class="cecap-btn-secondary text-xs">Cancelar</button>
                    </div>
                </div>
            </form>
        @endif

        {{-- PASO 2: BORRADORES DE ACTA POR CURSO LISTOS PARA ENVÍO DEFINITIVO --}}
        @if($draftsByEdition->isNotEmpty())
            <div class="cecap-card border-2 border-emerald-500 bg-emerald-50/40 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-emerald-950">Paso 2: Borrador de Acta del Curso listo para Envío Definitivo ({{ $draftRecords->count() }} aprobadas)</h2>
                        <p class="text-xs text-emerald-900">Revise las alumnas aprobadas del curso y pulse <strong>Envío Definitivo</strong> para emitir <strong>1 sola Acta Oficial</strong> con sus Asientos consecutivos, Diplomas QR y el <strong>Diploma de Excelencia Académica</strong> al mejor promedio.</p>
                    </div>
                </div>

                @foreach($draftsByEdition as $edId => $edDrafts)
                    @php
                        $edFirst = $edDrafts->first();
                        $edCourseName = $edFirst?->enrollment?->edition?->course?->name ?? 'Curso';
                        $edName = $edFirst?->enrollment?->edition?->name ?? '';
                        $edMaxGrade = (float) $edDrafts->max(fn ($d) => (float) $d->final_grade);
                        $isFinalizing = (int) $finalizing_edition_id === (int) $edId;
                    @endphp
                    <div wire:key="draft-edition-{{ $edId }}" class="rounded-xl border border-emerald-300 bg-white overflow-hidden">
                        <div class="bg-emerald-100/70 px-4 py-3 flex flex-wrap items-center justify-between gap-3 border-b border-emerald-200">
                            <div>
                                <div class="text-sm font-bold text-emerald-950">{{ $edCourseName }}@if($edName) — {{ $edName }}@endif</div>
                                <div class="text-xs text-emerald-900">{{ $edDrafts->count() }} {{ $edDrafts->count() === 1 ? 'alumna aprobada' : 'alumnas aprobadas' }} en borrador · Mejor promedio del borrador: <strong>{{ number_format($edMaxGrade, 1) }} / 100</strong></div>
                            </div>
                            @if(auth()->user()->hasEffectivePermission('graduacion.manage'))
                                <button type="button" wire:click="startFinalizeEdition({{ $edId }})" class="cecap-btn-primary !min-h-9 !px-4 text-xs">
                                    Envío Definitivo del Acta ({{ $edDrafts->count() }})
                                </button>
                            @endif
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-xs sm:text-sm text-left">
                                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-100">
                                    <tr>
                                        <th class="py-2 px-4">Alumna Aprobada</th>
                                        <th class="py-2 px-3">Nota / Asistencia</th>
                                        <th class="py-2 px-3">Condición</th>
                                        <th class="py-2 px-4 text-right">Acción</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($edDrafts as $draft)
                                        @php $isTopDraft = abs((float) $draft->final_grade - $edMaxGrade) < 0.005; @endphp
                                        <tr wire:key="draft-row-{{ $draft->id }}" class="{{ $isTopDraft ? 'bg-amber-50/50' : '' }}">
                                            <td class="py-2 px-4 font-semibold text-slate-900">
                                                {{ $draft->student?->full_name }}
                                                @if($isTopDraft)
                                                    <span class="ml-1.5 inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-900">★ Mejor Promedio (Excelencia)</span>
                                                @endif
                                                <div class="text-[11px] font-normal text-slate-500">{{ $draft->enrollment?->enrollment_code }} · {{ $draft->student?->identification_number }}</div>
                                            </td>
                                            <td class="py-2 px-3 text-xs">
                                                <strong>{{ number_format((float) $draft->final_grade, 1) }} / 100</strong> · Asist: {{ number_format((float) $draft->attendance_percent, 0) }}%
                                            </td>
                                            <td class="py-2 px-3 text-xs">
                                                @if($draft->solvency_exception_authorized)
                                                    <span class="cecap-badge bg-amber-100 text-amber-950">Excepción Dirección</span>
                                                    <div class="text-[11px] text-amber-800">{{ $draft->solvency_exception_reason }}</div>
                                                @else
                                                    <span class="cecap-badge bg-emerald-100 text-emerald-900">Solvente</span>
                                                @endif
                                            </td>
                                            <td class="py-2 px-4 text-right">
                                                @if(auth()->user()->hasEffectivePermission('graduacion.manage'))
                                                    <button type="button" wire:click="withdrawDraft({{ $draft->id }})" class="cecap-btn-secondary !min-h-7 !px-2.5 text-[11px]">Quitar</button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if($isFinalizing)
                            <form wire:submit="finalizeEdition" class="border-t-2 border-brand-700 bg-brand-50/70 p-4 space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h3 class="text-sm font-bold text-brand-950">Confirmar Envío Definitivo — {{ $edCourseName }} ({{ $edDrafts->count() }} alumnas)</h3>
                                        <p class="text-xs text-slate-600">Se emitirá <strong>1 sola Acta Oficial</strong> para todo el curso, asignando automáticamente un Asiento consecutivo único y Diploma QR a cada graduada, más el <strong>Diploma de Excelencia Académica</strong> al mejor promedio.</p>
                                    </div>
                                    <button type="button" wire:click="cancelFinalizeEdition" class="cecap-btn-secondary !min-h-8 !px-3 text-xs">Cancelar</button>
                                </div>

                                @if($final_existing_act_number)
                                    <div class="rounded-xl border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-xs text-emerald-950">
                                        <strong>Acta abierta de este curso:</strong> Se incorporarán automáticamente al Acta <span class="font-mono font-bold">{{ $final_existing_act_number }}</span> (nunca se crea una segunda Acta para la misma cohorte).
                                    </div>
                                @endif

                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">N.° de Acta del Curso *</label>
                                        <input wire:model="final_act_number" type="text" required {{ $final_existing_act_number ? 'readonly' : '' }} class="cecap-input font-mono {{ $final_existing_act_number ? 'bg-slate-100 text-slate-700' : 'bg-white' }}">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tomo *</label>
                                        <input wire:model="final_tomo" type="text" required class="cecap-input bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Folio *</label>
                                        <input wire:model="final_folio" type="text" required class="cecap-input bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Asiento Inicial *</label>
                                        <input wire:model="final_starting_asiento" type="text" required class="cecap-input bg-white" placeholder="Ej. 005">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha Graduación *</label>
                                        <input wire:model="final_graduation_date" type="date" required class="cecap-input bg-white">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Plantilla de Diploma</label>
                                        <select wire:model="final_template_id" class="cecap-input bg-white">
                                            @foreach($templates->where('template_type', 'egreso') as $tpl)
                                                <option value="{{ $tpl->id }}">{{ $tpl->name }}@if($tpl->course) ({{ $tpl->course->name }})@endif</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="flex flex-wrap gap-2 sm:justify-end">
                                        <button type="submit" class="cecap-btn-primary text-xs sm:text-sm">Confirmar y Emitir Acta Definitiva del Curso</button>
                                        <button type="button" wire:click="cancelFinalizeEdition" class="cecap-btn-secondary text-xs sm:text-sm">Cancelar</button>
                                    </div>
                                </div>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        {{-- AVISO DE MODO SOLVENCIA EN OFICINA CUANDO FINANZAS Y CAJA ESTÁ DESACTIVADO --}}
        @if(! $financeModuleEnabled)
            <div class="rounded-2xl border-2 border-brand-300 bg-brand-50 px-4 py-3 text-xs sm:text-sm text-brand-950 flex flex-wrap items-start justify-between gap-3">
                <div class="space-y-1">
                    <div class="font-bold">
                        Modo Solvencia en Oficina CeCap (Módulo de Finanzas y Caja desactivado)
                    </div>
                    @if($solvencyRequired)
                        <p class="text-xs text-brand-900">
                            Como <strong>Finanzas y Caja</strong> está apagado, las alumnas a graduarse presentan su constancia física de solvencia en oficina de CeCap.
                            <strong>Directora, Coordinadora Académica, Coordinadora de Área, Secretaría o Asistente Administrativo</strong> pueden marcar <strong>"Marcar Solvencia Entregada"</strong> en el listado inferior (con trazabilidad en auditoría) para habilitarlas a graduación.
                        </p>
                    @else
                        <p class="text-xs text-brand-900">
                            El módulo <strong>Finanzas y Caja</strong> está apagado y la exigencia de solvencia está desactivada en Configuración; la elegibilidad valida únicamente Nota mínima y Asistencia.
                        </p>
                    @endif
                </div>
                <span class="cecap-badge bg-brand-700 text-white">Solvencia Física en Oficina</span>
            </div>
        @endif

        {{-- PASO 1: LISTADO DE ALUMNAS POR CURSO / COHORTE CON APROBACIÓN POR ALUMNA Y EXCEPCIÓN INLINE --}}
        <div class="cecap-card space-y-4 overflow-x-auto">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-brand-950">Paso 1: Alumnas del Curso — Aprobación por Alumna y Excepciones</h2>
                    <p class="text-xs text-slate-500">Seleccione un curso/cohorte, apruebe a cada alumna elegible (o con excepción de Dirección) para incluirla en el borrador, y luego realice el <strong>Envío Definitivo</strong> del Acta única del curso.</p>
                </div>
                <div class="w-full sm:w-80">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Filtrar por Curso / Cohorte</label>
                    <select wire:model.live="selected_edition_id" class="cecap-input">
                        <option value="">-- Todos los cursos / cohortes ({{ $candidateRows->count() }} pendientes) --</option>
                        @foreach($editions as $ed)
                            <option value="{{ $ed->id }}">{{ $ed->course?->name }} — {{ $ed->name }} [{{ $ed->code }}]</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <strong>Consecutivo vigente del Libro:</strong>
                    Tomo <span class="font-mono font-bold">{{ $bookConsecutives['tomo'] }}</span> ·
                    Folio <span class="font-mono font-bold">{{ $bookConsecutives['folio'] }}</span> ·
                    Asiento <span class="font-mono font-bold">{{ $bookConsecutives['asiento'] }}</span> ·
                    @if($selectedEditionExistingAct)
                        Acta abierta del curso: <span class="font-mono font-bold text-emerald-800">{{ $selectedEditionExistingAct }}</span>
                    @else
                        Próxima Acta nueva: <span class="font-mono font-bold">{{ $nextActPreview }}</span>
                    @endif
                </div>
                <span class="text-[11px] text-slate-500">Regla estricta: <strong>1 sola Acta por curso/cohorte</strong> · <strong>1 Asiento único por alumna</strong> · <strong>Diploma de Excelencia al mejor promedio</strong>.</span>
            </div>

            <table class="w-full text-sm text-left">
                <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="py-2 pr-3">Alumna / Curso</th>
                        <th class="py-2 pr-3">Nota Final</th>
                        <th class="py-2 pr-3">Asistencia</th>
                        <th class="py-2 pr-3">{{ $financeModuleEnabled ? 'Solvencia' : 'Solvencia en Oficina' }}</th>
                        <th class="py-2">Estado / Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($candidateRows as $row)
                        @php
                            $cand = $row['enrollment'];
                            $ev = $row['eval'];
                            $isApprovingException = (int) $draft_exception_enrollment_id === (int) $cand->id;
                            $isIssuing = (int) $enrollment_id === (int) $cand->id;
                            $isRecordingOfficeSolvency = (int) $office_solvency_enrollment_id === (int) $cand->id;
                        @endphp
                        <tr wire:key="grad-cand-{{ $cand->id }}" class="{{ ($isIssuing || $isApprovingException || $isRecordingOfficeSolvency) ? 'bg-brand-50/60' : ($ev['needs_solvency_exception'] ? 'bg-amber-50/40' : '') }}">
                            <td class="py-2.5 pr-3">
                                <div class="font-semibold text-slate-900">{{ $cand->student?->full_name }}</div>
                                <div class="text-xs text-slate-500">{{ $cand->enrollment_code }} · {{ $cand->student?->identification_number }}</div>
                                <div class="text-[11px] font-medium text-brand-900">{{ $cand->edition?->course?->name }} — {{ $cand->edition?->name }}</div>
                            </td>
                            <td class="py-2.5 pr-3 text-xs">
                                <span class="font-bold {{ $ev['grade_passed'] ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ number_format($ev['final_grade'], 1) }} / 100
                                </span>
                                <div class="text-[11px] {{ $ev['grade_passed'] ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ $ev['grade_passed'] ? 'Aprobada' : 'Insuficiente' }} (mín. {{ number_format($ev['min_grade'], 0) }})
                                </div>
                            </td>
                            <td class="py-2.5 pr-3 text-xs">
                                <span class="font-bold {{ $ev['attendance_passed'] ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ number_format($ev['attendance_percent'], 0) }}%
                                </span>
                                <div class="text-[11px] {{ $ev['attendance_passed'] ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ $ev['attendance_passed'] ? 'Cumple' : 'Bajo mínimo' }} (mín. {{ number_format($ev['min_attendance'], 0) }}%)
                                </div>
                            </td>
                            <td class="py-2.5 pr-3 text-xs">
                                @if($ev['solvency_mode'] === 'oficina')
                                    @if($ev['office_solvency_delivered'])
                                        <span class="cecap-badge bg-emerald-100 text-emerald-900">✓ Solvencia Oficina</span>
                                        <div class="text-[11px] text-slate-600 mt-0.5">
                                            Recibió: {{ $ev['office_solvency_recorded_by_name'] ?? 'Oficina CeCap' }}
                                            @if($ev['office_solvency_recorded_at'])
                                                · {{ $ev['office_solvency_recorded_at']->format('d/m/Y H:i') }}
                                            @endif
                                        </div>
                                        @if($ev['office_solvency_notes'])
                                            <div class="text-[11px] text-slate-500 italic">{{ $ev['office_solvency_notes'] }}</div>
                                        @endif
                                        @if($canRecordOfficeSolvency)
                                            <button type="button" wire:click="revertOfficeSolvencyDelivery({{ $cand->id }})" class="mt-1 text-[11px] font-semibold text-rose-700 hover:underline cursor-pointer">
                                                Revertir entrega
                                            </button>
                                        @endif
                                    @else
                                        <span class="cecap-badge bg-amber-100 text-amber-950">Falta Solvencia Oficina</span>
                                        @if($canRecordOfficeSolvency)
                                            <div class="mt-1">
                                                <button type="button" wire:click="startRecordOfficeSolvency({{ $cand->id }})" class="inline-flex items-center rounded-lg border border-brand-300 bg-brand-50 px-2 py-1 text-[11px] font-bold text-brand-900 hover:bg-brand-100 cursor-pointer">
                                                    Marcar Solvencia Entregada
                                                </button>
                                            </div>
                                        @endif
                                    @endif
                                @else
                                    @if($ev['is_solvent'])
                                        <span class="cecap-badge bg-emerald-100 text-emerald-900">
                                            {{ $ev['office_solvency_delivered'] && $ev['pending_balance'] > 0 ? '✓ Solvencia Oficina' : 'Solvente (₡0)' }}
                                        </span>
                                    @else
                                        <span class="cecap-badge bg-amber-100 text-amber-950">Saldo: ₡{{ number_format($ev['pending_balance'], 2) }}</span>
                                    @endif
                                @endif
                            </td>
                            <td class="py-2.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($ev['eligible'])
                                        <span class="cecap-badge bg-emerald-100 text-emerald-900">Elegible</span>
                                        @if(auth()->user()->hasEffectivePermission('graduacion.manage'))
                                            <button type="button" wire:click="approveCandidateDirect({{ $cand->id }})" class="cecap-btn-primary !min-h-8 !px-3 !py-1 text-xs">
                                                Aprobar para Acta
                                            </button>
                                            <button type="button" wire:click="startIssueForEnrollment({{ $cand->id }}, false)" class="cecap-btn-secondary !min-h-8 !px-2.5 !py-1 text-xs">
                                                Emitir directo
                                            </button>
                                        @endif
                                    @elseif($ev['needs_solvency_exception'])
                                        @if($ev['solvency_mode'] === 'oficina')
                                            <span class="cecap-badge bg-amber-200 text-amber-950">Pendiente Solvencia Oficina</span>
                                            @if($canRecordOfficeSolvency)
                                                <button type="button" wire:click="startRecordOfficeSolvency({{ $cand->id }})" class="cecap-btn-primary !min-h-8 !px-3 !py-1 text-xs">
                                                    Registrar Solvencia Oficina
                                                </button>
                                            @endif
                                            @if(auth()->user()->hasEffectivePermission('graduacion.manage') && $canAuthorizeSolvencyException)
                                                <button type="button" wire:click="startApproveException({{ $cand->id }})" class="cecap-btn-secondary !min-h-8 !px-2.5 !py-1 text-xs">
                                                    Excepción Dirección
                                                </button>
                                            @endif
                                        @else
                                            <span class="cecap-badge bg-amber-200 text-amber-950">Requiere Excepción Dirección</span>
                                            @if(auth()->user()->hasEffectivePermission('graduacion.manage'))
                                                @if($canAuthorizeSolvencyException)
                                                    <button type="button" wire:click="startApproveException({{ $cand->id }})" class="cecap-btn-accent !min-h-8 !px-3 !py-1 text-xs">
                                                        Aprobar por Excepción
                                                    </button>
                                                    <button type="button" wire:click="startIssueForEnrollment({{ $cand->id }}, true)" class="cecap-btn-secondary !min-h-8 !px-2.5 !py-1 text-xs">
                                                        Emitir directo
                                                    </button>
                                                @else
                                                    <button type="button" wire:click="startApproveException({{ $cand->id }})" class="cecap-btn-secondary !min-h-8 !px-2.5 !py-1 text-xs">
                                                        Ver bloqueo
                                                    </button>
                                                @endif
                                            @endif
                                        @endif
                                    @else
                                        <span class="cecap-badge bg-rose-100 text-rose-800">
                                            No elegible ({{ ! $ev['grade_passed'] && ! $ev['attendance_passed'] ? 'Nota y Asistencia' : (! $ev['grade_passed'] ? 'Falta Nota' : 'Falta Asistencia') }})
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        {{-- PANEL INLINE: REGISTRAR CONSTANCIA FÍSICA DE SOLVENCIA ENTREGADA EN OFICINA --}}
                        @if($isRecordingOfficeSolvency)
                            <tr wire:key="grad-office-solvency-{{ $cand->id }}">
                                <td colspan="5" class="py-3 px-1">
                                    <form wire:submit="saveOfficeSolvencyDelivery" class="rounded-2xl border-2 border-brand-500 bg-brand-50 p-4 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <h3 class="text-sm font-bold text-brand-950">Registrar Entrega de Solvencia en Oficina CeCap — {{ $cand->student?->full_name }}</h3>
                                                <p class="text-xs text-brand-900">Confirmar que la alumna entregó su constancia física de solvencia en oficina (queda registrado su usuario, fecha/hora y referencia en auditoría).</p>
                                            </div>
                                            <button type="button" wire:click="cancelRecordOfficeSolvency" class="cecap-btn-secondary !min-h-8 !px-3 text-xs">Cancelar</button>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-brand-950 mb-1">Referencia / Observación de recepción (Opcional)</label>
                                            <input wire:model="office_solvency_notes" type="text" maxlength="500" class="cecap-input bg-white" placeholder="Ej. Solvencia sellada por contabilidad SURÍ · Recibo/Factura #INV-0421 entregada en oficina">
                                        </div>
                                        <div class="flex flex-wrap gap-2 justify-end">
                                            <button type="submit" class="cecap-btn-primary text-xs">Confirmar Solvencia Entregada en Oficina</button>
                                            <button type="button" wire:click="cancelRecordOfficeSolvency" class="cecap-btn-secondary text-xs">Cancelar</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endif

                        {{-- PANEL INLINE PASO 1: APROBAR EXCEPCIÓN DE SOLVENCIA PARA BORRADOR --}}
                        @if($isApprovingException)
                            <tr wire:key="grad-draft-exc-{{ $cand->id }}">
                                <td colspan="5" class="py-3 px-1">
                                    <form wire:submit="approveCandidateException" class="rounded-2xl border-2 border-amber-500 bg-amber-50 p-4 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <h3 class="text-sm font-bold text-amber-950">Aprobar por Excepción para Borrador de Acta — {{ $cand->student?->full_name }}</h3>
                                                <p class="text-xs text-amber-900">
                                                    @if($ev['solvency_mode'] === 'oficina')
                                                        Sin constancia de solvencia registrada en oficina CeCap.
                                                    @else
                                                        Saldo pendiente: <strong>₡{{ number_format($ev['pending_balance'], 2) }}</strong>.
                                                    @endif
                                                    La alumna quedará aprobada en el borrador del curso hasta que realices el <strong>Envío Definitivo</strong>.
                                                </p>
                                            </div>
                                            <button type="button" wire:click="cancelApproveException" class="cecap-btn-secondary !min-h-8 !px-3 text-xs">Cancelar</button>
                                        </div>

                                        @if($canAuthorizeSolvencyException)
                                            <label class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-amber-950 cursor-pointer">
                                                <input type="checkbox" wire:model.live="draft_solvency_exception" class="h-4 w-4 rounded text-accent-600">
                                                <span>Autorizar graduación por excepción de solvencia (Dirección)</span>
                                            </label>
                                            @if($draft_solvency_exception)
                                                <div>
                                                    <label class="block text-xs font-semibold text-amber-950 mb-1">Motivo formal de la excepción (Obligatorio para auditoría) *</label>
                                                    <input wire:model="draft_solvency_exception_reason" type="text" required class="cecap-input bg-white" placeholder="Ej. Arreglo de pago autorizado por Dirección según oficio DIR-2026-10">
                                                </div>
                                                <div class="flex flex-wrap gap-2 justify-end">
                                                    <button type="submit" class="cecap-btn-primary text-xs">Aprobar en Borrador para Acta del Curso</button>
                                                    <button type="button" wire:click="cancelApproveException" class="cecap-btn-secondary text-xs">Cancelar</button>
                                                </div>
                                            @endif
                                        @else
                                            <p class="text-xs text-rose-700 font-semibold">Tu cuenta no tiene rol de Dirección ni Super Administrador; no puede autorizar excepciones de solvencia.</p>
                                        @endif
                                    </form>
                                </td>
                            </tr>
                        @endif

                        {{-- PANEL INLINE OPCIONAL: EMISIÓN INDIVIDUAL DIRECTA --}}
                        @if($isIssuing)
                            <tr wire:key="grad-issue-panel-{{ $cand->id }}">
                                <td colspan="5" class="py-3 px-1">
                                    <form wire:submit="issue" class="rounded-2xl border-2 border-brand-700 bg-brand-50/70 p-4 space-y-4">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <h3 class="text-sm sm:text-base font-bold text-brand-950">
                                                    Incorporar al Acta del Curso y Emitir Diploma QR — {{ $cand->student?->full_name }} ({{ $cand->enrollment_code }})
                                                </h3>
                                                <p class="text-xs text-slate-600">{{ $cand->edition?->course?->name }} — {{ $cand->edition?->name }} · Puedes usar los consecutivos sugeridos o digitar manualmente Tomo, Folio y Asiento.</p>
                                            </div>
                                            <button type="button" wire:click="cancelIssue" class="cecap-btn-secondary !min-h-8 !px-3 text-xs">Cancelar</button>
                                        </div>

                                        @if($edition_existing_act_number)
                                            <div class="rounded-xl border border-emerald-300 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-950">
                                                <strong>Acta del curso ya abierta:</strong> Este curso/cohorte ya utiliza el Acta <span class="font-mono font-bold">{{ $edition_existing_act_number }}</span>. Esta graduada se incorporará automáticamente a esa misma Acta con su nuevo Asiento único.
                                            </div>
                                        @else
                                            <div class="rounded-xl border border-brand-200 bg-white px-3.5 py-2 text-xs text-slate-700">
                                                <strong>Nueva Acta para este curso/cohorte:</strong> Esta primera graduada abrirá el Acta del curso <span class="font-mono font-bold">{{ $act_number }}</span>; las demás graduadas del mismo curso compartirán esta misma Acta.
                                            </div>
                                        @endif

                                        @if($ev['needs_solvency_exception'])
                                            <div class="rounded-xl border-2 border-amber-400 bg-amber-50 p-3.5 space-y-2.5">
                                                <div class="text-xs sm:text-sm font-bold text-amber-950">
                                                    @if($ev['solvency_mode'] === 'oficina')
                                                        Sin constancia de solvencia en oficina — Requiere registro de solvencia en oficina o excepción exclusiva de Dirección / Super Admin.
                                                    @else
                                                        Saldo pendiente: ₡{{ number_format($ev['pending_balance'], 2) }} — Requiere excepción exclusiva de Dirección / Super Admin.
                                                    @endif
                                                </div>
                                                @if($canAuthorizeSolvencyException)
                                                    <label class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-amber-950 cursor-pointer">
                                                        <input type="checkbox" wire:model.live="solvency_exception" class="h-4 w-4 rounded text-accent-600">
                                                        <span>Autorizar graduación por excepción de solvencia (Dirección)</span>
                                                    </label>
                                                    @if($solvency_exception)
                                                        <div>
                                                            <label class="block text-xs font-semibold text-amber-950 mb-1">Motivo formal de la excepción (Obligatorio para auditoría) *</label>
                                                            <input wire:model="solvency_exception_reason" type="text" required class="cecap-input bg-white" placeholder="Ej. Arreglo de pago autorizado por Dirección según oficio DIR-2026-10">
                                                        </div>
                                                    @endif
                                                @else
                                                    <p class="text-xs text-rose-700 font-semibold">Tu cuenta no tiene rol de Dirección ni Super Administrador; no puede autorizar excepciones de solvencia.</p>
                                                @endif
                                            </div>
                                        @endif

                                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                                            <div class="sm:col-span-2">
                                                <label class="block text-xs font-semibold text-slate-700 mb-1">N.° de Acta del Curso (Única por Cohorte) *</label>
                                                <input wire:model="act_number" type="text" required {{ $edition_existing_act_number ? 'readonly' : '' }} class="cecap-input font-mono {{ $edition_existing_act_number ? 'bg-slate-100 text-slate-700' : 'bg-white' }}" placeholder="Ej. ACTA-2026-0001">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1">Tomo *</label>
                                                <input wire:model="tomo" type="text" required class="cecap-input bg-white">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1">Folio *</label>
                                                <input wire:model="folio" type="text" required class="cecap-input bg-white">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1">Asiento (Único) *</label>
                                                <input wire:model="asiento" type="text" required class="cecap-input bg-white">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha Graduación *</label>
                                                <input wire:model="graduation_date" type="date" required class="cecap-input bg-white">
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1">Plantilla de Diploma</label>
                                                <select wire:model="template_id" class="cecap-input bg-white">
                                                    @foreach($templates->where('template_type', 'egreso') as $tpl)
                                                        <option value="{{ $tpl->id }}">{{ $tpl->name }}@if($tpl->course) ({{ $tpl->course->name }})@endif</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="flex flex-wrap gap-2 sm:justify-end">
                                                <button type="submit" class="cecap-btn-primary text-xs sm:text-sm">Confirmar y Emitir Acta + Diploma QR</button>
                                                <button type="button" wire:click="cancelIssue" class="cecap-btn-secondary text-xs sm:text-sm">Cancelar</button>
                                            </div>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-500">No hay alumnas pendientes de aprobación para el filtro seleccionado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- LIBRO OFICIAL DE GRADUACIONES AGRUPADO POR ACTA DEL CURSO --}}
        <div class="cecap-card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Libro Oficial de Graduaciones ({{ $graduationsByAct->count() }} {{ $graduationsByAct->count() === 1 ? 'Acta' : 'Actas' }} · {{ $graduations->count() }} Graduadas)</h2>
                    <p class="text-xs text-slate-500">Cada curso/cohorte genera 1 Acta Oficial consolidada; cada graduada tiene su Asiento único y Diploma QR, y la alumna con mejor promedio recibe su <strong>Diploma de Excelencia Académica</strong>.</p>
                </div>
            </div>

            @forelse($graduationsByAct as $actNumber => $actItems)
                @php
                    $orderedActItems = $actItems->sortBy(['tomo', 'folio', 'asiento', 'id'])->values();
                    $actFirst = $orderedActItems->first();
                    $actCourse = $actFirst?->enrollment?->edition?->course?->name ?? 'Programa';
                    $actEdition = $actFirst?->enrollment?->edition?->name;
                    $actDate = $actFirst?->graduation_date?->format('d/m/Y');
                @endphp
                <div wire:key="grad-act-group-{{ md5($actNumber) }}" class="rounded-xl border border-slate-200 overflow-hidden">
                    @php
                        $actEditionModel = $actFirst?->enrollment?->edition;
                        $eligibleSoftSkillsCountInAct = $orderedActItems->filter(fn ($g) => (bool) ($softSkillsEligibilityByStudentId[$g->student_id]['eligible'] ?? false))->count();
                    @endphp
                    <div class="bg-brand-50/80 border-b border-slate-200 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-sm font-bold text-brand-950">{{ $actNumber }}</span>
                                <span class="cecap-badge bg-brand-100 text-brand-950">{{ $orderedActItems->count() }} {{ $orderedActItems->count() === 1 ? 'graduada' : 'graduadas' }}</span>
                                @if($actDate)
                                    <span class="text-xs text-slate-500">Fecha: {{ $actDate }}</span>
                                @endif
                            </div>
                            <div class="text-xs font-semibold text-slate-700 mt-0.5">
                                {{ $actCourse }}@if($actEdition) — {{ $actEdition }}@endif
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" data-pdf-modal-url="{{ route('pdf.diplomas-curso', $actFirst) }}" data-pdf-modal-title="Diplomas del Curso {{ $actNumber }}" class="cecap-btn-accent !min-h-9 !px-3.5 text-xs">
                                Diplomas del Curso PDF ({{ $orderedActItems->count() }})
                            </button>
                            @if($actEditionModel && $eligibleSoftSkillsCountInAct > 0)
                                <button type="button" data-pdf-modal-url="{{ route('pdf.habilidades-curso', $actEditionModel) }}" data-pdf-modal-title="Cartas Habilidades Blandas — {{ $actCourse }}" class="inline-flex min-h-9 items-center justify-center rounded-xl border border-emerald-500 bg-emerald-50 px-3.5 py-1.5 text-xs font-bold text-emerald-950 hover:bg-emerald-100 cursor-pointer">
                                    Cartas Hab. Blandas PDF ({{ $eligibleSoftSkillsCountInAct }})
                                </button>
                            @endif
                            <button type="button" data-pdf-modal-url="{{ route('pdf.acta', $actFirst) }}" data-pdf-modal-title="Acta del Curso {{ $actNumber }}" class="cecap-btn-primary !min-h-9 !px-3.5 text-xs">
                                Acta PDF del Curso ({{ $orderedActItems->count() }})
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="py-2 px-4">Libro (Tomo / Folio / Asiento)</th>
                                    <th class="py-2 px-3">Graduada y Desempeño</th>
                                    <th class="py-2 px-4">Diplomas y Verificación QR</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($orderedActItems as $grad)
                                    <tr wire:key="grad-rec-{{ $grad->id }}" class="{{ $grad->is_academic_excellence ? 'bg-amber-50/40' : '' }}">
                                        <td class="py-2.5 px-4 font-mono text-xs font-bold text-slate-800">
                                            T:{{ $grad->tomo }} · F:{{ $grad->folio }} · A:{{ $grad->asiento }}
                                            @if($grad->solvency_exception_authorized)
                                                <div class="mt-0.5"><span class="cecap-badge bg-amber-100 text-amber-900 font-sans">Excepción Solvencia</span></div>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="font-semibold text-slate-900">{{ $grad->student?->full_name }}</span>
                                                @if($grad->is_academic_excellence)
                                                    <span class="inline-flex items-center rounded-full bg-amber-100 border border-amber-300 px-2 py-0.5 text-[11px] font-bold text-amber-900">★ Excelencia Académica</span>
                                                @endif
                                            </div>
                                            <div class="text-xs text-slate-500">
                                                Nota: {{ number_format((float) $grad->final_grade, 1) }} / 100 · Asist: {{ number_format((float) $grad->attendance_percent, 0) }}%
                                            </div>
                                            @if($grad->solvency_exception_authorized && $grad->solvency_exception_reason)
                                                <div class="text-[11px] font-normal text-amber-800">Motivo: {{ $grad->solvency_exception_reason }}</div>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-4">
                                            @php $ssGradEval = $softSkillsEligibilityByStudentId[$grad->student_id] ?? null; @endphp
                                            <div class="flex flex-wrap gap-1.5">
                                                <button type="button" data-pdf-modal-url="{{ route('pdf.diploma', $grad) }}" data-pdf-modal-title="Diploma {{ $grad->student?->full_name }}" class="cecap-btn-secondary !min-h-8 !px-3 text-xs">Diploma QR PDF</button>
                                                @if($grad->is_academic_excellence)
                                                    <button type="button" data-pdf-modal-url="{{ route('pdf.diploma-excelencia', $grad) }}" data-pdf-modal-title="Diploma Excelencia {{ $grad->student?->full_name }}" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-amber-400 bg-amber-100 px-3 py-1 text-xs font-bold text-amber-950 hover:bg-amber-200 cursor-pointer">★ Diploma Excelencia PDF</button>
                                                @endif
                                                @if($ssGradEval && $ssGradEval['eligible'] && $grad->student)
                                                    <button type="button" data-pdf-modal-url="{{ route('pdf.habilidades', ['student' => $grad->student, 'course_id' => $grad->enrollment?->edition?->course_id]) }}" data-pdf-modal-title="Carta Habilidades Blandas — {{ $grad->student->full_name }}" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-emerald-400 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-950 hover:bg-emerald-100 cursor-pointer">Carta Hab. Blandas PDF</button>
                                                @endif
                                                <a href="{{ route('diploma.verify', $grad->verification_token) }}" target="_blank" class="cecap-btn-secondary !min-h-8 !px-3 text-xs">Verificar QR</a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="py-6 text-center text-sm text-slate-500">Sin graduaciones emitidas aún.</div>
            @endforelse
        </div>
    @endif

    @if($tab === 'soft_skills')
        @php
            $ssEligibleByEdition = $softSkillsLetterRows
                ->filter(fn ($r) => (bool) ($r['eval']['eligible'] ?? false) && ! empty($r['edition']))
                ->groupBy(fn ($r) => $r['edition']->id);
        @endphp
        <div class="cecap-card space-y-4 overflow-x-auto">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-brand-950">Carta Oficial de Habilidades Blandas Cursadas</h2>
                    <p class="text-xs text-slate-500">Emite una carta formal con todas las habilidades blandas cursadas para las alumnas que cumplan el % mínimo de asistencia parametrizable, firmada por la <strong>Directora</strong> y la <strong>Coordinadora Académica</strong>.</p>
                </div>
                <div class="w-full sm:w-80">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Filtrar por Curso / Cohorte</label>
                    <select wire:model.live="selected_edition_id" class="cecap-input">
                        <option value="">-- Todos los cursos / cohortes ({{ $softSkillsLetterRows->count() }} alumnas) --</option>
                        @foreach($editions as $ed)
                            <option value="{{ $ed->id }}">{{ $ed->course?->name }} — {{ $ed->name }} [{{ $ed->code }}]</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if($ssEligibleByEdition->isNotEmpty())
                <div class="rounded-xl border border-brand-200 bg-brand-50/70 p-3.5 space-y-2">
                    <div class="text-xs font-bold text-brand-950">Descargar todas las Cartas de Habilidades Blandas por Curso (1 solo PDF listo para imprimir):</div>
                    <div class="flex flex-wrap gap-2">
                        @foreach($ssEligibleByEdition as $edId => $edRows)
                            @php $edObj = $edRows->first()['edition']; @endphp
                            <button type="button"
                                    data-pdf-modal-url="{{ route('pdf.habilidades-curso', $edObj) }}"
                                    data-pdf-modal-title="Cartas Habilidades Blandas — {{ $edObj->course?->name }} ({{ $edObj->name }})"
                                    class="cecap-btn-primary !min-h-9 !px-3.5 text-xs">
                                Cartas PDF: {{ $edObj->course?->name }} — {{ $edObj->name }} ({{ $edRows->count() }})
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5 flex flex-wrap items-end justify-between gap-3">
                <div class="text-xs text-emerald-950 space-y-1">
                    <div>
                        <strong>Mínimo vigente para obtener la Carta:</strong>
                        <span class="font-mono font-bold">{{ number_format((float) $softSkillsMinAttendance, 0) }}%</span> de asistencia en Habilidades Blandas.
                    </div>
                    <div class="text-[11px] text-emerald-900">
                        <strong>Firmantes de la Carta:</strong>
                        <strong>{{ $directorSignatory['name'] }}</strong> ({{ $directorSignatory['title'] }}) ·
                        <strong>{{ $academicCoordinatorSignatory['name'] }}</strong> ({{ $academicCoordinatorSignatory['title'] }})
                        — configurable por usuario/rol o manual en <a href="{{ route('direccion') }}" class="underline font-semibold">Dirección → Tab 5</a>.
                    </div>
                </div>
                @if(auth()->user()->hasEffectivePermission('graduacion.manage') || auth()->user()->hasEffectivePermission('direccion.settings.manage'))
                    <form wire:submit="saveSoftSkillsMinAttendance" class="flex items-end gap-2">
                        <div>
                            <label class="block text-[11px] font-bold text-emerald-950 mb-1">% Mínimo Asistencia HB</label>
                            <input wire:model="cfg_soft_skills_min_attendance" type="number" step="0.5" min="0" max="100" required class="cecap-input bg-white !w-28 text-xs">
                        </div>
                        <button type="submit" class="cecap-btn-primary !min-h-9 !px-3 text-xs">Actualizar %</button>
                    </form>
                @endif
            </div>

            <table class="w-full text-sm text-left">
                <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="py-2 pr-3">Alumna / Curso</th>
                        <th class="py-2 pr-3">Asistencia Habilidades Blandas</th>
                        <th class="py-2 pr-3">Habilidades Blandas Cursadas</th>
                        <th class="py-2 pr-3">Firmantes Carta</th>
                        <th class="py-2">Carta PDF</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($softSkillsLetterRows as $row)
                        @php
                            $ssStudent = $row['student'];
                            $ssCourse = $row['course'];
                            $ssEval = $row['eval'];
                        @endphp
                        <tr wire:key="ss-letter-{{ $ssStudent->id }}">
                            <td class="py-2.5 pr-3">
                                <div class="font-semibold text-slate-900">{{ $ssStudent->full_name }}</div>
                                <div class="text-xs text-slate-500">{{ $ssStudent->identification_number }} · {{ $ssStudent->student_code }}</div>
                                @if($ssCourse)
                                    <div class="text-[11px] font-medium text-brand-900">{{ $ssCourse->name }}</div>
                                @endif
                            </td>
                            <td class="py-2.5 pr-3 text-xs">
                                @if($ssEval['total_sessions'] > 0)
                                    <span class="font-bold {{ $ssEval['eligible'] ? 'text-emerald-700' : 'text-rose-700' }}">
                                        {{ number_format((float) $ssEval['attendance_percent'], 1) }}%
                                    </span>
                                    <div class="text-[11px] text-slate-500">{{ $ssEval['attended_sessions'] }} de {{ $ssEval['total_sessions'] }} sesiones (mín. {{ number_format((float) $ssEval['min_attendance'], 0) }}%)</div>
                                @else
                                    <span class="text-slate-500">Sin sesiones registradas</span>
                                @endif
                            </td>
                            <td class="py-2.5 pr-3 text-xs">
                                @php
                                    $workshopNames = $ssEval['attended_workshops']->map(fn ($a) => $a->week?->label ?: ('Sesión '.$a->week?->week_start_date?->format('d/m/Y')))->filter();
                                    $recordNames = $ssEval['records']->pluck('skill_name')->filter();
                                    $allSkillNames = $workshopNames->merge($recordNames)->unique()->values();
                                @endphp
                                @if($allSkillNames->isNotEmpty())
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($allSkillNames->take(4) as $sn)
                                            <span class="cecap-badge bg-brand-50 text-brand-950">{{ $sn }}</span>
                                        @endforeach
                                        @if($allSkillNames->count() > 4)
                                            <span class="text-[11px] text-slate-500">+{{ $allSkillNames->count() - 4 }} más</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-slate-400">Ninguna cursada aún</span>
                                @endif
                            </td>
                            <td class="py-2.5 pr-3 text-xs text-slate-700">
                                <div class="font-semibold">{{ $directorSignatory['name'] }}</div>
                                <div class="text-[11px] text-slate-500">{{ $academicCoordinatorSignatory['name'] }} ({{ $academicCoordinatorSignatory['title'] }})</div>
                            </td>
                            <td class="py-2.5">
                                @if($ssEval['eligible'])
                                    <button type="button"
                                            data-pdf-modal-url="{{ route('pdf.habilidades', ['student' => $ssStudent, 'course_id' => $ssCourse?->id]) }}"
                                            data-pdf-modal-title="Carta Habilidades Blandas — {{ $ssStudent->full_name }}"
                                            class="cecap-btn-primary !min-h-8 !px-3 text-xs">
                                        Carta Hab. Blandas PDF
                                    </button>
                                @else
                                    <span class="cecap-badge bg-rose-100 text-rose-800">No cumple mínimo ({{ number_format((float) $ssEval['min_attendance'], 0) }}%)</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-500">No hay alumnas activas o graduadas para mostrar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if($tab === 'templates')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <form wire:submit="createTemplate" class="cecap-card space-y-3">
                <h2 class="text-base font-bold text-brand-950">Nueva Plantilla Gráfica (General o por Curso)</h2>
                <p class="text-xs text-slate-500">Puedes crear plantillas específicas para cada curso (tanto de Egreso como de Excelencia Académica) y subir tu imagen de fondo en PNG o JPG.</p>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nombre *</label>
                    <input wire:model="tpl_name" type="text" required class="cecap-input" placeholder="Ej. Diploma Cocina Internacional 2026">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Curso Asociado</label>
                        <select wire:model="tpl_course_id" class="cecap-input">
                            <option value="">General (Todos los cursos)</option>
                            @foreach($courses as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tipo de Diploma *</label>
                        <select wire:model.live="tpl_type" class="cecap-input">
                            <option value="egreso">Egreso / Aprovechamiento</option>
                            <option value="excelencia">★ Excelencia Académica</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Imagen de Fondo / Plantilla (PNG/JPG, opcional)</label>
                    <input wire:model="tpl_background_image" type="file" accept=".png,.jpg,.jpeg,.webp" class="cecap-input text-xs">
                    <div wire:loading wire:target="tpl_background_image" class="text-[11px] text-brand-700 mt-1">Cargando imagen...</div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Título del Diploma *</label>
                    <input wire:model="tpl_header" type="text" required class="cecap-input">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="block text-xs font-semibold mb-1">Color Primario</label><input wire:model="tpl_primary_color" type="color" class="cecap-input !p-1"></div>
                    <div><label class="block text-xs font-semibold mb-1">Color Acento</label><input wire:model="tpl_accent_color" type="color" class="cecap-input !p-1"></div>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Cuerpo (placeholders: &#123;&#123;student_name&#125;&#125;, &#123;&#123;course_name&#125;&#125;, &#123;&#123;final_grade&#125;&#125;)</label>
                    <textarea wire:model="tpl_body" rows="3" required class="cecap-input"></textarea>
                </div>
                <button type="submit" class="cecap-btn-primary w-full">Guardar Plantilla</button>
            </form>
            <div class="cecap-card lg:col-span-2 space-y-3">
                <h2 class="text-base font-bold text-slate-900">Plantillas Activas ({{ $templates->count() }})</h2>
                @foreach($templates as $tpl)
                    <div class="rounded-xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-bold text-slate-900">{{ $tpl->name }}</span>
                                @if($tpl->template_type === 'excelencia')
                                    <span class="cecap-badge bg-amber-100 text-amber-950">★ Excelencia</span>
                                @else
                                    <span class="cecap-badge bg-emerald-100 text-emerald-900">Egreso</span>
                                @endif
                                @if($tpl->course)
                                    <span class="cecap-badge bg-brand-100 text-brand-950">Curso: {{ $tpl->course->name }}</span>
                                @else
                                    <span class="cecap-badge bg-slate-100 text-slate-700">General</span>
                                @endif
                                @if($tpl->background_image_path)
                                    <span class="cecap-badge bg-sky-100 text-sky-900">Con imagen propia</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500">{{ $tpl->header_title }}</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="h-6 w-6 rounded-full border" style="background: {{ $tpl->primary_color }}"></span>
                            <span class="h-6 w-6 rounded-full border" style="background: {{ $tpl->accent_color }}"></span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
