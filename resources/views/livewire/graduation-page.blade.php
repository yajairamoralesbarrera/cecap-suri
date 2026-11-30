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
            <button type="button" wire:click="setTab('templates')" class="{{ $tab === 'templates' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Plantillas Gráficas de Diploma ({{ $templates->count() }})</button>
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

        {{-- LISTADO DE ALUMNAS POR CURSO / COHORTE CON ELEGIBILIDAD Y EXCEPCIÓN INLINE --}}
        <div class="cecap-card space-y-4 overflow-x-auto">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-brand-950">Alumnas del Curso — Elegibilidad, Excepción de Solvencia y Emisión</h2>
                    <p class="text-xs text-slate-500">Seleccione un curso/cohorte para revisar todas sus alumnas, identificar quién requiere aprobación por excepción de Dirección y emitir el Acta + Diploma QR inline.</p>
                </div>
                <div class="w-full sm:w-80">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Filtrar por Curso / Cohorte</label>
                    <select wire:model.live="selected_edition_id" class="cecap-input">
                        <option value="">-- Todos los cursos / cohortes ({{ $candidateRows->count() }} alumnas) --</option>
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
                <span class="text-[11px] text-slate-500">Se emite <strong>1 Acta por curso/cohorte</strong> (todas las graduadas del mismo curso comparten el mismo N.° de Acta con su propio Asiento y Diploma QR).</span>
            </div>

            <table class="w-full text-sm text-left">
                <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="py-2 pr-3">Alumna / Curso</th>
                        <th class="py-2 pr-3">Nota Final</th>
                        <th class="py-2 pr-3">Asistencia</th>
                        <th class="py-2 pr-3">Solvencia</th>
                        <th class="py-2">Estado / Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($candidateRows as $row)
                        @php
                            $cand = $row['enrollment'];
                            $ev = $row['eval'];
                            $isIssuing = (int) $enrollment_id === (int) $cand->id;
                        @endphp
                        <tr wire:key="grad-cand-{{ $cand->id }}" class="{{ $isIssuing ? 'bg-brand-50/60' : ($ev['needs_solvency_exception'] ? 'bg-amber-50/40' : '') }}">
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
                                @if($ev['is_solvent'])
                                    <span class="cecap-badge bg-emerald-100 text-emerald-900">Solvente (₡0)</span>
                                @else
                                    <span class="cecap-badge bg-amber-100 text-amber-950">Saldo: ₡{{ number_format($ev['pending_balance'], 2) }}</span>
                                @endif
                            </td>
                            <td class="py-2.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($ev['eligible'])
                                        <span class="cecap-badge bg-emerald-100 text-emerald-900">Elegible</span>
                                        @if(auth()->user()->hasEffectivePermission('graduacion.manage'))
                                            <button type="button" wire:click="startIssueForEnrollment({{ $cand->id }}, false)" class="cecap-btn-primary !min-h-8 !px-3 !py-1 text-xs">
                                                Emitir Acta / Diploma
                                            </button>
                                        @endif
                                    @elseif($ev['needs_solvency_exception'])
                                        <span class="cecap-badge bg-amber-200 text-amber-950">Requiere Excepción Dirección</span>
                                        @if(auth()->user()->hasEffectivePermission('graduacion.manage'))
                                            @if($canAuthorizeSolvencyException)
                                                <button type="button" wire:click="startIssueForEnrollment({{ $cand->id }}, true)" class="cecap-btn-accent !min-h-8 !px-3 !py-1 text-xs">
                                                    Aprobar por Excepción
                                                </button>
                                            @else
                                                <button type="button" wire:click="startIssueForEnrollment({{ $cand->id }}, false)" class="cecap-btn-secondary !min-h-8 !px-2.5 !py-1 text-xs">
                                                    Ver bloqueo
                                                </button>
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

                        @if($isIssuing)
                            <tr wire:key="grad-issue-panel-{{ $cand->id }}">
                                <td colspan="5" class="py-3 px-1">
                                    <form wire:submit="issue" class="rounded-2xl border-2 border-brand-700 bg-brand-50/70 p-4 space-y-4">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <h3 class="text-sm sm:text-base font-bold text-brand-950">
                                                    Incorporar al Acta del Curso y Emitir Diploma QR — {{ $cand->student?->full_name }} ({{ $cand->enrollment_code }})
                                                </h3>
                                                <p class="text-xs text-slate-600">{{ $cand->edition?->course?->name }} — {{ $cand->edition?->name }} · Puedes usar los consecutivos sugeridos o digitar manualmente N.° de Acta, Tomo, Folio y Asiento.</p>
                                            </div>
                                            <button type="button" wire:click="cancelIssue" class="cecap-btn-secondary !min-h-8 !px-3 text-xs">Cancelar</button>
                                        </div>

                                        @if($edition_existing_act_number)
                                            <div class="rounded-xl border border-emerald-300 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-950">
                                                <strong>Acta del curso ya abierta:</strong> Este curso/cohorte ya utiliza el Acta <span class="font-mono font-bold">{{ $edition_existing_act_number }}</span>. Esta graduada se incorporará automáticamente a esa misma Acta del curso con un nuevo Asiento único y su Diploma QR individual.
                                            </div>
                                        @else
                                            <div class="rounded-xl border border-brand-200 bg-white px-3.5 py-2 text-xs text-slate-700">
                                                <strong>Nueva Acta para este curso/cohorte:</strong> Esta primera graduada abrirá el Acta del curso <span class="font-mono font-bold">{{ $act_number }}</span>; las demás graduadas del mismo curso se incorporarán a esta misma Acta.
                                            </div>
                                        @endif

                                        @if($errors->any())
                                            <div class="rounded-xl border border-rose-300 bg-white px-3 py-2 text-xs font-medium text-rose-800">
                                                <ul class="list-disc pl-4 space-y-0.5">
                                                    @foreach($errors->all() as $err)
                                                        <li>{{ $err }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif

                                        @if($ev['needs_solvency_exception'])
                                            <div class="rounded-xl border-2 border-amber-400 bg-amber-50 p-3.5 space-y-2.5">
                                                <div class="text-xs sm:text-sm font-bold text-amber-950">
                                                    Saldo pendiente: ₡{{ number_format($ev['pending_balance'], 2) }} — Requiere excepción exclusiva de Dirección / Super Admin.
                                                </div>
                                                @if($canAuthorizeSolvencyException)
                                                    <label class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-amber-950 cursor-pointer">
                                                        <input type="checkbox" wire:model.live="solvency_exception" class="h-4 w-4 rounded text-accent-600">
                                                        <span>Autorizar graduación por excepción de solvencia financiera (Dirección)</span>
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
                                                <label class="block text-xs font-semibold text-slate-700 mb-1">N.° de Acta del Curso (Compartida por Cohorte) *</label>
                                                <input wire:model="act_number" type="text" required class="cecap-input bg-white font-mono" placeholder="Ej. ACTA-2026-0001">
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
                                                    @foreach($templates as $tpl)<option value="{{ $tpl->id }}">{{ $tpl->name }}</option>@endforeach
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
                        <tr><td colspan="5" class="py-6 text-center text-slate-500">No hay alumnas pendientes de graduación para el filtro seleccionado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="cecap-card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Libro Oficial de Graduaciones ({{ $graduationsByAct->count() }} Actas · {{ $graduations->count() }} Graduadas)</h2>
                    <p class="text-xs text-slate-500">Cada curso/cohorte genera 1 Acta Oficial consolidada con todas sus graduadas, y cada graduada cuenta con su Asiento único y Diploma QR individual.</p>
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
                        <button type="button" data-pdf-modal-url="{{ route('pdf.acta', $actFirst) }}" data-pdf-modal-title="Acta del Curso {{ $actNumber }}" class="cecap-btn-primary !min-h-9 !px-3.5 text-xs">
                            Acta PDF del Curso ({{ $orderedActItems->count() }})
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="py-2 px-4">Libro (Tomo / Folio / Asiento)</th>
                                    <th class="py-2 px-3">Graduada y Desempeño</th>
                                    <th class="py-2 px-4">Diploma y Verificación QR</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($orderedActItems as $grad)
                                    <tr wire:key="grad-rec-{{ $grad->id }}">
                                        <td class="py-2.5 px-4 font-mono text-xs font-bold text-slate-800">
                                            T:{{ $grad->tomo }} · F:{{ $grad->folio }} · A:{{ $grad->asiento }}
                                            @if($grad->solvency_exception_authorized)
                                                <div class="mt-0.5"><span class="cecap-badge bg-amber-100 text-amber-900 font-sans">Excepción Solvencia</span></div>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <div class="font-semibold text-slate-900">{{ $grad->student?->full_name }}</div>
                                            <div class="text-xs text-slate-500">
                                                Nota: {{ number_format((float) $grad->final_grade, 1) }} / 100 · Asist: {{ number_format((float) $grad->attendance_percent, 0) }}%
                                            </div>
                                            @if($grad->solvency_exception_authorized && $grad->solvency_exception_reason)
                                                <div class="text-[11px] font-normal text-amber-800">Motivo: {{ $grad->solvency_exception_reason }}</div>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-4">
                                            <div class="flex flex-wrap gap-1.5">
                                                <button type="button" data-pdf-modal-url="{{ route('pdf.diploma', $grad) }}" data-pdf-modal-title="Diploma {{ $grad->student?->full_name }}" class="cecap-btn-secondary !min-h-8 !px-3 text-xs">Diploma QR PDF</button>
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

    @if($tab === 'templates')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <form wire:submit="createTemplate" class="cecap-card space-y-3">
                <h2 class="text-base font-bold text-brand-950">Nueva Plantilla Gráfica</h2>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nombre *</label>
                    <input wire:model="tpl_name" type="text" required class="cecap-input">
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
                <h2 class="text-base font-bold text-slate-900">Plantillas Activas</h2>
                @foreach($templates as $tpl)
                    <div class="rounded-xl border border-slate-200 p-4 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-bold text-slate-900">{{ $tpl->name }}</div>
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
