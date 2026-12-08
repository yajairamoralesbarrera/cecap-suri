<div class="space-y-6">
    @if($feedback)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">{{ $feedback }}</div>
    @endif
    @if($issuedTempPassword)
        <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-bold text-amber-950">{{ $issuedTempPassword }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc pl-4 space-y-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="flex flex-wrap gap-2">
        <button type="button" wire:click="setTab('kpis')" class="{{ $tab === 'kpis' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">1. Tablero y CSV BOM</button>
        <button type="button" wire:click="setTab('users')" class="{{ $tab === 'users' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">2. Usuarios y 8 Roles ({{ $users->count() }})</button>
        <button type="button" wire:click="setTab('audit')" class="{{ $tab === 'audit' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">3. Auditoría Inmutable</button>
        <button type="button" wire:click="setTab('picklists')" class="{{ $tab === 'picklists' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">4. Picklists CR</button>
        <button type="button" wire:click="setTab('settings')" class="{{ $tab === 'settings' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">5. Configuración e Inscripción</button>
    </div>

    {{-- TAB 1: KPIs Y CSV UTF-8 BOM --}}
    @if($tab === 'kpis')
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="cecap-card"><div class="text-xs uppercase font-semibold text-slate-500">Alumnas</div><div class="mt-1 text-2xl font-bold text-brand-950">{{ $kpis['students'] }}</div></div>
            <div class="cecap-card"><div class="text-xs uppercase font-semibold text-slate-500">Matrículas Confirmadas</div><div class="mt-1 text-2xl font-bold text-emerald-700">{{ $kpis['enrollments_confirmed'] }}</div></div>
            <div class="cecap-card"><div class="text-xs uppercase font-semibold text-slate-500">Preinscritas / Docs Pendientes</div><div class="mt-1 text-2xl font-bold text-accent-600">{{ $kpis['enrollments_pending'] }}</div></div>
            <div class="cecap-card"><div class="text-xs uppercase font-semibold text-slate-500">Recaudación Acumulada</div><div class="mt-1 text-2xl font-bold text-brand-900">₡{{ number_format($kpis['total_collected'], 2) }}</div></div>
            <div class="cecap-card"><div class="text-xs uppercase font-semibold text-slate-500">Cartera por Cobrar</div><div class="mt-1 text-2xl font-bold text-rose-700">₡{{ number_format($kpis['pending_receivables'], 2) }}</div></div>
            <div class="cecap-card"><div class="text-xs uppercase font-semibold text-slate-500">Graduadas</div><div class="mt-1 text-2xl font-bold text-brand-800">{{ $kpis['graduations'] }}</div></div>
        </div>

        @if(auth()->user()->hasEffectivePermission('direccion.exports.csv'))
            <div class="cecap-card space-y-3">
                <h2 class="text-base font-bold text-slate-900">Exportaciones Oficiales CSV UTF-8 BOM (Excel Costa Rica)</h2>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('direccion.export', 'students') }}" class="cecap-btn-secondary text-xs">Alumnas CSV</a>
                    <a href="{{ route('direccion.export', 'enrollments') }}" class="cecap-btn-secondary text-xs">Matrículas CSV</a>
                    <a href="{{ route('direccion.export', 'payments') }}" class="cecap-btn-secondary text-xs">Recibos Caja CSV</a>
                    <a href="{{ route('direccion.export', 'staff_payments') }}" class="cecap-btn-secondary text-xs">Pagos Colaboradores CSV</a>
                    <a href="{{ route('direccion.export', 'audit_logs') }}" class="cecap-btn-secondary text-xs">Auditoría CSV</a>
                </div>
            </div>
        @endif
    @endif

    {{-- TAB 2: USUARIOS, 8 ROLES, PERMISOS POR PERSONA Y CLONACIÓN SEGURA --}}
    @if($tab === 'users')
        <div class="cecap-card space-y-3">
            <h2 class="text-base font-bold text-brand-950">Catálogo Oficial de los 8 Roles de Gobernanza</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                @foreach($rolesCatalog as $roleKey => $meta)
                    <div class="rounded-xl border p-3 {{ $meta['is_critical'] ? 'border-brand-300 bg-brand-50/70' : 'border-slate-200 bg-slate-50' }}">
                        <div class="font-bold text-slate-900">{{ $meta['label'] }} <span class="font-mono text-[10px] text-slate-500">({{ $roleKey }})</span></div>
                        <p class="mt-1 text-slate-600">{{ $meta['description'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        @if(auth()->user()->hasEffectivePermission('direccion.users.manage'))
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <form wire:submit="createUser" class="cecap-card space-y-3">
                    <h2 class="text-base font-bold text-brand-950">Crear Usuario (must_change_password = true)</h2>
                    <p class="text-xs text-slate-600">Todo rol distinto a <strong>Super Administrador</strong> requiere que la persona esté registrada primero en <a href="{{ route('personal') }}" class="font-semibold text-brand-800 underline">Colaboradores</a>.</p>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Seleccionar desde Colaboradores (autollenar)</label>
                        <select wire:model.live="new_user_staff_id" class="cecap-input">
                            <option value="">-- Seleccione colaborador(a) o digite Super Admin --</option>
                            @foreach($collaborators as $col)
                                <option value="{{ $col->id }}">{{ $col->full_name }} ({{ $col->identification_number }} · {{ $col->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input wire:model="new_user_name" type="text" required class="cecap-input" placeholder="Nombre completo *">
                        <input wire:model="new_user_email" type="email" required class="cecap-input" placeholder="Correo (@proyectosuri.org) *">
                        <input wire:model="new_user_recovery_email" type="email" class="cecap-input sm:col-span-2" placeholder="Correo de recuperación personal (ej. nombre@gmail.com)">
                        <input wire:model="new_user_id_num" type="text" required class="cecap-input" placeholder="Cédula / DIMEX *">
                        <input wire:model="new_user_phone" type="tel" required class="cecap-input" placeholder="Teléfono *">
                        <div class="relative sm:col-span-2">
                            <input id="new_user_password" wire:model="new_user_password" type="password" required class="cecap-input pr-12" placeholder="Contraseña temporal inicial (CeCap1234*) *">
                            @include('partials.password-toggle', ['target' => 'new_user_password'])
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <div class="text-xs font-bold uppercase text-slate-600">Roles (Multirrol soportado, ej. Profesora + Alumna)</div>
                        <div class="grid grid-cols-2 gap-1.5 text-xs">
                            @foreach($rolesCatalog as $rk => $rm)
                                @if($rk !== 'super_admin' || $isSuperAdmin)
                                    <label class="inline-flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" wire:model.live="new_user_roles" value="{{ $rk }}" class="h-4 w-4 rounded text-brand-900">
                                        <span>{{ $rm['label'] }}</span>
                                    </label>
                                @endif
                            @endforeach
                        </div>
                    </div>
                    @if(in_array('coordinador_categoria', $new_user_roles, true))
                        <div class="rounded-xl border border-brand-200 bg-brand-50/70 p-3 space-y-2 text-xs">
                            <div class="font-bold text-brand-950">Categorías asignadas (Coordinador de Área / Categoría)</div>
                            @if($categories->isEmpty())
                                <p class="text-amber-900">Aún no hay categorías académicas creadas en la base limpia. Puede crear una aquí mismo o en <a href="{{ route('academico') }}" class="font-bold underline">Académico → Categorías</a>:</p>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <input wire:model="quick_cat_code" type="text" class="cecap-input !min-h-9 !py-1 text-xs" placeholder="Código (ej. CAT-GASTRO)">
                                    <input wire:model="quick_cat_name" type="text" class="cecap-input !min-h-9 !py-1 text-xs" placeholder="Nombre categoría">
                                    <button type="button" wire:click="createQuickCategory" class="cecap-btn-secondary !min-h-9 !py-1 text-xs">+ Crear categoría</button>
                                </div>
                            @else
                                <div class="flex flex-wrap gap-3">
                                    @foreach($categories as $cat)
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" wire:model="new_user_categories" value="{{ $cat->id }}" class="h-4 w-4 rounded text-brand-900"> {{ $cat->name }}</label>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif
                    <button type="submit" class="cecap-btn-primary w-full">Crear Usuario</button>
                </form>

                <form wire:submit="cloneUserPermissions" class="cecap-card space-y-3 border-accent-500/40">
                    <h2 class="text-base font-bold text-brand-950">Clonación Segura de Permisos (Exige Datos Personales Nuevos)</h2>
                    <select wire:model="clone_source_user_id" required class="cecap-input">
                        <option value="">-- Usuario modelo a clonar --</option>
                        @foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role_labels }})</option>@endforeach
                    </select>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Seleccionar persona desde Colaboradores (autollenar)</label>
                        <select wire:model.live="clone_staff_id" class="cecap-input">
                            <option value="">-- Seleccione colaborador(a) registrado(a) --</option>
                            @foreach($collaborators as $col)
                                <option value="{{ $col->id }}">{{ $col->full_name }} ({{ $col->identification_number }} · {{ $col->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input wire:model="clone_name" type="text" required class="cecap-input" placeholder="Nombre persona nueva *">
                        <input wire:model="clone_email" type="email" required class="cecap-input" placeholder="Correo nuevo (@proyectosuri.org) *">
                        <input wire:model="clone_id_num" type="text" required class="cecap-input" placeholder="Cédula/DIMEX nueva *">
                        <input wire:model="clone_phone" type="tel" required class="cecap-input" placeholder="Teléfono nuevo *">
                        <div class="relative sm:col-span-2">
                            <input id="clone_temp_password" wire:model="clone_temp_password" type="password" required class="cecap-input pr-12" placeholder="Contraseña temporal inicial *">
                            @include('partials.password-toggle', ['target' => 'clone_temp_password'])
                        </div>
                    </div>
                    <button type="submit" class="cecap-btn-accent w-full">Clonar Roles y Permisos al Nuevo Usuario</button>
                </form>
            </div>
        @endif

        <div class="cecap-card overflow-x-auto">
            <h2 class="text-base font-bold text-slate-900 mb-3">Usuarios de la Plataforma</h2>
            <table class="w-full text-sm text-left">
                <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr><th class="py-2 pr-3">Usuario</th><th class="py-2 pr-3">Roles / Modo</th><th class="py-2 pr-3">Estado</th><th class="py-2">Acciones</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                        <tr wire:key="user-row-{{ $u->id }}" class="{{ $editingUserId === $u->id ? 'bg-slate-50/80' : '' }}">
                            <td class="py-2.5 pr-3 font-semibold">
                                {{ $u->name }}
                                <div class="text-xs text-slate-500">{{ $u->email }} · {{ $u->identification_number }}</div>
                                @if($u->recovery_email)
                                    <div class="text-[11px] font-normal text-emerald-700">Recuperación: {{ $u->recovery_email }}</div>
                                @endif
                            </td>
                            <td class="py-2.5 pr-3 text-xs">
                                <div class="font-semibold">{{ $u->role_labels }}</div>
                                <div class="text-slate-500">{{ $u->uses_custom_permissions ? 'Permisos personalizados' : 'Permisos base del cargo' }}</div>
                                @if($u->hasRole('coordinador_categoria'))
                                    <div class="mt-1">
                                        @if($u->academicCategories->isNotEmpty())
                                            <span class="cecap-badge bg-brand-100 text-brand-950">Categorías: {{ $u->academicCategories->pluck('name')->implode(', ') }}</span>
                                        @else
                                            <span class="cecap-badge bg-amber-100 text-amber-900">Sin categoría asignada (pulsar Accesos)</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="py-2.5 pr-3">
                                <span class="cecap-badge {{ $u->is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-rose-100 text-rose-800' }}">{{ $u->is_active ? 'ACTIVO' : 'INACTIVO' }}</span>
                                <div class="mt-1">
                                    @if($u->mfa_confirmed_at)
                                        <span class="cecap-badge bg-brand-100 text-brand-900">MFA Activo ✓</span>
                                    @elseif(($u->mfa_policy ?? 'heredar_rol') === 'exento')
                                        <span class="cecap-badge bg-slate-100 text-slate-600">MFA Exento</span>
                                    @elseif(($u->mfa_policy ?? 'heredar_rol') === 'obligatorio')
                                        <span class="cecap-badge bg-amber-100 text-amber-900">MFA Obligatorio</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-2.5">
                                <div class="flex flex-wrap gap-1.5">
                                    <button type="button" wire:click="editUserAccess({{ $u->id }})" class="cecap-btn-secondary !min-h-9 !px-2.5 text-xs">Editar / Accesos</button>
                                    <button type="button" wire:click="applyBasePermissions({{ $u->id }})" class="cecap-btn-secondary !min-h-9 !px-2.5 text-xs">Aplicar permisos base</button>
                                    <button type="button" wire:click="issueTempPassword({{ $u->id }})" class="inline-flex min-h-9 items-center rounded-xl border border-amber-300 bg-amber-50 px-2.5 text-xs font-semibold text-amber-950 hover:bg-amber-100 cursor-pointer">Restablecer clave (CeCap1234*)</button>
                                    @if($u->mfa_confirmed_at || $u->mfa_secret)
                                        @if(!$u->hasRole('super_admin') || $isSuperAdmin)
                                            <button type="button" wire:click="resetUserMfa({{ $u->id }})" class="inline-flex min-h-9 items-center rounded-xl border border-blue-300 bg-blue-50 px-2.5 text-xs font-semibold text-blue-950 hover:bg-blue-100 cursor-pointer">Restablecer MFA</button>
                                        @endif
                                    @endif
                                    <button type="button" wire:click="toggleUserActive({{ $u->id }})" class="cecap-btn-secondary !min-h-9 !px-2.5 text-xs">{{ $u->is_active ? 'Inactivar' : 'Reactivar' }}</button>
                                </div>
                            </td>
                        </tr>
                        @if($editingUserId === $u->id)
                            <tr wire:key="user-access-{{ $u->id }}">
                                <td colspan="4" class="py-3 px-1">
                                    <div class="rounded-2xl border-2 border-brand-700 bg-brand-50/60 p-4 space-y-4">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <h3 class="text-sm sm:text-base font-bold text-brand-950">Editar Usuario, Roles, MFA y Permisos — {{ $u->name }}</h3>
                                                <p class="text-xs text-slate-600">Actualiza datos de acceso (nombre, correo @proyectosuri.org, correo de recuperación, cédula, teléfono), política MFA, roles, categorías y permisos (cambio auditado).</p>
                                            </div>
                                            <button type="button" wire:click="cancelEditUserAccess" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">Cancelar</button>
                                        </div>

                                        <div class="rounded-xl border border-brand-200 bg-white p-3.5 space-y-3">
                                            <div class="text-xs font-bold uppercase tracking-wide text-brand-900">Datos del Usuario y Política MFA (2FA)</div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre completo *</label>
                                                    <input wire:model="edit_name" type="text" required class="cecap-input">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Correo de acceso *</label>
                                                    <input wire:model="edit_email" type="email" required class="cecap-input" placeholder="nombre@proyectosuri.org">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Correo de recuperación</label>
                                                    <input wire:model="edit_recovery_email" type="email" class="cecap-input" placeholder="personal@gmail.com">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Cédula / DIMEX</label>
                                                    <input wire:model="edit_id_num" type="text" class="cecap-input">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Teléfono</label>
                                                    <input wire:model="edit_phone" type="tel" class="cecap-input">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Política MFA (Verificación en Dos Pasos)</label>
                                                    <select wire:model="edit_mfa_policy" class="cecap-input">
                                                        <option value="heredar_rol">Heredar regla del rol (Tab 5)</option>
                                                        <option value="obligatorio">Obligatorio para esta persona</option>
                                                        <option value="exento">Exento de MFA para esta persona</option>
                                                    </select>
                                                </div>
                                            </div>
                                            @if($edit_linked_staff_id)
                                                <label class="inline-flex items-center gap-2 text-xs font-semibold text-emerald-900 cursor-pointer">
                                                    <input type="checkbox" wire:model="edit_sync_collaborator" class="h-4 w-4 rounded text-emerald-700">
                                                    <span>Sincronizar también el correo institucional, correo de recuperación y teléfono en su expediente de Colaboradores</span>
                                                </label>
                                            @endif
                                        </div>

                                        <div class="space-y-1.5">
                                            <div class="text-xs font-bold uppercase tracking-wide text-slate-700">Roles Asignados *</div>
                                            <div class="grid grid-cols-2 md:grid-cols-4 gap-2 text-xs">
                                                @foreach($rolesCatalog as $rk => $rm)
                                                    @if($rk !== 'super_admin' || $isSuperAdmin)
                                                        <label class="inline-flex items-center gap-2 cursor-pointer"><input type="checkbox" wire:model.live="edit_roles" value="{{ $rk }}" class="h-4 w-4 rounded"> {{ $rm['label'] }}</label>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-brand-950 cursor-pointer">
                                            <input type="checkbox" wire:model.live="edit_uses_custom" class="h-4 w-4 rounded">
                                            <span>Activar permisos personalizados por persona (uses_custom_permissions)</span>
                                        </label>
                                        @if($edit_uses_custom)
                                            <div class="grid grid-cols-2 md:grid-cols-4 gap-1.5 text-xs bg-white p-3 rounded-xl border border-slate-200 max-h-52 overflow-y-auto">
                                                @foreach($allPermissions as $perm)
                                                    @if($perm !== 'system.code.manage' || $isSuperAdmin)
                                                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" wire:model="edit_direct_permissions" value="{{ $perm }}" class="h-3.5 w-3.5 rounded"> {{ $perm }}</label>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif
                                        <div class="rounded-xl border border-brand-200 bg-white p-3 space-y-2 text-xs">
                                            <div class="font-bold text-brand-950">Categorías asignadas (Coordinador de Área / Categoría)</div>
                                            @if($categories->isEmpty())
                                                <p class="text-amber-900">Aún no existen categorías académicas. Cree una aquí mismo o desde <a href="{{ route('academico') }}" class="font-bold underline">Académico → Categorías</a>:</p>
                                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                                    <input wire:model="quick_cat_code" type="text" class="cecap-input !min-h-9 !py-1 text-xs" placeholder="Código (ej. CAT-GASTRO)">
                                                    <input wire:model="quick_cat_name" type="text" class="cecap-input !min-h-9 !py-1 text-xs" placeholder="Nombre categoría">
                                                    <button type="button" wire:click="createQuickCategory" class="cecap-btn-secondary !min-h-9 !py-1 text-xs">+ Crear categoría</button>
                                                </div>
                                            @else
                                                <div class="flex flex-wrap gap-3">
                                                    @foreach($categories as $cat)
                                                        <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" wire:model="edit_categories" value="{{ $cat->id }}" class="h-4 w-4 rounded text-brand-900"> {{ $cat->name }}</label>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Motivo del cambio (opcional para bitácora)</label>
                                            <input wire:model="edit_reason" type="text" class="cecap-input" placeholder="Ej. Corrección de correo institucional / cambio de rol">
                                        </div>
                                        <div class="flex flex-wrap gap-2">
                                            <button type="button" wire:click="saveUserAccess" class="cecap-btn-primary text-xs sm:text-sm">Guardar Usuario y Accesos</button>
                                            <button type="button" wire:click="cancelEditUserAccess" class="cecap-btn-secondary text-xs sm:text-sm">Cancelar</button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- TAB 3: AUDITORÍA INMUTABLE --}}
    @if($tab === 'audit')
        <div class="cecap-card space-y-4 overflow-x-auto">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-bold text-slate-900">Bitácora Inmutable (Append-Only PostgreSQL)</h2>
                <select wire:model.live="audit_module_filter" class="cecap-input w-56">
                    <option value="">Todos los módulos</option>
                    @foreach(['seguridad', 'academico', 'admisiones', 'seguimiento', 'finanzas', 'graduacion', 'personal', 'actividades', 'documentos', 'direccion'] as $mod)
                        <option value="{{ $mod }}">{{ ucfirst($mod) }}</option>
                    @endforeach
                </select>
            </div>
            <table class="w-full text-xs text-left">
                <thead class="border-b border-slate-200 uppercase text-slate-500">
                    <tr><th class="py-2 pr-3">Fecha</th><th class="py-2 pr-3">Actor</th><th class="py-2 pr-3">Módulo / Evento</th><th class="py-2">Motivo / Detalle</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($auditLogs as $log)
                        <tr>
                            <td class="py-2 pr-3 font-mono whitespace-nowrap">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="py-2 pr-3 font-semibold">{{ $log->actor_name }}</td>
                            <td class="py-2 pr-3"><span class="cecap-badge bg-slate-100 text-slate-800">{{ $log->module }}</span> <span class="font-mono">{{ $log->event }}</span></td>
                            <td class="py-2 text-slate-600">{{ $log->reason ?: json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-slate-500">Sin eventos registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    {{-- TAB 4: PICKLISTS CR --}}
    @if($tab === 'picklists')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <form wire:submit="addPicklistItem" class="cecap-card space-y-3">
                <h2 class="text-base font-bold text-brand-950">Agregar Opción de Picklist CR</h2>
                <select wire:model="pick_group" class="cecap-input">
                    <option value="education_level">Nivel Educativo</option>
                    <option value="id_type">Tipo de Identificación</option>
                    <option value="payment_method">Método de Pago</option>
                    <option value="grade_rectification_reason">Motivo Rectificación Nota</option>
                    <option value="enrollment_rejection_reason">Motivo de Rechazo de Admisión</option>
                    <option value="full_capacity_decision">Decisión por Cupo Máximo Alcanzado</option>
                    <option value="course_closure_reason">Motivo de Cierre de Cohorte / Curso</option>
                    <option value="dropout_reason">Motivo de Deserción de Alumna</option>
                    <option value="document_category">Categoría Documental</option>
                    <option value="workshop_type">Tipo de Taller</option>
                </select>
                <input wire:model="pick_code" type="text" required class="cecap-input" placeholder="codigo_unico">
                <input wire:model="pick_label" type="text" required class="cecap-input" placeholder="Etiqueta visible">
                <button type="submit" class="cecap-btn-primary w-full">Agregar al Catálogo</button>

                <div class="border-t border-slate-200 pt-3 text-xs text-slate-600">
                    <strong>División Territorial CR Activa:</strong>
                    @foreach($provinces as $prov)
                        <span class="inline-block mr-2">{{ $prov->name }} ({{ $prov->cantons_count }})</span>
                    @endforeach
                </div>
            </form>

            <div class="cecap-card lg:col-span-2 overflow-x-auto max-h-[520px]">
                <h2 class="text-base font-bold text-slate-900 mb-3">Catálogos Administrables (Sin Borrado Físico)</h2>
                <table class="w-full text-xs text-left">
                    <thead class="border-b border-slate-200 uppercase text-slate-500">
                        <tr><th class="py-2 pr-3">Grupo</th><th class="py-2 pr-3">Código</th><th class="py-2 pr-3">Etiqueta</th><th class="py-2">Estado</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($picklists as $pk)
                            <tr>
                                <td class="py-2 pr-3 font-mono">{{ $pk->group_key }}</td>
                                <td class="py-2 pr-3 font-mono">{{ $pk->code }}</td>
                                <td class="py-2 pr-3 font-semibold">{{ $pk->label }}</td>
                                <td class="py-2">
                                    <button type="button" wire:click="togglePicklistActive({{ $pk->id }})" class="cecap-badge cursor-pointer {{ $pk->is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $pk->is_active ? 'Activo' : 'Inactivo' }}
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 5: CONFIGURACIÓN INSTITUCIONAL, INSCRIPCIÓN EN LÍNEA, GÉNERO Y MÓDULOS GLOBALES --}}
    @if($tab === 'settings')
        <form wire:submit="saveSettings" class="cecap-card space-y-6">
            <h2 class="text-base font-bold text-brand-950">Tab 5 — Configuración Institucional, Parámetros de Inscripción y Módulos Globales</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div><label class="block text-sm font-semibold text-slate-700 mb-1">Nombre Institución *</label><input wire:model="set_institution_name" type="text" required class="cecap-input"></div>
                <div><label class="block text-sm font-semibold text-slate-700 mb-1">Nombre Corto PWA *</label><input wire:model="set_short_name" type="text" required class="cecap-input"></div>
                <div><label class="block text-sm font-semibold text-slate-700 mb-1">Plazo Provisional en Línea (días) *</label><input wire:model="set_provisional_days" type="number" min="1" max="60" required class="cecap-input"></div>
                <div><label class="block text-sm font-semibold text-slate-700 mb-1">Teléfono</label><input wire:model="set_phone" type="text" class="cecap-input"></div>
                <div><label class="block text-sm font-semibold text-slate-700 mb-1">Correo Institucional</label><input wire:model="set_email" type="email" class="cecap-input"></div>
                <div><label class="block text-sm font-semibold text-slate-700 mb-1">Prefijo Recibos</label><input wire:model="set_receipt_prefix" type="text" class="cecap-input"></div>
                <div class="md:col-span-3 rounded-xl border border-amber-300 bg-amber-50/80 p-4 space-y-3">
                    <div class="text-xs font-bold uppercase tracking-wide text-amber-950">Parámetros Financieros — Becas y Morosidad</div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-amber-950 mb-1">% Mínimo de Beca para Autorización de Dirección *</label>
                            <input wire:model="set_scholarship_approval_threshold" type="number" step="0.01" min="1" max="100" required class="cecap-input">
                            <p class="mt-1 text-[11px] text-amber-900">Becas ≥ este % (defecto <strong>80%</strong>) requieren autorización de Dirección.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-amber-950 mb-1">% de Recargo Único por Morosidad (Parametrizable) *</label>
                            <input wire:model="set_late_fee_percent" type="number" step="0.01" min="0" max="100" required class="cecap-input bg-white">
                            <p class="mt-1 text-[11px] text-amber-900">Porcentaje parametrizable que se aplica <strong>una sola vez</strong> sobre cada mensualidad vencida (defecto <strong>10%</strong>, 0% desactiva mora).</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-amber-950 mb-1">Día de Vencimiento de Mensualidad (1 al 28) *</label>
                            <input wire:model="set_monthly_due_day" type="number" min="1" max="28" required class="cecap-input bg-white">
                            <p class="mt-1 text-[11px] text-amber-900">Día límite de pago del mes en curso (defecto día <strong>15</strong>).</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 border-t border-amber-200 pt-3">
                        <div>
                            <label class="block text-xs font-bold text-amber-950 mb-1">Tarifa por Hora — Clase Técnica (Servicios Profesionales, CRC) *</label>
                            <input wire:model="set_prof_technical_hourly_rate" type="number" step="0.01" min="0" required class="cecap-input bg-white">
                            <p class="mt-1 text-[11px] text-amber-900">Costo parametrizable por hora de clase técnica para profesoras por Servicios Profesionales (puede personalizarse por contrato).</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-amber-950 mb-1">Tarifa Única por Sesión — Habilidades Blandas (Servicios Profesionales, CRC) *</label>
                            <input wire:model="set_prof_soft_skills_flat_rate" type="number" step="0.01" min="0" required class="cecap-input bg-white">
                            <p class="mt-1 text-[11px] text-amber-900">Tarifa única parametrizable por cada sesión de Habilidades Blandas impartida por Servicios Profesionales.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 border-t border-amber-200 pt-3">
                        <div>
                            <label class="block text-xs font-bold text-amber-950 mb-1">Costo Examen de Suficiencia — Inglés (CRC) *</label>
                            <input wire:model="set_english_exam_fee" type="number" step="0.01" min="0" required class="cecap-input bg-white">
                            <p class="mt-1 text-[11px] text-amber-900">Monto parametrizable mostrado en inscripción en línea para cursos que requieren convalidar Inglés.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-amber-950 mb-1">Costo Examen de Suficiencia — Computación (CRC) *</label>
                            <input wire:model="set_computing_exam_fee" type="number" step="0.01" min="0" required class="cecap-input bg-white">
                            <p class="mt-1 text-[11px] text-amber-900">Monto parametrizable mostrado en inscripción en línea para cursos que requieren convalidar Computación.</p>
                        </div>
                    </div>

                    <div class="border-t border-amber-200 pt-3 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="text-xs font-extrabold uppercase tracking-wide text-amber-950">Tabla Parametrizable de Estudio Socioeconómico (% de Beca Inmediato)</div>
                                <p class="text-[11px] text-amber-900">Evalúa el <strong>Ingreso Neto Mensual Disponible (Ingresos − Gastos)</strong> en `/inscripcion` para sugerir de inmediato el porcentaje de beca al que podría optar la aspirante.</p>
                            </div>
                            <button type="button" wire:click="addSocioeconomicBracketRow" class="cecap-btn-secondary !min-h-8 !px-3 text-xs bg-white">+ Agregar Tramo</button>
                        </div>
                        <div class="space-y-2">
                            @foreach($set_socioeconomic_brackets as $idx => $br)
                                <div wire:key="socio-br-{{ $idx }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end rounded-lg border border-amber-200 bg-white p-2.5">
                                    <div class="sm:col-span-4">
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Nombre del Tramo *</label>
                                        <input wire:model="set_socioeconomic_brackets.{{ $idx }}.label" type="text" required class="cecap-input text-xs">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Ingreso Neto Desde (₡) *</label>
                                        <input wire:model="set_socioeconomic_brackets.{{ $idx }}.min_net_income" type="number" step="0.01" min="0" required class="cecap-input text-xs">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Hasta (₡, vacío = sin tope)</label>
                                        <input wire:model="set_socioeconomic_brackets.{{ $idx }}.max_net_income" type="number" step="0.01" min="0" class="cecap-input text-xs" placeholder="Sin tope">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-[11px] font-semibold text-emerald-900 mb-0.5">% Beca Sugerido *</label>
                                        <input wire:model="set_socioeconomic_brackets.{{ $idx }}.scholarship_percent" type="number" step="0.5" min="0" max="100" required class="cecap-input text-xs font-bold">
                                    </div>
                                    <div class="sm:col-span-1 flex justify-end">
                                        <button type="button" wire:click="removeSocioeconomicBracketRow({{ $idx }})" class="cecap-btn-secondary !min-h-9 !px-2.5 text-xs" title="Quitar tramo">✕</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="md:col-span-3 rounded-xl border border-emerald-300 bg-emerald-50/70 p-4 space-y-4">
                    <div class="text-xs font-bold uppercase tracking-wide text-emerald-950">Graduación, Carta de Habilidades Blandas y Firmantes Oficiales (Directora / Coordinadora)</div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-emerald-950 mb-1">% Mínimo Asistencia — Carta Habilidades Blandas *</label>
                            <input wire:model="set_soft_skills_min_attendance" type="number" step="0.5" min="0" max="100" required class="cecap-input bg-white">
                            <p class="mt-1 text-[11px] text-emerald-900">Porcentaje mínimo de sesiones cursadas para emitir la Carta de Habilidades Blandas (defecto <strong>80%</strong>).</p>
                        </div>
                        <div class="md:col-span-2 flex items-center">
                            <label class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-emerald-950 cursor-pointer">
                                <input type="checkbox" wire:model="set_require_solvency" class="h-4 w-4 rounded text-brand-900">
                                <span>Exigir solvencia financiera para graduación (salvo excepción de Dirección)</span>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 border-t border-emerald-200 pt-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Directora (Usuario por Rol)</label>
                            <select wire:model="set_director_user_id" class="cecap-input bg-white">
                                <option value="">Automático (rol Dirección) o nombre manual</option>
                                @foreach($users->where('is_active', true) as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->roles->pluck('name')->implode(', ') ?: 'sin rol' }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre Manual Directora (si no usa usuario)</label>
                            <input wire:model="set_director_name" type="text" class="cecap-input bg-white" placeholder="Ej. Licda. Ana Morales">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Cargo Directora en Documentos</label>
                            <input wire:model="set_director_title" type="text" class="cecap-input bg-white" placeholder="Directora General">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 border-t border-emerald-200 pt-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Coordinadora Académica (Usuario por Rol)</label>
                            <select wire:model="set_academic_coordinator_user_id" class="cecap-input bg-white">
                                <option value="">Automático (rol Coordinación) o nombre manual</option>
                                @foreach($users->where('is_active', true) as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->roles->pluck('name')->implode(', ') ?: 'sin rol' }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre Manual Coordinadora General</label>
                            <input wire:model="set_academic_coordinator_name" type="text" class="cecap-input bg-white" placeholder="Opcional (o asignar por curso en Académico)">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Cargo Coordinadora en Documentos</label>
                            <input wire:model="set_academic_coordinator_title" type="text" class="cecap-input bg-white" placeholder="Coordinadora Académica">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 border-t border-emerald-200 pt-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Asistente Administrativo (Usuario por Rol)</label>
                            <select wire:model="set_administrative_assistant_user_id" class="cecap-input bg-white">
                                <option value="">Automático (Secretaría / Caja) o nombre manual</option>
                                @foreach($users->where('is_active', true) as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->roles->pluck('name')->implode(', ') ?: 'sin rol' }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre Manual Asistente Administrativo</label>
                            <input wire:model="set_administrative_assistant_name" type="text" class="cecap-input bg-white" placeholder="Opcional (para Cartas IMAS)">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Cargo Asistente en Cartas IMAS</label>
                            <input wire:model="set_administrative_assistant_title" type="text" class="cecap-input bg-white" placeholder="Asistente Administrativo">
                        </div>
                    </div>
                    <p class="text-[11px] text-emerald-900">La <strong>Carta de Habilidades Blandas</strong> la firman siempre la <strong>Directora</strong> y la <strong>Coordinadora Académica</strong>. La <strong>Carta Mensual IMAS</strong> puede firmarla la <strong>Directora</strong>, la <strong>Coordinadora Académica</strong> o el <strong>Asistente Administrativo</strong>. Las Actas y Diplomas los firman la <strong>Directora</strong> y la <strong>Coordinadora del Curso / Área</strong>.</p>
                </div>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Texto Parametrizable de Inscripción en Línea Provisional (7 días) *</label>
                    <textarea wire:model="set_online_notice" rows="3" required class="cecap-input"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Horario de Atención Presencial CeCap *</label>
                    <input wire:model="set_attention_hours" type="text" required class="cecap-input">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Mensaje Parametrizable de Parámetro de Género (/inscripcion) *</label>
                    <textarea wire:model="set_gender_policy_message" rows="2" required class="cecap-input"></textarea>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                <div class="text-sm font-bold text-slate-900">Activación / Desactivación Global de Módulos (institution_settings.enabled_modules)</div>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3 text-sm">
                    @foreach($modulesCatalog as $modKey => $modLabel)
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="set_enabled_modules.{{ $modKey }}" @disabled($modKey === 'direccion') class="h-4 w-4 rounded text-brand-900">
                            <span>{{ $modLabel }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="rounded-xl border-2 border-brand-200 bg-brand-50/40 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="text-sm font-bold text-brand-950">Verificación en Dos Pasos (MFA / 2FA — App Autenticadora)</div>
                        <p class="text-xs text-slate-600">Parametrizable por rol (asignado por Super Admin y Dirección). Por defecto viene activo en todos los roles internos operativos y desactivado en <strong>Super Administrador</strong> y <strong>Alumna</strong>.</p>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs sm:text-sm font-bold text-brand-950 cursor-pointer">
                        <input type="checkbox" wire:model="set_mfa_enabled" class="h-4 w-4 rounded text-brand-900">
                        <span>Habilitar MFA globalmente</span>
                    </label>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs sm:text-sm pt-1">
                    @foreach($rolesCatalog as $rk => $rm)
                        @php $lockedSuper = ($rk === 'super_admin' && ! $isSuperAdmin); @endphp
                        <label class="inline-flex items-center gap-2 {{ $lockedSuper ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer' }}">
                            <input type="checkbox" wire:model="set_mfa_required_roles.{{ $rk }}" @disabled($lockedSuper) class="h-4 w-4 rounded text-brand-900">
                            <span>{{ $rm['label'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            @if($canCodeManage)
                <div class="rounded-xl border border-brand-300 bg-brand-50 p-4 text-xs text-brand-950">
                    <strong>Panel Exclusivo Super Administrador (<code>system.code.manage</code>):</strong>
                    PostgreSQL 16 (<code>pgcrypto</code> + <code>btree_gist</code>), Livewire 4 <code>csp_safe=true</code>, Triggers <code>BEFORE DELETE</code> y append-only activos.
                </div>
            @endif

            <button type="submit" class="cecap-btn-primary">Guardar Configuración Institucional</button>
        </form>

        <div class="cecap-card space-y-4">
            <div>
                <h2 class="text-base font-bold text-brand-950">Calendario Parametrizable — Exámenes de Suficiencia (Inglés y Computación)</h2>
                <p class="text-xs text-slate-600">
                    Fije previamente con la profesora la fecha, horario y aula de cada examen. <strong>Regla anti-choque estricta:</strong> los exámenes de <strong>Inglés</strong> y <strong>Computación</strong> nunca pueden coincidir en el mismo día ni horario.
                </p>
            </div>

            <form wire:submit="saveProficiencyExamSession" class="rounded-xl border border-sky-200 bg-sky-50/60 p-4 space-y-3">
                <div class="text-xs font-bold uppercase tracking-wide text-sky-950">
                    {{ $editingExamSessionId ? 'Editar Fecha de Examen de Suficiencia' : '+ Programar Nueva Fecha de Examen de Suficiencia' }}
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Materia a Convalidar *</label>
                        <select wire:model="exam_subject_type" class="cecap-input bg-white">
                            <option value="ingles">Inglés</option>
                            <option value="computacion">Computación</option>
                        </select>
                        @error('exam_subject_type') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha Fijada con Profesora *</label>
                        <input wire:model="exam_date" type="date" required class="cecap-input bg-white">
                        @error('exam_date') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Hora Inicio *</label>
                        <input wire:model="exam_start_time" type="time" required class="cecap-input bg-white">
                        @error('exam_start_time') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Hora Fin *</label>
                        <input wire:model="exam_end_time" type="time" required class="cecap-input bg-white">
                        @error('exam_end_time') <div class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Profesora Aplicadora</label>
                        <select wire:model="exam_teacher_id" class="cecap-input bg-white">
                            <option value="">-- Por asignar --</option>
                            @foreach($teachers as $t)
                                <option value="{{ $t->id }}">{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Aula / Lugar</label>
                        <input wire:model="exam_location" type="text" class="cecap-input bg-white" placeholder="Laboratorio 1">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Costo Especial ₡ (vacío = tarifa global)</label>
                        <input wire:model="exam_fee_amount" type="number" step="0.01" min="0" class="cecap-input bg-white" placeholder="Usa tarifa global">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Cupo Máximo *</label>
                        <input wire:model="exam_max_capacity" type="number" min="1" max="500" required class="cecap-input bg-white">
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="inline-flex min-h-9 items-center justify-center rounded-xl bg-sky-700 px-4 py-1.5 text-xs font-bold text-white hover:bg-sky-800 cursor-pointer">
                        {{ $editingExamSessionId ? 'Actualizar Fecha de Examen' : 'Guardar Fecha de Examen' }}
                    </button>
                    @if($editingExamSessionId)
                        <button type="button" wire:click="cancelEditExamSession" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">Cancelar</button>
                    @endif
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm text-left">
                    <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="py-2 pr-3">Materia</th>
                            <th class="py-2 pr-3">Fecha y Horario</th>
                            <th class="py-2 pr-3">Profesora / Lugar</th>
                            <th class="py-2 pr-3">Costo</th>
                            <th class="py-2 pr-3">Estado</th>
                            <th class="py-2">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($examSessions as $es)
                            <tr wire:key="exam-sess-{{ $es->id }}">
                                <td class="py-2 pr-3">
                                    <span class="cecap-badge {{ $es->subject_type === 'ingles' ? 'bg-indigo-100 text-indigo-900' : 'bg-sky-100 text-sky-900' }}">
                                        {{ $es->subjectLabel() }}
                                    </span>
                                </td>
                                <td class="py-2 pr-3 font-mono text-xs font-bold">
                                    {{ $es->exam_date?->format('d/m/Y') }} · {{ $es->start_time }}–{{ $es->end_time }}
                                </td>
                                <td class="py-2 pr-3 text-xs">
                                    <div class="font-semibold">{{ $es->effectiveTeacherName() }}</div>
                                    <div class="text-slate-500">{{ $es->location ?: 'Sede CeCap' }}</div>
                                </td>
                                <td class="py-2 pr-3 text-xs font-bold">₡{{ number_format($es->effectiveFee(), 2) }}</td>
                                <td class="py-2 pr-3">
                                    <span class="cecap-badge {{ $es->is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $es->is_active ? 'Activa' : 'Inactiva' }}
                                    </span>
                                </td>
                                <td class="py-2">
                                    <div class="flex flex-wrap gap-1.5">
                                        <button type="button" wire:click="startEditExamSession({{ $es->id }})" class="cecap-btn-secondary !min-h-7 !px-2 text-[11px]">Editar</button>
                                        <button type="button" wire:click="toggleExamSessionActive({{ $es->id }})" class="cecap-btn-secondary !min-h-7 !px-2 text-[11px]">
                                            {{ $es->is_active ? 'Desactivar' : 'Activar' }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-4 text-center text-slate-500">Sin fechas de exámenes de suficiencia programadas todavía.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
