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
        <button type="button" wire:click="setTab('cashier')" class="{{ $tab === 'cashier' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Caja y Abonos</button>
        <button type="button" wire:click="setTab('scholarships')" class="{{ $tab === 'scholarships' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">
            Becas ({{ $scholarships->count() }})
            @if($pendingScholarshipsCount > 0)
                <span class="ml-1 rounded-full bg-amber-200 px-1.5 py-0.5 text-[11px] font-bold text-amber-950">{{ $pendingScholarshipsCount }} pend. Dirección</span>
            @endif
        </button>
        <button type="button" wire:click="setTab('payers')" class="{{ $tab === 'payers' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Pagadores / Patrocinantes ({{ $payers->count() }})</button>
        <button type="button" wire:click="setTab('receipts')" class="{{ $tab === 'receipts' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Recibos y Reversos ({{ $receipts->count() }})</button>
        <button type="button" wire:click="setTab('overdue')" class="{{ $tab === 'overdue' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Morosidad ({{ $overdueCharges->count() }})</button>
        <button type="button" wire:click="setTab('xero')" class="{{ $tab === 'xero' ? 'cecap-btn-primary' : 'cecap-btn-secondary' }}">Importar Xero</button>
    </div>

    {{-- TAB: CAJA --}}
    @if($tab === 'cashier')
        <div class="cecap-card space-y-4">
            <h2 class="text-base font-bold text-brand-950">Caja — Abonos Parciales y Múltiples (Emisión REC-YYYY-NNNNN)</h2>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Alumna *</label>
                    <select wire:model.live="pay_student_id" class="cecap-input">
                        <option value="">-- Seleccione alumna --</option>
                        @foreach($students as $st)<option value="{{ $st->id }}">{{ $st->full_name }} ({{ $st->identification_number }})</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Pagador / Patrocinante</label>
                    <select wire:model="pay_payer_id" class="cecap-input">
                        <option value="">Propia alumna</option>
                        @foreach($payers as $p)<option value="{{ $p->id }}">{{ $p->full_name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Método de Pago *</label>
                    <select wire:model="pay_method" class="cecap-input">
                        @foreach($paymentMethods as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Referencia / Comprobante</label>
                    <input wire:model="pay_reference" type="text" class="cecap-input" placeholder="N.° SINPE / Transferencia">
                </div>
            </div>

            @if($pay_student_id)
                @if($studentCharges->isNotEmpty())
                    <div class="rounded-xl border border-brand-200 bg-brand-50/70 p-3 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                        <div class="text-xs text-brand-950 space-y-0.5">
                            <div class="font-bold">Orden de prelación obligatorio: 1.º Matrícula → 2.º Mensualidad más antigua</div>
                            <div class="text-slate-600">Puedes digitar un monto total y distribuirlo automáticamente según prelación, o ajustar los abonos respetando el orden.</div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <input wire:model="pay_total_amount" type="number" step="0.01" min="0" class="cecap-input !min-h-9 w-44 text-xs" placeholder="Monto total (CRC)">
                            <button type="button" wire:click="distributeTotalAmount" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">Distribuir por Prelación</button>
                        </div>
                    </div>
                @endif

                <div class="overflow-x-auto" wire:key="student-charges-wrap-{{ $pay_student_id }}">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr><th class="py-2 pr-3">Orden / Concepto</th><th class="py-2 pr-3">Vence</th><th class="py-2 pr-3">Bruto</th><th class="py-2 pr-3">Beca</th><th class="py-2 pr-3">Mora</th><th class="py-2 pr-3">Saldo</th><th class="py-2">Abono a Aplicar (CRC)</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100" wire:key="student-charges-body-{{ $pay_student_id }}">
                            @forelse($studentCharges as $idx => $ch)
                                <tr wire:key="charge-row-{{ $pay_student_id }}-{{ $ch->id }}">
                                    <td class="py-2 pr-3 font-semibold">
                                        <span class="mr-1.5 inline-flex items-center rounded-md px-1.5 py-0.5 text-[10px] font-bold {{ $ch->charge_type === 'matricula' ? 'bg-brand-100 text-brand-900' : 'bg-slate-100 text-slate-700' }}">
                                            {{ $idx + 1 }}.º {{ $ch->charge_type === 'matricula' ? 'Matrícula' : 'Cuota' }}
                                        </span>
                                        {{ $ch->concept }}
                                    </td>
                                    <td class="py-2 pr-3 text-xs">{{ $ch->due_date?->format('d/m/Y') }}</td>
                                    <td class="py-2 pr-3">₡{{ number_format((float) $ch->gross_amount, 2) }}</td>
                                    <td class="py-2 pr-3 text-emerald-700">-₡{{ number_format((float) $ch->scholarship_discount, 2) }}</td>
                                    <td class="py-2 pr-3 text-xs">
                                        @if((float) ($ch->late_fee_amount ?? 0) > 0)
                                            <span class="font-bold text-rose-700">+₡{{ number_format((float) $ch->late_fee_amount, 2) }}</span>
                                            <div class="text-[10px] text-rose-600">{{ rtrim(rtrim(number_format((float) ($ch->late_fee_percent_applied ?? $lateFeePercent), 2), '0'), '.') }}% (1 vez)</div>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="py-2 pr-3 font-bold">₡{{ number_format($ch->balance, 2) }}</td>
                                    <td class="py-2 w-44">
                                        <input wire:key="charge-input-{{ $pay_student_id }}-{{ $ch->id }}" wire:model="charge_allocations.{{ $ch->id }}" type="number" step="0.01" min="0" max="{{ $ch->balance }}" class="cecap-input">
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-4 text-center text-slate-500">Esta alumna no posee saldos pendientes.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($studentCharges->isNotEmpty() && auth()->user()->hasEffectivePermission('finanzas.payments.collect'))
                    <button type="button" wire:click="collectPayment" class="cecap-btn-primary">Registrar Pago y Emitir Recibo REC</button>
                @endif
            @endif
        </div>
    @endif

    {{-- TAB: BECAS --}}
    @if($tab === 'scholarships')
        @php
            $thresholdLabel = rtrim(rtrim(number_format((float) $scholarshipThreshold, 2), '0'), '.');
            $inputNeedsDirection = $schol_type === 'porcentaje' && is_numeric($schol_value) && (float) $schol_value >= (float) $scholarshipThreshold;
        @endphp
        <div class="rounded-xl border border-amber-300 bg-amber-50/80 px-4 py-3 text-xs text-amber-950 flex flex-wrap items-center justify-between gap-2">
            <div>
                <strong>Política institucional de becas:</strong> toda beca <strong>≥ {{ $thresholdLabel }}%</strong> (o monto fijo equivalente) requiere <strong>autorización de Dirección</strong>.
                @if($canAuthorizeHighScholarship)
                    <span class="text-emerald-800 font-semibold">Tu cuenta tiene perfil de Dirección / Super Admin y puede autorizarlas directamente.</span>
                @else
                    <span>Las becas ≥ {{ $thresholdLabel }}% quedarán en estado <strong>PENDIENTE DIRECCIÓN</strong> hasta su aprobación.</span>
                @endif
            </div>
            <span class="text-[11px] text-amber-800">Umbral parametrizable en <em>Dirección → Tab 5 Configuración</em>.</span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            @if(auth()->user()->hasEffectivePermission('finanzas.scholarships.manage'))
                <form wire:submit="applyScholarship" class="cecap-card space-y-4">
                    <h2 class="text-base font-bold text-brand-950">Aplicar Beca (Sin Alterar Monto Bruto)</h2>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Matrícula *</label>
                        <select wire:model="schol_enrollment_id" required class="cecap-input">
                            <option value="">-- Seleccione --</option>
                            @foreach($enrollments as $enr)
                                <option value="{{ $enr->id }}">{{ $enr->enrollment_code }} — {{ $enr->student?->full_name }} ({{ $enr->edition?->course?->name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nombre de la Beca *</label>
                        <input wire:model="schol_name" type="text" required class="cecap-input">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Tipo *</label>
                            <select wire:model.live="schol_type" class="cecap-input">
                                <option value="porcentaje">Porcentaje (0-100%)</option>
                                <option value="monto_fijo">Monto Fijo (CRC)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Valor *</label>
                            <input wire:model.live="schol_value" type="number" step="0.01" min="0" required class="cecap-input">
                        </div>
                    </div>
                    @if($inputNeedsDirection)
                        <div class="rounded-lg border {{ $canAuthorizeHighScholarship ? 'border-emerald-300 bg-emerald-50 text-emerald-900' : 'border-amber-300 bg-amber-50 text-amber-950' }} px-3 py-2 text-xs font-medium">
                            @if($canAuthorizeHighScholarship)
                                ✓ Beca ≥ {{ $thresholdLabel }}%: se aplicará inmediatamente con tu autorización de Dirección.
                            @else
                                ⚠ Beca ≥ {{ $thresholdLabel }}%: se enviará a <strong>Autorización de Dirección</strong> antes de rebajar el saldo.
                            @endif
                        </div>
                    @endif
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Patrocinante</label>
                        <select wire:model="schol_payer_id" class="cecap-input">
                            <option value="">Fondo Propio CeCap</option>
                            @foreach($payers as $p)<option value="{{ $p->id }}">{{ $p->full_name }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Justificación</label>
                        <input wire:model="schol_reason" type="text" class="cecap-input" placeholder="Ej. Estudio socioeconómico / Oficio IMAS">
                    </div>
                    <button type="submit" class="cecap-btn-primary w-full">
                        {{ ($inputNeedsDirection && ! $canAuthorizeHighScholarship) ? 'Solicitar Autorización de Dirección' : 'Aplicar Beca' }}
                    </button>
                </form>
            @endif
            <div class="cecap-card lg:col-span-2 overflow-x-auto">
                <h2 class="text-base font-bold text-slate-900 mb-3">Becas Registradas y Pendientes de Autorización</h2>
                <table class="w-full text-sm text-left">
                    <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr><th class="py-2 pr-3">Matrícula</th><th class="py-2 pr-3">Alumna</th><th class="py-2 pr-3">Beca</th><th class="py-2 pr-3">Descuento</th><th class="py-2">Estado / Acciones</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($scholarships as $sc)
                            <tr wire:key="schol-row-{{ $sc->id }}" class="{{ $sc->status === 'pendiente_autorizacion' ? 'bg-amber-50/70' : '' }}">
                                <td class="py-2.5 pr-3 font-mono text-xs">{{ $sc->enrollment?->enrollment_code }}</td>
                                <td class="py-2.5 pr-3 font-semibold">
                                    {{ $sc->enrollment?->student?->full_name }}
                                    <div class="text-[11px] font-normal text-slate-500">{{ $sc->enrollment?->edition?->course?->name }}</div>
                                </td>
                                <td class="py-2.5 pr-3">
                                    <div>{{ $sc->name }}</div>
                                    @if($sc->payer)
                                        <div class="text-[11px] text-slate-500">Patrocinante: {{ $sc->payer->full_name }}</div>
                                    @endif
                                    @if($sc->requester)
                                        <div class="text-[11px] text-slate-500">Solicitó: {{ $sc->requester->name }}</div>
                                    @endif
                                    @if($sc->approver && $sc->status === 'activa')
                                        <div class="text-[11px] text-emerald-700">Autorizó: {{ $sc->approver->name }}</div>
                                    @elseif($sc->status === 'rechazada' && $sc->rejection_reason)
                                        <div class="text-[11px] text-rose-700">Motivo rechazo: {{ $sc->rejection_reason }}</div>
                                    @endif
                                </td>
                                <td class="py-2.5 pr-3 font-bold text-emerald-700">{{ $sc->discount_type === 'porcentaje' ? rtrim(rtrim(number_format((float) $sc->discount_value, 2), '0'), '.').'%' : '₡'.number_format((float) $sc->discount_value, 2) }}</td>
                                <td class="py-2.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="cecap-badge {{ $sc->status === 'activa' ? 'bg-emerald-100 text-emerald-900' : ($sc->status === 'pendiente_autorizacion' ? 'bg-amber-200 text-amber-950' : ($sc->status === 'rechazada' ? 'bg-rose-100 text-rose-800' : 'bg-slate-200 text-slate-700')) }}">
                                            {{ $sc->status_label }}
                                        </span>
                                        @if($sc->status === 'pendiente_autorizacion' && $canAuthorizeHighScholarship)
                                            <button type="button" wire:click="startReviewScholarship({{ $sc->id }}, 'approve')" class="cecap-btn-primary !min-h-8 !px-2.5 !py-1 text-xs">Autorizar</button>
                                            <button type="button" wire:click="startReviewScholarship({{ $sc->id }}, 'reject')" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-rose-300 bg-white px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">Rechazar</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @if($reviewingScholarshipId === $sc->id)
                                <tr wire:key="schol-review-{{ $sc->id }}">
                                    <td colspan="5" class="py-3 px-1">
                                        <div class="rounded-2xl border-2 {{ $review_action === 'approve' ? 'border-emerald-500 bg-emerald-50/80' : 'border-rose-400 bg-rose-50/80' }} p-4 space-y-3">
                                            <h3 class="text-sm font-bold {{ $review_action === 'approve' ? 'text-emerald-950' : 'text-rose-950' }}">
                                                {{ $review_action === 'approve' ? 'Autorizar Beca por Dirección' : 'Rechazar Solicitud de Beca' }} — {{ $sc->enrollment?->student?->full_name }} ({{ $sc->discount_type === 'porcentaje' ? rtrim(rtrim(number_format((float) $sc->discount_value, 2), '0'), '.').'%' : '₡'.number_format((float) $sc->discount_value, 2) }})
                                            </h3>
                                            <div class="flex flex-col sm:flex-row gap-2">
                                                <input wire:model="review_notes" type="text" class="cecap-input flex-1" placeholder="{{ $review_action === 'approve' ? 'Observación de Dirección (opcional)' : 'Motivo formal del rechazo (obligatorio) *' }}">
                                                <button type="button" wire:click="submitReviewScholarship" class="cecap-btn-primary text-xs sm:text-sm">
                                                    {{ $review_action === 'approve' ? 'Confirmar Autorización' : 'Confirmar Rechazo' }}
                                                </button>
                                                <button type="button" wire:click="cancelReviewScholarship" class="cecap-btn-secondary text-xs sm:text-sm">Cancelar</button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-500">Sin becas registradas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB: PAGADORES --}}
    @if($tab === 'payers')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <form wire:submit="createPayer" class="cecap-card space-y-4">
                <h2 class="text-base font-bold text-brand-950">Nuevo Pagador / Patrocinante</h2>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tipo *</label>
                    <select wire:model="payer_type" class="cecap-input">
                        @foreach($payerTypes as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nombre / Razón Social *</label>
                    <input wire:model="payer_name" type="text" required class="cecap-input">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Cédula Física / Jurídica</label>
                    <input wire:model="payer_id_num" type="text" class="cecap-input">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Correo / Teléfono</label>
                    <div class="grid grid-cols-2 gap-2">
                        <input wire:model="payer_email" type="email" class="cecap-input" placeholder="Correo">
                        <input wire:model="payer_phone" type="tel" class="cecap-input" placeholder="Teléfono">
                    </div>
                </div>
                <button type="submit" class="cecap-btn-primary w-full">Guardar Patrocinante</button>
            </form>
            <div class="cecap-card lg:col-span-2 overflow-x-auto space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Pagadores y Patrocinantes</h2>
                        <p class="text-xs text-slate-500">Descarga el reporte Excel con 3 hojas: Resumen de Patrocinantes, Alumnas y Becas, y Recibos y Aportes.</p>
                    </div>
                    <a href="{{ route('finanzas.payers.excel') }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-900 hover:bg-emerald-100">
                        Descargar Reporte Excel (.xlsx)
                    </a>
                </div>
                <table class="w-full text-sm text-left">
                    <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr><th class="py-2 pr-3">Nombre</th><th class="py-2 pr-3">Tipo</th><th class="py-2 pr-3">Identificación / Contacto</th><th class="py-2 pr-3">Alumnas</th><th class="py-2">Reporte</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payers as $p)
                            <tr>
                                <td class="py-2.5 pr-3 font-semibold">{{ $p->full_name }}</td>
                                <td class="py-2.5 pr-3 text-xs">{{ $payerTypes[$p->payer_type] ?? $p->payer_type }}</td>
                                <td class="py-2.5 pr-3 text-xs">
                                    <div>{{ $p->identification_number ?? '—' }}</div>
                                    @if($p->email || $p->phone)
                                        <div class="text-[11px] text-slate-500">{{ collect([$p->email, $p->phone])->filter()->implode(' · ') }}</div>
                                    @endif
                                </td>
                                <td class="py-2.5 pr-3 text-xs">
                                    <span class="cecap-badge bg-slate-100 text-slate-800">{{ $p->sponsored_students_count ?? 0 }} exp.</span>
                                    @if(($p->scholarships_count ?? 0) > 0)
                                        <span class="cecap-badge bg-emerald-100 text-emerald-900">{{ $p->scholarships_count }} beca(s)</span>
                                    @endif
                                </td>
                                <td class="py-2.5">
                                    <a href="{{ route('finanzas.payers.excel', ['payer_id' => $p->id]) }}" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-emerald-300 bg-white px-2.5 py-1 text-xs font-semibold text-emerald-900 hover:bg-emerald-50">
                                        Excel (.xlsx)
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-500">Sin pagadores externos registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB: RECIBOS Y REVERSOS --}}
    @if($tab === 'receipts')
        <div class="cecap-card overflow-x-auto">
            <h2 class="text-base font-bold text-slate-900 mb-3">Recibos Emitidos (REC-YYYY-NNNNN)</h2>
            <table class="w-full text-sm text-left">
                <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr><th class="py-2 pr-3">Recibo</th><th class="py-2 pr-3">Alumna</th><th class="py-2 pr-3">Monto</th><th class="py-2 pr-3">Estado</th><th class="py-2">Acciones</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($receipts as $r)
                        <tr wire:key="receipt-row-{{ $r->id }}" class="{{ $reversingReceiptId === $r->id ? 'bg-rose-50/40' : '' }}">
                            <td class="py-2.5 pr-3 font-mono text-xs font-bold">{{ $r->receipt_number }}<div class="text-[11px] text-slate-400">{{ $r->paid_at?->format('d/m/Y H:i') }}</div></td>
                            <td class="py-2.5 pr-3 font-semibold">{{ $r->student?->full_name }}</td>
                            <td class="py-2.5 pr-3 font-bold">₡{{ number_format((float) $r->total_amount, 2) }}</td>
                            <td class="py-2.5 pr-3"><span class="cecap-badge {{ $r->status === 'emitido' ? 'bg-emerald-100 text-emerald-900' : 'bg-rose-100 text-rose-800' }}">{{ strtoupper($r->status) }}</span></td>
                            <td class="py-2.5">
                                <div class="flex flex-wrap gap-1.5">
                                    <button type="button"
                                            data-pdf-modal-url="{{ route('pdf.recibo', $r) }}"
                                            data-pdf-modal-title="Recibo {{ $r->receipt_number }}"
                                            class="cecap-btn-secondary !min-h-9 !px-3 text-xs">
                                        Recibo PDF
                                    </button>
                                    @if($r->status === 'emitido' && (float) $r->total_amount > 0 && auth()->user()->hasEffectivePermission('finanzas.payments.reverse'))
                                        <button type="button" wire:click="startReverseReceipt({{ $r->id }})" class="cecap-btn-secondary !min-h-9 !px-3 text-xs text-rose-700">Reversar</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @if($reversingReceiptId === $r->id)
                            <tr wire:key="receipt-reverse-{{ $r->id }}">
                                <td colspan="5" class="py-3 px-1">
                                    <div class="rounded-2xl border-2 border-rose-300 bg-rose-50/80 p-4 space-y-3">
                                        <h3 class="text-sm font-bold text-rose-950">Anulación Exclusiva por Reverso Auditado — {{ $r->receipt_number }}</h3>
                                        <p class="text-xs text-rose-800">El recibo original nunca se borra. Se generará un asiento de reverso negativo en el libro mayor append-only.</p>
                                        <div class="flex flex-col sm:flex-row gap-2">
                                            <input wire:model="reversal_reason" type="text" class="cecap-input flex-1" placeholder="Motivo formal del reverso *">
                                            <button type="button" wire:click="confirmReverseReceipt" class="cecap-btn-primary text-xs sm:text-sm">Aplicar Reverso</button>
                                            <button type="button" wire:click="cancelReverseReceipt" class="cecap-btn-secondary text-xs sm:text-sm">Cancelar</button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-500">Sin recibos emitidos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    {{-- TAB: MOROSIDAD --}}
    @if($tab === 'overdue')
        @php
            $lateFeeLabel = rtrim(rtrim(number_format((float) $lateFeePercent, 2), '0'), '.');
        @endphp
        <div class="rounded-xl border border-rose-200 bg-rose-50/80 px-4 py-3 text-xs text-rose-950 flex flex-wrap items-center justify-between gap-2">
            <div>
                <strong>Política institucional de morosidad:</strong> las mensualidades vencen el <strong>día {{ $monthlyDueDay }}</strong> de cada mes y aplican un recargo de <strong>{{ $lateFeeLabel }}% una sola vez sobre mes vencido</strong> (sin volver a recargarse).
                <span class="text-rose-800">Parámetros editables en <em>Dirección → Tab 5 Configuración</em>.</span>
            </div>
            <button type="button" wire:click="applyOverdueLateFeesAction" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-rose-300 bg-white px-3 py-1 text-xs font-bold text-rose-800 hover:bg-rose-100 cursor-pointer">
                Verificar / Aplicar Recargos ({{ $lateFeeLabel }}%)
            </button>
        </div>

        <div class="cecap-card overflow-x-auto">
            <h2 class="text-base font-bold text-slate-900 mb-3">Control de Morosidad (Cargos Vencidos)</h2>
            <table class="w-full text-sm text-left">
                <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="py-2 pr-3">Alumna</th>
                        <th class="py-2 pr-3">Concepto</th>
                        <th class="py-2 pr-3">Vencimiento</th>
                        <th class="py-2 pr-3">Bruto / Beca</th>
                        <th class="py-2 pr-3">Recargo Mora (1 vez)</th>
                        <th class="py-2">Saldo Pendiente</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($overdueCharges as $ov)
                        <tr>
                            <td class="py-2.5 pr-3 font-semibold">{{ $ov->student?->full_name }}<div class="text-xs text-slate-500">{{ $ov->student?->phone }}</div></td>
                            <td class="py-2.5 pr-3">
                                <div>{{ $ov->concept }}</div>
                                <div class="text-[11px] text-slate-500">{{ $ov->enrollment?->edition?->course?->name }}</div>
                            </td>
                            <td class="py-2.5 pr-3 text-rose-700 font-semibold">{{ $ov->due_date?->format('d/m/Y') }}</td>
                            <td class="py-2.5 pr-3 text-xs">
                                <div>Bruto: ₡{{ number_format((float) $ov->gross_amount, 2) }}</div>
                                @if((float) $ov->scholarship_discount > 0)
                                    <div class="text-emerald-700">Beca: -₡{{ number_format((float) $ov->scholarship_discount, 2) }}</div>
                                @endif
                            </td>
                            <td class="py-2.5 pr-3 text-xs">
                                @if($ov->charge_type !== 'mensualidad')
                                    <span class="text-slate-400">No aplica (matrícula)</span>
                                @elseif($ov->hasLateFeeApplied())
                                    <span class="font-bold text-rose-700">+₡{{ number_format((float) $ov->late_fee_amount, 2) }}</span>
                                    <div class="text-[11px] text-rose-700">
                                        {{ rtrim(rtrim(number_format((float) ($ov->late_fee_percent_applied ?? $lateFeePercent), 2), '0'), '.') }}% aplicado el {{ $ov->late_fee_applied_at?->format('d/m/Y') }}
                                    </div>
                                @else
                                    <span class="cecap-badge bg-amber-100 text-amber-900">Pendiente aplicar</span>
                                @endif
                            </td>
                            <td class="py-2.5 font-bold text-rose-800">₡{{ number_format($ov->balance, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-emerald-700 font-medium">Excelente: no hay cargos vencidos en morosidad.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    {{-- TAB: IMPORTAR PAGOS DESDE XERO (.xlsx / .csv) --}}
    @if($tab === 'xero')
        <div class="cecap-card space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-brand-950">Importar Informe de Pagos desde Xero (.xlsx o .csv)</h2>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Suba directamente el archivo exportado de Xero (<strong>Account Transactions</strong> o <strong>Paid Invoices / Receivable Invoice Summary</strong>).
                        El sistema empareja automáticamente cada pago con su alumna (por cédula, código o nombre), detecta duplicados y aplica los abonos en estricto orden de prelación (<strong>1.º Matrícula → 2.º Mensualidad más antigua</strong>).
                    </p>
                </div>
                <button type="button" wire:click="downloadXeroSample" class="cecap-btn-secondary !min-h-9 !px-3 text-xs">
                    Descargar CSV de ejemplo Xero
                </button>
            </div>

            <div class="rounded-xl border border-brand-200 bg-brand-50/60 p-3.5 text-xs text-brand-950 space-y-1">
                <div><strong>¿Qué reporte sacar en Xero?</strong> <code>Accounting → Reports → Account Transactions</code> (cuentas de Banco/SINPE/Caja o Ingresos) o <code>Business → Invoices → Paid → Export</code>, exportado en <strong>Excel (.xlsx)</strong> o <strong>CSV</strong>.</div>
                <div class="text-[11px] text-slate-600"><strong>Frecuencia recomendada:</strong> 1 vez al día al cierre de caja (o mínimo 2 veces por semana, y siempre antes del día {{ $monthlyDueDay }} de cada mes antes de aplicar morosidad y antes de emitir Actas de Graduación).</div>
            </div>

            @if(auth()->user()->hasEffectivePermission('finanzas.payments.create'))
                <form wire:submit="analyzeXeroFile" class="rounded-xl border border-slate-200 bg-slate-50 p-4 flex flex-wrap items-end gap-3">
                    <div class="flex-1 min-w-[240px]">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Paso 1: Seleccionar reporte exportado de Xero (.xlsx o .csv) *</label>
                        <input wire:model="xero_file" type="file" accept=".xlsx,.csv,.txt" required class="cecap-input bg-white text-xs">
                        <div wire:loading wire:target="xero_file" class="text-[11px] text-brand-800 mt-1 font-medium">Subiendo archivo de Xero...</div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="submit" class="cecap-btn-primary text-xs">Analizar y Ver Vista Previa</button>
                        @if(! empty($xeroPreviewRows))
                            <button type="button" wire:click="clearXeroPreview" class="cecap-btn-secondary text-xs">Limpiar</button>
                        @endif
                    </div>
                </form>
            @else
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                    Tu rol actual es de solo lectura en Finanzas y no puede importar pagos.
                </div>
            @endif

            @if($xeroLastResult)
                <div class="rounded-xl border border-emerald-300 bg-emerald-50 p-4 space-y-2 text-xs text-emerald-950">
                    <div class="font-bold text-sm">Resultado de la última importación de Xero</div>
                    <div>
                        Recibos emitidos: <strong>{{ $xeroLastResult['applied_count'] }}</strong> ·
                        Total aplicado: <strong>₡{{ number_format((float) $xeroLastResult['applied_total'], 2) }}</strong> ·
                        Filas omitidas: <strong>{{ $xeroLastResult['skipped_count'] }}</strong>
                    </div>
                    @if(! empty($xeroLastResult['receipt_numbers']))
                        <div class="font-mono text-[11px]">Recibos: {{ implode(', ', $xeroLastResult['receipt_numbers']) }}</div>
                    @endif
                    @if(! empty($xeroLastResult['errors']))
                        <ul class="list-disc pl-4 text-rose-800 space-y-0.5">
                            @foreach($xeroLastResult['errors'] as $err)<li>{{ $err }}</li>@endforeach
                        </ul>
                    @endif
                </div>
            @endif

            @if(! empty($xeroPreviewRows))
                <div class="space-y-4">
                    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
                        <div class="rounded-xl border border-slate-200 bg-white p-3">
                            <div class="text-slate-500 font-semibold uppercase">Detectados</div>
                            <div class="text-lg font-bold text-slate-900 mt-0.5">{{ $xeroSummary['total'] ?? 0 }}</div>
                        </div>
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                            <div class="text-emerald-800 font-semibold uppercase">Listos para aplicar</div>
                            <div class="text-lg font-bold text-emerald-900 mt-0.5">{{ $xeroSummary['ready'] ?? 0 }}</div>
                        </div>
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3">
                            <div class="text-amber-800 font-semibold uppercase">Asignar alumna</div>
                            <div class="text-lg font-bold text-amber-950 mt-0.5">{{ $xeroSummary['needs_student'] ?? 0 }}</div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <div class="text-slate-600 font-semibold uppercase">Ya importados</div>
                            <div class="text-lg font-bold text-slate-700 mt-0.5">{{ $xeroSummary['duplicate'] ?? 0 }}</div>
                        </div>
                        <div class="rounded-xl border border-brand-200 bg-brand-50 p-3">
                            <div class="text-brand-900 font-semibold uppercase">Monto a aplicar</div>
                            <div class="text-lg font-bold text-brand-950 mt-0.5">₡{{ number_format((float) ($xeroSummary['ready_amount'] ?? 0), 2) }}</div>
                        </div>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="w-full text-xs sm:text-sm text-left">
                            <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="py-2 px-3">Aplicar</th>
                                    <th class="py-2 px-3">Fecha / Ref. Xero</th>
                                    <th class="py-2 px-3">Contacto / Detalle Xero</th>
                                    <th class="py-2 px-3">Alumna en CeCap</th>
                                    <th class="py-2 px-3 text-right">Monto Xero</th>
                                    <th class="py-2 px-3">Estado Conciliación</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($xeroPreviewRows as $idx => $xr)
                                    <tr wire:key="xero-row-{{ $xr['row_key'] }}" class="{{ $xr['status'] === 'duplicate' ? 'bg-slate-50 text-slate-400' : ($xr['status'] === 'needs_student' ? 'bg-amber-50/40' : ($xr['status'] === 'ready' ? 'bg-emerald-50/20' : '')) }}">
                                        <td class="py-2.5 px-3 text-center">
                                            @if($xr['status'] === 'ready')
                                                <input type="checkbox" wire:click="toggleXeroRowSelected({{ $idx }})" @checked(! empty($xr['selected'])) class="h-4 w-4 rounded text-brand-900 cursor-pointer">
                                            @else
                                                <span class="text-slate-300">—</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-xs">
                                            <div class="font-semibold text-slate-800">{{ \Illuminate\Support\Carbon::parse($xr['paid_date'])->format('d/m/Y') }}</div>
                                            <div class="font-mono text-[11px] text-slate-500">{{ $xr['reference'] ?: 'Sin ref.' }}</div>
                                            <div class="text-[10px] uppercase text-slate-400">{{ str_replace('_', ' ', $xr['payment_method']) }}</div>
                                        </td>
                                        <td class="py-2.5 px-3 text-xs">
                                            <div class="font-semibold text-slate-900">{{ $xr['contact'] }}</div>
                                            @if($xr['description'] && $xr['description'] !== $xr['contact'])
                                                <div class="text-[11px] text-slate-500">{{ \Illuminate\Support\Str::limit($xr['description'], 75) }}</div>
                                            @endif
                                            @if($xr['payer_name'])
                                                <div class="text-[11px] font-medium text-brand-800">Pagador: {{ $xr['payer_name'] }}</div>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 min-w-[210px]">
                                            @if($xr['status'] === 'duplicate')
                                                <span class="text-xs">{{ $xr['student_name'] ?: '—' }}</span>
                                            @else
                                                <select wire:model.live="xeroManualStudentIds.{{ $idx }}" class="cecap-input bg-white !py-1 text-xs">
                                                    <option value="">-- Seleccionar alumna --</option>
                                                    @foreach($students as $st)
                                                        <option value="{{ $st->id }}">{{ $st->full_name }} ({{ $st->identification_number }})</option>
                                                    @endforeach
                                                </select>
                                                @if($xr['student_id'])
                                                    <div class="text-[11px] text-slate-500 mt-0.5">Saldo pendiente: <strong>₡{{ number_format((float) $xr['student_open_balance'], 2) }}</strong></div>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900">
                                            ₡{{ number_format((float) $xr['amount'], 2) }}
                                        </td>
                                        <td class="py-2.5 px-3 text-xs">
                                            @if($xr['status'] === 'ready')
                                                <span class="cecap-badge bg-emerald-100 text-emerald-900">Listo</span>
                                            @elseif($xr['status'] === 'needs_student')
                                                <span class="cecap-badge bg-amber-100 text-amber-950">Asignar alumna</span>
                                            @elseif($xr['status'] === 'duplicate')
                                                <span class="cecap-badge bg-slate-200 text-slate-700">Duplicado</span>
                                            @else
                                                <span class="cecap-badge bg-slate-100 text-slate-600">Sin saldo</span>
                                            @endif
                                            <div class="text-[11px] text-slate-600 mt-0.5">{{ $xr['status_note'] }}</div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-300 bg-emerald-50/70 p-4">
                        <div class="text-xs text-emerald-950">
                            <strong>Paso 2:</strong> Al confirmar, se emitirán los recibos oficiales <code>REC-YYYY-NNNNN</code> únicamente para las filas marcadas, aplicando primero Matrícula y luego la Mensualidad más antigua.
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" wire:click="applyXeroImport" class="cecap-btn-primary text-xs sm:text-sm">
                                Confirmar e Importar Pagos Conciliados (₡{{ number_format((float) ($xeroSummary['ready_amount'] ?? 0), 2) }})
                            </button>
                            <button type="button" wire:click="clearXeroPreview" class="cecap-btn-secondary text-xs">Cancelar</button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif
</div>
