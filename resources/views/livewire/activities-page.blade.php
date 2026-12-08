<div class="space-y-6">
    @if($feedback)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">{{ $feedback }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @if(auth()->user()->hasEffectivePermission('actividades.manage'))
            <form wire:submit="createWorkshop" class="cecap-card space-y-3">
                <h2 class="text-base font-bold text-brand-950">Nuevo Taller / Actividad Institucional</h2>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Título *</label>
                    <input wire:model="title" type="text" required class="cecap-input" placeholder="Taller de Finanzas Personales">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tipo</label>
                    <select wire:model="workshop_type" class="cecap-input">
                        @foreach($workshopTypes as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Facilitadora *</label>
                    <input wire:model="facilitator_name" type="text" required class="cecap-input">
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div><label class="block text-xs font-semibold mb-1">Fecha *</label><input wire:model="event_date" type="date" required class="cecap-input"></div>
                    <div><label class="block text-xs font-semibold mb-1">Inicio *</label><input wire:model="start_time" type="time" required class="cecap-input"></div>
                    <div><label class="block text-xs font-semibold mb-1">Fin *</label><input wire:model="end_time" type="time" required class="cecap-input"></div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="block text-xs font-semibold mb-1">Lugar</label><input wire:model="location" type="text" class="cecap-input"></div>
                    <div><label class="block text-xs font-semibold mb-1">Cupo Máx.</label><input wire:model="max_capacity" type="number" min="1" class="cecap-input"></div>
                </div>
                <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3 space-y-2">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-amber-950 cursor-pointer">
                        <input wire:model.live="has_cost" type="checkbox" class="rounded border-amber-400 text-amber-700">
                        <span>¿Este taller / seminario / actividad tiene costo?</span>
                    </label>
                    @if($has_cost)
                        <div>
                            <label class="block text-xs font-semibold text-amber-950 mb-1">Monto del Costo (₡ CRC) *</label>
                            <input wire:model="cost" type="number" step="0.01" min="1" required class="cecap-input bg-white" placeholder="Ej. 15000">
                            @error('cost') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                        </div>
                        <p class="text-[11px] text-amber-900">Las alumnas con patrocinador IMAS se registrarán automáticamente con método de cancelación <strong>IMAS</strong>.</p>
                    @else
                        <p class="text-[11px] text-amber-800">Actualmente marcada como <strong>Gratuita (₡0)</strong>. Marque la casilla superior si desea asignarle un costo.</p>
                    @endif
                </div>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 space-y-1">
                    <label class="block text-xs font-semibold text-emerald-950">Equivalencia en ausencias de Habilidades Blandas</label>
                    <input wire:model="soft_skills_absence_credits" type="number" min="0" max="20" class="cecap-input bg-white">
                    <p class="text-[11px] text-emerald-800">0 = no aplica. Si coloca 1, 2, etc., asistir a este taller/seminario compensa esa cantidad de ausencias en Habilidades Blandas.</p>
                </div>
                <button type="submit" class="cecap-btn-primary w-full">Programar Taller</button>
            </form>
        @endif

        <div class="cecap-card lg:col-span-2 space-y-4">
            <h2 class="text-base font-bold text-slate-900">Agenda de Talleres y Actividades</h2>
            <div class="space-y-2.5">
                @forelse($workshops as $w)
                    <div class="rounded-xl border p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $selected_workshop_id === $w->id ? 'border-brand-500 bg-brand-50/40' : 'border-slate-200' }}">
                        <div class="space-y-1">
                            <div class="font-bold text-slate-900">{{ $w->code }} — {{ $w->title }}</div>
                            <div class="text-xs text-slate-600">{{ $w->event_date?->format('d/m/Y') }} · {{ $w->start_time }} - {{ $w->end_time }} · {{ $w->facilitator_name }}</div>
                            <div class="flex flex-wrap gap-1.5">
                                <span class="cecap-badge bg-slate-100 text-slate-800">Inscritas: {{ $w->participants_count }}/{{ $w->max_capacity }}</span>
                                <span class="cecap-badge {{ $w->attendees_count > 0 ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                                    Asistentes: {{ $w->attendees_count }}
                                </span>
                                @if((float) $w->cost > 0)
                                    <span class="cecap-badge bg-amber-100 text-amber-950">Costo: ₡{{ number_format((float) $w->cost, 2) }}</span>
                                @else
                                    <span class="cecap-badge bg-slate-100 text-slate-700">Gratuito</span>
                                @endif
                                @if((int) $w->soft_skills_absence_credits > 0)
                                    <span class="cecap-badge bg-emerald-100 text-emerald-900">
                                        Equivale a {{ $w->soft_skills_absence_credits }} {{ $w->soft_skills_absence_credits === 1 ? 'ausencia' : 'ausencias' }} en HB
                                    </span>
                                @endif
                            </div>
                        </div>
                        <button type="button" wire:click="selectWorkshop({{ $w->id }})" class="cecap-btn-secondary !min-h-9 !px-3 text-xs shrink-0">Lista de Asistencia</button>
                    </div>
                @empty
                    <p class="text-sm text-slate-500 py-4 text-center">Sin talleres programados.</p>
                @endforelse
            </div>

            @if($selectedWorkshop)
                <div class="border-t border-slate-200 pt-4 space-y-4">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div>
                            <h3 class="font-bold text-brand-950">Lista de Asistencia y Certificados — {{ $selectedWorkshop->title }}</h3>
                            <p class="text-xs text-slate-600">Solo las personas marcadas como <strong>Asistió</strong> reciben Certificado de Participación (las inscritas o ausentes quedan excluidas).</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" data-pdf-modal-url="{{ route('pdf.taller-asistencia', $selectedWorkshop) }}" data-pdf-modal-title="Lista de Asistencia {{ $selectedWorkshop->code }}" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">
                                Lista de Asistencia PDF
                            </button>
                            @if($attendanceSummary['attended'] > 0)
                                <button type="button" data-pdf-modal-url="{{ route('pdf.taller-certificados', $selectedWorkshop) }}" data-pdf-modal-title="Certificados Asistentes {{ $selectedWorkshop->code }}" class="inline-flex min-h-9 items-center justify-center rounded-xl bg-emerald-700 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-800 cursor-pointer shadow-xs">
                                    Emitir Certificados ({{ $attendanceSummary['attended'] }} {{ $attendanceSummary['attended'] === 1 ? 'asistente' : 'asistentes' }})
                                </button>
                            @else
                                <button type="button" disabled title="Marque al menos una persona como Asistió para emitir certificados" class="inline-flex min-h-9 items-center justify-center rounded-xl bg-slate-200 px-3.5 py-1.5 text-xs font-semibold text-slate-500 cursor-not-allowed">
                                    Emitir Certificados (0 asistentes)
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                            <div class="text-lg font-extrabold text-slate-900">{{ $attendanceSummary['registered'] }}</div>
                            <div class="text-[11px] font-semibold text-slate-500">Inscritas</div>
                        </div>
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2">
                            <div class="text-lg font-extrabold text-emerald-800">{{ $attendanceSummary['attended'] }}</div>
                            <div class="text-[11px] font-semibold text-emerald-800">Asistieron (Certificado)</div>
                        </div>
                        <div class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2">
                            <div class="text-lg font-extrabold text-rose-800">{{ $attendanceSummary['absent'] }}</div>
                            <div class="text-[11px] font-semibold text-rose-800">Ausentes</div>
                        </div>
                        <div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2">
                            <div class="text-lg font-extrabold text-amber-800">{{ $attendanceSummary['pending'] }}</div>
                            <div class="text-[11px] font-semibold text-amber-800">Sin pasar lista</div>
                        </div>
                    </div>

                    @if(auth()->user()->hasEffectivePermission('actividades.manage'))
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2">
                            <form wire:submit="updateSelectedWorkshopCredits" class="flex flex-wrap items-center gap-2 text-xs">
                                <label class="font-semibold text-slate-600">Costo ₡:</label>
                                <input wire:model="edit_workshop_cost" type="number" step="0.01" min="0" class="cecap-input !min-h-8 !w-28 !py-1 text-xs bg-white">
                                <label class="font-semibold text-slate-600">Ausencias HB:</label>
                                <input wire:model="edit_workshop_credits" type="number" min="0" max="20" class="cecap-input !min-h-8 !w-16 !py-1 text-xs bg-white">
                                <button type="submit" class="cecap-btn-secondary !min-h-8 !px-2.5 !py-1 text-xs">Guardar</button>
                            </form>
                            @if($attendanceSummary['registered'] > 0)
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button type="button" wire:click="markAllAsAttended" class="inline-flex min-h-8 items-center rounded-lg border border-emerald-300 bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-900 hover:bg-emerald-100 cursor-pointer">
                                        ✓ Marcar Todas Asistió
                                    </button>
                                    @if($attendanceSummary['pending'] > 0)
                                        <button type="button" wire:click="markPendingAsAbsent" class="inline-flex min-h-8 items-center rounded-lg border border-rose-300 bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-900 hover:bg-rose-100 cursor-pointer">
                                            ✕ Pendientes como Ausentes
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <form wire:submit="addParticipant" class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2">
                            <div class="text-xs font-bold text-slate-700">Inscribir Participante en Lista (inicia como Inscrita hasta confirmar asistencia)</div>
                            @if($participant_is_imas)
                                <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-900">
                                    ✓ Alumna con patrocinador IMAS detectado — Método de cancelación asignado automáticamente: <strong>IMAS (Patrocinador)</strong>.
                                </div>
                            @endif
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <div>
                                    <select wire:model.live="participant_student_id" class="cecap-input bg-white">
                                        <option value="">Alumna registrada (opc.)</option>
                                        @foreach($students as $st)<option value="{{ $st->id }}">{{ $st->full_name }} ({{ $st->identification_number }})</option>@endforeach
                                    </select>
                                    @error('participant_student_id') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                                </div>
                                <div>
                                    <input wire:model="participant_name" type="text" required class="cecap-input bg-white" placeholder="Nombre completo *">
                                    @error('participant_name') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                                </div>
                                <div>
                                    <input wire:model="participant_id_num" type="text" class="cecap-input bg-white" placeholder="Cédula / DIMEX">
                                    @error('participant_id_num') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 items-center">
                                <select wire:model="participant_payment_method" class="cecap-input bg-white" @disabled($participant_is_imas)>
                                    <option value="exento_gratuito">Exento / Actividad Gratuita</option>
                                    @foreach($paymentMethods as $code => $label)
                                        <option value="{{ $code }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <input wire:model="participant_payment_reference" type="text" class="cecap-input bg-white" placeholder="Referencia de pago / oficio IMAS (opc.)">
                                <button type="submit" class="cecap-btn-primary">Inscribir Participante</button>
                            </div>
                        </form>
                    @endif

                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <span class="font-semibold text-slate-500 mr-1">Filtrar lista:</span>
                        <button type="button" wire:click="$set('attendance_filter', 'all')" class="rounded-lg px-2.5 py-1 font-semibold cursor-pointer {{ $attendance_filter === 'all' ? 'bg-brand-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">Todas ({{ $attendanceSummary['registered'] }})</button>
                        <button type="button" wire:click="$set('attendance_filter', 'asistio')" class="rounded-lg px-2.5 py-1 font-semibold cursor-pointer {{ $attendance_filter === 'asistio' ? 'bg-emerald-700 text-white' : 'bg-emerald-50 text-emerald-900 hover:bg-emerald-100' }}">Asistieron ({{ $attendanceSummary['attended'] }})</button>
                        <button type="button" wire:click="$set('attendance_filter', 'ausente')" class="rounded-lg px-2.5 py-1 font-semibold cursor-pointer {{ $attendance_filter === 'ausente' ? 'bg-rose-700 text-white' : 'bg-rose-50 text-rose-900 hover:bg-rose-100' }}">Ausentes ({{ $attendanceSummary['absent'] }})</button>
                        <button type="button" wire:click="$set('attendance_filter', 'inscrita')" class="rounded-lg px-2.5 py-1 font-semibold cursor-pointer {{ $attendance_filter === 'inscrita' ? 'bg-amber-700 text-white' : 'bg-amber-50 text-amber-900 hover:bg-amber-100' }}">Sin marcar ({{ $attendanceSummary['pending'] }})</button>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse($filteredParticipants as $p)
                            <div wire:key="workshop-participant-{{ $p->id }}" class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm">
                                <div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong>{{ $p->participant_name }}</strong>
                                        @if($p->identification_number)
                                            <span class="text-xs text-slate-500">{{ $p->identification_number }}</span>
                                        @endif
                                        @if($p->certificate_code && $p->isAttended())
                                            <span class="cecap-badge bg-emerald-100 text-emerald-900 font-mono !text-[10px]">{{ $p->certificate_code }}</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-slate-600 flex flex-wrap items-center gap-1.5 mt-0.5">
                                        @if((float) $p->amount_charged > 0)
                                            <span>Monto: <strong>₡{{ number_format((float) $p->amount_charged, 2) }}</strong></span>
                                        @else
                                            <span>Gratuito</span>
                                        @endif
                                        <span>· Método:</span>
                                        @if($p->payment_method === 'imas')
                                            <span class="cecap-badge bg-emerald-100 text-emerald-900">IMAS (Patrocinador)</span>
                                        @elseif($p->payment_method === 'exento_gratuito' || ! $p->payment_method)
                                            <span class="cecap-badge bg-slate-100 text-slate-700">Exento / Gratuito</span>
                                        @else
                                            <span class="cecap-badge bg-sky-100 text-sky-900">{{ $paymentMethods[$p->payment_method] ?? $p->payment_method }}</span>
                                        @endif
                                        @if($p->payment_reference)
                                            <span class="text-[11px] text-slate-500">Ref: {{ $p->payment_reference }}</span>
                                        @endif
                                        @if($p->attendance_marked_at)
                                            <span class="text-[11px] text-slate-400">· Lista: {{ $p->attendance_marked_at->format('d/m H:i') }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    @if(auth()->user()->hasEffectivePermission('actividades.manage'))
                                        <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-0.5 text-xs">
                                            <button type="button" wire:click="markAttendance({{ $p->id }}, 'asistio')" class="rounded-lg px-2.5 py-1 font-bold cursor-pointer {{ $p->attendance_status === 'asistio' ? 'bg-emerald-700 text-white' : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-900' }}">
                                                ✓ Asistió
                                            </button>
                                            <button type="button" wire:click="markAttendance({{ $p->id }}, 'ausente')" class="rounded-lg px-2.5 py-1 font-bold cursor-pointer {{ $p->attendance_status === 'ausente' ? 'bg-rose-700 text-white' : 'text-slate-600 hover:bg-rose-50 hover:text-rose-900' }}">
                                                ✕ Ausente
                                            </button>
                                            <button type="button" wire:click="markAttendance({{ $p->id }}, 'inscrita')" class="rounded-lg px-2.5 py-1 font-semibold cursor-pointer {{ $p->attendance_status === 'inscrita' ? 'bg-amber-600 text-white' : 'text-slate-600 hover:bg-amber-50 hover:text-amber-900' }}">
                                                Inscrita
                                            </button>
                                        </div>
                                    @else
                                        <span class="cecap-badge {{ $p->isAttended() ? 'bg-emerald-100 text-emerald-900' : ($p->attendance_status === 'ausente' ? 'bg-rose-100 text-rose-900' : 'bg-amber-100 text-amber-900') }}">
                                            {{ $p->attendanceStatusLabel() }}
                                        </span>
                                    @endif

                                    @if($p->isAttended())
                                        <button type="button" data-pdf-modal-url="{{ route('pdf.taller-certificado', $p) }}" data-pdf-modal-title="Certificado — {{ $p->participant_name }}" class="inline-flex min-h-8 items-center justify-center rounded-xl bg-brand-900 px-3 py-1 text-xs font-bold text-white hover:bg-brand-950 cursor-pointer">
                                            Certificado PDF
                                        </button>
                                    @else
                                        <span class="cecap-badge bg-slate-100 text-slate-500 text-[11px]">Sin certificado</span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="py-6 text-center text-xs text-slate-500">No hay participantes en esta vista de la lista de asistencia.</div>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
