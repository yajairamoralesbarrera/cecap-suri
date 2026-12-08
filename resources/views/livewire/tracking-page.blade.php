<div class="space-y-6">
    @if($feedback)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">{{ $feedback }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc pl-4 space-y-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="flex flex-wrap gap-2">
        <button type="button" wire:click="setTab('attendance')" class="{{ $tab === 'attendance' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Asistencia Versionada (Cualquier Dispositivo)</button>
        <button type="button" wire:click="setTab('attendance_report')" class="{{ $tab === 'attendance_report' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Consulta de Asistencias</button>
        <button type="button" wire:click="setTab('grades')" class="{{ $tab === 'grades' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Calificaciones y Rectificación</button>
        <button type="button" wire:click="setTab('soft_skills')" class="{{ $tab === 'soft_skills' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Habilidades Blandas Permanentes</button>
        @if(auth()->user()->hasEffectivePermission('personal.attendance.record'))
            <button type="button" wire:click="setTab('teacher_attendance')" class="{{ $tab === 'teacher_attendance' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Mi Asistencia Docente</button>
        @endif
        <button type="button" wire:click="setTab('dropout')" class="{{ $tab === 'dropout' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">
            Deserción y Reporte por Cursos
            @if(($dropoutReport['summary']['total_dropouts'] ?? 0) > 0)
                <span class="ml-1.5 inline-flex items-center rounded-full bg-rose-600 px-2 py-0.5 text-[11px] font-bold text-white">{{ $dropoutReport['summary']['total_dropouts'] }}</span>
            @endif
        </button>
    </div>

    {{-- TAB: ASISTENCIA --}}
    @if($tab === 'attendance')
        <div class="cecap-card space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Cohorte / Grupo</label>
                    <select wire:model.live="selected_edition_id" class="cecap-input">
                        <option value="">-- Seleccione cohorte --</option>
                        @foreach($editions as $ed)
                            <option value="{{ $ed->id }}">{{ $ed->course?->name }} — {{ $ed->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Materia {{ $isSubjectScopedTeacher ? '(asignada a usted) *' : '(si aplica)' }}</label>
                    <select wire:model.live="attendance_subject_id" class="cecap-input">
                        @unless($isSubjectScopedTeacher)
                            <option value="">-- General del curso --</option>
                        @endunless
                        @foreach($visibleSubjects as $sub)
                            <option value="{{ $sub->id }}">{{ $sub->code }} — {{ $sub->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Fecha de Sesión</label>
                    <input wire:model.live="session_date" type="date" class="cecap-input">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Motivo si rectifica versión</label>
                    <input wire:model="attendance_rectification_reason" type="text" class="cecap-input" placeholder="Ej. Justificación médica recibida">
                </div>
            </div>

            @if($selected_edition_id)
                <div class="space-y-2.5">
                    @forelse($editionEnrollments as $enr)
                        @php $curStatus = $attendance_statuses[$enr->id] ?? 'presente'; @endphp
                        <div class="rounded-xl border border-slate-200 p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="font-bold text-slate-900">{{ $enr->student?->full_name }}</div>
                                <div class="text-xs text-slate-500">{{ $enr->enrollment_code }} · Asistencia acumulada: {{ number_format($enr->calculateAttendancePercent(), 0) }}%</div>
                            </div>
                            <div class="grid grid-cols-2 sm:flex gap-1.5">
                                @foreach(['presente' => 'Presente', 'tardia' => 'Tardía', 'justificada' => 'Justificada', 'ausente' => 'Ausente'] as $code => $label)
                                    <button type="button"
                                            wire:click="setAttendanceStatus({{ $enr->id }}, '{{ $code }}')"
                                            class="min-h-11 rounded-xl px-3 text-xs font-semibold border transition cursor-pointer {{ $curStatus === $code ? 'bg-brand-900 text-white border-brand-900' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500 py-4 text-center">No hay alumnas confirmadas en esta cohorte.</p>
                    @endforelse
                </div>

                @if($editionEnrollments->isNotEmpty() && auth()->user()->hasEffectivePermission('seguimiento.attendance.manage'))
                    <button type="button" wire:click="saveAttendance" class="cecap-btn-primary">Guardar Asistencia Versionada</button>
                @endif
            @endif
        </div>
    @endif

    {{-- TAB: CONSULTA DE ASISTENCIAS (CURSOS/MATERIAS Y HABILIDADES BLANDAS) --}}
    @if($tab === 'attendance_report')
        <div class="space-y-6">
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="setReportMode('courses')" class="{{ $report_mode === 'courses' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }} !min-h-9 !px-4 text-xs">
                    Asistencia de Cursos y Materias
                </button>
                <button type="button" wire:click="setReportMode('soft_skills')" class="{{ $report_mode === 'soft_skills' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }} !min-h-9 !px-4 text-xs">
                    Asistencia de Habilidades Blandas
                </button>
            </div>

            @if($report_mode === 'courses')
            <div class="cecap-card space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-brand-950">Consulta de Asistencias por Curso, Materia y Estudiante</h2>
                    @if($report_course_id || $report_edition_id || $report_subject_id !== '' || $report_student_id || trim($report_student_search) !== '' || $report_status !== '' || $report_date_from !== '' || $report_date_to !== '')
                        <button type="button" wire:click="clearAttendanceReportFilters" class="cecap-btn-secondary !min-h-8 !px-3 !py-1 text-xs">Limpiar filtros</button>
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Curso</label>
                        <select wire:model.live="report_course_id" class="cecap-input bg-white">
                            <option value="">Todos los cursos</option>
                            @foreach($reportCourses as $course)
                                <option value="{{ $course->id }}">{{ $course->code }} — {{ $course->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Materia</label>
                        <select wire:model.live="report_subject_id" class="cecap-input bg-white">
                            <option value="">Todas las materias</option>
                            <option value="__general__">General del curso (sin materia)</option>
                            @foreach($reportSubjects as $sub)
                                <option value="{{ $sub->id }}">
                                    {{ $sub->code }} — {{ $sub->name }}@if(!$report_course_id && $sub->course) ({{ $sub->course->name }})@endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Cohorte / Edición</label>
                        <select wire:model.live="report_edition_id" class="cecap-input bg-white">
                            <option value="">Todas las cohortes</option>
                            @foreach($reportEditions as $ed)
                                <option value="{{ $ed->id }}">{{ $ed->course?->name }} — {{ $ed->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Estudiante (seleccionar)</label>
                        <select wire:model.live="report_student_id" class="cecap-input bg-white">
                            <option value="">Todas las estudiantes</option>
                            @foreach($students as $st)
                                <option value="{{ $st->id }}">{{ $st->full_name }} ({{ $st->student_code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Buscar estudiante (nombre, cédula o código)</label>
                        <input wire:model.live.debounce.300ms="report_student_search" type="text" class="cecap-input bg-white" placeholder="Ej. María, 1-1234-5678, ALU-2026...">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Estado</label>
                        <select wire:model.live="report_status" class="cecap-input bg-white">
                            <option value="">Todos los estados</option>
                            @foreach($attendanceStatusLabels as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Desde</label>
                            <input wire:model.live="report_date_from" type="date" class="cecap-input bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Hasta</label>
                            <input wire:model.live="report_date_to" type="date" class="cecap-input bg-white">
                        </div>
                    </div>
                </div>

                {{-- KPIs del resultado filtrado --}}
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div class="text-[11px] font-semibold uppercase text-slate-500">Sesiones</div>
                        <div class="mt-1 text-xl font-bold text-slate-900">{{ $reportSummary['total'] }}</div>
                    </div>
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                        <div class="text-[11px] font-semibold uppercase text-emerald-700">Presentes</div>
                        <div class="mt-1 text-xl font-bold text-emerald-900">{{ $reportSummary['presente'] }}</div>
                    </div>
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-3">
                        <div class="text-[11px] font-semibold uppercase text-amber-800">Tardías</div>
                        <div class="mt-1 text-xl font-bold text-amber-950">{{ $reportSummary['tardia'] }}</div>
                    </div>
                    <div class="rounded-xl border border-sky-200 bg-sky-50 p-3">
                        <div class="text-[11px] font-semibold uppercase text-sky-700">Justificadas</div>
                        <div class="mt-1 text-xl font-bold text-sky-900">{{ $reportSummary['justificada'] }}</div>
                    </div>
                    <div class="rounded-xl border border-rose-200 bg-rose-50 p-3">
                        <div class="text-[11px] font-semibold uppercase text-rose-700">Ausentes</div>
                        <div class="mt-1 text-xl font-bold text-rose-900">{{ $reportSummary['ausente'] }}</div>
                    </div>
                    <div class="rounded-xl border border-brand-200 bg-brand-50 p-3">
                        <div class="text-[11px] font-semibold uppercase text-brand-800">% Asistencia</div>
                        <div class="mt-1 text-xl font-bold text-brand-950">{{ number_format($reportSummary['percent'], 1) }}%</div>
                    </div>
                </div>
            </div>

            {{-- Resumen agrupado por Estudiante / Curso / Materia --}}
            <div class="cecap-card overflow-x-auto">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <h3 class="text-base font-bold text-slate-900">Resumen por Estudiante, Curso y Materia ({{ $reportByStudent->count() }})</h3>
                    <a
                        href="{{ route('seguimiento.attendance.excel', array_filter([
                            'course_id' => $report_course_id,
                            'edition_id' => $report_edition_id,
                            'subject_id' => $report_subject_id,
                            'student_id' => $report_student_id,
                            'student_search' => trim($report_student_search),
                            'status' => $report_status,
                            'date_from' => $report_date_from,
                            'date_to' => $report_date_to,
                        ], fn ($v) => $v !== null && $v !== '')) }}"
                        class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100"
                    >
                        Descargar Excel (.xlsx)
                    </a>
                </div>
                <table class="w-full text-sm text-left">
                    <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="py-2 pr-3">Estudiante</th>
                            <th class="py-2 pr-3">Curso / Cohorte</th>
                            <th class="py-2 pr-3">Materia</th>
                            <th class="py-2 pr-2 text-center">Pres.</th>
                            <th class="py-2 pr-2 text-center">Tard.</th>
                            <th class="py-2 pr-2 text-center">Just.</th>
                            <th class="py-2 pr-2 text-center">Aus.</th>
                            <th class="py-2 pr-2 text-center">Total</th>
                            <th class="py-2 text-right">% Asist.</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($reportByStudent as $row)
                            <tr>
                                <td class="py-2.5 pr-3 font-semibold">
                                    {{ $row['student']?->full_name }}
                                    <div class="text-xs font-normal text-slate-500">{{ $row['student']?->student_code }} · {{ $row['student']?->identification_number }}</div>
                                </td>
                                <td class="py-2.5 pr-3 text-xs">
                                    <div class="font-semibold text-slate-900">{{ $row['course_name'] }}</div>
                                    <div class="text-slate-500">{{ $row['edition_name'] }}</div>
                                </td>
                                <td class="py-2.5 pr-3 text-xs text-slate-700">{{ $row['subject_label'] }}</td>
                                <td class="py-2.5 pr-2 text-center text-xs font-semibold text-emerald-700">{{ $row['presente'] }}</td>
                                <td class="py-2.5 pr-2 text-center text-xs font-semibold text-amber-800">{{ $row['tardia'] }}</td>
                                <td class="py-2.5 pr-2 text-center text-xs font-semibold text-sky-700">{{ $row['justificada'] }}</td>
                                <td class="py-2.5 pr-2 text-center text-xs font-semibold text-rose-700">{{ $row['ausente'] }}</td>
                                <td class="py-2.5 pr-2 text-center text-xs font-bold text-slate-800">{{ $row['total'] }}</td>
                                <td class="py-2.5 text-right">
                                    <span class="cecap-badge {{ $row['passed'] ? 'bg-emerald-100 text-emerald-900' : 'bg-rose-100 text-rose-800' }}">
                                        {{ number_format($row['percent'], 1) }}%
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="py-6 text-center text-slate-500">No hay registros de asistencia para los filtros seleccionados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Detalle fecha por fecha --}}
            <div class="cecap-card overflow-x-auto">
                <h3 class="text-base font-bold text-slate-900 mb-3">Detalle de Asistencias Fecha por Fecha ({{ $reportRecords->count() }})</h3>
                <table class="w-full text-sm text-left">
                    <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="py-2 pr-3">Fecha</th>
                            <th class="py-2 pr-3">Estudiante</th>
                            <th class="py-2 pr-3">Curso / Cohorte</th>
                            <th class="py-2 pr-3">Materia</th>
                            <th class="py-2 pr-3">Estado</th>
                            <th class="py-2">Registrado por / Rectificación</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($reportRecords as $rec)
                            <tr>
                                <td class="py-2.5 pr-3 font-mono text-xs font-semibold whitespace-nowrap">{{ $rec->session_date?->format('d/m/Y') }}</td>
                                <td class="py-2.5 pr-3 text-xs font-semibold">
                                    {{ $rec->student?->full_name }}
                                    <div class="font-normal text-slate-500">{{ $rec->student?->student_code }}</div>
                                </td>
                                <td class="py-2.5 pr-3 text-xs">
                                    <div class="font-semibold text-slate-900">{{ $rec->edition?->course?->name }}</div>
                                    <div class="text-slate-500">{{ $rec->edition?->name }}</div>
                                </td>
                                <td class="py-2.5 pr-3 text-xs text-slate-700">
                                    {{ $rec->subject ? ($rec->subject->code.' — '.$rec->subject->name) : 'General del curso' }}
                                </td>
                                <td class="py-2.5 pr-3 text-xs">
                                    <span class="cecap-badge {{ $rec->status === 'presente' ? 'bg-emerald-100 text-emerald-900' : ($rec->status === 'ausente' ? 'bg-rose-100 text-rose-800' : ($rec->status === 'tardia' ? 'bg-amber-100 text-amber-900' : 'bg-sky-100 text-sky-900')) }}">
                                        {{ $rec->status_label }}
                                    </span>
                                    @if($rec->version > 1)
                                        <span class="ml-1 text-[11px] font-semibold text-slate-500">v{{ $rec->version }}</span>
                                    @endif
                                </td>
                                <td class="py-2.5 text-xs text-slate-600">
                                    {{ $rec->recorder?->name ?? 'Sistema' }}
                                    @if($rec->rectification_reason)
                                        <div class="text-[11px] text-amber-800">Motivo: {{ $rec->rectification_reason }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-500">Sin sesiones registradas con esos filtros.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @endif

            @if($report_mode === 'soft_skills')
                <div class="cecap-card space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-brand-950">Consulta de Asistencia de Habilidades Blandas (por Semana, Curso y Alumna)</h2>
                        @if($ss_report_week_id || $ss_report_course_id || trim($ss_report_search) !== '' || $ss_report_status !== '')
                            <button type="button" wire:click="clearSoftSkillReportFilters" class="cecap-btn-secondary !min-h-8 !px-3 !py-1 text-xs">Limpiar filtros</button>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Semana (Desde – Hasta)</label>
                            <select wire:model.live="ss_report_week_id" class="cecap-input bg-white">
                                <option value="">Todas las semanas</option>
                                @foreach($softSkillWeeks as $wk)
                                    <option value="{{ $wk->id }}">{{ $wk->display_title }}@if(!$wk->has_session) [SIN SESIÓN]@endif</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Curso que cursa</label>
                            <select wire:model.live="ss_report_course_id" class="cecap-input bg-white">
                                <option value="">Todos los cursos</option>
                                @foreach($softSkillCourses as $c)
                                    <option value="{{ $c->id }}">{{ $c->code }} — {{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Buscar alumna (nombre, cédula o código)</label>
                            <input wire:model.live.debounce.300ms="ss_report_search" type="text" class="cecap-input bg-white" placeholder="Ej. Yajaira, 801720968...">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Estado</label>
                            <select wire:model.live="ss_report_status" class="cecap-input bg-white">
                                <option value="">Todos los estados</option>
                                <option value="presente">Presente</option>
                                <option value="justificada">Justificada</option>
                                <option value="ausente">Ausente</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <div class="text-[11px] font-semibold uppercase text-slate-500">Alumnas</div>
                            <div class="mt-1 text-xl font-bold text-slate-900">{{ $ssReportSummary['students_count'] }}</div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <div class="text-[11px] font-semibold uppercase text-slate-500">Registros</div>
                            <div class="mt-1 text-xl font-bold text-slate-900">{{ $ssReportSummary['total'] }}</div>
                        </div>
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                            <div class="text-[11px] font-semibold uppercase text-emerald-700">Presentes</div>
                            <div class="mt-1 text-xl font-bold text-emerald-900">{{ $ssReportSummary['presente'] }}</div>
                        </div>
                        <div class="rounded-xl border border-sky-200 bg-sky-50 p-3">
                            <div class="text-[11px] font-semibold uppercase text-sky-700">Justificadas</div>
                            <div class="mt-1 text-xl font-bold text-sky-900">{{ $ssReportSummary['justificada'] }}</div>
                        </div>
                        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3">
                            <div class="text-[11px] font-semibold uppercase text-rose-700">Ausentes Brutas</div>
                            <div class="mt-1 text-xl font-bold text-rose-900">{{ $ssReportSummary['ausente'] }}</div>
                        </div>
                    </div>
                </div>

                {{-- Resumen por Alumna con compensación de talleres y descarga Excel --}}
                <div class="cecap-card overflow-x-auto">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <h3 class="text-base font-bold text-slate-900">Resumen Habilidades Blandas por Alumna ({{ $ssReportByStudent->count() }})</h3>
                        <a
                            href="{{ route('seguimiento.soft-skills.excel', array_filter([
                                'week_id' => $ss_report_week_id,
                                'course_id' => $ss_report_course_id,
                                'search' => trim($ss_report_search),
                                'status' => $ss_report_status,
                            ], fn ($v) => $v !== null && $v !== '')) }}"
                            class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100"
                        >
                            Descargar Excel (.xlsx)
                        </a>
                    </div>
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="py-2 pr-3">Alumna</th>
                                <th class="py-2 pr-3">Curso(s)</th>
                                <th class="py-2 pr-2 text-center">Asistió</th>
                                <th class="py-2 pr-2 text-center">Just.</th>
                                <th class="py-2 pr-2 text-center">Aus. Brutas</th>
                                <th class="py-2 pr-2 text-center">Compensadas (Talleres)</th>
                                <th class="py-2 text-right">Aus. Netas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($ssReportByStudent as $row)
                                @php $s = $row['summary']; @endphp
                                <tr>
                                    <td class="py-2.5 pr-3 font-semibold">
                                        {{ $row['student']?->full_name }}
                                        <div class="text-xs font-normal text-slate-500">{{ $row['student']?->student_code }} · {{ $row['student']?->identification_number }}</div>
                                    </td>
                                    <td class="py-2.5 pr-3 text-xs">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($row['courses'] as $cLabel)
                                                <span class="inline-flex items-center rounded-md bg-brand-50 border border-brand-200 px-1.5 py-0.5 text-[11px] font-medium text-brand-900">{{ $cLabel }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="py-2.5 pr-2 text-center text-xs font-semibold text-emerald-700">{{ $s['present'] }}</td>
                                    <td class="py-2.5 pr-2 text-center text-xs font-semibold text-sky-700">{{ $s['justified'] }}</td>
                                    <td class="py-2.5 pr-2 text-center text-xs font-semibold text-slate-700">{{ $s['gross_absences'] }}</td>
                                    <td class="py-2.5 pr-2 text-center text-xs">
                                        @if($s['workshop_credits'] > 0)
                                            <span class="cecap-badge bg-emerald-100 text-emerald-900">-{{ $s['workshop_credits'] }}</span>
                                            <div class="text-[10px] text-slate-500 mt-0.5">{{ implode(', ', $s['credited_workshops']) }}</div>
                                        @else
                                            <span class="text-slate-400">0</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 text-right">
                                        <span class="cecap-badge {{ $s['net_absences'] > 0 ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-900' }}">
                                            {{ $s['net_absences'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-6 text-center text-slate-500">Sin registros de asistencia de Habilidades Blandas para los filtros seleccionados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Detalle Semana por Semana --}}
                <div class="cecap-card overflow-x-auto">
                    <h3 class="text-base font-bold text-slate-900 mb-3">Detalle Semana por Semana ({{ $ssReportRecords->count() }})</h3>
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="py-2 pr-3">Semana (Desde – Hasta)</th>
                                <th class="py-2 pr-3">Alumna</th>
                                <th class="py-2 pr-3">Curso(s)</th>
                                <th class="py-2 pr-3">Horario Asistido</th>
                                <th class="py-2 pr-3">Estado</th>
                                <th class="py-2">Registrado por</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($ssReportRecords as $rec)
                                <tr>
                                    <td class="py-2.5 pr-3 text-xs font-semibold whitespace-nowrap">
                                        {{ $rec->week?->range_label }}
                                        @if($rec->week?->label)
                                            <div class="font-normal text-slate-500">{{ $rec->week->label }}</div>
                                        @endif
                                    </td>
                                    <td class="py-2.5 pr-3 text-xs font-semibold">
                                        {{ $rec->student?->full_name }}
                                        <div class="font-normal text-slate-500">{{ $rec->student?->student_code }}</div>
                                    </td>
                                    <td class="py-2.5 pr-3 text-xs text-slate-700">
                                        {{ $rec->student?->enrollments?->map(fn ($e) => $e->edition?->course?->name)->filter()->unique()->implode(', ') ?: '—' }}
                                    </td>
                                    <td class="py-2.5 pr-3 text-xs text-slate-600">{{ $rec->schedule_notes ?: '—' }}</td>
                                    <td class="py-2.5 pr-3 text-xs">
                                        <span class="cecap-badge {{ $rec->status === 'presente' ? 'bg-emerald-100 text-emerald-900' : ($rec->status === 'ausente' ? 'bg-rose-100 text-rose-800' : 'bg-sky-100 text-sky-900') }}">
                                            {{ $rec->status_label }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 text-xs text-slate-600">{{ $rec->recorder?->name ?? 'Sistema' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-6 text-center text-slate-500">Sin registros semanales con los filtros actuales.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- TAB: CALIFICACIONES Y RECTIFICACIÓN --}}
    @if($tab === 'grades')
        <div class="space-y-6">
            {{-- Selector de Cohorte --}}
            <div class="cecap-card space-y-3">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">1. Seleccione la Cohorte / Grupo *</label>
                        <select wire:model.live="selected_edition_id" class="cecap-input">
                            <option value="">-- Seleccione cohorte --</option>
                            @foreach($editions as $ed)
                                <option value="{{ $ed->id }}">{{ $ed->course?->name }} — {{ $ed->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if($selectedEdition)
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700">
                            <div><strong class="text-slate-900">{{ $selectedEdition->course?->name }}</strong> · {{ $selectedEdition->name }}</div>
                            <div>Alumnas inscritas: <strong>{{ $editionEnrollments->count() }}</strong> · Nota mínima: <strong>{{ number_format((float) ($selectedEdition->course?->min_passing_grade ?? 70), 0) }}</strong></div>
                        </div>
                    @endif
                </div>
            </div>

            @if($selected_edition_id)
                {{-- PASO 1: DEFINIR EVALUACIONES Y PORCENTAJES --}}
                @if(auth()->user()->hasEffectivePermission('seguimiento.grades.manage'))
                    <div class="cecap-card space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-base font-bold text-brand-950">Paso 1 — Plan de Evaluaciones y Porcentajes</h2>
                                <p class="text-xs text-slate-500">Defina primero las evaluaciones y el porcentaje de cada una (hasta 100%). Luego seleccione una evaluación para calificar a todas las alumnas.</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="cecap-badge {{ abs($scopeWeightUsed - 100) < 0.01 ? 'bg-emerald-100 text-emerald-900' : 'bg-brand-100 text-brand-900' }}">
                                    Configurado: {{ number_format($scopeWeightUsed, 2) }}% / 100%
                                </span>
                                @if($scopeWeightRemaining > 0)
                                    <span class="cecap-badge bg-amber-100 text-amber-900">Disponible: {{ number_format($scopeWeightRemaining, 2) }}%</span>
                                @endif
                            </div>
                        </div>

                        <form wire:submit="createEvaluation" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Materia {{ $isSubjectScopedTeacher ? '(asignada a usted) *' : '(si aplica)' }}</label>
                                <select wire:model.live="eval_subject_id" class="cecap-input bg-white">
                                    @unless($isSubjectScopedTeacher)
                                        <option value="">-- General del curso --</option>
                                    @endunless
                                    @foreach($visibleSubjects as $sub)
                                        <option value="{{ $sub->id }}">{{ $sub->code }} — {{ $sub->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre de la Evaluación *</label>
                                <input wire:model="eval_name" type="text" required class="cecap-input bg-white" placeholder="Ej. Examen Parcial 1, Proyecto Práctico">
                                @error('eval_name') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Porcentaje (%) *</label>
                                <input wire:model="eval_weight" type="number" step="0.5" min="0.5" max="100" required class="cecap-input bg-white">
                                @error('eval_weight') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha (opcional)</label>
                                <input wire:model="eval_due_date" type="date" class="cecap-input bg-white">
                            </div>
                            <div class="md:col-span-12 flex justify-end">
                                <button type="submit" class="cecap-btn-primary !min-h-9 !px-4 text-xs">+ Agregar Evaluación</button>
                            </div>
                        </form>

                        {{-- Tabla de evaluaciones configuradas --}}
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-left">
                                <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                                    <tr>
                                        <th class="py-2 pr-3">Evaluación</th>
                                        <th class="py-2 pr-3">Materia</th>
                                        <th class="py-2 pr-3">Porcentaje</th>
                                        <th class="py-2 pr-3">Calificadas</th>
                                        <th class="py-2">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse($editionEvaluations as $ev)
                                        @php
                                            $gradedCount = $ev->gradeRecords->count();
                                            $totalRoster = $editionEnrollments->count();
                                            $isSelected = $selected_evaluation_id === $ev->id;
                                        @endphp
                                        <tr wire:key="eval-row-{{ $ev->id }}" class="{{ $isSelected ? 'bg-brand-50/70' : ($ev->is_active ? '' : 'opacity-60 bg-slate-50') }}">
                                            <td class="py-2.5 pr-3 font-semibold text-slate-900">
                                                {{ $ev->name }}
                                                @if($ev->due_date)
                                                    <div class="text-[11px] font-normal text-slate-500">Fecha: {{ $ev->due_date->format('d/m/Y') }}</div>
                                                @endif
                                                @if(! $ev->is_active)
                                                    <span class="cecap-badge bg-slate-200 text-slate-700 mt-1">Inactiva</span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 pr-3 text-xs text-slate-700">
                                                {{ $ev->subject ? ($ev->subject->code.' — '.$ev->subject->name) : 'General del curso' }}
                                            </td>
                                            <td class="py-2.5 pr-3 font-bold text-brand-900">{{ number_format((float) $ev->weight_percent, 2) }}%</td>
                                            <td class="py-2.5 pr-3 text-xs">
                                                <span class="cecap-badge {{ $totalRoster > 0 && $gradedCount >= $totalRoster ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-100 text-slate-700' }}">
                                                    {{ $gradedCount }} / {{ $totalRoster }} alumnas
                                                </span>
                                            </td>
                                            <td class="py-2.5">
                                                <div class="flex flex-wrap gap-1.5">
                                                    @if($ev->is_active)
                                                        <button type="button" wire:click="selectEvaluation({{ $ev->id }})" class="{{ $isSelected ? 'cecap-btn-primary' : 'cecap-btn-secondary' }} !min-h-8 !px-3 !py-1 text-xs">
                                                            {{ $isSelected ? 'Cargando Notas ✓' : 'Cargar Notas' }}
                                                        </button>
                                                    @endif
                                                    <button type="button" wire:click="toggleEvaluationActive({{ $ev->id }})" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                                        {{ $ev->is_active ? 'Inactivar' : 'Reactivar' }}
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="py-4 text-center text-xs text-slate-500">Aún no hay evaluaciones configuradas para esta cohorte. Agregue la primera arriba.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- PASO 2: CARGAR NOTAS PARA TODAS LAS ALUMNAS DE LA EVALUACIÓN SELECCIONADA --}}
                    <div class="cecap-card space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-base font-bold text-brand-950">Paso 2 — Carga de Notas por Evaluación (Todas las Alumnas)</h2>
                                <p class="text-xs text-slate-500">Seleccione una evaluación para listar a todas las alumnas inscritas y registrar sus calificaciones en un solo paso.</p>
                            </div>
                            <div class="w-full md:w-80">
                                <select wire:model.live="selected_evaluation_id" class="cecap-input">
                                    <option value="">-- Seleccione evaluación --</option>
                                    @foreach($activeEvaluations as $ev)
                                        <option value="{{ $ev->id }}">
                                            {{ $ev->name }} ({{ number_format((float) $ev->weight_percent, 2) }}%)@if($ev->subject) — {{ $ev->subject->name }}@endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        @if($selectedEvaluation)
                            <div class="rounded-xl border border-brand-200 bg-brand-50/60 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div>
                                    <span class="font-bold text-brand-950">{{ $selectedEvaluation->name }}</span>
                                    · Peso: <strong>{{ number_format((float) $selectedEvaluation->weight_percent, 2) }}%</strong>
                                    · Materia: <strong>{{ $selectedEvaluation->subject ? ($selectedEvaluation->subject->code.' — '.$selectedEvaluation->subject->name) : 'General del curso' }}</strong>
                                </div>
                                <div class="font-semibold text-brand-900">
                                    {{ $evaluationGradesByEnrollment->count() }} de {{ $editionEnrollments->count() }} alumnas calificadas
                                </div>
                            </div>

                            @if($editionEnrollments->isNotEmpty())
                                <div class="space-y-4">
                                    <div class="overflow-x-auto">
                                        <table class="w-full text-sm text-left">
                                            <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                                                <tr>
                                                    <th class="py-2 pr-3">Alumna / Matrícula</th>
                                                    <th class="py-2 pr-3">Nota Final Acumulada</th>
                                                    <th class="py-2 pr-3">Estado en esta Evaluación</th>
                                                    <th class="py-2">Nota (0 - 100)</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                @foreach($editionEnrollments as $enr)
                                                    @php $savedGrade = $evaluationGradesByEnrollment->get($enr->id); @endphp
                                                    <tr wire:key="roster-grade-{{ $selectedEvaluation->id }}-{{ $enr->id }}" class="{{ ($savedGrade && $rectifyingGradeId === $savedGrade->id && $rectify_source === 'roster') ? 'bg-amber-50/50' : '' }}">
                                                        <td class="py-2.5 pr-3 font-semibold text-slate-900">
                                                            {{ $enr->student?->full_name }}
                                                            <div class="text-xs font-normal text-slate-500">{{ $enr->enrollment_code }} · {{ $enr->student?->identification_number }}</div>
                                                        </td>
                                                        <td class="py-2.5 pr-3 text-xs">
                                                            <strong class="text-slate-900">{{ number_format($enr->calculateFinalGrade(), 1) }}</strong>
                                                            <div class="text-slate-500">Asist: {{ number_format($enr->calculateAttendancePercent(), 0) }}%</div>
                                                        </td>
                                                        <td class="py-2.5 pr-3 text-xs">
                                                            @if($savedGrade)
                                                                <span class="cecap-badge bg-emerald-100 text-emerald-900">Guardada (v{{ $savedGrade->version }})</span>
                                                            @else
                                                                <span class="cecap-badge bg-amber-100 text-amber-900">Pendiente</span>
                                                            @endif
                                                        </td>
                                                        <td class="py-2.5">
                                                            @if($savedGrade)
                                                                <div class="flex flex-wrap items-center gap-2">
                                                                    <span class="text-base font-bold text-brand-950">{{ number_format((float) $savedGrade->score, 2) }}</span>
                                                                    @if(auth()->user()->hasEffectivePermission('seguimiento.grades.rectify'))
                                                                        <button type="button" wire:click="startRectifyGrade({{ $savedGrade->id }}, 'roster')" class="cecap-btn-secondary !min-h-8 !px-2.5 !py-1 text-xs">Rectificar</button>
                                                                    @endif
                                                                </div>
                                                            @else
                                                                <div class="max-w-[140px]">
                                                                    <input
                                                                        wire:model="evaluation_scores.{{ $enr->id }}"
                                                                        type="number"
                                                                        step="0.01"
                                                                        min="0"
                                                                        max="100"
                                                                        placeholder="0 - 100"
                                                                        class="cecap-input !min-h-9 !py-1.5 text-sm"
                                                                    >
                                                                    @error('evaluation_scores.'.$enr->id)
                                                                        <div class="mt-1 text-[11px] font-semibold text-rose-700">{{ $message }}</div>
                                                                    @enderror
                                                                </div>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    @if($savedGrade && $rectifyingGradeId === $savedGrade->id && $rectify_source === 'roster')
                                                        <tr wire:key="roster-rectify-{{ $savedGrade->id }}">
                                                            <td colspan="4" class="py-3 px-1">
                                                                <div class="rounded-2xl border-2 border-amber-300 bg-amber-50/80 p-4 space-y-3">
                                                                    <div class="flex items-center justify-between gap-2">
                                                                        <h3 class="text-sm font-bold text-amber-950">Rectificación Auditada — {{ $enr->student?->full_name }} ({{ $selectedEvaluation->name }})</h3>
                                                                        <button type="button" wire:click="cancelRectifyGrade" class="cecap-btn-secondary !min-h-8 !px-3 text-xs">Cancelar</button>
                                                                    </div>
                                                                    @if($errors->any())
                                                                        <div class="rounded-xl border border-rose-300 bg-white px-3 py-2 text-xs font-medium text-rose-800">
                                                                            <ul class="list-disc pl-4 space-y-0.5">
                                                                                @foreach($errors->all() as $err)
                                                                                    <li>{{ $err }}</li>
                                                                                @endforeach
                                                                            </ul>
                                                                        </div>
                                                                    @endif
                                                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                                                        <div>
                                                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nueva Nota (0 - 100) *</label>
                                                                            <input wire:model="rectify_score" type="number" step="0.01" min="0" max="100" class="cecap-input bg-white">
                                                                        </div>
                                                                        <div>
                                                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Motivo Estandarizado *</label>
                                                                            <select wire:model="rectify_reason_code" class="cecap-input bg-white">
                                                                                @foreach($rectificationReasons as $code => $label)
                                                                                    <option value="{{ $code }}">{{ $label }}</option>
                                                                                @endforeach
                                                                            </select>
                                                                        </div>
                                                                        <div>
                                                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Justificación Detallada *</label>
                                                                            <input wire:model="rectify_notes" type="text" class="cecap-input bg-white" placeholder="Ej. Revisión de examen aprobada">
                                                                        </div>
                                                                    </div>
                                                                    <div class="flex flex-wrap gap-2">
                                                                        <button type="button" wire:click="submitGradeRectification" class="cecap-btn-accent text-xs">Confirmar Rectificación Versionada</button>
                                                                        <button type="button" wire:click="cancelRectifyGrade" class="cecap-btn-secondary text-xs">Cancelar</button>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    @endif
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>

                                    @if($evaluationGradesByEnrollment->count() < $editionEnrollments->count())
                                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                                            <span class="text-xs text-slate-500">Puede dejar en blanco las alumnas que aún no han realizado la evaluación y completarlas después.</span>
                                            <button type="button" wire:click="saveEvaluationGrades" class="cecap-btn-primary">Guardar Notas de "{{ $selectedEvaluation->name }}"</button>
                                        </div>
                                    @endif
                                </div>
                            @else
                                <p class="text-sm text-slate-500 py-4 text-center">No hay alumnas confirmadas o en curso en esta cohorte.</p>
                            @endif
                        @else
                            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-4 text-center text-xs text-slate-600">
                                @if($activeEvaluations->isEmpty())
                                    Primero cree al menos una evaluación en el <strong>Paso 1</strong> arriba para habilitar la carga de notas.
                                @else
                                    Haga clic en <strong>Cargar Notas</strong> en una evaluación del Paso 1 o selecciónela en el desplegable superior para ver a todas las alumnas del curso.
                                @endif
                            </div>
                        @endif
                    </div>
                @endif

                @if($editionEnrollments->isNotEmpty() && auth()->user()->hasEffectivePermission('seguimiento.grades.manage'))
                    <div class="cecap-card space-y-2.5">
                        <h2 class="text-sm font-bold text-slate-900">Estado Académico del Grupo (Aprobación / Reprobación)</h2>
                        <div class="divide-y divide-slate-100">
                            @foreach($editionEnrollments as $enr)
                                <div wire:key="grade-enr-status-{{ $enr->id }}" class="py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <div>
                                        <span class="font-semibold text-slate-900">{{ $enr->student?->full_name }}</span>
                                        <span class="text-slate-500">({{ $enr->enrollment_code }})</span>
                                        · Nota: <strong>{{ number_format($enr->calculateFinalGrade(), 1) }}</strong>
                                        · Asistencia: <strong>{{ number_format($enr->calculateAttendancePercent(), 0) }}%</strong>
                                        @if($enr->status === 'reprobada')
                                            <span class="cecap-badge bg-rose-100 text-rose-900 ml-1">SIN APROBAR (REPROBADA)</span>
                                        @elseif($enr->isUnapproved())
                                            <span class="cecap-badge bg-amber-100 text-amber-900 ml-1">Bajo mínimo ({{ $enr->unapprovedSummary() }})</span>
                                        @endif
                                    </div>
                                    @if($enr->status !== 'reprobada' && $enr->status !== 'graduada')
                                        <button type="button" wire:click="markEnrollmentUnapproved({{ $enr->id }})" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-rose-300 bg-white px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                                            Marcar Sin Aprobar
                                        </button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endif

            <div class="cecap-card overflow-x-auto">
                <h2 class="text-base font-bold text-slate-900 mb-3">Calificaciones Vigentes @if($selectedEdition) — {{ $selectedEdition->name }} @endif</h2>
                <table class="w-full text-sm text-left">
                    <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr><th class="py-2 pr-3">Alumna</th><th class="py-2 pr-3">Evaluación</th><th class="py-2 pr-3">Peso</th><th class="py-2 pr-3">Nota</th><th class="py-2 pr-3">Versión</th><th class="py-2">Acción</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentGrades as $g)
                            <tr wire:key="grade-row-{{ $g->id }}" class="{{ ($rectifyingGradeId === $g->id && $rectify_source === 'recent') ? 'bg-amber-50/40' : '' }}">
                                <td class="py-2.5 pr-3 font-semibold">{{ $g->student?->full_name }}<div class="text-xs text-slate-500">{{ $g->enrollment?->edition?->name }}</div></td>
                                <td class="py-2.5 pr-3">{{ $g->evaluation_name }} @if($g->subject)<span class="text-xs text-slate-500">({{ $g->subject->name }})</span>@endif</td>
                                <td class="py-2.5 pr-3 text-xs font-semibold text-slate-600">{{ number_format((float) $g->weight_percent, 0) }}%</td>
                                <td class="py-2.5 pr-3 font-bold text-brand-950">{{ number_format((float) $g->score, 2) }}</td>
                                <td class="py-2.5 pr-3 text-xs">v{{ $g->version }} @if($g->rectification_reason_code)<span class="text-amber-700">({{ $g->rectification_reason_code }})</span>@endif</td>
                                <td class="py-2.5">
                                    @if(auth()->user()->hasEffectivePermission('seguimiento.grades.rectify'))
                                        <button type="button" wire:click="startRectifyGrade({{ $g->id }}, 'recent')" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">Rectificar</button>
                                    @endif
                                </td>
                            </tr>
                            @if($rectifyingGradeId === $g->id && $rectify_source === 'recent')
                                <tr wire:key="grade-rectify-{{ $g->id }}">
                                    <td colspan="6" class="py-3 px-1">
                                        <div class="rounded-2xl border-2 border-amber-300 bg-amber-50/80 p-4 space-y-4">
                                            <div class="flex items-center justify-between gap-2">
                                                <h3 class="text-sm font-bold text-amber-950">Rectificación Auditada — {{ $g->student?->full_name }} ({{ $g->evaluation_name }})</h3>
                                                <button type="button" wire:click="cancelRectifyGrade" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">Cancelar</button>
                                            </div>
                                            @if($errors->any())
                                                <div class="rounded-xl border border-rose-300 bg-white px-3 py-2 text-xs font-medium text-rose-800">
                                                    <ul class="list-disc pl-4 space-y-0.5">
                                                        @foreach($errors->all() as $err)
                                                            <li>{{ $err }}</li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif
                                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nueva Nota (0 - 100) *</label>
                                                    <input wire:model="rectify_score" type="number" step="0.01" min="0" max="100" class="cecap-input bg-white">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Motivo Estandarizado *</label>
                                                    <select wire:model="rectify_reason_code" class="cecap-input bg-white">
                                                        @foreach($rectificationReasons as $code => $label)
                                                            <option value="{{ $code }}">{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Justificación Detallada *</label>
                                                    <input wire:model="rectify_notes" type="text" class="cecap-input bg-white" placeholder="Ej. Revisión de examen aprobada">
                                                </div>
                                            </div>
                                            <div class="flex flex-wrap gap-2">
                                                <button type="button" wire:click="submitGradeRectification" class="cecap-btn-accent text-xs sm:text-sm">Confirmar Rectificación Versionada</button>
                                                <button type="button" wire:click="cancelRectifyGrade" class="cecap-btn-secondary text-xs sm:text-sm">Cancelar</button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-500">Sin calificaciones registradas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB: HABILIDADES BLANDAS --}}
    @if($tab === 'soft_skills')
        @php
            $canManageSs = auth()->user()->hasEffectivePermission('seguimiento.soft_skills.manage')
                || auth()->user()->hasEffectivePermission('seguimiento.attendance.manage');
        @endphp
        <div class="space-y-6">
            {{-- PASO 1: SEMANAS DE HABILIDADES BLANDAS (DESDE - HASTA + SIN SESIÓN) --}}
            <div class="cecap-card space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-brand-950">Paso 1 — Semanas de Habilidades Blandas (Desde – Hasta)</h2>
                        <p class="text-xs text-slate-500">Las alumnas pueden asistir en cualquier horario durante la semana. Si una semana no hay Habilidades Blandas, márquela como <strong>Sin sesión</strong> para que no genere ausencias.</p>
                    </div>
                    <button type="button" wire:click="openSoftSkillsReport" class="inline-flex min-h-9 items-center justify-center rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100 cursor-pointer">
                        Consultar Asistencias / Excel HB
                    </button>
                </div>

                @if($canManageSs)
                    <form wire:submit="createSoftSkillWeek" class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Semana Desde *</label>
                                <input wire:model="ss_week_start" type="date" required class="cecap-input bg-white">
                                @error('ss_week_start') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Semana Hasta *</label>
                                <input wire:model="ss_week_end" type="date" required class="cecap-input bg-white">
                                @error('ss_week_end') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Tema / Etiqueta (opcional)</label>
                                <input wire:model="ss_week_label" type="text" class="cecap-input bg-white" placeholder="Ej. Semana 3 — Liderazgo y Autoestima">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-center">
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-amber-950 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2 cursor-pointer">
                                <input wire:model.live="ss_week_no_session" type="checkbox" class="rounded border-amber-400 text-amber-700">
                                <span>Esta semana NO hay Habilidades Blandas</span>
                            </label>
                            <div class="md:col-span-2">
                                @if($ss_week_no_session)
                                    <input wire:model="ss_week_no_session_reason" type="text" class="cecap-input bg-white" placeholder="Motivo (ej. Semana Santa, feriado, actividad institucional)">
                                @endif
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="cecap-btn-primary !min-h-9 !px-4 text-xs">+ Registrar Semana</button>
                        </div>
                    </form>
                @endif

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="py-2 pr-3">Semana (Desde – Hasta)</th>
                                <th class="py-2 pr-3">Estado</th>
                                <th class="py-2 pr-3">Registros</th>
                                <th class="py-2">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($softSkillWeeks as $wk)
                                @php $isWkSelected = $selected_ss_week_id === $wk->id; @endphp
                                <tr wire:key="ss-week-{{ $wk->id }}" class="{{ $isWkSelected ? 'bg-brand-50/70' : '' }}">
                                    <td class="py-2.5 pr-3 font-semibold text-slate-900">
                                        {{ $wk->display_title }}
                                        @if(! $wk->has_session && $wk->no_session_reason)
                                            <div class="text-xs font-normal text-amber-800">Motivo: {{ $wk->no_session_reason }}</div>
                                        @endif
                                    </td>
                                    <td class="py-2.5 pr-3 text-xs">
                                        @if($wk->has_session)
                                            <span class="cecap-badge bg-emerald-100 text-emerald-900">Con Sesión</span>
                                        @else
                                            <span class="cecap-badge bg-amber-100 text-amber-950">Sin Habilidades Blandas</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 pr-3 text-xs text-slate-600">{{ $wk->attendances_count }} alumna(s)</td>
                                    <td class="py-2.5">
                                        <div class="flex flex-wrap gap-1.5">
                                            <button type="button" wire:click="selectSoftSkillWeek({{ $wk->id }})" class="{{ $isWkSelected ? 'cecap-btn-primary' : 'cecap-btn-secondary' }} !min-h-8 !px-3 !py-1 text-xs">
                                                {{ $isWkSelected ? 'Seleccionada ✓' : 'Pasar Asistencia' }}
                                            </button>
                                            @if($canManageSs)
                                                <button type="button" wire:click="toggleSoftSkillWeekHasSession({{ $wk->id }})" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-950 hover:bg-amber-100 cursor-pointer">
                                                    {{ $wk->has_session ? 'Marcar Sin Sesión' : 'Habilitar Sesión' }}
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-4 text-center text-xs text-slate-500">Aún no hay semanas creadas. Registre la primera semana (Desde – Hasta) arriba.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- PASO 2: LISTADO COMPLETO DE TODAS LAS ALUMNAS INSCRITAS + FILTROS + COMPENSACIÓN POR TALLERES --}}
            <div class="cecap-card space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-brand-950">Paso 2 — Asistencia Semanal de Habilidades Blandas (Todas las Alumnas Inscritas)</h2>
                        <p class="text-xs text-slate-500">Se listan todas las alumnas inscritas junto con el curso o los cursos que cursan y las ausencias compensadas por talleres/seminarios.</p>
                    </div>
                    <div class="w-full md:w-80">
                        <select wire:model.live="selected_ss_week_id" class="cecap-input">
                            <option value="">-- Seleccione semana --</option>
                            @foreach($softSkillWeeks as $wk)
                                <option value="{{ $wk->id }}">
                                    {{ $wk->display_title }}@if(!$wk->has_session) [SIN SESIÓN]@endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if($selectedSoftSkillWeek && ! $selectedSoftSkillWeek->has_session)
                    <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                        <strong>Semana sin Habilidades Blandas:</strong> {{ $selectedSoftSkillWeek->display_title }}
                        @if($selectedSoftSkillWeek->no_session_reason) — {{ $selectedSoftSkillWeek->no_session_reason }}. @endif
                        Esta semana <strong>no suma ausencias</strong> a ninguna alumna.
                    </div>
                @endif

                {{-- Filtros del listado de alumnas --}}
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Buscar alumna (nombre, cédula o código)</label>
                        <input wire:model.live.debounce.300ms="ss_search" type="text" class="cecap-input bg-white" placeholder="Ej. Yajaira, 801720968, ALU-2026...">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Filtrar por Curso</label>
                        <select wire:model.live="ss_filter_course_id" class="cecap-input bg-white">
                            <option value="">Todos los cursos</option>
                            @foreach($softSkillCourses as $c)
                                <option value="{{ $c->id }}">{{ $c->code }} — {{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Estado en la semana</label>
                        <select wire:model.live="ss_filter_status" class="cecap-input bg-white">
                            <option value="">Todos los estados</option>
                            <option value="presente">Presente</option>
                            <option value="justificada">Justificada</option>
                            <option value="ausente">Ausente</option>
                            <option value="sin_registrar">Sin registrar</option>
                        </select>
                    </div>
                    @if(trim($ss_search) !== '' || $ss_filter_course_id || $ss_filter_status !== '')
                        <div class="md:col-span-4 flex items-center justify-between text-xs">
                            <span class="text-slate-500">Mostrando {{ $softSkillRoster->count() }} alumna(s)</span>
                            <button type="button" wire:click="clearSoftSkillFilters" class="cecap-btn-secondary !min-h-8 !px-3 !py-1 text-xs">Limpiar filtros</button>
                        </div>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="py-2 pr-3">Alumna</th>
                                <th class="py-2 pr-3">Curso(s) que cursa</th>
                                <th class="py-2 pr-3">Balance HB (Talleres / Ausencias)</th>
                                <th class="py-2">Asistencia de la Semana (cualquier horario)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($softSkillRoster as $item)
                                @php
                                    /** @var \App\Models\Student $st */
                                    $st = $item['student'];
                                    $sum = $item['summary'];
                                    $curSsStatus = $ss_statuses[$st->id] ?? null;
                                @endphp
                                <tr wire:key="ss-roster-{{ $st->id }}">
                                    <td class="py-3 pr-3 font-semibold text-slate-900">
                                        {{ $st->full_name }}
                                        <div class="text-xs font-normal text-slate-500">{{ $st->student_code }} · {{ $st->identification_number }}</div>
                                    </td>
                                    <td class="py-3 pr-3 text-xs">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($item['courses'] as $cLabel)
                                                <span class="inline-flex items-center rounded-md bg-brand-50 border border-brand-200 px-2 py-0.5 text-[11px] font-semibold text-brand-900">{{ $cLabel }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="py-3 pr-3 text-xs space-y-1">
                                        <div class="flex flex-wrap gap-1">
                                            <span class="cecap-badge bg-emerald-100 text-emerald-900">Asistió: {{ $sum['present'] }}</span>
                                            @if($sum['justified'] > 0)
                                                <span class="cecap-badge bg-sky-100 text-sky-900">Just: {{ $sum['justified'] }}</span>
                                            @endif
                                            <span class="cecap-badge {{ $sum['net_absences'] > 0 ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700' }}">
                                                Aus. Netas: {{ $sum['net_absences'] }}
                                            </span>
                                        </div>
                                        @if($sum['workshop_credits'] > 0)
                                            <div class="text-[11px] font-semibold text-emerald-800">
                                                Compensado por actividades: -{{ $sum['workshop_credits'] }} (brutas: {{ $sum['gross_absences'] }})
                                                <span class="block font-normal text-slate-500">{{ implode(' · ', $sum['credited_workshops']) }}</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3">
                                        @if($selectedSoftSkillWeek && $selectedSoftSkillWeek->has_session)
                                            <div class="space-y-1.5">
                                                <div class="flex flex-wrap gap-1">
                                                    @foreach(['presente' => 'Presente', 'justificada' => 'Justificada', 'ausente' => 'Ausente'] as $code => $label)
                                                        <button
                                                            type="button"
                                                            wire:click="setSoftSkillStatus({{ $st->id }}, '{{ $code }}')"
                                                            class="min-h-8 rounded-lg px-2.5 py-1 text-xs font-semibold border transition cursor-pointer {{ $curSsStatus === $code ? ($code === 'ausente' ? 'bg-rose-700 text-white border-rose-700' : ($code === 'justificada' ? 'bg-sky-700 text-white border-sky-700' : 'bg-brand-900 text-white border-brand-900')) : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}"
                                                        >
                                                            {{ $label }}
                                                        </button>
                                                    @endforeach
                                                </div>
                                                <input
                                                    wire:model="ss_schedule_notes.{{ $st->id }}"
                                                    type="text"
                                                    class="cecap-input !min-h-8 !py-1 text-xs"
                                                    placeholder="Horario asistido (opc., ej. Mar Mañana)"
                                                >
                                            </div>
                                        @elseif($selectedSoftSkillWeek && ! $selectedSoftSkillWeek->has_session)
                                            <span class="text-xs font-semibold text-amber-800">Sin sesión esta semana</span>
                                        @else
                                            <span class="text-xs text-slate-400">Seleccione una semana arriba</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-6 text-center text-slate-500">No hay alumnas inscritas que coincidan con el filtro.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($canManageSs && $selectedSoftSkillWeek && $selectedSoftSkillWeek->has_session && $softSkillRoster->isNotEmpty())
                    <div class="flex justify-end pt-2 border-t border-slate-100">
                        <button type="button" wire:click="saveSoftSkillAttendance" class="cecap-btn-primary">
                            Guardar Asistencia Semanal ({{ $selectedSoftSkillWeek->range_label }})
                        </button>
                    </div>
                @endif
            </div>

            {{-- EVALUACIÓN CUALITATIVA DE HABILIDADES BLANDAS PERMANENTES (CONSTANCIA PDF) --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                @if(auth()->user()->hasEffectivePermission('seguimiento.soft_skills.manage'))
                    <form wire:submit="recordSoftSkill" class="cecap-card space-y-4">
                        <h2 class="text-base font-bold text-brand-950">Evaluación Cualitativa (Constancia PDF)</h2>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Alumna *</label>
                            <select wire:model="skill_student_id" required class="cecap-input">
                                <option value="">-- Seleccione --</option>
                                @foreach($students as $st)<option value="{{ $st->id }}">{{ $st->full_name }} ({{ $st->identification_number }})</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Habilidad Blanda *</label>
                            <input wire:model="skill_name" type="text" required class="cecap-input">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Nivel *</label>
                                <select wire:model="skill_level" class="cecap-input">
                                    <option value="en_desarrollo">En desarrollo</option>
                                    <option value="competente">Competente</option>
                                    <option value="destacado">Destacado</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Puntaje (1-100)</label>
                                <input wire:model="skill_score" type="number" min="1" max="100" class="cecap-input">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Observaciones</label>
                            <textarea wire:model="skill_observations" rows="2" class="cecap-input"></textarea>
                        </div>
                        <button type="submit" class="cecap-btn-primary w-full">Guardar Evaluación</button>
                    </form>
                @endif

                <div class="cecap-card lg:col-span-2 overflow-x-auto">
                    <h2 class="text-base font-bold text-slate-900 mb-3">Historial Permanente de Habilidades Blandas</h2>
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr><th class="py-2 pr-3">Alumna</th><th class="py-2 pr-3">Habilidad</th><th class="py-2 pr-3">Nivel</th><th class="py-2">Constancia</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($softSkills as $sk)
                                <tr>
                                    <td class="py-2.5 pr-3 font-semibold">{{ $sk->student?->full_name }}</td>
                                    <td class="py-2.5 pr-3">{{ $sk->skill_name }}<div class="text-xs text-slate-500">{{ $sk->evaluated_on?->format('d/m/Y') }}</div></td>
                                    <td class="py-2.5 pr-3"><span class="cecap-badge bg-brand-100 text-brand-900">{{ ucfirst(str_replace('_', ' ', $sk->level)) }}</span></td>
                                    <td class="py-2.5">
                                        @if($sk->student)
                                            <button type="button"
                                                    data-pdf-modal-url="{{ route('pdf.habilidades', $sk->student) }}"
                                                    data-pdf-modal-title="Constancia Habilidades Blandas"
                                                    class="cecap-btn-secondary !min-h-9 !px-3 text-xs">
                                                Constancia PDF
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-6 text-center text-slate-500">Sin evaluaciones registradas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB: MI ASISTENCIA DOCENTE (Cualquier dispositivo: PC, tablet o celular) --}}
    @if($tab === 'teacher_attendance' && auth()->user()->hasEffectivePermission('personal.attendance.record'))
        <div class="space-y-6">
            {{-- SOLICITUD DE CLASE DE REPOSICIÓN POR LA PROFESORA (1 FECHA · FUERA DE HORARIO HABITUAL) --}}
            <form wire:submit="requestMakeupSchedule" class="cecap-card border-amber-200 bg-amber-50/40 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-amber-950">Solicitar Clase de Reposición (1 Fecha · Fuera de Horario Habitual)</h2>
                    <p class="text-xs text-slate-700 mt-0.5">Si faltó a una clase, cargue aquí la fecha extraordinaria para reponerla <strong>sin extender ni cambiar la planificación del curso</strong>. La solicitud quedará <strong>Pendiente</strong> hasta ser autorizada por Dirección, Coordinación Académica, Coordinación de Área o Asistente Administrativo.</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Cohorte / Grupo *</label>
                        <select wire:model="mk_edition_id" required class="cecap-input bg-white">
                            <option value="">-- Seleccione cohorte --</option>
                            @foreach($editions as $ed)
                                <option value="{{ $ed->id }}">{{ $ed->course?->name }} — {{ $ed->name }} ({{ $ed->start_date?->format('d/m') }}–{{ $ed->end_date?->format('d/m/Y') }})</option>
                            @endforeach
                        </select>
                        @error('mk_edition_id') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha clase ausente *</label>
                        <input wire:model="mk_replaces_date" type="date" required class="cecap-input bg-white">
                        @error('mk_replaces_date') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha reposición (1 día) *</label>
                        <input wire:model="mk_makeup_date" type="date" required class="cecap-input bg-white">
                        @error('mk_makeup_date') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Hora Inicio *</label>
                        <input wire:model="mk_start_time" type="time" required class="cecap-input bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Hora Fin *</label>
                        <input wire:model="mk_end_time" type="time" required class="cecap-input bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Aula solicitada</label>
                        <select wire:model="mk_classroom_id" class="cecap-input bg-white">
                            <option value="">-- Aula de la cohorte / Virtual --</option>
                            @foreach($classrooms as $rm)
                                <option value="{{ $rm->id }}">{{ $rm->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Motivo *</label>
                        <input wire:model="mk_reason" type="text" required class="cecap-input bg-white" placeholder="Ej. Incapacidad médica / Permiso">
                        @error('mk_reason') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-amber-600 px-5 py-2 text-xs sm:text-sm font-bold text-white hover:bg-amber-700 cursor-pointer">
                        Enviar Solicitud de Reposición para Autorización
                    </button>
                </div>
            </form>

            @if($myMakeupSchedules->isNotEmpty())
                <div class="cecap-card border-amber-200 bg-amber-50/20 space-y-3">
                    <div>
                        <h2 class="text-base font-bold text-amber-950">Mis Clases de Reposición ({{ $myMakeupSchedules->count() }})</h2>
                        <p class="text-xs text-slate-700 mt-0.5">Una vez <strong>✓ Autorizada</strong>, se habilitan los botones rápidos para pasar lista y reportar sus horas el día de la clase:</p>
                    </div>
                    <div class="space-y-2">
                        @foreach($myMakeupSchedules as $mk)
                            <div wire:key="my-mk-{{ $mk->id }}" class="rounded-xl border border-amber-200 bg-white p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if($mk->approval_status === 'pendiente')
                                            <span class="cecap-badge bg-amber-200 text-amber-950">⏳ Pendiente de Autorización</span>
                                        @elseif($mk->approval_status === 'rechazada')
                                            <span class="cecap-badge bg-rose-100 text-rose-900">✕ Rechazada</span>
                                        @else
                                            <span class="cecap-badge bg-emerald-100 text-emerald-900">✓ Autorizada</span>
                                        @endif
                                        <span class="cecap-badge bg-amber-100 text-amber-950">{{ $mk->formatted_slot }}</span>
                                        <span class="font-bold text-sm text-slate-900">{{ $mk->edition?->course?->name }} — {{ $mk->edition?->name }}</span>
                                    </div>
                                    <div class="text-xs text-slate-600">
                                        Repone clase del <strong>{{ $mk->replaces_date?->format('d/m/Y') ?? '—' }}</strong>
                                        · Aula: <strong>{{ $mk->classroom?->name ?? 'Virtual' }}</strong>
                                        @if($mk->makeup_reason) · Motivo: {{ $mk->makeup_reason }} @endif
                                        @if($mk->approval_status === 'aprobada' && $mk->approver)
                                            · Autorizada por: <strong>{{ $mk->approver->name }}</strong>
                                        @elseif($mk->approval_status === 'rechazada' && $mk->approval_notes)
                                            · <span class="text-rose-700 font-semibold">Motivo rechazo: {{ $mk->approval_notes }}</span>
                                        @endif
                                    </div>
                                </div>
                                @if($mk->approval_status === 'aprobada' && $mk->is_active)
                                    <div class="flex flex-wrap gap-1.5 shrink-0">
                                        <button type="button" wire:click="openMakeupStudentAttendance({{ $mk->id }})" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">
                                            Pasar Lista Alumnas
                                        </button>
                                        @if($myStaffProfile)
                                            <button type="button" wire:click="prefillFromMakeupSchedule({{ $mk->id }})" class="inline-flex min-h-9 items-center justify-center rounded-xl bg-amber-600 px-3 text-xs font-bold text-white hover:bg-amber-700 cursor-pointer">
                                                Cargar en Mi Asistencia
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($myStaffProfile)
                <form wire:submit="recordMyTeacherAttendance" class="cecap-card space-y-4">
                    <div>
                        <h2 class="text-base font-bold text-brand-950">Registrar Mi Asistencia Docente — {{ $myStaffProfile->full_name }}</h2>
                        <p class="text-xs text-slate-600 mt-0.5">Registre sus clases técnicas (por hora) o sesiones de Habilidades Blandas (tarifa única) desde cualquier dispositivo. La asistencia quedará en estado <strong>Pendiente</strong> hasta ser validada por Dirección, Coordinación, Secretaría o Asistente Administrativa. Si necesita reponer una clase fuera del horario habitual, solicite a Coordinación Académica programarla como <strong>Clase de Reposición (1 fecha)</strong>.</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Tipo de Clase *</label>
                            <select wire:model.live="teacher_att_class_type" class="cecap-input">
                                <option value="clase_tecnica">Clase Técnica (por hora)</option>
                                <option value="habilidades_blandas">Habilidades Blandas (tarifa única)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Fecha *</label>
                            <input wire:model="teacher_att_date" type="date" required class="cecap-input">
                        </div>
                        @if($teacher_att_class_type === 'clase_tecnica')
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Horas Impartidas *</label>
                                <input wire:model="teacher_att_hours" type="number" step="0.25" min="0.25" max="24" required class="cecap-input">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Cohorte / Curso</label>
                                <select wire:model="teacher_att_edition_id" class="cecap-input">
                                    <option value="">-- Seleccione cohorte --</option>
                                    @foreach($editions as $ed)
                                        <option value="{{ $ed->id }}">{{ $ed->course?->name }} — {{ $ed->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <div class="md:col-span-3 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 py-2 text-xs text-emerald-950">
                                Sesión de <strong>Habilidades Blandas</strong> (1 sesión · tarifa única institucional / contractual).
                            </div>
                        @endif
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Hora Inicio</label>
                                <input wire:model="teacher_att_start_time" type="time" class="cecap-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Hora Fin</label>
                                <input wire:model="teacher_att_end_time" type="time" class="cecap-input">
                            </div>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Tema / Actividad Impartida</label>
                            <input wire:model="teacher_att_topic" type="text" class="cecap-input" placeholder="Ej. Clase práctica módulo 3 / Taller de Habilidades Blandas">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="cecap-btn-primary w-full">Registrar Mi Asistencia</button>
                        </div>
                    </div>
                </form>

                <div class="cecap-card overflow-x-auto">
                    <h3 class="text-base font-bold text-slate-900 mb-3">Historial de Mis Asistencias Docentes</h3>
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr><th class="py-2 pr-3">Fecha</th><th class="py-2 pr-3">Tipo / Horas</th><th class="py-2 pr-3">Curso / Tema</th><th class="py-2">Estado Validación</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($myTeacherAttendances as $att)
                                <tr>
                                    <td class="py-2.5 pr-3 text-xs whitespace-nowrap font-bold">{{ $att->attendance_date?->format('d/m/Y') }}</td>
                                    <td class="py-2.5 pr-3 text-xs">
                                        @if($att->class_type === 'habilidades_blandas')
                                            <span class="cecap-badge bg-purple-100 text-purple-900">Habilidades Blandas (1 ses.)</span>
                                        @else
                                            <span class="cecap-badge bg-brand-100 text-brand-900">Técnica · {{ number_format((float) $att->hours_worked, 2) }} h</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 pr-3 text-xs">
                                        @if($att->edition)<div class="font-semibold">{{ $att->edition->course?->name }}</div>@endif
                                        <div class="text-slate-600">{{ $att->topic ?: '—' }}</div>
                                    </td>
                                    <td class="py-2.5 text-xs">
                                        @if($att->validation_status === 'validada')
                                            <span class="cecap-badge bg-emerald-100 text-emerald-900">✓ Validada</span>
                                            <span class="text-[11px] text-slate-500 ml-1">({{ $att->validator?->name }})</span>
                                        @elseif($att->validation_status === 'rechazada')
                                            <span class="cecap-badge bg-rose-100 text-rose-900">Rechazada</span>
                                            <div class="text-[11px] text-rose-700">{{ $att->validation_notes }}</div>
                                        @else
                                            <span class="cecap-badge bg-amber-100 text-amber-900">Pendiente</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-6 text-center text-slate-500">Aún no tiene asistencias docentes registradas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="cecap-card text-sm text-slate-700">
                    Para registrar y validar asistencias de todas las profesoras, utilice la pestaña <strong>Asistencia Docente</strong> en el módulo <a href="{{ route('personal') }}" class="font-bold text-brand-900 underline">Colaboradores (`/personal`)</a>.
                </div>
            @endif
        </div>
    @endif

    {{-- TAB: DESERCIÓN DE ALUMNA Y REPORTE DE DESERCIÓN POR CURSOS --}}
    @if($tab === 'dropout')
        @php
            $canRecordDropout = auth()->user()->hasEffectivePermission('admisiones.manage')
                || auth()->user()->hasEffectivePermission('academico.manage')
                || auth()->user()->hasEffectivePermission('seguimiento.grades.manage')
                || auth()->user()->hasEffectivePermission('direccion.view');
            $canReinstateDropout = auth()->user()->hasEffectivePermission('admisiones.manage')
                || auth()->user()->hasEffectivePermission('academico.manage')
                || auth()->user()->hasEffectivePermission('direccion.view');
            $dropoutExportUrl = route('seguimiento.dropout.excel', array_filter([
                'course_id' => $dropout_filter_course_id,
                'edition_id' => $dropout_filter_edition_id,
                'reason_code' => $dropout_filter_reason,
                'date_from' => $dropout_filter_date_from,
                'date_to' => $dropout_filter_date_to,
            ]));
        @endphp
        <div class="space-y-6">
            {{-- BLOQUE 1: REGISTRAR DESERCIÓN DE ALUMNA --}}
            @if($canRecordDropout)
                <form wire:submit="recordStudentDropout" class="cecap-card border-rose-200 bg-rose-50/30 space-y-4">
                    <div>
                        <h2 class="text-base font-bold text-rose-950">Registrar Deserción de Alumna</h2>
                        <p class="text-xs text-slate-600 mt-0.5">Seleccione la cohorte, la estudiante y el motivo del catálogo institucional (<strong>Picklist editable en Dirección → Picklists CR</strong>). El historial previo de notas, asistencia y pagos se conserva intacto.</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">1. Cohorte / Grupo *</label>
                            <select wire:model.live="dropout_edition_id" required class="cecap-input bg-white">
                                <option value="">-- Seleccione cohorte --</option>
                                @foreach($editions as $ed)
                                    <option value="{{ $ed->id }}">{{ $ed->course?->name }} — {{ $ed->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">2. Alumna Activa *</label>
                            <select wire:model="dropout_enrollment_id" required class="cecap-input bg-white" @disabled(! $dropout_edition_id)>
                                <option value="">-- Seleccione alumna --</option>
                                @foreach($dropoutActiveEnrollments as $enr)
                                    <option value="{{ $enr->id }}">{{ $enr->student?->full_name }} ({{ $enr->enrollment_code }})</option>
                                @endforeach
                            </select>
                            @error('dropout_enrollment_id') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">3. Motivo de Deserción (Picklist) *</label>
                            <select wire:model="dropout_reason_code" required class="cecap-input bg-white">
                                <option value="">-- Seleccione motivo --</option>
                                @foreach($dropoutReasons as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('dropout_reason_code') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">4. Fecha de Deserción *</label>
                            <input wire:model="dropout_date" type="date" required class="cecap-input bg-white">
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Observaciones / Detalle (opcional)</label>
                            <input wire:model="dropout_notes" type="text" class="cecap-input bg-white" placeholder="Ej. Alumna informó cambio de turno laboral en su empleo">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-rose-700 px-4 py-2 text-xs sm:text-sm font-bold text-white hover:bg-rose-800 cursor-pointer">
                                Registrar Deserción
                            </button>
                        </div>
                    </div>
                </form>
            @endif

            {{-- BLOQUE 2: REPORTE DE DESERCIÓN POR CURSOS + EXPORTACIÓN EXCEL --}}
            <div class="cecap-card space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-brand-950">Reporte de Deserción por Cursos</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Tasas de deserción calculadas sobre el total de alumnas matriculadas por curso, desglose por motivo y exportación en Excel (.xlsx) de 3 hojas.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if($dropout_filter_course_id || $dropout_filter_edition_id || $dropout_filter_reason || $dropout_filter_date_from || $dropout_filter_date_to)
                            <button type="button" wire:click="clearDropoutReportFilters" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">Limpiar filtros</button>
                        @endif
                        <a href="{{ $dropoutExportUrl }}" class="inline-flex min-h-9 items-center justify-center rounded-xl bg-emerald-700 px-4 py-1.5 text-xs font-bold text-white hover:bg-emerald-800">
                            Descargar Excel (.xlsx)
                        </a>
                    </div>
                </div>

                {{-- Filtros --}}
                <div class="grid grid-cols-1 md:grid-cols-5 gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Curso</label>
                        <select wire:model.live="dropout_filter_course_id" class="cecap-input bg-white text-xs">
                            <option value="">-- Todos los cursos --</option>
                            @foreach($reportCourses as $c)
                                <option value="{{ $c->id }}">{{ $c->code }} — {{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Cohorte</label>
                        <select wire:model.live="dropout_filter_edition_id" class="cecap-input bg-white text-xs">
                            <option value="">-- Todas las cohortes --</option>
                            @foreach($dropoutFilterEditions as $ed)
                                <option value="{{ $ed->id }}">{{ $ed->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Motivo de Deserción</label>
                        <select wire:model.live="dropout_filter_reason" class="cecap-input bg-white text-xs">
                            <option value="">-- Todos los motivos --</option>
                            @foreach($dropoutReasons as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Desde</label>
                        <input wire:model.live="dropout_filter_date_from" type="date" class="cecap-input bg-white text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Hasta</label>
                        <input wire:model.live="dropout_filter_date_to" type="date" class="cecap-input bg-white text-xs">
                    </div>
                </div>

                {{-- 4 KPIs --}}
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="rounded-xl border border-slate-200 bg-white p-3">
                        <div class="text-xs font-semibold text-slate-500">Total Matriculadas</div>
                        <div class="text-2xl font-bold text-slate-900 mt-1">{{ $dropoutReport['summary']['total_enrolled'] }}</div>
                    </div>
                    <div class="rounded-xl border border-rose-200 bg-rose-50/60 p-3">
                        <div class="text-xs font-semibold text-rose-800">Total Deserciones</div>
                        <div class="text-2xl font-bold text-rose-900 mt-1">{{ $dropoutReport['summary']['total_dropouts'] }}</div>
                    </div>
                    <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-3">
                        <div class="text-xs font-semibold text-amber-900">Tasa Global de Deserción</div>
                        <div class="text-2xl font-bold text-amber-950 mt-1">{{ number_format((float) $dropoutReport['summary']['dropout_rate_percent'], 1) }}%</div>
                    </div>
                    <div class="rounded-xl border border-brand-200 bg-brand-50/50 p-3">
                        <div class="text-xs font-semibold text-brand-900">Motivo Principal</div>
                        <div class="text-xs font-bold text-brand-950 mt-1.5">{{ $dropoutReport['summary']['top_reason_label'] }}</div>
                    </div>
                </div>

                {{-- TABLA 1: DESERCIÓN POR CURSO --}}
                <div class="overflow-x-auto">
                    <h3 class="text-sm font-bold text-slate-900 mb-2">Resumen de Deserción por Curso ({{ $dropoutReport['by_course']->count() }})</h3>
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="py-2 pr-3">Curso</th>
                                <th class="py-2 pr-3">Categoría</th>
                                <th class="py-2 pr-3 text-center">Matriculadas</th>
                                <th class="py-2 pr-3 text-center">Activas / Grad.</th>
                                <th class="py-2 pr-3 text-center">Deserciones</th>
                                <th class="py-2 pr-3 text-center">% Deserción</th>
                                <th class="py-2">Motivo Principal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($dropoutReport['by_course'] as $row)
                                <tr>
                                    <td class="py-2.5 pr-3">
                                        <div class="font-bold text-slate-900">{{ $row['course_name'] }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $row['course_code'] }}</div>
                                    </td>
                                    <td class="py-2.5 pr-3 text-xs text-slate-600">{{ $row['category_name'] }}</td>
                                    <td class="py-2.5 pr-3 text-center font-semibold">{{ $row['total_enrolled'] }}</td>
                                    <td class="py-2.5 pr-3 text-center text-emerald-800 font-semibold">{{ $row['active_or_completed'] }}</td>
                                    <td class="py-2.5 pr-3 text-center font-bold {{ $row['dropouts_count'] > 0 ? 'text-rose-700' : 'text-slate-500' }}">{{ $row['dropouts_count'] }}</td>
                                    <td class="py-2.5 pr-3 text-center">
                                        <span class="cecap-badge {{ $row['dropout_rate'] >= 20 ? 'bg-rose-100 text-rose-900' : ($row['dropout_rate'] > 0 ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900') }}">
                                            {{ number_format((float) $row['dropout_rate'], 1) }}%
                                        </span>
                                    </td>
                                    <td class="py-2.5 text-xs text-slate-700">{{ $row['top_reason'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-5 text-center text-xs text-slate-500">Sin datos de matrículas para los filtros seleccionados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- TABLA 2: RESUMEN POR MOTIVO --}}
                @if($dropoutReport['by_reason']->isNotEmpty())
                    <div class="overflow-x-auto">
                        <h3 class="text-sm font-bold text-slate-900 mb-2">Desglose por Motivo de Deserción</h3>
                        <table class="w-full text-sm text-left">
                            <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="py-2 pr-3">Motivo (Picklist)</th>
                                    <th class="py-2 pr-3 text-center">Alumnas</th>
                                    <th class="py-2 text-center">% del Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($dropoutReport['by_reason'] as $rRow)
                                    <tr>
                                        <td class="py-2 pr-3 text-xs font-semibold text-slate-800">{{ $rRow['label'] }}</td>
                                        <td class="py-2 pr-3 text-center text-xs font-bold text-rose-700">{{ $rRow['count'] }}</td>
                                        <td class="py-2 text-center text-xs font-semibold">{{ number_format((float) $rRow['share_percent'], 1) }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                {{-- TABLA 3: DETALLE DE ALUMNAS EN DESERCIÓN --}}
                <div class="overflow-x-auto">
                    <h3 class="text-sm font-bold text-slate-900 mb-2">Detalle de Alumnas en Deserción ({{ $dropoutReport['records']->count() }})</h3>
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="py-2 pr-3">Fecha</th>
                                <th class="py-2 pr-3">Alumna</th>
                                <th class="py-2 pr-3">Curso / Cohorte</th>
                                <th class="py-2 pr-3">Motivo y Observaciones</th>
                                <th class="py-2 pr-3">Registrado por</th>
                                @if($canReinstateDropout)
                                    <th class="py-2">Acción</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($dropoutReport['records'] as $enr)
                                <tr wire:key="dropout-row-{{ $enr->id }}">
                                    <td class="py-2.5 pr-3 text-xs whitespace-nowrap font-bold">{{ $enr->dropped_out_at?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="py-2.5 pr-3">
                                        <div class="font-bold text-slate-900 text-xs">{{ $enr->student?->full_name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $enr->student?->identification_number }} · {{ $enr->enrollment_code }}</div>
                                    </td>
                                    <td class="py-2.5 pr-3 text-xs">
                                        <div class="font-semibold text-slate-800">{{ $enr->edition?->course?->name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $enr->edition?->name }}</div>
                                    </td>
                                    <td class="py-2.5 pr-3 text-xs">
                                        <span class="cecap-badge bg-rose-100 text-rose-900">{{ $enr->dropout_reason_label ?? $enr->dropout_reason_code }}</span>
                                        @if($enr->dropout_notes)
                                            <div class="text-[11px] text-slate-600 mt-1">{{ $enr->dropout_notes }}</div>
                                        @endif
                                    </td>
                                    <td class="py-2.5 pr-3 text-xs text-slate-600">{{ $enr->droppedOutByUser?->name ?? '—' }}</td>
                                    @if($canReinstateDropout)
                                        <td class="py-2.5">
                                            <button type="button" wire:click="startReinstateDropout({{ $enr->id }})" class="cecap-btn-secondary !min-h-8 !px-2.5 !py-1 text-xs">Reintegrar</button>
                                        </td>
                                    @endif
                                </tr>
                                @if($reinstatingDropoutId === $enr->id)
                                    <tr wire:key="dropout-reinstate-{{ $enr->id }}">
                                        <td colspan="{{ $canReinstateDropout ? 6 : 5 }}" class="py-2 px-1">
                                            <form wire:submit="confirmReinstateDropout" class="rounded-xl border-2 border-emerald-400 bg-emerald-50/70 p-3 space-y-2">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <span class="text-xs font-bold text-emerald-950">Reintegrar a {{ $enr->student?->full_name }} (queda registrado en auditoría)</span>
                                                    <button type="button" wire:click="cancelReinstateDropout" class="cecap-btn-secondary !min-h-7 !px-2 text-xs">Cancelar</button>
                                                </div>
                                                <input wire:model="reinstate_reason" type="text" required class="cecap-input bg-white text-xs" placeholder="Motivo del reintegro (ej. Alumna resolvió situación laboral y retoma el curso)">
                                                @error('reinstate_reason') <div class="text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                                                <button type="submit" class="inline-flex min-h-8 items-center justify-center rounded-xl bg-emerald-700 px-3 text-xs font-bold text-white hover:bg-emerald-800 cursor-pointer">Confirmar Reintegro</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr><td colspan="{{ $canReinstateDropout ? 6 : 5 }}" class="py-6 text-center text-xs text-slate-500">No se registran deserciones para los filtros seleccionados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
