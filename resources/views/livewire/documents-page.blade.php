<div class="space-y-6">
    @if($feedback)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">{{ $feedback }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc pl-4 space-y-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Centro Oficial de Descarga de Manuales EMGB Campus v3.0 (PDF + Word Editable .docx) --}}
    <div class="cecap-card space-y-5 border-2 border-brand-200 bg-gradient-to-b from-white to-brand-50/30">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
            <div class="space-y-1">
                <div class="inline-flex items-center gap-2">
                    <span class="cecap-badge bg-brand-900 text-white">EMGB Campus v3.0</span>
                    <span class="cecap-badge bg-emerald-100 text-emerald-900">{{ $totalManualsCount }} {{ $totalManualsCount === 1 ? 'manual disponible' : 'manuales disponibles' }}</span>
                </div>
                <h2 class="text-lg font-extrabold text-brand-950">Manuales Oficiales del Sistema (PDF y Word Editable .docx)</h2>
                <p class="text-xs text-slate-600">
                    Descargue cada manual en formato <strong>PDF listo para imprimir</strong> o en archivo <strong>Word editable (.docx)</strong> compatible con Microsoft Word, Google Docs y LibreOffice Writer.
                </p>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                <a
                    href="{{ route('documentos.manuales.zip', [], false) }}"
                    data-blob-download="{{ route('documentos.manuales.zip', [], false) }}"
                    data-download-filename="{{ $isStudentOnly ? 'EMGB_Campus_Manual_Alumnas_PDF_y_Word_v3.zip' : 'EMGB_Campus_Manuales_Oficiales_PDF_y_Word_v3.zip' }}"
                    class="cecap-btn-primary !min-h-10 !px-4 text-xs"
                >
                    Descargar {{ $isStudentOnly ? 'Manual (.zip · PDF + Word)' : "Todos los Manuales (.zip · {$totalManualsCount} PDF + {$totalManualsCount} Word)" }}
                </a>
            </div>
        </div>

        @if(count($systemManuals) > 0)
            <div class="space-y-3">
                <h3 class="text-sm font-extrabold uppercase tracking-wide text-brand-900">
                    {{ count($systemManuals) > 1 ? '1. Manuales Técnicos, Despliegue, Pruebas y Usuario General ('.count($systemManuals).')' : '1. Manual General de Usuario ('.count($systemManuals).')' }}
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($systemManuals as $manual)
                        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm flex flex-col justify-between gap-3">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="cecap-badge bg-brand-100 text-brand-900 font-mono">{{ $manual['code'] }}</span>
                                    <span class="text-[11px] font-semibold text-slate-500">{{ $manual['roles_hint'] }}</span>
                                </div>
                                <div class="font-bold text-sm text-slate-900">{{ $manual['title'] }}</div>
                                <p class="text-xs text-slate-600 leading-relaxed">{{ $manual['description'] }}</p>
                            </div>
                            <div class="flex flex-wrap gap-1.5 pt-2 border-t border-slate-100">
                                <button
                                    type="button"
                                    data-pdf-modal-url="{{ route('documentos.manuales.pdf', ['slug' => $manual['slug']], false) }}"
                                    data-pdf-modal-title="{{ $manual['code'] }} — {{ $manual['title'] }}"
                                    class="cecap-btn-secondary !min-h-8 !px-2.5 text-xs"
                                >Ver PDF</button>
                                <a
                                    href="{{ route('documentos.manuales.pdf', ['slug' => $manual['slug'], 'descargar' => 1], false) }}"
                                    data-blob-download="{{ route('documentos.manuales.pdf', ['slug' => $manual['slug'], 'descargar' => 1], false) }}"
                                    data-download-filename="{{ $manual['filename_base'] }}.pdf"
                                    class="cecap-btn-primary !min-h-8 !px-3 text-xs"
                                >
                                    Descargar PDF
                                </a>
                                <a
                                    href="{{ route('documentos.manuales.docx', ['slug' => $manual['slug']], false) }}"
                                    data-blob-download="{{ route('documentos.manuales.docx', ['slug' => $manual['slug']], false) }}"
                                    data-download-filename="{{ $manual['filename_base'] }}.docx"
                                    class="inline-flex min-h-8 items-center justify-center rounded-xl border border-blue-300 bg-blue-50 px-3 py-1 text-xs font-bold text-blue-900 hover:bg-blue-100"
                                >
                                    Word Editable (.docx)
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if(count($roleManuals) > 0)
            <div class="space-y-3">
                <h3 class="text-sm font-extrabold uppercase tracking-wide text-brand-900">
                    {{ count($systemManuals) > 0 ? '2. Manuales Operativos por Rol' : 'Manual de la Alumna y Portal de Inscripción' }} ({{ count($roleManuals) }})
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach($roleManuals as $manual)
                        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm flex flex-col justify-between gap-3">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="cecap-badge bg-emerald-100 text-emerald-900 font-mono">{{ $manual['code'] }}</span>
                                    <span class="text-[11px] font-semibold text-slate-500">{{ $manual['roles_hint'] }}</span>
                                </div>
                                <div class="font-bold text-sm text-slate-900">{{ $manual['title'] }}</div>
                                <p class="text-xs text-slate-600 leading-relaxed">{{ $manual['description'] }}</p>
                            </div>
                            <div class="flex flex-wrap gap-1.5 pt-2 border-t border-slate-100">
                                <button
                                    type="button"
                                    data-pdf-modal-url="{{ route('documentos.manuales.pdf', ['slug' => $manual['slug']], false) }}"
                                    data-pdf-modal-title="{{ $manual['code'] }} — {{ $manual['title'] }}"
                                    class="cecap-btn-secondary !min-h-8 !px-2.5 text-xs"
                                >Ver PDF</button>
                                <a
                                    href="{{ route('documentos.manuales.pdf', ['slug' => $manual['slug'], 'descargar' => 1], false) }}"
                                    data-blob-download="{{ route('documentos.manuales.pdf', ['slug' => $manual['slug'], 'descargar' => 1], false) }}"
                                    data-download-filename="{{ $manual['filename_base'] }}.pdf"
                                    class="cecap-btn-primary !min-h-8 !px-3 text-xs"
                                >
                                    PDF
                                </a>
                                <a
                                    href="{{ route('documentos.manuales.docx', ['slug' => $manual['slug']], false) }}"
                                    data-blob-download="{{ route('documentos.manuales.docx', ['slug' => $manual['slug']], false) }}"
                                    data-download-filename="{{ $manual['filename_base'] }}.docx"
                                    class="inline-flex min-h-8 items-center justify-center rounded-xl border border-blue-300 bg-blue-50 px-3 py-1 text-xs font-bold text-blue-900 hover:bg-blue-100"
                                >
                                    Word (.docx)
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @if(auth()->user()->hasEffectivePermission('documentos.manage'))
            <form wire:submit="createDocument" class="cecap-card space-y-3">
                <h2 class="text-base font-bold text-brand-950">Archivar Documento Institucional</h2>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Título *</label>
                    <input wire:model="title" type="text" required class="cecap-input" placeholder="Reglamento Estudiantil 2026">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Categoría *</label>
                    <select wire:model="category" class="cecap-input">
                        @foreach($categories as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Visibilidad *</label>
                    <select wire:model="visibility" class="cecap-input">
                        <option value="interno">Interno (Colaboradores)</option>
                        <option value="alumnas">Alumnas y Colaboradores</option>
                        <option value="publico">Público</option>
                        <option value="direccion">Solo Dirección</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Descripción</label>
                    <textarea wire:model="description" rows="2" class="cecap-input"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Archivo (PDF/JPG/PNG/WebP máx 250MB) *</label>
                    <input wire:model="file" type="file" required accept=".pdf,.jpg,.jpeg,.png,.webp" class="cecap-input">
                </div>
                <button type="submit" class="cecap-btn-primary w-full">Subir al Repositorio Privado</button>
            </form>
        @endif

        <div class="cecap-card lg:col-span-2 space-y-4">
            <h2 class="text-base font-bold text-slate-900">Repositorio Documental Versionado (Sin Borrado Físico)</h2>

            <div class="divide-y divide-slate-100">
                @forelse($documents as $doc)
                    <div wire:key="doc-row-{{ $doc->id }}" class="py-3 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="font-bold text-slate-900">{{ $doc->code }} — {{ $doc->title }} <span class="cecap-badge bg-brand-100 text-brand-900 ml-1">v{{ $doc->current_version }}</span></div>
                                <div class="text-xs text-slate-500">
                                    {{ $categories[$doc->category] ?? $doc->category }} · Visibilidad: {{ $doc->visibility }} · Estado: {{ strtoupper($doc->status) }}
                                    @if($doc->currentAttachment)
                                        · SHA-256: <span class="font-mono">{{ substr($doc->currentAttachment->sha256, 0, 12) }}…</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                @if($doc->currentAttachment)
                                    <a href="{{ route('attachments.download', $doc->currentAttachment->uuid) }}" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">Descargar</a>
                                @endif
                                @if(auth()->user()->hasEffectivePermission('documentos.manage') && $doc->status === 'vigente')
                                    <button type="button" wire:click="startNewVersion({{ $doc->id }})" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">Nueva Versión</button>
                                    <button type="button" wire:click="archiveDocument({{ $doc->id }})" class="cecap-btn-secondary !min-h-9 !px-3 text-xs text-amber-700">Archivar</button>
                                @endif
                            </div>
                        </div>

                        @if($versioningDocId === $doc->id)
                            <form wire:submit="uploadNewVersion" class="rounded-xl border-2 border-brand-700 bg-brand-50/70 p-4 space-y-3">
                                <div class="font-bold text-sm text-brand-950">Cargar Nueva Versión para {{ $doc->code }} (la versión anterior se conserva íntegra)</div>
                                <input wire:model="new_version_file" type="file" required accept=".pdf,.jpg,.jpeg,.png,.webp" class="cecap-input">
                                <div class="flex flex-wrap gap-2">
                                    <button type="submit" class="cecap-btn-primary !min-h-9 text-xs">Guardar Nueva Versión</button>
                                    <button type="button" wire:click="cancelNewVersion" class="cecap-btn-secondary !min-h-9 text-xs">Cancelar</button>
                                </div>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-slate-500">Sin documentos archivados.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
