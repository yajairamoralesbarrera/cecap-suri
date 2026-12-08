<div class="space-y-6">
    @if($isScopedCoordinator)
        <div class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-950">
            <strong>Alcance restringido por categoría:</strong> Como Coordinador de Área/Categoría, únicamente visualiza y administra sus categorías asignadas.
        </div>
    @endif

    @if($feedback)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">{{ $feedback }}</div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc pl-4 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex flex-wrap gap-2">
        <button type="button" wire:click="setTab('categories')" class="{{ $tab === 'categories' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Categorías ({{ $categories->count() }})</button>
        <button type="button" wire:click="setTab('courses')" class="{{ $tab === 'courses' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Cursos y Materias ({{ $courses->count() }})</button>
        <button type="button" wire:click="setTab('editions')" class="{{ $tab === 'editions' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Cohortes ({{ $editions->count() }})</button>
        <button type="button" wire:click="setTab('schedules')" class="{{ $tab === 'schedules' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">
            Horarios Anti-Choque ({{ $schedules->count() }})
            @if(($pendingMakeupCount ?? 0) > 0)
                <span class="ml-1.5 inline-flex items-center rounded-full bg-amber-500 px-2 py-0.5 text-[11px] font-bold text-white">{{ $pendingMakeupCount }} rep.</span>
            @endif
        </button>
        <button type="button" wire:click="setTab('classrooms')" class="{{ $tab === 'classrooms' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Aulas ({{ $classrooms->count() }})</button>
    </div>

    {{-- TAB: CATEGORÍAS --}}
    @if($tab === 'categories')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            @if(auth()->user()->hasEffectivePermission('academico.manage') && ! $isScopedCoordinator)
                <form wire:submit="createCategory" class="cecap-card space-y-4">
                    <h2 class="text-base font-bold text-brand-950">Nueva Categoría Académica</h2>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Código *</label>
                        <input wire:model="cat_code" type="text" required class="cecap-input" placeholder="CAT-GASTRO">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nombre *</label>
                        <input wire:model="cat_name" type="text" required class="cecap-input" placeholder="Gastronomía y Repostería">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Descripción</label>
                        <textarea wire:model="cat_description" rows="2" class="cecap-input"></textarea>
                    </div>
                    <button type="submit" class="cecap-btn-primary w-full">Guardar Categoría</button>
                </form>
            @endif
            <div class="cecap-card lg:col-span-2 overflow-x-auto">
                <h2 class="text-base font-bold text-slate-900 mb-3">Catálogo de Categorías</h2>
                <table class="w-full text-sm text-left">
                    <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr><th class="py-2 pr-3">Código</th><th class="py-2 pr-3">Nombre</th><th class="py-2 pr-3">Cursos</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($categories as $cat)
                            <tr>
                                <td class="py-2.5 pr-3 font-mono text-xs font-bold">{{ $cat->code }}</td>
                                <td class="py-2.5 pr-3 font-semibold text-slate-900">{{ $cat->name }}</td>
                                <td class="py-2.5 pr-3">{{ $cat->courses_count }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-6 text-center text-slate-500">Sin categorías registradas aún.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB: CURSOS Y MATERIAS --}}
    @if($tab === 'courses')
        <div class="space-y-6">
            @if(auth()->user()->hasEffectivePermission('academico.manage') && ! $editingCourseId)
                <form wire:submit="createCourse" class="cecap-card space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-brand-950">Registrar Curso Corto / Programa / Curso Técnico</h2>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Categoría *</label>
                            <select wire:model="course_category_id" required class="cecap-input">
                                <option value="">-- Seleccione --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Código del Curso *</label>
                            <input wire:model="course_code" type="text" required class="cecap-input" placeholder="TEC-ADM-01">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Tipo de Programa *</label>
                            <select wire:model.live="course_program_type" class="cecap-input">
                                <option value="curso_corto">Curso Corto</option>
                                <option value="programa">Programa (por módulos)</option>
                                <option value="curso_tecnico">Curso Técnico (por materias + atestados)</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Nombre Oficial *</label>
                            <input wire:model="course_name" type="text" required class="cecap-input">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Nivel Académico Previo Requerido *</label>
                            <select wire:model="course_education_level" class="cecap-input">
                                @foreach($educationLevels as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Capacidad Máxima por Defecto *</label>
                            <input wire:model="course_default_max_capacity" type="number" min="1" required class="cecap-input">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Horas Lectivas / Meses</label>
                            <div class="grid grid-cols-2 gap-2">
                                <input wire:model="course_duration_hours" type="number" min="1" class="cecap-input" placeholder="Horas">
                                <input wire:model="course_duration_months" type="number" min="1" class="cecap-input" placeholder="Meses">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Matrícula / Mensualidad (CRC)</label>
                            <div class="grid grid-cols-2 gap-2">
                                <input wire:model="course_enrollment_fee" type="number" step="0.01" min="0" class="cecap-input" placeholder="Matrícula">
                                <input wire:model="course_monthly_fee" type="number" step="0.01" min="0" class="cecap-input" placeholder="Mensualidad">
                            </div>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Descripción / Perfil del Curso o Programa</label>
                            <textarea wire:model="course_description" rows="2" class="cecap-input" placeholder="Descripción opcional del curso o programa"></textarea>
                        </div>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-4 space-y-2">
                        <div class="text-sm font-semibold text-slate-800">Checklist Mínimo de Documentos Requeridos (Configurable por Curso o Programa)</div>
                        <div class="flex flex-wrap gap-4 text-sm">
                            @foreach(['cedula_dimex', 'atestado_academico'] as $docKey)
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" wire:model="course_required_documents" value="{{ $docKey }}" class="h-4 w-4 rounded text-brand-900">
                                    <span>{{ $documentTypes[$docKey] ?? $docKey }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="rounded-xl bg-emerald-50/70 p-3.5 border border-emerald-200 space-y-2.5">
                        <div class="text-xs font-bold text-emerald-950">Coordinadora del Curso (Firma en Actas, Diplomas y Cartas de Habilidades Blandas)</div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Usuario del Sistema (por Rol)</label>
                                <select wire:model="course_coordinator_user_id" class="cecap-input bg-white">
                                    <option value="">Automática (Coordinadora de Área / Académica)</option>
                                    @foreach($coordinatorUsers as $cu)
                                        <option value="{{ $cu->id }}">{{ $cu->name }} ({{ $cu->roles->pluck('name')->implode(', ') ?: 'usuario' }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre Manual (si no elige usuario)</label>
                                <input wire:model="course_coordinator_name" type="text" class="cecap-input bg-white" placeholder="Opcional">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Cargo en Firma</label>
                                <input wire:model="course_coordinator_title" type="text" class="cecap-input bg-white" placeholder="Coordinadora del Curso">
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-3.5 space-y-2">
                        <div class="text-xs font-bold text-sky-950">Oferta en Línea y Exámenes de Suficiencia (Inglés / Computación)</div>
                        <div class="flex flex-wrap gap-4 text-xs sm:text-sm">
                            <label class="inline-flex items-center gap-2 font-semibold text-sky-950 cursor-pointer">
                                <input type="checkbox" wire:model="course_is_public_enrollment_open" class="h-4 w-4 rounded text-brand-900">
                                <span>Ofertar para Inscripción en Línea (/inscripcion)</span>
                            </label>
                            <label class="inline-flex items-center gap-2 font-semibold text-indigo-950 cursor-pointer">
                                <input type="checkbox" wire:model="course_requires_english_validation" class="h-4 w-4 rounded text-indigo-700">
                                <span>Requiere convalidación / examen de suficiencia de Inglés</span>
                            </label>
                            <label class="inline-flex items-center gap-2 font-semibold text-indigo-950 cursor-pointer">
                                <input type="checkbox" wire:model="course_requires_computing_validation" class="h-4 w-4 rounded text-indigo-700">
                                <span>Requiere convalidación / examen de suficiencia de Computación</span>
                            </label>
                        </div>
                    </div>

                    @if(in_array($course_program_type, ['curso_tecnico', 'programa'], true))
                        @php $isPrograma = $course_program_type === 'programa'; @endphp
                        <div class="rounded-xl border {{ $isPrograma ? 'border-brand-300 bg-brand-50/70' : 'border-amber-300 bg-amber-50/70' }} p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="text-sm font-bold {{ $isPrograma ? 'text-brand-950' : 'text-amber-950' }}">
                                        {{ $isPrograma ? 'Módulos del Programa *' : 'Materias Obligatorias del Curso Técnico *' }}
                                    </div>
                                    <div class="text-xs {{ $isPrograma ? 'text-brand-800' : 'text-amber-800' }}">
                                        {{ $isPrograma ? 'Los Programas son por módulo: defina al menos un módulo (MOD-01, MOD-02...). En Horas y Sesiones ingrese únicamente números.' : 'Debe definir al menos una materia para crear un Curso Técnico. En Horas y Sesiones ingrese únicamente números.' }}
                                    </div>
                                </div>
                                <button type="button" wire:click="addTechnicalSubjectRow" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">
                                    {{ $isPrograma ? '+ Agregar Módulo' : '+ Agregar Materia' }}
                                </button>
                            </div>

                            {{-- Encabezados claros de columnas en escritorio --}}
                            <div class="hidden sm:grid sm:grid-cols-12 gap-2 px-1 text-[11px] font-bold uppercase tracking-wide {{ $isPrograma ? 'text-brand-950' : 'text-amber-950' }}">
                                <div class="sm:col-span-2">Código</div>
                                <div class="sm:col-span-5">{{ $isPrograma ? 'Nombre del Módulo *' : 'Nombre de la Materia *' }}</div>
                                <div class="sm:col-span-2">Horas (solo #)</div>
                                <div class="sm:col-span-2">N.° Sesiones</div>
                                <div class="sm:col-span-1 text-center">Quitar</div>
                            </div>

                            @foreach($technical_subjects as $idx => $subj)
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end" wire:key="tech-subj-{{ $idx }}">
                                    <div class="sm:col-span-2">
                                        <label class="block sm:hidden text-xs font-semibold text-slate-800 mb-1">Código</label>
                                        <input wire:model="technical_subjects.{{ $idx }}.code" type="text" class="cecap-input" placeholder="{{ $isPrograma ? 'MOD-01' : 'MAT-01' }}">
                                    </div>
                                    <div class="sm:col-span-5">
                                        <label class="block sm:hidden text-xs font-semibold text-slate-800 mb-1">{{ $isPrograma ? 'Nombre del Módulo *' : 'Nombre de la Materia *' }}</label>
                                        <input wire:model="technical_subjects.{{ $idx }}.name" type="text" class="cecap-input" placeholder="{{ $isPrograma ? 'Ej. Módulo I: Bases de Emprendimiento' : 'Ej. Contabilidad I' }}">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block sm:hidden text-xs font-semibold text-slate-800 mb-1">Horas (solo número)</label>
                                        <input wire:model="technical_subjects.{{ $idx }}.hours" type="number" min="1" step="1" class="cecap-input" placeholder="Ej. 60">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block sm:hidden text-xs font-semibold text-slate-800 mb-1">N.° Sesiones</label>
                                        <input wire:model="technical_subjects.{{ $idx }}.sessions_count" type="number" min="1" step="1" class="cecap-input" placeholder="Ej. 12">
                                    </div>
                                    <div class="sm:col-span-1">
                                        <button type="button" wire:click="removeTechnicalSubjectRow({{ $idx }})" title="{{ $isPrograma ? 'Quitar módulo' : 'Quitar materia' }}" class="cecap-btn-secondary w-full !px-2 text-xs">✕</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="flex flex-wrap gap-2">
                        <button type="submit" class="cecap-btn-primary">
                            {{ $course_program_type === 'programa' ? 'Guardar Programa' : 'Guardar Curso' }}
                        </button>
                    </div>
                </form>
            @endif

            <div class="cecap-card overflow-x-auto">
                <h2 class="text-base font-bold text-slate-900 mb-3">Cursos y Programas Registrados</h2>
                <table class="w-full text-sm text-left">
                    <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="py-2 pr-3">Código</th>
                            <th class="py-2 pr-3">Curso / Programa</th>
                            <th class="py-2 pr-3">Tipo</th>
                            <th class="py-2 pr-3">Nivel Previo</th>
                            <th class="py-2 pr-3">Cap.</th>
                            <th class="py-2 pr-3">Checklist</th>
                            <th class="py-2">Materias / Módulos</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($courses as $c)
                            @php
                                $courseEnrolledCount = $c->totalEnrollmentsCount();
                                $courseActiveCount = $c->activeEnrollmentsCount();
                                $cIsPrograma = $c->program_type === 'programa';
                                $rowActive = ($editingCourseId === $c->id || $duplicatingCourseId === $c->id || $closingCourseId === $c->id || $deletingCourseId === $c->id || ($managingCourse && $managingCourse->id === $c->id));
                            @endphp
                            <tr wire:key="course-row-{{ $c->id }}" class="{{ $rowActive ? 'bg-slate-50/80' : '' }} {{ auth()->user()->hasEffectivePermission('academico.manage') ? '' : 'border-b border-slate-200' }}">
                                <td class="pt-3 pb-1.5 pr-3 font-mono text-xs font-bold align-top">
                                    {{ $c->code }}
                                    @if($c->isClosed())
                                        <div class="mt-1"><span class="cecap-badge bg-amber-100 text-amber-950">CERRADO</span></div>
                                    @endif
                                </td>
                                <td class="pt-3 pb-1.5 pr-3 font-semibold text-slate-900 align-top">
                                    {{ $c->name }}
                                    <div class="text-xs text-slate-500">{{ $c->category?->name }} · {{ $courseActiveCount }} inscrita(s) activa(s)</div>
                                    <div class="flex flex-wrap gap-1 mt-1">
                                        @if($c->requires_english_validation)
                                            <span class="cecap-badge bg-indigo-100 text-indigo-900 !text-[10px]">Convalida Inglés</span>
                                        @endif
                                        @if($c->requires_computing_validation)
                                            <span class="cecap-badge bg-sky-100 text-sky-900 !text-[10px]">Convalida Computación</span>
                                        @endif
                                    </div>
                                    @if($c->isClosed() && $c->closure_reason)
                                        <div class="text-[11px] text-amber-800 font-medium mt-0.5">Cierre: {{ $c->closure_reason }}</div>
                                    @endif
                                </td>
                                <td class="pt-3 pb-1.5 pr-3 align-top"><span class="cecap-badge bg-brand-100 text-brand-900">{{ $c->program_type_label }}</span></td>
                                <td class="pt-3 pb-1.5 pr-3 text-xs align-top">{{ $educationLevels[$c->required_education_level] ?? $c->required_education_level }}</td>
                                <td class="pt-3 pb-1.5 pr-3 font-semibold align-top">{{ $c->default_max_capacity }}</td>
                                <td class="pt-3 pb-1.5 pr-3 text-xs align-top">
                                    {{ collect($c->required_documents ?? [])->map(fn ($dk) => $documentTypes[$dk] ?? $dk)->implode(', ') }}
                                </td>
                                <td class="pt-3 pb-1.5 text-xs align-top">
                                    @if($c->subjects->isNotEmpty())
                                        <div class="font-semibold text-slate-800">{{ $c->subjects->count() }} {{ $cIsPrograma ? 'módulo(s)' : 'materia(s)' }}</div>
                                        @foreach($c->subjects as $sub)
                                            <div class="text-[11px] text-slate-600">{{ $sub->code }} · {{ $sub->name }} ({{ $sub->hours }} h · {{ $sub->sessions_count }} ses.)</div>
                                        @endforeach
                                    @else
                                        <span class="text-slate-400">0</span>
                                    @endif
                                </td>
                            </tr>
                            @if(auth()->user()->hasEffectivePermission('academico.manage'))
                                <tr wire:key="course-actions-{{ $c->id }}" class="border-b border-slate-200 {{ $rowActive ? 'bg-slate-50/80' : '' }}">
                                    <td colspan="7" class="pt-0 pb-3">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <button type="button" wire:click="editCourse({{ $c->id }})" class="cecap-btn-secondary !min-h-8 !px-2.5 text-xs">Editar</button>
                                            <button type="button" wire:click="startDuplicateCourse({{ $c->id }})" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-indigo-300 bg-indigo-50 px-2.5 text-xs font-semibold text-indigo-800 hover:bg-indigo-100 cursor-pointer">Duplicar</button>
                                            <button type="button" wire:click="openCourseSubjects({{ $c->id }})" class="cecap-btn-secondary !min-h-8 !px-2.5 text-xs">{{ $cIsPrograma ? '+ Módulos' : '+ Materias' }}</button>
                                            <button type="button" wire:click="toggleCoursePublicOpen({{ $c->id }})" class="cecap-badge cursor-pointer {{ $c->is_public_enrollment_open ? 'bg-sky-100 text-sky-900' : 'bg-slate-200 text-slate-600' }}">
                                                {{ $c->is_public_enrollment_open ? 'En línea: Ofertado' : 'En línea: No ofertado' }}
                                            </button>
                                            @if($c->isClosed())
                                                <button type="button" wire:click="reopenClosedCourse({{ $c->id }})" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-emerald-400 bg-emerald-50 px-2.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100 cursor-pointer">Reabrir</button>
                                            @else
                                                <button type="button" wire:click="startCloseCourse({{ $c->id }})" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-amber-400 bg-amber-50 px-2.5 text-xs font-semibold text-amber-950 hover:bg-amber-100 cursor-pointer">Cerrar Curso</button>
                                            @endif
                                            @if($courseEnrolledCount === 0)
                                                <button type="button" wire:click="startDeleteCourse({{ $c->id }})" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-rose-300 bg-white px-2.5 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">Eliminar</button>
                                            @endif
                                            <button type="button" wire:click="toggleCourseActive({{ $c->id }})" class="cecap-badge cursor-pointer {{ $c->is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-200 text-slate-600' }}">{{ $c->is_active ? 'Activo' : 'Inactivo' }}</button>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                            @if($editingCourseId === $c->id)
                                <tr wire:key="course-edit-{{ $c->id }}">
                                    <td colspan="7" class="py-3 px-1">
                                        <form wire:submit="createCourse" class="rounded-2xl border-2 border-brand-700 bg-brand-50/60 p-4 space-y-4">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <h3 class="text-sm sm:text-base font-bold text-brand-950">Editar Características del Curso {{ $c->code }} (Cambio Auditado)</h3>
                                                <button type="button" wire:click="cancelEditCourse" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">Cancelar Edición</button>
                                            </div>
                                            @if($errors->any())
                                                <div class="rounded-xl border border-rose-300 bg-rose-50 px-3 py-2 text-xs text-rose-800">
                                                    <ul class="list-disc pl-4 space-y-0.5">
                                                        @foreach($errors->all() as $error)
                                                            <li>{{ $error }}</li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif
                                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Categoría *</label>
                                                    <select wire:model="course_category_id" required class="cecap-input">
                                                        <option value="">-- Seleccione --</option>
                                                        @foreach($categories as $cat)
                                                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Código del Curso (inmutable)</label>
                                                    <input wire:model="course_code" type="text" readonly class="cecap-input bg-slate-100 text-slate-600 cursor-not-allowed font-mono">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tipo de Programa *</label>
                                                    <select wire:model.live="course_program_type" class="cecap-input">
                                                        <option value="curso_corto">Curso Corto</option>
                                                        <option value="programa">Programa</option>
                                                        <option value="curso_tecnico">Curso Técnico (exige materias + atestados)</option>
                                                    </select>
                                                </div>
                                                <div class="md:col-span-2">
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre Oficial *</label>
                                                    <input wire:model="course_name" type="text" required class="cecap-input">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nivel Académico Previo Requerido *</label>
                                                    <select wire:model="course_education_level" class="cecap-input">
                                                        @foreach($educationLevels as $code => $label)
                                                            <option value="{{ $code }}">{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Capacidad Máxima por Defecto *</label>
                                                    <input wire:model="course_default_max_capacity" type="number" min="1" required class="cecap-input">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Horas Lectivas / Meses</label>
                                                    <div class="grid grid-cols-2 gap-2">
                                                        <input wire:model="course_duration_hours" type="number" min="1" class="cecap-input" placeholder="Horas">
                                                        <input wire:model="course_duration_months" type="number" min="1" class="cecap-input" placeholder="Meses">
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Matrícula / Mensualidad (CRC)</label>
                                                    <div class="grid grid-cols-2 gap-2">
                                                        <input wire:model="course_enrollment_fee" type="number" step="0.01" min="0" class="cecap-input" placeholder="Matrícula">
                                                        <input wire:model="course_monthly_fee" type="number" step="0.01" min="0" class="cecap-input" placeholder="Mensualidad">
                                                    </div>
                                                </div>
                                                <div class="md:col-span-3">
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Descripción / Perfil del Curso</label>
                                                    <textarea wire:model="course_description" rows="2" class="cecap-input"></textarea>
                                                </div>
                                            </div>
                                            <div class="rounded-xl bg-white p-3 border border-slate-200 space-y-2">
                                                <div class="text-xs font-semibold text-slate-800">Checklist Mínimo de Documentos Requeridos</div>
                                                <div class="flex flex-wrap gap-4 text-xs sm:text-sm">
                                                    @foreach(['cedula_dimex', 'atestado_academico'] as $docKey)
                                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                                            <input type="checkbox" wire:model="course_required_documents" value="{{ $docKey }}" class="h-4 w-4 rounded text-brand-900">
                                                            <span>{{ $documentTypes[$docKey] ?? $docKey }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                            <div class="rounded-xl bg-emerald-50/70 p-3 border border-emerald-200 space-y-2">
                                                <div class="text-xs font-bold text-emerald-950">Coordinadora del Curso (Firma en Actas, Diplomas y Carta de Habilidades Blandas)</div>
                                                <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Usuario del Sistema (por Rol)</label>
                                                        <select wire:model="course_coordinator_user_id" class="cecap-input bg-white">
                                                            <option value="">Automática (Coordinadora de Área / Académica)</option>
                                                            @foreach($coordinatorUsers as $cu)
                                                                <option value="{{ $cu->id }}">{{ $cu->name }} ({{ $cu->roles->pluck('name')->implode(', ') ?: 'usuario' }})</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre Manual (opcional)</label>
                                                        <input wire:model="course_coordinator_name" type="text" class="cecap-input bg-white" placeholder="Opcional">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Cargo en Firma</label>
                                                        <input wire:model="course_coordinator_title" type="text" class="cecap-input bg-white" placeholder="Coordinadora del Curso">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="rounded-xl bg-sky-50/70 p-3 border border-sky-200 space-y-2">
                                                <div class="text-xs font-bold text-sky-950">Oferta en Línea y Exámenes de Suficiencia (Inglés / Computación)</div>
                                                <div class="flex flex-wrap gap-4 text-xs sm:text-sm">
                                                    <label class="inline-flex items-center gap-2 font-semibold text-sky-950 cursor-pointer">
                                                        <input type="checkbox" wire:model="course_is_public_enrollment_open" class="h-4 w-4 rounded text-brand-900">
                                                        <span>Ofertar en Inscripción en Línea (/inscripcion)</span>
                                                    </label>
                                                    <label class="inline-flex items-center gap-2 font-semibold text-indigo-950 cursor-pointer">
                                                        <input type="checkbox" wire:model="course_requires_english_validation" class="h-4 w-4 rounded text-indigo-700">
                                                        <span>Requiere convalidación de Inglés</span>
                                                    </label>
                                                    <label class="inline-flex items-center gap-2 font-semibold text-indigo-950 cursor-pointer">
                                                        <input type="checkbox" wire:model="course_requires_computing_validation" class="h-4 w-4 rounded text-indigo-700">
                                                        <span>Requiere convalidación de Computación</span>
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="flex flex-wrap gap-2">
                                                <button type="submit" class="cecap-btn-primary text-xs sm:text-sm">Guardar Cambios del Curso</button>
                                                <button type="button" wire:click="cancelEditCourse" class="cecap-btn-secondary text-xs sm:text-sm">Cancelar</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @endif
                            @if($duplicatingCourseId === $c->id)
                                <tr wire:key="course-dup-{{ $c->id }}">
                                    <td colspan="7" class="py-3 px-1">
                                        <form wire:submit="saveDuplicatedCourse" class="rounded-2xl border-2 border-indigo-500 bg-indigo-50/70 p-4 space-y-4">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <h3 class="text-sm sm:text-base font-bold text-indigo-950">Duplicar Curso {{ $c->code }} → Nuevo Código Incremental</h3>
                                                    <p class="text-xs text-indigo-800">Todos los datos y materias fueron copiados. Puede dejarlos igual o modificar cualquier campo antes de crear el nuevo curso.</p>
                                                </div>
                                                <button type="button" wire:click="cancelDuplicateCourse" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">Cancelar</button>
                                            </div>
                                            @if($errors->any())
                                                <div class="rounded-xl border border-rose-300 bg-rose-50 px-3 py-2 text-xs text-rose-800">
                                                    <ul class="list-disc pl-4 space-y-0.5">
                                                        @foreach($errors->all() as $error)
                                                            <li>{{ $error }}</li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif
                                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Categoría *</label>
                                                    <select wire:model="dup_category_id" required class="cecap-input">
                                                        <option value="">-- Seleccione --</option>
                                                        @foreach($categories as $cat)
                                                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-indigo-900 mb-1">Código Incremental del Nuevo Curso *</label>
                                                    <input wire:model="dup_code" type="text" required class="cecap-input font-mono font-bold border-indigo-400">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tipo de Programa *</label>
                                                    <select wire:model.live="dup_program_type" class="cecap-input">
                                                        <option value="curso_corto">Curso Corto</option>
                                                        <option value="programa">Programa</option>
                                                        <option value="curso_tecnico">Curso Técnico (exige materias + atestados)</option>
                                                    </select>
                                                </div>
                                                <div class="md:col-span-2">
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre Oficial *</label>
                                                    <input wire:model="dup_name" type="text" required class="cecap-input">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nivel Académico Previo Requerido *</label>
                                                    <select wire:model="dup_education_level" class="cecap-input">
                                                        @foreach($educationLevels as $code => $label)
                                                            <option value="{{ $code }}">{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Capacidad Máxima por Defecto *</label>
                                                    <input wire:model="dup_default_max_capacity" type="number" min="1" required class="cecap-input">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Horas Lectivas / Meses</label>
                                                    <div class="grid grid-cols-2 gap-2">
                                                        <input wire:model="dup_duration_hours" type="number" min="1" class="cecap-input" placeholder="Horas">
                                                        <input wire:model="dup_duration_months" type="number" min="1" class="cecap-input" placeholder="Meses">
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Matrícula / Mensualidad (CRC)</label>
                                                    <div class="grid grid-cols-2 gap-2">
                                                        <input wire:model="dup_enrollment_fee" type="number" step="0.01" min="0" class="cecap-input" placeholder="Matrícula">
                                                        <input wire:model="dup_monthly_fee" type="number" step="0.01" min="0" class="cecap-input" placeholder="Mensualidad">
                                                    </div>
                                                </div>
                                                <div class="md:col-span-3">
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Descripción / Perfil del Curso</label>
                                                    <textarea wire:model="dup_description" rows="2" class="cecap-input"></textarea>
                                                </div>
                                            </div>
                                            <div class="rounded-xl bg-white p-3 border border-slate-200 space-y-2">
                                                <div class="text-xs font-semibold text-slate-800">Checklist Mínimo de Documentos Requeridos</div>
                                                <div class="flex flex-wrap gap-4 text-xs sm:text-sm">
                                                    @foreach(['cedula_dimex', 'atestado_academico'] as $docKey)
                                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                                            <input type="checkbox" wire:model="dup_required_documents" value="{{ $docKey }}" class="h-4 w-4 rounded text-brand-900">
                                                            <span>{{ $documentTypes[$docKey] ?? $docKey }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>

                                            <div class="rounded-xl border border-indigo-200 bg-white p-3 space-y-3">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div>
                                                        <div class="text-xs sm:text-sm font-bold text-indigo-950">Materias del Curso Duplicado ({{ count($dup_subjects) }})</div>
                                                        <div class="text-[11px] text-slate-600">Se copian automáticamente del curso original. Puede dejarlas igual, editarlas, duplicar una fila con código incremental o agregar nuevas.</div>
                                                    </div>
                                                    <button type="button" wire:click="addDupSubjectRow" class="cecap-btn-secondary !min-h-8 !px-3 text-xs">+ Agregar Materia</button>
                                                </div>

                                                @if(! empty($dup_subjects))
                                                    <div class="hidden sm:grid sm:grid-cols-12 gap-2 px-1 text-[11px] font-bold uppercase tracking-wide text-slate-600">
                                                        <div class="sm:col-span-2">Código</div>
                                                        <div class="sm:col-span-4">Nombre de la Materia *</div>
                                                        <div class="sm:col-span-2">Horas</div>
                                                        <div class="sm:col-span-2">Sesiones</div>
                                                        <div class="sm:col-span-2 text-center">Acciones</div>
                                                    </div>
                                                    @foreach($dup_subjects as $idx => $dsub)
                                                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end" wire:key="dup-subj-{{ $idx }}">
                                                            <div class="sm:col-span-2">
                                                                <label class="block sm:hidden text-xs font-semibold text-slate-700 mb-1">Código</label>
                                                                <input wire:model="dup_subjects.{{ $idx }}.code" type="text" class="cecap-input font-mono text-xs" placeholder="MAT-01">
                                                            </div>
                                                            <div class="sm:col-span-4">
                                                                <label class="block sm:hidden text-xs font-semibold text-slate-700 mb-1">Nombre *</label>
                                                                <input wire:model="dup_subjects.{{ $idx }}.name" type="text" class="cecap-input text-xs" placeholder="Nombre de la materia">
                                                            </div>
                                                            <div class="sm:col-span-2">
                                                                <label class="block sm:hidden text-xs font-semibold text-slate-700 mb-1">Horas</label>
                                                                <input wire:model="dup_subjects.{{ $idx }}.hours" type="number" min="1" step="1" class="cecap-input text-xs">
                                                            </div>
                                                            <div class="sm:col-span-2">
                                                                <label class="block sm:hidden text-xs font-semibold text-slate-700 mb-1">Sesiones</label>
                                                                <input wire:model="dup_subjects.{{ $idx }}.sessions_count" type="number" min="1" step="1" class="cecap-input text-xs">
                                                            </div>
                                                            <div class="sm:col-span-2 flex gap-1">
                                                                <button type="button" wire:click="duplicateDupSubjectRow({{ $idx }})" title="Duplicar materia con código incremental" class="inline-flex min-h-10 flex-1 items-center justify-center rounded-xl border border-indigo-300 bg-indigo-50 px-2 text-[11px] font-semibold text-indigo-800 hover:bg-indigo-100 cursor-pointer">Duplicar</button>
                                                                <button type="button" wire:click="removeDupSubjectRow({{ $idx }})" title="Quitar materia" class="cecap-btn-secondary !min-h-10 !px-2.5 text-xs">✕</button>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                @else
                                                    <p class="text-xs text-slate-500 italic">El curso original no tiene materias registradas. Puede guardar así o agregar materias con "+ Agregar Materia".</p>
                                                @endif
                                            </div>

                                            <div class="flex flex-wrap gap-2">
                                                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-indigo-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-indigo-800 cursor-pointer">Crear Curso Duplicado</button>
                                                <button type="button" wire:click="cancelDuplicateCourse" class="cecap-btn-secondary text-xs sm:text-sm">Cancelar</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @endif
                            @if($closingCourse && $closingCourse->id === $c->id)
                                <tr wire:key="course-close-{{ $c->id }}">
                                    <td colspan="7" class="py-3 px-1">
                                        <form wire:submit="confirmCloseCourse" class="rounded-2xl border-2 border-amber-500 bg-amber-50/80 p-4 space-y-4">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <h3 class="text-sm sm:text-base font-bold text-amber-950">Cerrar Curso en Catálogo — {{ $closingCourse->code }} · {{ $closingCourse->name }}</h3>
                                                    <p class="text-xs text-amber-900">Descontinúa el curso en el catálogo y oculta sus cohortes abiertas para nuevas inscripciones en línea.</p>
                                                </div>
                                                <button type="button" wire:click="cancelCloseCourse" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">Cancelar</button>
                                            </div>

                                            @if($errors->any())
                                                <div class="rounded-xl border border-rose-300 bg-white px-3 py-2 text-xs text-rose-800">
                                                    <ul class="list-disc pl-4 space-y-0.5">
                                                        @foreach($errors->all() as $error)
                                                            <li>{{ $error }}</li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif

                                            <div class="rounded-xl border border-amber-300 bg-white px-3 py-2.5 text-xs text-slate-800">
                                                <strong>Nota operativa:</strong>
                                                El cierre del curso aplica únicamente al catálogo y <strong>no envía correos a las alumnas</strong>.
                                                Para cerrar o cancelar una <strong>cohorte</strong> específica y notificar a sus alumnas por correo, utilice la pestaña <strong>Cohortes</strong>.
                                            </div>

                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Motivo del Cierre en Catálogo (Picklist) *</label>
                                                    <select wire:model="course_closure_reason_code" required class="cecap-input">
                                                        <option value="">-- Seleccione el motivo de cierre --</option>
                                                        @foreach($courseClosureReasons as $code => $label)
                                                            <option value="{{ $code }}">{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Observaciones adicionales (opcional)</label>
                                                    <input wire:model="course_closure_reason" type="text" class="cecap-input" placeholder="Ej. Actualización de malla curricular para próximo año">
                                                </div>
                                            </div>

                                            <div class="flex flex-wrap gap-2">
                                                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-amber-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-amber-800 cursor-pointer">
                                                    Confirmar Cierre del Curso en Catálogo
                                                </button>
                                                <button type="button" wire:click="cancelCloseCourse" class="cecap-btn-secondary text-xs sm:text-sm">Cancelar</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @endif
                            @if($deletingCourse && $deletingCourse->id === $c->id)
                                <tr wire:key="course-delete-{{ $c->id }}">
                                    <td colspan="7" class="py-3 px-1">
                                        <form wire:submit="confirmDeleteCourse" class="rounded-2xl border-2 border-rose-400 bg-rose-50/80 p-4 space-y-3">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <h3 class="text-sm sm:text-base font-bold text-rose-950">Eliminar Curso {{ $deletingCourse->code }} — {{ $deletingCourse->name }}</h3>
                                                    <p class="text-xs text-rose-900">Este curso tiene <strong>0 alumnas inscritas</strong>. Se retirará de la oferta académica manteniendo la traza en auditoría.</p>
                                                </div>
                                                <button type="button" wire:click="cancelDeleteCourse" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">Cancelar</button>
                                            </div>

                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1">Motivo de eliminación (opcional, para auditoría)</label>
                                                <input wire:model="course_delete_reason" type="text" class="cecap-input" placeholder="Ej. Curso de prueba / creado por error sin alumnas inscritas">
                                            </div>

                                            <div class="flex flex-wrap gap-2">
                                                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-rose-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-rose-800 cursor-pointer">
                                                    Confirmar Eliminación del Curso
                                                </button>
                                                <button type="button" wire:click="cancelDeleteCourse" class="cecap-btn-secondary text-xs sm:text-sm">Cancelar</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @endif
                            @if($managingCourse && $managingCourse->id === $c->id)
                                <tr wire:key="course-subjects-{{ $c->id }}">
                                    <td colspan="7" class="py-3 px-1">
                                        <div class="rounded-2xl border-2 border-brand-700 bg-brand-50/50 p-4 space-y-4">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <h3 class="text-sm sm:text-base font-bold text-brand-950">Gestionar Materias — {{ $managingCourse->code }} · {{ $managingCourse->name }}</h3>
                                                    <p class="text-xs text-slate-600">Agregue, edite o duplique materias con código incremental (sin borrado físico).</p>
                                                </div>
                                                <button type="button" wire:click="closeCourseSubjects" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">Cerrar</button>
                                            </div>

                                            @if($errors->any())
                                                <div class="rounded-xl border border-rose-300 bg-rose-50 px-3 py-2 text-xs text-rose-800">
                                                    <ul class="list-disc pl-4 space-y-0.5">
                                                        @foreach($errors->all() as $error)
                                                            <li>{{ $error }}</li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif

                                            @if(auth()->user()->hasEffectivePermission('academico.manage'))
                                                <form wire:submit="addSubjectToCourse" class="space-y-2">
                                                    <div class="hidden sm:grid sm:grid-cols-12 gap-2 px-1 text-[11px] font-bold uppercase tracking-wide text-brand-950">
                                                        <div class="sm:col-span-2">Código *</div>
                                                        <div class="sm:col-span-4">Nombre de la Materia *</div>
                                                        <div class="sm:col-span-2">Horas (solo #) *</div>
                                                        <div class="sm:col-span-2">N.° Sesiones *</div>
                                                        <div class="sm:col-span-2">Acción</div>
                                                    </div>
                                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                                                        <div class="sm:col-span-2">
                                                            <label class="block sm:hidden text-xs font-semibold text-slate-700 mb-1">Código *</label>
                                                            <input wire:model="new_sub_code" type="text" required class="cecap-input" placeholder="MAT-02">
                                                        </div>
                                                        <div class="sm:col-span-4">
                                                            <label class="block sm:hidden text-xs font-semibold text-slate-700 mb-1">Nombre de la Materia *</label>
                                                            <input wire:model="new_sub_name" type="text" required class="cecap-input" placeholder="Ej. Legislación CR">
                                                        </div>
                                                        <div class="sm:col-span-2">
                                                            <label class="block sm:hidden text-xs font-semibold text-slate-700 mb-1">Horas (solo #) *</label>
                                                            <input wire:model="new_sub_hours" type="number" min="1" step="1" required class="cecap-input">
                                                        </div>
                                                        <div class="sm:col-span-2">
                                                            <label class="block sm:hidden text-xs font-semibold text-slate-700 mb-1">N.° Sesiones *</label>
                                                            <input wire:model="new_sub_sessions" type="number" min="1" step="1" required class="cecap-input">
                                                        </div>
                                                        <div class="sm:col-span-2">
                                                            <button type="submit" class="cecap-btn-primary w-full text-xs">+ Agregar Materia</button>
                                                        </div>
                                                    </div>
                                                </form>
                                            @endif

                                            <div class="overflow-x-auto bg-white rounded-xl border border-slate-200 p-3">
                                                <table class="w-full text-xs text-left">
                                                    <thead class="border-b border-slate-200 uppercase text-slate-500">
                                                        <tr><th class="py-2 pr-3">Código</th><th class="py-2 pr-3">Materia</th><th class="py-2 pr-3">Horas</th><th class="py-2 pr-3">N.° Sesiones</th><th class="py-2">Acciones / Estado</th></tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-slate-100">
                                                        @forelse($managingCourse->subjects as $sub)
                                                            <tr wire:key="sub-row-{{ $sub->id }}" class="{{ ($editingSubjectId === $sub->id || $duplicatingSubjectId === $sub->id) ? 'bg-slate-50/80' : '' }}">
                                                                <td class="py-2 pr-3 font-mono font-bold">{{ $sub->code }}</td>
                                                                <td class="py-2 pr-3 font-semibold text-slate-900">{{ $sub->name }}</td>
                                                                <td class="py-2 pr-3">{{ $sub->hours }} h</td>
                                                                <td class="py-2 pr-3">{{ $sub->sessions_count }} sesiones</td>
                                                                <td class="py-2">
                                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                                        @if(auth()->user()->hasEffectivePermission('academico.manage'))
                                                                            <button type="button" wire:click="startEditSubject({{ $sub->id }})" class="cecap-btn-secondary !min-h-8 !px-2 text-[11px]">Editar</button>
                                                                            <button type="button" wire:click="startDuplicateSubject({{ $sub->id }})" class="inline-flex min-h-8 items-center justify-center rounded-lg border border-indigo-300 bg-indigo-50 px-2 text-[11px] font-semibold text-indigo-800 hover:bg-indigo-100 cursor-pointer">Duplicar</button>
                                                                        @endif
                                                                        <button type="button" wire:click="toggleSubjectActive({{ $sub->id }})" class="cecap-badge cursor-pointer {{ $sub->is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-200 text-slate-600' }}">
                                                                            {{ $sub->is_active ? 'Activa' : 'Inactiva' }}
                                                                        </button>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                            @if($editingSubjectId === $sub->id)
                                                                <tr wire:key="sub-edit-{{ $sub->id }}">
                                                                    <td colspan="5" class="py-2 px-1">
                                                                        <form wire:submit="saveSubjectEdit" class="rounded-xl border border-brand-500 bg-brand-50/70 p-3 space-y-2">
                                                                            <div class="text-xs font-bold text-brand-950">Editar Materia {{ $sub->code }} (código inmutable)</div>
                                                                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                                                                                <div class="sm:col-span-2">
                                                                                    <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Código</label>
                                                                                    <input wire:model="edit_sub_code" type="text" readonly class="cecap-input bg-slate-100 text-slate-600 cursor-not-allowed font-mono text-xs">
                                                                                </div>
                                                                                <div class="sm:col-span-4">
                                                                                    <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Nombre *</label>
                                                                                    <input wire:model="edit_sub_name" type="text" required class="cecap-input text-xs">
                                                                                </div>
                                                                                <div class="sm:col-span-2">
                                                                                    <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Horas *</label>
                                                                                    <input wire:model="edit_sub_hours" type="number" min="1" required class="cecap-input text-xs">
                                                                                </div>
                                                                                <div class="sm:col-span-2">
                                                                                    <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Sesiones *</label>
                                                                                    <input wire:model="edit_sub_sessions" type="number" min="1" required class="cecap-input text-xs">
                                                                                </div>
                                                                                <div class="sm:col-span-2 flex gap-1">
                                                                                    <button type="submit" class="cecap-btn-primary !min-h-9 flex-1 !px-2 text-[11px]">Guardar</button>
                                                                                    <button type="button" wire:click="cancelEditSubject" class="cecap-btn-secondary !min-h-9 !px-2 text-[11px]">✕</button>
                                                                                </div>
                                                                            </div>
                                                                        </form>
                                                                    </td>
                                                                </tr>
                                                            @endif
                                                            @if($duplicatingSubjectId === $sub->id)
                                                                <tr wire:key="sub-dup-{{ $sub->id }}">
                                                                    <td colspan="5" class="py-2 px-1">
                                                                        <form wire:submit="saveDuplicatedSubject" class="rounded-xl border border-indigo-400 bg-indigo-50/80 p-3 space-y-2">
                                                                            <div class="text-xs font-bold text-indigo-950">Duplicar Materia {{ $sub->code }} → Código Incremental (edite o deje igual)</div>
                                                                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                                                                                <div class="sm:col-span-2">
                                                                                    <label class="block text-[11px] font-semibold text-indigo-900 mb-0.5">Código Nuevo *</label>
                                                                                    <input wire:model="dup_sub_code" type="text" required class="cecap-input font-mono font-bold text-xs border-indigo-400">
                                                                                </div>
                                                                                <div class="sm:col-span-4">
                                                                                    <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Nombre *</label>
                                                                                    <input wire:model="dup_sub_name" type="text" required class="cecap-input text-xs">
                                                                                </div>
                                                                                <div class="sm:col-span-2">
                                                                                    <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Horas *</label>
                                                                                    <input wire:model="dup_sub_hours" type="number" min="1" required class="cecap-input text-xs">
                                                                                </div>
                                                                                <div class="sm:col-span-2">
                                                                                    <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Sesiones *</label>
                                                                                    <input wire:model="dup_sub_sessions" type="number" min="1" required class="cecap-input text-xs">
                                                                                </div>
                                                                                <div class="sm:col-span-2 flex gap-1">
                                                                                    <button type="submit" class="inline-flex min-h-9 flex-1 items-center justify-center rounded-xl bg-indigo-700 px-2 text-[11px] font-semibold text-white hover:bg-indigo-800 cursor-pointer">Duplicar</button>
                                                                                    <button type="button" wire:click="cancelDuplicateSubject" class="cecap-btn-secondary !min-h-9 !px-2 text-[11px]">✕</button>
                                                                                </div>
                                                                            </div>
                                                                        </form>
                                                                    </td>
                                                                </tr>
                                                            @endif
                                                        @empty
                                                            <tr><td colspan="5" class="py-4 text-center text-slate-500">Este curso aún no tiene materias registradas.</td></tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="7" class="py-6 text-center text-slate-500">Sin cursos registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB: COHORTES --}}
    @if($tab === 'editions')
        <div class="space-y-6">
            @if(auth()->user()->hasEffectivePermission('academico.manage'))
                <form wire:submit="createEdition" class="cecap-card space-y-4">
                    <h2 class="text-base font-bold text-brand-950">Abrir Nueva Cohorte (Autollenado de Capacidad y Tarifas)</h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Curso Base *</label>
                            <select wire:model.live="ed_course_id" required class="cecap-input">
                                <option value="">-- Seleccione curso --</option>
                                @foreach($courses as $c)
                                    <option value="{{ $c->id }}">{{ $c->code }} — {{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Código Cohorte *</label>
                            <input wire:model="ed_code" type="text" required class="cecap-input">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Nombre Cohorte *</label>
                            <input wire:model="ed_name" type="text" required class="cecap-input">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Turno *</label>
                            <select wire:model="ed_shift_id" required class="cecap-input">
                                @foreach($shifts as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Modalidad *</label>
                            <select wire:model="ed_modality_id" required class="cecap-input">
                                @foreach($modalities as $m)
                                    <option value="{{ $m->id }}">{{ $m->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Capacidad Máxima (Autollenada) *</label>
                            <input wire:model="ed_max_capacity" type="number" min="1" required class="cecap-input">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Aula</label>
                            <select wire:model="ed_classroom_id" class="cecap-input">
                                <option value="">-- Sin asignar --</option>
                                @foreach($classrooms as $r)
                                    <option value="{{ $r->id }}">{{ $r->name }} (Cap. {{ $r->capacity }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">
                                {{ $ed_has_multiple_teachers ? 'Coordinadora de Área / Responsable General' : 'Profesora Titular' }}
                            </label>
                            <select wire:model="ed_teacher_id" class="cecap-input">
                                <option value="">-- Sin asignar --</option>
                                @if($ed_has_multiple_teachers)
                                    @foreach($coordinatorUsers as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                @else
                                    @foreach($teachers as $t)
                                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Inicio *</label>
                                <input wire:model="ed_start_date" type="date" required class="cecap-input">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Fin *</label>
                                <input wire:model="ed_end_date" type="date" required class="cecap-input">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Matrícula (CRC)</label>
                            <input wire:model="ed_enrollment_fee" type="number" step="0.01" class="cecap-input">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Mensualidad (CRC)</label>
                            <input wire:model="ed_monthly_fee" type="number" step="0.01" class="cecap-input">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Cuotas</label>
                            <input wire:model="ed_installments_count" type="number" min="1" class="cecap-input">
                        </div>
                        <div class="md:col-span-3 rounded-xl border border-indigo-200 bg-indigo-50/60 p-3 space-y-1">
                            <label class="inline-flex items-center gap-2 text-xs sm:text-sm font-bold text-indigo-950 cursor-pointer">
                                <input type="checkbox" wire:model.live="ed_has_multiple_teachers" class="h-4 w-4 rounded text-indigo-700">
                                <span>Esta edición tendrá múltiples profesoras (equipo docente por materia o bloque)</span>
                            </label>
                            <p class="text-[11px] text-indigo-900">
                                Al marcarlo, coloque a la <strong>Coordinadora de Área</strong> como responsable general de la cohorte; luego Coordinación de Área, Coordinación Académica o Dirección podrán asignar profesora y fechas de inicio/fin para cada materia o bloque.
                            </p>
                        </div>
                    </div>
                    <button type="submit" class="cecap-btn-primary">Crear Cohorte</button>
                </form>
            @endif

            <div class="cecap-card overflow-x-auto">
                <h2 class="text-base font-bold text-slate-900 mb-3">Cohortes Activas</h2>
                <table class="w-full text-sm text-left">
                    <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="py-2 pr-3">Código</th>
                            <th class="py-2 pr-3">Cohorte / Curso</th>
                            <th class="py-2 pr-3">Turno / Mod.</th>
                            <th class="py-2 pr-3">Docente / Responsable</th>
                            <th class="py-2 pr-3">Cupos</th>
                            <th class="py-2">Horarios</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($editions as $ed)
                            @php
                                $edPanelOpen = $editingEditionId === $ed->id || $closingEditionId === $ed->id || $managingEditionAssignmentsId === $ed->id;
                            @endphp
                            <tr wire:key="edition-row-{{ $ed->id }}" class="{{ $edPanelOpen ? 'bg-slate-50/80' : '' }} border-b-0">
                                <td class="pt-2.5 pb-1.5 pr-3 font-mono text-xs font-bold">{{ $ed->code }}</td>
                                <td class="pt-2.5 pb-1.5 pr-3 font-semibold">
                                    {{ $ed->name }}
                                    <div class="text-xs font-normal text-slate-500">{{ $ed->course?->name }} · {{ $ed->start_date?->format('d/m/Y') }} - {{ $ed->end_date?->format('d/m/Y') }}</div>
                                </td>
                                <td class="pt-2.5 pb-1.5 pr-3 text-xs">{{ $ed->shift?->name }} · {{ $ed->modality?->name }}</td>
                                <td class="pt-2.5 pb-1.5 pr-3 text-xs space-y-0.5">
                                    @if($ed->has_multiple_teachers)
                                        <span class="cecap-badge bg-indigo-100 text-indigo-900">Equipo Docente ({{ $ed->subjectAssignments->count() }})</span>
                                        <div class="text-[11px] text-slate-600">Coord.: {{ $ed->teacher?->name ?? 'Por asignar' }}</div>
                                    @else
                                        {{ $ed->teacher?->name ?? 'Por asignar' }}
                                    @endif
                                </td>
                                <td class="pt-2.5 pb-1.5 pr-3 text-xs font-bold">
                                    {{ $ed->activeEnrollmentsCount() }} / {{ $ed->max_capacity }}
                                    @if($ed->waitlistCount() > 0)
                                        <div class="text-[11px] font-semibold text-indigo-700">Lista espera: {{ $ed->waitlistCount() }}</div>
                                    @endif
                                </td>
                                <td class="pt-2.5 pb-1.5 text-xs">
                                    @foreach($ed->schedules as $sch)
                                        <div>{{ $sch->formatted_slot }}</div>
                                    @endforeach
                                </td>
                            </tr>
                            @if(auth()->user()->hasEffectivePermission('academico.manage') || ($ed->has_multiple_teachers && (auth()->user()->hasEffectivePermission('academico.edition_subjects.manage') || auth()->user()->hasEffectivePermission('academico.view'))))
                                <tr wire:key="edition-actions-{{ $ed->id }}" class="{{ $edPanelOpen ? 'bg-slate-50/80' : 'bg-slate-50/40' }}">
                                    <td colspan="6" class="pt-1 pb-2.5 px-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if(auth()->user()->hasEffectivePermission('academico.manage'))
                                                <button type="button" wire:click="editEdition({{ $ed->id }})" class="cecap-btn-secondary !min-h-8 !px-2.5 !py-1 text-xs">Editar</button>
                                            @endif
                                            @if($ed->has_multiple_teachers)
                                                <button type="button" wire:click="openEditionAssignments({{ $ed->id }})" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-indigo-300 bg-indigo-50 px-2.5 py-1 text-xs font-bold text-indigo-900 hover:bg-indigo-100 cursor-pointer">
                                                    Materias y Profesoras ({{ $ed->subjectAssignments->count() }})
                                                </button>
                                            @endif
                                            @if(auth()->user()->hasEffectivePermission('academico.manage'))
                                                <button type="button" wire:click="toggleEditionPublicOpen({{ $ed->id }})" class="cecap-badge cursor-pointer {{ $ed->is_public_enrollment_open ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-200 text-slate-600' }}">
                                                    {{ $ed->is_public_enrollment_open ? 'En línea: Abierta' : 'En línea: Oculta' }}
                                                </button>
                                                <button type="button" wire:click="startCloseEdition({{ $ed->id }})" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-900 hover:bg-amber-100 cursor-pointer">
                                                    Cerrar Cohorte
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endif
                            @if($managingAssignmentsEdition && $managingAssignmentsEdition->id === $ed->id)
                                <tr wire:key="edition-assignments-{{ $ed->id }}">
                                    <td colspan="6" class="py-3 px-1">
                                        @php
                                            $courseSubjectsForAssign = $managingAssignmentsEdition->course?->subjects?->where('is_active', true) ?? collect();
                                            $canEditAssignments = auth()->user()->hasEffectivePermission('academico.edition_subjects.manage');
                                        @endphp
                                        <div class="rounded-2xl border-2 border-indigo-500 bg-indigo-50/70 p-4 space-y-4">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <h3 class="text-sm sm:text-base font-bold text-indigo-950">Equipo Docente y Fechas por Materia / Bloque — {{ $managingAssignmentsEdition->code }}</h3>
                                                    <p class="text-xs text-indigo-900">
                                                        Rango de la cohorte: <strong>{{ $managingAssignmentsEdition->start_date?->format('d/m/Y') }}</strong> al <strong>{{ $managingAssignmentsEdition->end_date?->format('d/m/Y') }}</strong> ·
                                                        Cada profesora verá en <strong>/seguimiento</strong> las materias asignadas y podrá programar sus horarios por ese rango exacto.
                                                    </p>
                                                </div>
                                                <button type="button" wire:click="closeEditionAssignments" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">Cerrar</button>
                                            </div>

                                            @if($canEditAssignments)
                                                <form wire:submit="saveEditionAssignment" class="rounded-xl border border-indigo-200 bg-white p-3 space-y-3">
                                                    <div class="text-xs font-bold text-indigo-950">
                                                        {{ $editingAssignmentId ? 'Editar Asignación de Materia / Bloque' : '+ Asignar Profesora y Fechas a Materia / Bloque' }}
                                                    </div>
                                                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                                                        @if($courseSubjectsForAssign->isNotEmpty())
                                                            <div>
                                                                <label class="block text-xs font-semibold text-slate-700 mb-1">Materia / Módulo *</label>
                                                                <select wire:model="assign_subject_id" required class="cecap-input">
                                                                    <option value="">-- Seleccione materia --</option>
                                                                    @foreach($courseSubjectsForAssign as $sub)
                                                                        <option value="{{ $sub->id }}">{{ $sub->code }} — {{ $sub->name }}</option>
                                                                    @endforeach
                                                                </select>
                                                                @error('assign_subject_id') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                                                            </div>
                                                        @else
                                                            <div>
                                                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre del Bloque / Tema *</label>
                                                                <input wire:model="assign_block_title" type="text" required class="cecap-input" placeholder="Ej. Bloque 1: Masas básicas">
                                                                @error('assign_block_title') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                                                            </div>
                                                        @endif
                                                        <div>
                                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Profesora *</label>
                                                            <select wire:model="assign_teacher_id" required class="cecap-input">
                                                                <option value="">-- Seleccione profesora --</option>
                                                                @foreach($teachers as $t)
                                                                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                                                                @endforeach
                                                            </select>
                                                            @error('assign_teacher_id') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha Inicio *</label>
                                                            <input wire:model="assign_start_date" type="date" required class="cecap-input">
                                                            @error('assign_start_date') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha Fin *</label>
                                                            <input wire:model="assign_end_date" type="date" required class="cecap-input">
                                                            @error('assign_end_date') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                                                        </div>
                                                        <div class="md:col-span-3">
                                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Observaciones (opcional)</label>
                                                            <input wire:model="assign_notes" type="text" class="cecap-input" placeholder="Ej. Práctica en laboratorio de cocina / evaluación final">
                                                        </div>
                                                        <div class="flex items-end gap-2">
                                                            <button type="submit" class="inline-flex min-h-10 flex-1 items-center justify-center rounded-xl bg-indigo-700 px-3 py-2 text-xs font-bold text-white hover:bg-indigo-800 cursor-pointer">
                                                                {{ $editingAssignmentId ? 'Actualizar' : 'Asignar' }}
                                                            </button>
                                                            @if($editingAssignmentId)
                                                                <button type="button" wire:click="cancelEditAssignment" class="cecap-btn-secondary !min-h-10 !px-3 text-xs">Cancelar</button>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </form>
                                            @endif

                                            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-3">
                                                <table class="w-full text-xs text-left">
                                                    <thead class="border-b border-slate-200 uppercase text-slate-500">
                                                        <tr>
                                                            <th class="py-2 pr-3">Materia / Bloque</th>
                                                            <th class="py-2 pr-3">Profesora</th>
                                                            <th class="py-2 pr-3">Inicio – Fin</th>
                                                            <th class="py-2 pr-3">Estado</th>
                                                            <th class="py-2">Acciones</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-slate-100">
                                                        @forelse($managingAssignmentsEdition->allSubjectAssignments as $asg)
                                                            <tr wire:key="ed-asg-{{ $asg->id }}">
                                                                <td class="py-2 pr-3 font-semibold text-slate-900">
                                                                    {{ $asg->display_label }}
                                                                    @if($asg->notes)
                                                                        <div class="text-[11px] font-normal text-slate-500">{{ $asg->notes }}</div>
                                                                    @endif
                                                                </td>
                                                                <td class="py-2 pr-3">{{ $asg->teacher?->name ?? '—' }}</td>
                                                                <td class="py-2 pr-3 font-mono">{{ $asg->start_date?->format('d/m/Y') }} – {{ $asg->end_date?->format('d/m/Y') }}</td>
                                                                <td class="py-2 pr-3">
                                                                    <span class="cecap-badge {{ $asg->is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-200 text-slate-600' }}">
                                                                        {{ $asg->is_active ? 'Activa' : 'Inactiva' }}
                                                                    </span>
                                                                </td>
                                                                <td class="py-2">
                                                                    @if($canEditAssignments)
                                                                        <div class="flex flex-wrap gap-1.5">
                                                                            <button type="button" wire:click="startEditAssignment({{ $asg->id }})" class="cecap-btn-secondary !min-h-7 !px-2 text-[11px]">Editar</button>
                                                                            <button type="button" wire:click="toggleAssignmentActive({{ $asg->id }})" class="cecap-btn-secondary !min-h-7 !px-2 text-[11px]">
                                                                                {{ $asg->is_active ? 'Desactivar' : 'Activar' }}
                                                                            </button>
                                                                        </div>
                                                                    @else
                                                                        <span class="text-slate-400">Solo lectura</span>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="5" class="py-4 text-center text-slate-500">Aún no se han asignado materias/bloques ni fechas para esta cohorte multi-docente.</td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                            @if($editingEditionId === $ed->id)
                                <tr wire:key="edition-edit-{{ $ed->id }}">
                                    <td colspan="6" class="py-3 px-1">
                                        <form wire:submit="saveEditionEdit" class="rounded-2xl border-2 border-brand-700 bg-brand-50/60 p-4 space-y-4">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <h3 class="text-sm sm:text-base font-bold text-brand-950">Editar Cohorte {{ $ed->code }} (Mantiene mismo código — cambio auditado)</h3>
                                                <button type="button" wire:click="cancelEditEdition" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">Cancelar</button>
                                            </div>
                                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Código Cohorte (inmutable)</label>
                                                    <input wire:model="edit_ed_code" type="text" readonly class="cecap-input bg-slate-100 text-slate-600 cursor-not-allowed font-mono">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre Cohorte *</label>
                                                    <input wire:model="edit_ed_name" type="text" required class="cecap-input">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Capacidad Máxima (Cupos) *</label>
                                                    <input wire:model="edit_ed_max_capacity" type="number" min="1" required class="cecap-input">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Turno *</label>
                                                    <select wire:model="edit_ed_shift_id" required class="cecap-input">
                                                        @foreach($shifts as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Modalidad *</label>
                                                    <select wire:model="edit_ed_modality_id" required class="cecap-input">
                                                        @foreach($modalities as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Aula</label>
                                                    <select wire:model="edit_ed_classroom_id" class="cecap-input">
                                                        <option value="">-- Sin asignar --</option>
                                                        @foreach($classrooms as $r)<option value="{{ $r->id }}">{{ $r->name }} (Cap. {{ $r->capacity }})</option>@endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                                                        {{ $edit_ed_has_multiple_teachers ? 'Coordinadora de Área / Responsable General' : 'Profesora Titular' }}
                                                    </label>
                                                    <select wire:model="edit_ed_teacher_id" class="cecap-input">
                                                        <option value="">-- Sin asignar --</option>
                                                        @if($edit_ed_has_multiple_teachers)
                                                            @foreach($coordinatorUsers as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                                                        @else
                                                            @foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                                                        @endif
                                                    </select>
                                                </div>
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Inicio *</label>
                                                        <input wire:model="edit_ed_start_date" type="date" required class="cecap-input">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Fin *</label>
                                                        <input wire:model="edit_ed_end_date" type="date" required class="cecap-input">
                                                    </div>
                                                </div>
                                                <div class="grid grid-cols-3 gap-2">
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Matrícula</label>
                                                        <input wire:model="edit_ed_enrollment_fee" type="number" step="0.01" class="cecap-input">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Mensualidad</label>
                                                        <input wire:model="edit_ed_monthly_fee" type="number" step="0.01" class="cecap-input">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Cuotas</label>
                                                        <input wire:model="edit_ed_installments_count" type="number" min="1" class="cecap-input">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="flex flex-col sm:flex-row gap-3">
                                                <label class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-slate-700 cursor-pointer">
                                                    <input type="checkbox" wire:model="edit_ed_public_open" class="h-4 w-4 rounded text-brand-900">
                                                    <span>Visible y abierta para inscripción en línea (/inscripcion)</span>
                                                </label>
                                                <label class="inline-flex items-center gap-2 text-xs sm:text-sm font-bold text-indigo-900 cursor-pointer">
                                                    <input type="checkbox" wire:model.live="edit_ed_has_multiple_teachers" class="h-4 w-4 rounded text-indigo-700">
                                                    <span>Múltiples profesoras (equipo docente por materia/bloque)</span>
                                                </label>
                                            </div>
                                            <div class="flex flex-wrap gap-2">
                                                <button type="submit" class="cecap-btn-primary text-xs sm:text-sm">Guardar Cambios de la Cohorte</button>
                                                <button type="button" wire:click="cancelEditEdition" class="cecap-btn-secondary text-xs sm:text-sm">Cancelar</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @endif
                            @if($closingEdition && $closingEdition->id === $ed->id)
                                <tr wire:key="edition-close-{{ $ed->id }}">
                                    <td colspan="6" class="py-3 px-1">
                                        <form wire:submit="confirmCloseEdition" class="rounded-2xl border-2 border-amber-500 bg-amber-50/80 p-4 space-y-4">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <h3 class="text-sm sm:text-base font-bold text-amber-950">Cerrar Cohorte — {{ $closingEdition->code }} · {{ $closingEdition->name }}</h3>
                                                    <p class="text-xs text-amber-900">Cierra esta cohorte del curso/programa <strong>{{ $closingEdition->course?->name }}</strong> sin cerrar el curso en el catálogo.</p>
                                                </div>
                                                <button type="button" wire:click="cancelCloseEdition" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">Cancelar</button>
                                            </div>

                                            @if($errors->any())
                                                <div class="rounded-xl border border-rose-300 bg-white px-3 py-2 text-xs text-rose-800">
                                                    <ul class="list-disc pl-4 space-y-0.5">
                                                        @foreach($errors->all() as $error)
                                                            <li>{{ $error }}</li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif

                                            <div class="rounded-xl border border-amber-300 bg-white px-3 py-2.5 text-xs text-slate-800">
                                                <strong>Impacto en esta cohorte:</strong>
                                                Hay <strong>{{ $closingEditionNotifiableCount }} alumna(s) inscrita(s) / en espera</strong> en esta cohorte.
                                                @if($edition_closure_type === 'cancelada' && $closingEditionNotifiableCount > 0)
                                                    Al confirmar el cierre anticipado, se enviará el correo institucional indicado abajo a las alumnas de esta cohorte.
                                                @endif
                                            </div>

                                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tipo de Cierre *</label>
                                                    <select wire:model.live="edition_closure_type" required class="cecap-input">
                                                        <option value="cancelada">Cancelada / Cierre anticipado</option>
                                                        <option value="finalizada">Finalizada (grupo concluyó el curso)</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                                                        Motivo de Cierre (Picklist) {{ $edition_closure_type === 'cancelada' ? '*' : '(opcional)' }}
                                                    </label>
                                                    <select wire:model="edition_closure_reason_code" {{ $edition_closure_type === 'cancelada' ? 'required' : '' }} class="cecap-input">
                                                        <option value="">-- Seleccione el motivo --</option>
                                                        @foreach($courseClosureReasons as $code => $label)
                                                            <option value="{{ $code }}">{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Observaciones adicionales (opcional)</label>
                                                    <input wire:model="edition_closure_notes" type="text" class="cecap-input" placeholder="Ej. Se reprograma para el II cuatrimestre">
                                                </div>
                                            </div>

                                            @if($edition_closure_type === 'cancelada')
                                                <div class="space-y-3">
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Mensaje que recibirá cada alumna de esta cohorte por correo *</label>
                                                        <textarea wire:model="edition_closure_message" rows="3" {{ $closingEditionNotifiableCount > 0 && $edition_closure_notify_students ? 'required' : '' }} class="cecap-input"></textarea>
                                                    </div>
                                                    @if($closingEditionNotifiableCount > 0)
                                                        <label class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-amber-950 cursor-pointer">
                                                            <input type="checkbox" wire:model.live="edition_closure_notify_students" class="h-4 w-4 rounded text-amber-700">
                                                            <span>Enviar correo de notificación a las {{ $closingEditionNotifiableCount }} alumna(s) de esta cohorte</span>
                                                        </label>
                                                    @endif
                                                </div>
                                            @endif

                                            <div class="flex flex-wrap gap-2">
                                                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-amber-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-amber-800 cursor-pointer">
                                                    @if($edition_closure_type === 'finalizada')
                                                        Confirmar Finalización de Cohorte
                                                    @elseif($closingEditionNotifiableCount > 0 && $edition_closure_notify_students)
                                                        Confirmar Cierre y Notificar Alumnas
                                                    @else
                                                        Confirmar Cierre de Cohorte
                                                    @endif
                                                </button>
                                                <button type="button" wire:click="cancelCloseEdition" class="cecap-btn-secondary text-xs sm:text-sm">Cancelar</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-500">Sin cohortes activas registradas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($closedEditions->isNotEmpty())
                <div class="cecap-card overflow-x-auto bg-slate-50/70">
                    <h2 class="text-sm font-bold text-slate-700 mb-3">Cohortes Cerradas / Finalizadas ({{ $closedEditions->count() }})</h2>
                    <table class="w-full text-xs sm:text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="py-2 pr-3">Código</th>
                                <th class="py-2 pr-3">Cohorte / Curso</th>
                                <th class="py-2 pr-3">Estado</th>
                                <th class="py-2 pr-3">Motivo registrado</th>
                                <th class="py-2">Acción</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach($closedEditions as $ced)
                                <tr wire:key="closed-edition-{{ $ced->id }}">
                                    <td class="py-2 pr-3 font-mono text-xs font-bold text-slate-600">{{ $ced->code }}</td>
                                    <td class="py-2 pr-3">
                                        <div class="font-semibold text-slate-700">{{ $ced->name }}</div>
                                        <div class="text-xs text-slate-500">{{ $ced->course?->name }}</div>
                                    </td>
                                    <td class="py-2 pr-3">
                                        <span class="cecap-badge {{ $ced->status === 'finalizada' ? 'bg-sky-100 text-sky-900' : 'bg-amber-100 text-amber-900' }}">
                                            {{ strtoupper($ced->status) }}
                                        </span>
                                    </td>
                                    <td class="py-2 pr-3 text-xs text-slate-600">{{ $ced->closure_reason ?? '—' }}</td>
                                    <td class="py-2">
                                        @if(auth()->user()->hasEffectivePermission('academico.manage'))
                                            <button type="button" wire:click="reopenEdition({{ $ced->id }})" class="cecap-btn-secondary !min-h-8 !px-2.5 !py-1 text-xs">Reabrir Cohorte</button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- TAB: HORARIOS ANTI-CHOQUE --}}
    @if($tab === 'schedules')
        @php $canManageSchedules = auth()->user()->hasEffectivePermission('academico.schedules.manage'); @endphp
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            @if($canManageSchedules)
                <div class="cecap-card space-y-4">
                    <div class="grid grid-cols-2 gap-1.5 rounded-xl bg-slate-100 p-1">
                        <button type="button" wire:click="setScheduleMode('regular')"
                                class="rounded-lg px-2.5 py-2 text-xs font-bold transition cursor-pointer {{ $sch_mode === 'regular' ? 'bg-brand-900 text-white shadow-sm' : 'text-slate-700 hover:bg-white' }}">
                            Horario Regular
                        </button>
                        <button type="button" wire:click="setScheduleMode('makeup')"
                                class="rounded-lg px-2.5 py-2 text-xs font-bold transition cursor-pointer {{ $sch_mode === 'makeup' ? 'bg-amber-600 text-white shadow-sm' : 'text-slate-700 hover:bg-white' }}">
                            Clase Reposición (1 Fecha)
                        </button>
                    </div>

                    @if($sch_mode === 'regular')
                        <form wire:submit="createSchedule" class="space-y-4">
                            <h2 class="text-base font-bold text-brand-950">Asignar Bloque Horario (PostgreSQL GiST)</h2>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Cohorte *</label>
                                <select wire:model.live="sch_edition_id" required class="cecap-input">
                                    <option value="">-- Seleccione --</option>
                                    @foreach($editions as $ed)
                                        <option value="{{ $ed->id }}">{{ $ed->name }} ({{ $ed->shift?->name }} · {{ $ed->modality?->name }})</option>
                                    @endforeach
                                </select>
                            </div>
                            @if($selectedScheduleEdition && $selectedScheduleEdition->has_multiple_teachers && $selectedScheduleEdition->subjectAssignments->isNotEmpty())
                                <div class="rounded-xl border border-indigo-200 bg-indigo-50/70 p-2.5 space-y-1">
                                    <label class="block text-xs font-bold text-indigo-950">Materia / Bloque del Equipo Docente (aplica sus fechas exactas)</label>
                                    <select wire:model.live="sch_assignment_id" class="cecap-input bg-white text-xs">
                                        <option value="">-- Toda la cohorte ({{ $selectedScheduleEdition->start_date?->format('d/m/Y') }}–{{ $selectedScheduleEdition->end_date?->format('d/m/Y') }}) --</option>
                                        @foreach($selectedScheduleEdition->subjectAssignments as $asg)
                                            <option value="{{ $asg->id }}">{{ $asg->display_label }} · {{ $asg->teacher?->name }} ({{ $asg->start_date?->format('d/m') }}–{{ $asg->end_date?->format('d/m/Y') }})</option>
                                        @endforeach
                                    </select>
                                    <div class="text-[10px] text-indigo-800">Al elegir una materia/bloque, la profesora y su rango de fechas se aplican al control anti-choque y a la proyección de pagos.</div>
                                </div>
                            @endif
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Aula (bloqueo anti-choque)</label>
                                <select wire:model="sch_classroom_id" class="cecap-input">
                                    <option value="">-- Ninguna / Virtual --</option>
                                    @foreach($classrooms as $r)
                                        <option value="{{ $r->id }}">{{ $r->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Profesora (bloqueo anti-choque)</label>
                                <select wire:model="sch_teacher_id" class="cecap-input">
                                    <option value="">-- Ninguna --</option>
                                    @foreach($teachers as $t)
                                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Día *</label>
                                <select wire:model="sch_day_of_week" class="cecap-input">
                                    @foreach($daysOfWeek as $num => $dayName)
                                        <option value="{{ $num }}">{{ $dayName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Hora Inicio *</label>
                                    <input wire:model="sch_start_time" type="time" required class="cecap-input">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Hora Fin *</label>
                                    <input wire:model="sch_end_time" type="time" required class="cecap-input">
                                </div>
                            </div>
                            <button type="submit" class="cecap-btn-primary w-full">Validar y Asignar Horario</button>
                        </form>
                    @else
                        <form wire:submit="createMakeupSchedule" class="space-y-3.5">
                            <div>
                                <h2 class="text-base font-bold text-amber-950">Programar Clase de Reposición (1 Fecha)</h2>
                                <p class="text-xs text-slate-600 mt-0.5">Reserva aula y profesora <strong>solo para una fecha puntual fuera del horario habitual</strong>, sin extender ni alterar la planificación del grupo.</p>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Cohorte *</label>
                                <select wire:model.live="sch_edition_id" required class="cecap-input">
                                    <option value="">-- Seleccione cohorte --</option>
                                    @foreach($editions as $ed)
                                        <option value="{{ $ed->id }}">{{ $ed->name }} ({{ $ed->start_date?->format('d/m') }}–{{ $ed->end_date?->format('d/m/Y') }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha clase ausente *</label>
                                    <input wire:model="sch_replaces_date" type="date" required class="cecap-input">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha reposición (1 día) *</label>
                                    <input wire:model="sch_makeup_date" type="date" required class="cecap-input">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Hora Inicio *</label>
                                    <input wire:model="sch_start_time" type="time" required class="cecap-input">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Hora Fin *</label>
                                    <input wire:model="sch_end_time" type="time" required class="cecap-input">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Aula disponible (anti-choque)</label>
                                <select wire:model="sch_classroom_id" class="cecap-input">
                                    <option value="">-- Ninguna / Virtual --</option>
                                    @foreach($classrooms as $r)
                                        <option value="{{ $r->id }}">{{ $r->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Profesora (anti-choque)</label>
                                <select wire:model="sch_teacher_id" class="cecap-input">
                                    <option value="">-- Profesora de la cohorte --</option>
                                    @foreach($teachers as $t)
                                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Motivo de reposición *</label>
                                <input wire:model="sch_makeup_reason" type="text" required class="cecap-input" placeholder="Ej. Incapacidad médica docente / Permiso autorizado">
                            </div>
                            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-amber-600 px-4 py-2 text-sm font-bold text-white hover:bg-amber-700 cursor-pointer">
                                Validar y Programar Reposición (1 Fecha)
                            </button>
                        </form>
                    @endif
                </div>
            @endif

            <div class="{{ $canManageSchedules ? 'lg:col-span-2' : 'lg:col-span-3' }} space-y-6">
                <div class="cecap-card overflow-x-auto">
                    <div class="mb-3">
                        <h2 class="text-base font-bold text-slate-900">Horarios Regulares Protegidos ({{ $regularSchedules->count() }})</h2>
                        <p class="text-xs text-slate-500 mt-0.5">El bloqueo anti-choque valida coincidencia simultánea de <strong>Turno / Mod. (Tur/Mod)</strong> y <strong>Horario</strong> (día, fechas y horas). Si ambos coinciden se bloquea; si el Tur/Mod o el horario difieren, no hay choque.</p>
                    </div>
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="py-2 pr-3">Horario</th>
                                <th class="py-2 pr-3">Cohorte</th>
                                <th class="py-2 pr-3">Tur/Mod</th>
                                <th class="py-2 pr-3">Aula</th>
                                <th class="py-2 pr-3">Profesora</th>
                                @if($canManageSchedules)
                                    <th class="py-2">Acciones</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($regularSchedules as $sch)
                                @php $schPanelOpen = $editingScheduleId === $sch->id || $deletingScheduleId === $sch->id; @endphp
                                <tr wire:key="schedule-row-{{ $sch->id }}" class="{{ $schPanelOpen ? 'bg-slate-50/80' : '' }}">
                                    <td class="py-2.5 pr-3 font-semibold text-brand-950">{{ $sch->formatted_slot }}</td>
                                    <td class="py-2.5 pr-3">
                                        <div>{{ $sch->edition?->name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $sch->edition?->course?->name }}</div>
                                    </td>
                                    <td class="py-2.5 pr-3 text-xs">{{ $sch->edition?->shift?->name }} · {{ $sch->edition?->modality?->name }}</td>
                                    <td class="py-2.5 pr-3 text-xs">{{ $sch->classroom?->name ?? 'Virtual' }}</td>
                                    <td class="py-2.5 pr-3 text-xs">{{ $sch->teacher?->name ?? '—' }}</td>
                                    @if($canManageSchedules)
                                        <td class="py-2.5">
                                            <div class="flex flex-wrap gap-1.5">
                                                <button type="button" wire:click="startEditSchedule({{ $sch->id }})" class="cecap-btn-secondary !min-h-8 !px-2.5 !py-1 text-xs">Editar</button>
                                                <button type="button" wire:click="startDeleteSchedule({{ $sch->id }})" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-rose-300 bg-white px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">Eliminar</button>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                                @if($editingScheduleId === $sch->id)
                                    <tr wire:key="schedule-edit-{{ $sch->id }}">
                                        <td colspan="{{ $canManageSchedules ? 6 : 5 }}" class="py-3 px-1">
                                            <form wire:submit="saveScheduleEdit" class="rounded-2xl border-2 border-brand-700 bg-brand-50/60 p-4 space-y-4">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <h3 class="text-sm font-bold text-brand-950">Modificar Horario — {{ $sch->formatted_slot }}</h3>
                                                    <button type="button" wire:click="cancelEditSchedule" class="cecap-btn-secondary !min-h-8 !px-3 !py-1 text-xs">Cancelar</button>
                                                </div>
                                                @if($errors->any())
                                                    <div class="rounded-xl border border-rose-300 bg-white px-3 py-2 text-xs text-rose-800">
                                                        <ul class="list-disc pl-4 space-y-0.5">
                                                            @foreach($errors->all() as $error)
                                                                <li>{{ $error }}</li>
                                                            @endforeach
                                                        </ul>
                                                    </div>
                                                @endif
                                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Cohorte *</label>
                                                        <select wire:model="edit_sch_edition_id" required class="cecap-input">
                                                            @foreach($editions as $ed)
                                                                <option value="{{ $ed->id }}">{{ $ed->name }} ({{ $ed->shift?->name }} · {{ $ed->modality?->name }})</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Aula (bloqueo anti-choque)</label>
                                                        <select wire:model="edit_sch_classroom_id" class="cecap-input">
                                                            <option value="">-- Ninguna / Virtual --</option>
                                                            @foreach($classrooms as $r)
                                                                <option value="{{ $r->id }}">{{ $r->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Profesora (bloqueo anti-choque)</label>
                                                        <select wire:model="edit_sch_teacher_id" class="cecap-input">
                                                            <option value="">-- Ninguna --</option>
                                                            @foreach($teachers as $t)
                                                                <option value="{{ $t->id }}">{{ $t->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Día *</label>
                                                        <select wire:model="edit_sch_day_of_week" class="cecap-input">
                                                            @foreach($daysOfWeek as $num => $dayName)
                                                                <option value="{{ $num }}">{{ $dayName }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Hora Inicio *</label>
                                                        <input wire:model="edit_sch_start_time" type="time" required class="cecap-input">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Hora Fin *</label>
                                                        <input wire:model="edit_sch_end_time" type="time" required class="cecap-input">
                                                    </div>
                                                </div>
                                                <div class="flex flex-wrap gap-2">
                                                    <button type="submit" class="cecap-btn-primary text-xs sm:text-sm">Guardar Cambios del Horario</button>
                                                    <button type="button" wire:click="cancelEditSchedule" class="cecap-btn-secondary text-xs sm:text-sm">Cancelar</button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                                @if($deletingScheduleId === $sch->id)
                                    <tr wire:key="schedule-delete-{{ $sch->id }}">
                                        <td colspan="{{ $canManageSchedules ? 6 : 5 }}" class="py-3 px-1">
                                            <form wire:submit="confirmDeleteSchedule" class="rounded-2xl border-2 border-rose-400 bg-rose-50/80 p-4 space-y-3">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div>
                                                        <h3 class="text-sm font-bold text-rose-950">Eliminar Horario — {{ $sch->formatted_slot }}</h3>
                                                        <p class="text-xs text-rose-900">Se retirará este bloque de la cohorte <strong>{{ $sch->edition?->name }}</strong> y se liberará inmediatamente el aula y la profesora (traza preservada en auditoría).</p>
                                                    </div>
                                                    <button type="button" wire:click="cancelDeleteSchedule" class="cecap-btn-secondary !min-h-8 !px-3 !py-1 text-xs">Cancelar</button>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Motivo de eliminación (opcional, queda en auditoría)</label>
                                                    <input wire:model="schedule_delete_reason" type="text" class="cecap-input" placeholder="Ej. Cambio de día o ajuste de horario del grupo">
                                                </div>
                                                <div class="flex flex-wrap gap-2">
                                                    <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-rose-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-rose-800 cursor-pointer">Confirmar Eliminación de Horario</button>
                                                    <button type="button" wire:click="cancelDeleteSchedule" class="cecap-btn-secondary text-xs sm:text-sm">Cancelar</button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr><td colspan="{{ $canManageSchedules ? 6 : 5 }}" class="py-6 text-center text-slate-500">Sin horarios regulares asignados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- SECCIÓN DEDICADA: CLASES DE REPOSICIÓN (SOLICITUDES DE PROFESORAS Y AUTORIZACIÓN) --}}
                @php $canApproveMakeup = auth()->user()->hasEffectivePermission('academico.makeup.approve'); @endphp
                <div class="cecap-card overflow-x-auto border-amber-200 bg-amber-50/30">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-amber-950">Clases de Reposición — Solicitudes y Autorizaciones ({{ $makeupSchedules->count() }})</h2>
                            <p class="text-xs text-slate-600 mt-0.5">Las profesoras cargan sus reposiciones de <strong>1 sola fecha fuera del horario habitual</strong> desde <strong>Seguimiento → Mi Asistencia Docente</strong>. Dirección, Coordinación Académica, Coordinación de Área o Asistente Administrativo las autorizan aquí.</p>
                        </div>
                        @if(($pendingMakeupCount ?? 0) > 0)
                            <span class="cecap-badge bg-amber-200 text-amber-950">{{ $pendingMakeupCount }} pendiente(s) de autorización</span>
                        @endif
                    </div>
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-amber-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="py-2 pr-3">Fecha Reposición y Hora</th>
                                <th class="py-2 pr-3">Cohorte / Repone</th>
                                <th class="py-2 pr-3">Aula / Profesora</th>
                                <th class="py-2 pr-3">Estado / Motivo</th>
                                @if($canApproveMakeup || $canManageSchedules)
                                    <th class="py-2">Acción</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-amber-100">
                            @forelse($makeupSchedules as $mk)
                                <tr wire:key="makeup-row-{{ $mk->id }}" class="{{ $mk->approval_status === 'pendiente' ? 'bg-amber-50/90' : '' }}">
                                    <td class="py-2.5 pr-3">
                                        <span class="cecap-badge bg-amber-100 text-amber-950">{{ $mk->formatted_slot }}</span>
                                    </td>
                                    <td class="py-2.5 pr-3">
                                        <div class="font-semibold text-slate-900">{{ $mk->edition?->name }}</div>
                                        <div class="text-[11px] text-amber-900">Repone clase del: <strong>{{ $mk->replaces_date?->format('d/m/Y') ?? '—' }}</strong></div>
                                    </td>
                                    <td class="py-2.5 pr-3 text-xs">
                                        <div class="font-semibold text-slate-800">{{ $mk->classroom?->name ?? 'Virtual' }}</div>
                                        <div class="text-slate-600">{{ $mk->teacher?->name ?? '—' }}</div>
                                    </td>
                                    <td class="py-2.5 pr-3 text-xs space-y-1">
                                        @if($mk->approval_status === 'pendiente')
                                            <span class="cecap-badge bg-amber-200 text-amber-950">⏳ Pendiente de Autorización</span>
                                        @elseif($mk->approval_status === 'rechazada')
                                            <span class="cecap-badge bg-rose-100 text-rose-900">✕ Rechazada</span>
                                            @if($mk->approval_notes)
                                                <div class="text-[11px] text-rose-800">Motivo rechazo: {{ $mk->approval_notes }}</div>
                                            @endif
                                        @else
                                            <span class="cecap-badge bg-emerald-100 text-emerald-900">✓ Autorizada</span>
                                            @if($mk->approver)
                                                <div class="text-[11px] text-slate-500">Por: {{ $mk->approver->name }}</div>
                                            @endif
                                        @endif
                                        <div class="text-slate-700">{{ $mk->makeup_reason ?: '—' }}</div>
                                    </td>
                                    @if($canApproveMakeup || $canManageSchedules)
                                        <td class="py-2.5">
                                            <div class="flex flex-wrap gap-1.5">
                                                @if($mk->approval_status === 'pendiente' && $canApproveMakeup)
                                                    <button type="button" wire:click="approveMakeupSchedule({{ $mk->id }})" class="inline-flex min-h-8 items-center justify-center rounded-xl bg-emerald-700 px-2.5 py-1 text-xs font-bold text-white hover:bg-emerald-800 cursor-pointer">
                                                        ✓ Autorizar
                                                    </button>
                                                    <button type="button" wire:click="startRejectMakeupSchedule({{ $mk->id }})" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-rose-300 bg-white px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                                                        Rechazar
                                                    </button>
                                                @elseif($mk->approval_status === 'aprobada' && $canManageSchedules)
                                                    <button type="button" wire:click="startDeleteSchedule({{ $mk->id }})" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-rose-300 bg-white px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                                                        Cancelar
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                                @if($rejectingMakeupId === $mk->id)
                                    <tr wire:key="makeup-reject-{{ $mk->id }}">
                                        <td colspan="{{ ($canApproveMakeup || $canManageSchedules) ? 5 : 4 }}" class="py-3 px-1">
                                            <form wire:submit="confirmRejectMakeupSchedule" class="rounded-2xl border-2 border-rose-400 bg-rose-50/80 p-4 space-y-3">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <h3 class="text-sm font-bold text-rose-950">Rechazar Solicitud de Reposición — {{ $mk->formatted_slot }}</h3>
                                                    <button type="button" wire:click="cancelRejectMakeupSchedule" class="cecap-btn-secondary !min-h-8 !px-3 !py-1 text-xs">Cerrar</button>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Motivo del rechazo *</label>
                                                    <input wire:model="makeup_reject_reason" type="text" required class="cecap-input" placeholder="Ej. El aula está reservada para actividad institucional; proponer otra fecha">
                                                    @error('makeup_reject_reason') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="flex flex-wrap gap-2">
                                                    <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-rose-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-rose-800 cursor-pointer">Confirmar Rechazo</button>
                                                    <button type="button" wire:click="cancelRejectMakeupSchedule" class="cecap-btn-secondary text-xs sm:text-sm">Volver</button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                                @if($deletingScheduleId === $mk->id)
                                    <tr wire:key="makeup-delete-{{ $mk->id }}">
                                        <td colspan="{{ ($canApproveMakeup || $canManageSchedules) ? 5 : 4 }}" class="py-3 px-1">
                                            <form wire:submit="confirmDeleteSchedule" class="rounded-2xl border-2 border-rose-400 bg-rose-50/80 p-4 space-y-3">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div>
                                                        <h3 class="text-sm font-bold text-rose-950">Cancelar Reposición — {{ $mk->formatted_slot }}</h3>
                                                        <p class="text-xs text-rose-900">Se liberará inmediatamente el aula y la profesora para esa fecha (traza preservada en auditoría).</p>
                                                    </div>
                                                    <button type="button" wire:click="cancelDeleteSchedule" class="cecap-btn-secondary !min-h-8 !px-3 !py-1 text-xs">Cerrar</button>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Motivo de cancelación (opcional)</label>
                                                    <input wire:model="schedule_delete_reason" type="text" class="cecap-input" placeholder="Ej. Reprogramada a otra fecha">
                                                </div>
                                                <div class="flex flex-wrap gap-2">
                                                    <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-rose-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-rose-800 cursor-pointer">Confirmar Cancelación</button>
                                                    <button type="button" wire:click="cancelDeleteSchedule" class="cecap-btn-secondary text-xs sm:text-sm">Volver</button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr><td colspan="{{ ($canApproveMakeup || $canManageSchedules) ? 5 : 4 }}" class="py-5 text-center text-xs text-slate-500">No hay clases de reposición solicitadas ni programadas actualmente.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB: AULAS --}}
    @if($tab === 'classrooms')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            @if(auth()->user()->hasEffectivePermission('academico.manage'))
                <form wire:submit="createClassroom" class="cecap-card space-y-4">
                    <h2 class="text-base font-bold text-brand-950">Nueva Aula / Laboratorio</h2>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Código *</label>
                        <input wire:model="room_code" type="text" required class="cecap-input" placeholder="AULA-101">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nombre *</label>
                        <input wire:model="room_name" type="text" required class="cecap-input" placeholder="Laboratorio de Cómputo">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Capacidad *</label>
                        <input wire:model="room_capacity" type="number" min="1" required class="cecap-input">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Ubicación</label>
                        <input wire:model="room_location" type="text" class="cecap-input">
                    </div>
                    <button type="submit" class="cecap-btn-primary w-full">Guardar Aula</button>
                </form>
            @endif
            <div class="cecap-card lg:col-span-2 overflow-x-auto">
                <h2 class="text-base font-bold text-slate-900 mb-3">Aulas Disponibles</h2>
                <table class="w-full text-sm text-left">
                    <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr><th class="py-2 pr-3">Código</th><th class="py-2 pr-3">Aula</th><th class="py-2 pr-3">Capacidad</th><th class="py-2">Ubicación</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($classrooms as $r)
                            <tr>
                                <td class="py-2.5 pr-3 font-mono text-xs font-bold">{{ $r->code }}</td>
                                <td class="py-2.5 pr-3 font-semibold">{{ $r->name }}</td>
                                <td class="py-2.5 pr-3">{{ $r->capacity }}</td>
                                <td class="py-2.5 text-xs">{{ $r->location ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-slate-500">Sin aulas registradas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
