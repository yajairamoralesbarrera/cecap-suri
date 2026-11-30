<?php

namespace App\Livewire;

use App\Models\Enrollment;
use App\Models\FeeCharge;
use App\Models\Payer;
use App\Models\PaymentReceipt;
use App\Models\Picklist;
use App\Models\Scholarship;
use App\Models\Student;
use App\Services\AuditService;
use App\Services\FinanceService;
use App\Services\XeroImportService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Finanzas y Caja')]
class FinancePage extends Component
{
    use WithFileUploads;

    public string $tab = 'cashier';

    public ?string $feedback = null;

    // Importación de pagos desde Xero (.xlsx / .csv)
    public $xero_file = null;

    public array $xeroPreviewRows = [];

    public array $xeroManualStudentIds = [];

    public string $xeroReportType = '';

    public string $xeroFilename = '';

    public array $xeroSummary = [];

    public ?array $xeroLastResult = null;

    // Caja (abonos parciales y múltiples)
    public int|string|null $pay_student_id = null;

    public int|string|null $pay_payer_id = null;

    public string $pay_method = 'sinpe_movil';

    public string $pay_reference = '';

    public string $pay_notes = '';

    public float|string $pay_total_amount = '';

    public array $charge_allocations = [];

    // Becas (0-100% o monto fijo sin alterar monto bruto)
    public int|string|null $schol_enrollment_id = null;

    public string $schol_name = 'Beca Socioeconómica CeCap';

    public string $schol_type = 'porcentaje';

    public float|string $schol_value = 50;

    public int|string|null $schol_payer_id = null;

    public string $schol_reason = '';

    // Autorización / Rechazo inline de becas >= umbral por Dirección
    public ?int $reviewingScholarshipId = null;

    public string $review_action = 'approve'; // approve | reject

    public string $review_notes = '';

    // Pagadores / Patrocinantes
    public string $payer_type = 'empresa';

    public string $payer_name = '';

    public string $payer_id_num = '';

    public string $payer_email = '';

    public string $payer_phone = '';

    // Reverso de recibo (única forma de anulación)
    public ?int $reversingReceiptId = null;

    public string $reversal_reason = '';

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->feedback = null;
        $this->resetValidation();
    }

    public function updatedPayStudentId(): void
    {
        $this->charge_allocations = [];
        $this->pay_total_amount = '';
        $this->resetValidation();

        $studentId = filled($this->pay_student_id) ? (int) $this->pay_student_id : null;
        if (! $studentId) {
            $this->pay_payer_id = null;

            return;
        }

        $financeService = app(FinanceService::class);
        // Aplicar automáticamente recargo único por mora a mensualidades vencidas de esta alumna (si aplica)
        $financeService->applyOverdueLateFees($studentId);

        $student = Student::with('sponsorPayer')->find($studentId);
        if ($student) {
            $this->pay_payer_id = $student->sponsor_payer_id;
            if ($student->hasImasSponsor()) {
                $this->pay_method = 'imas';
            }
        }

        $charges = $financeService->openChargesInPriorityOrder($studentId);

        foreach ($charges as $c) {
            $this->charge_allocations[$c->id] = (string) $c->balance;
        }
    }

    public function distributeTotalAmount(FinanceService $financeService): void
    {
        $this->resetValidation();
        $studentId = filled($this->pay_student_id) ? (int) $this->pay_student_id : null;
        if (! $studentId) {
            return;
        }

        $amount = round((float) ($this->pay_total_amount === '' ? 0 : $this->pay_total_amount), 2);
        if ($amount <= 0) {
            $this->addError('pay_total_amount', 'Ingrese un monto total a abonar mayor a ₡0 para distribuirlo automáticamente.');

            return;
        }

        $student = Student::findOrFail($studentId);
        $this->charge_allocations = $financeService->distributeAmountByPriority($student, $amount);
        $this->feedback = sprintf(
            'Monto de ₡%s distribuido automáticamente por prelación (1.º Matrícula → 2.º Mensualidad más antigua).',
            number_format($amount, 2)
        );
    }

    public function applyOverdueLateFeesAction(FinanceService $financeService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('finanzas.view'), 403);
        $count = $financeService->applyOverdueLateFees();
        $pct = rtrim(rtrim(number_format($financeService->lateFeePercent(), 2), '0'), '.');

        $this->feedback = $count > 0
            ? sprintf('Se aplicó el recargo único de morosidad (%s%%) a %d mensualidad(es) vencida(s).', $pct, $count)
            : sprintf('Verificación completada: todas las mensualidades vencidas ya cuentan con su recargo único del %s%% (no se vuelve a recargar).', $pct);
    }

    public function collectPayment(FinanceService $financeService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('finanzas.payments.collect'), 403);

        $this->validate([
            'pay_student_id' => ['required', 'integer', 'exists:students,id'],
            'pay_method' => ['required', 'string', 'max:40'],
        ]);

        $studentId = (int) $this->pay_student_id;
        $student = Student::findOrFail($studentId);

        // Filtrar estrictamente a los cargos abiertos de la alumna actualmente seleccionada
        // para evitar que queden IDs rezagados al cambiar de alumna en Caja.
        $validChargeIds = $financeService->openChargesInPriorityOrder($studentId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $filteredAllocations = [];
        foreach ($this->charge_allocations as $chargeId => $amount) {
            if (in_array((int) $chargeId, $validChargeIds, true)) {
                $filteredAllocations[(int) $chargeId] = $amount;
            }
        }
        $this->charge_allocations = $filteredAllocations;

        try {
            $receipt = $financeService->recordPayment(
                student: $student,
                allocationsByChargeId: $filteredAllocations,
                paymentMethod: $this->pay_method,
                payerId: filled($this->pay_payer_id) ? (int) $this->pay_payer_id : null,
                referenceNumber: $this->pay_reference ?: null,
                notes: $this->pay_notes ?: null
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0]);
            }

            return;
        }

        $this->reset(['pay_reference', 'pay_notes', 'pay_total_amount', 'charge_allocations']);
        $this->updatedPayStudentId();
        $this->feedback = sprintf('Recibo %s emitido por ₡%s.', $receipt->receipt_number, number_format((float) $receipt->total_amount, 2));
    }

    public function applyScholarship(FinanceService $financeService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('finanzas.scholarships.manage'), 403);

        $this->validate([
            'schol_enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'schol_name' => ['required', 'string', 'max:140'],
            'schol_type' => ['required', 'in:porcentaje,monto_fijo'],
            'schol_value' => ['required', 'numeric', 'min:0'],
        ]);

        $enrollment = Enrollment::findOrFail((int) $this->schol_enrollment_id);

        try {
            $scholarship = $financeService->applyScholarship(
                enrollment: $enrollment,
                name: trim($this->schol_name),
                discountType: $this->schol_type,
                discountValue: (float) $this->schol_value,
                payerId: filled($this->schol_payer_id) ? (int) $this->schol_payer_id : null,
                reason: $this->schol_reason ?: null
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0]);
            }

            return;
        }

        $this->schol_reason = '';
        $threshold = rtrim(rtrim(number_format($financeService->scholarshipApprovalThreshold(), 2), '0'), '.');

        if ($scholarship->status === 'pendiente_autorizacion') {
            $this->feedback = sprintf(
                'La beca iguala o supera el umbral institucional del %s%% y quedó PENDIENTE DE AUTORIZACIÓN DE DIRECCIÓN. Los cargos se descontarán cuando Dirección la apruebe.',
                $threshold
            );
        } else {
            $this->feedback = 'Beca aplicada correctamente sin alterar los montos brutos de los cargos.';
        }
    }

    public function startReviewScholarship(int $scholarshipId, string $action = 'approve'): void
    {
        $this->reviewingScholarshipId = $scholarshipId;
        $this->review_action = $action === 'reject' ? 'reject' : 'approve';
        $this->review_notes = '';
        $this->resetValidation();
    }

    public function cancelReviewScholarship(): void
    {
        $this->reviewingScholarshipId = null;
        $this->review_notes = '';
        $this->resetValidation();
    }

    public function submitReviewScholarship(FinanceService $financeService): void
    {
        if (! $this->reviewingScholarshipId) {
            return;
        }

        $scholarship = Scholarship::findOrFail($this->reviewingScholarshipId);

        try {
            if ($this->review_action === 'approve') {
                $financeService->approvePendingScholarship($scholarship, Auth::user(), $this->review_notes ?: null);
                $this->feedback = 'Beca autorizada por Dirección y aplicada a los cargos sin alterar los montos brutos.';
            } else {
                $financeService->rejectPendingScholarship($scholarship, Auth::user(), $this->review_notes);
                $this->feedback = 'Solicitud de beca rechazada por Dirección y registrada en bitácora.';
            }
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0]);
            }

            return;
        }

        $this->cancelReviewScholarship();
    }

    public function createPayer(): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('finanzas.charges.manage'), 403);

        $this->validate([
            'payer_type' => ['required', 'string', 'max:40'],
            'payer_name' => ['required', 'string', 'max:160'],
        ]);

        $payer = Payer::create([
            'payer_type' => $this->payer_type,
            'full_name' => trim($this->payer_name),
            'identification_number' => $this->payer_id_num ?: null,
            'email' => $this->payer_email ?: null,
            'phone' => $this->payer_phone ?: null,
            'is_active' => true,
        ]);

        AuditService::log('finance.payer_created', 'finanzas', $payer);
        $this->reset(['payer_name', 'payer_id_num', 'payer_email', 'payer_phone']);
        $this->feedback = 'Pagador / Patrocinante registrado correctamente.';
    }

    public function startReverseReceipt(int $receiptId): void
    {
        $this->reversingReceiptId = $receiptId;
        $this->reversal_reason = '';
    }

    public function cancelReverseReceipt(): void
    {
        $this->reversingReceiptId = null;
    }

    public function confirmReverseReceipt(FinanceService $financeService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('finanzas.payments.reverse'), 403);
        if (! $this->reversingReceiptId) {
            return;
        }

        $receipt = PaymentReceipt::findOrFail($this->reversingReceiptId);
        try {
            $reversal = $financeService->reverseReceipt($receipt, $this->reversal_reason);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0]);
            }

            return;
        }

        $this->reversingReceiptId = null;
        $this->reversal_reason = '';
        $this->feedback = sprintf('Reverso %s aplicado correctamente. El recibo original permanece en historial inmutable.', $reversal->receipt_number);
    }

    // -------------------------------------------------------------------------
    // IMPORTACIÓN DE PAGOS DESDE XERO (.xlsx / .csv)
    // -------------------------------------------------------------------------

    public function analyzeXeroFile(XeroImportService $xeroService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('finanzas.payments.create'), 403);
        $this->resetValidation();
        $this->xeroLastResult = null;

        $this->validate([
            'xero_file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:20480'],
        ], [
            'xero_file.required' => 'Seleccione un archivo Excel (.xlsx) o CSV (.csv) exportado desde Xero.',
            'xero_file.mimes' => 'El archivo debe ser Excel (.xlsx) o CSV (.csv).',
            'xero_file.max' => 'El archivo no debe exceder 20 MB.',
        ]);

        try {
            $parsed = $xeroService->parseAndMatchFile(
                $this->xero_file->getRealPath(),
                $this->xero_file->getClientOriginalName()
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0]);
            }

            return;
        }

        $this->xeroReportType = $parsed['report_type'];
        $this->xeroFilename = $parsed['filename'];
        $this->xeroPreviewRows = $parsed['rows'];
        $this->xeroSummary = $parsed['summary'];
        $this->xeroManualStudentIds = [];
        foreach ($this->xeroPreviewRows as $idx => $r) {
            $this->xeroManualStudentIds[$idx] = $r['student_id'] ? (string) $r['student_id'] : '';
        }

        if (empty($this->xeroPreviewRows)) {
            $this->addError('xero_file', 'No se encontraron pagos entrantes válidos en el archivo cargado.');

            return;
        }

        $this->feedback = sprintf(
            'Archivo "%s" analizado: %d pagos detectados (%d listos para aplicar, %d requieren asignar alumna, %d ya importados). Revise la vista previa antes de confirmar.',
            $this->xeroFilename,
            $this->xeroSummary['total'],
            $this->xeroSummary['ready'],
            $this->xeroSummary['needs_student'],
            $this->xeroSummary['duplicate']
        );
    }

    public function updatedXeroManualStudentIds($value, $key): void
    {
        $this->assignXeroRowStudent((int) $key, $value, app(XeroImportService::class));
    }

    public function assignXeroRowStudent(int $index, $studentId, XeroImportService $xeroService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('finanzas.payments.create'), 403);
        if (! isset($this->xeroPreviewRows[$index])) {
            return;
        }

        $cleanId = filled($studentId) ? (int) $studentId : null;
        $this->xeroPreviewRows[$index] = $xeroService->refreshRowForStudent($this->xeroPreviewRows[$index], $cleanId);
        $this->xeroManualStudentIds[$index] = $cleanId ? (string) $cleanId : '';
        $this->xeroSummary = $xeroService->summarizeRows($this->xeroPreviewRows);
    }

    public function toggleXeroRowSelected(int $index, XeroImportService $xeroService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('finanzas.payments.create'), 403);
        if (! isset($this->xeroPreviewRows[$index]) || ($this->xeroPreviewRows[$index]['status'] ?? '') !== 'ready') {
            return;
        }

        $this->xeroPreviewRows[$index]['selected'] = ! (bool) ($this->xeroPreviewRows[$index]['selected'] ?? false);
        $this->xeroSummary = $xeroService->summarizeRows($this->xeroPreviewRows);
    }

    public function applyXeroImport(XeroImportService $xeroService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('finanzas.payments.create'), 403);
        $this->resetValidation();

        if (empty($this->xeroPreviewRows)) {
            $this->addError('xero_file', 'Primero suba y analice un archivo exportado de Xero.');

            return;
        }

        $result = $xeroService->applyConciliatedRows($this->xeroPreviewRows, $this->xeroFilename ?: 'Xero');
        $this->xeroLastResult = $result;
        $this->xeroPreviewRows = [];
        $this->xeroSummary = [];
        $this->xero_file = null;

        if ($result['applied_count'] > 0) {
            $this->feedback = sprintf(
                'Importación de Xero completada: %d recibo(s) emitido(s) por un total de ₡%s (%s). %d fila(s) omitida(s).',
                $result['applied_count'],
                number_format($result['applied_total'], 2),
                implode(', ', array_slice($result['receipt_numbers'], 0, 8)).(count($result['receipt_numbers']) > 8 ? '...' : ''),
                $result['skipped_count']
            );
        } else {
            $this->addError('xero_file', 'No se aplicó ningún pago (verifique que las filas estén conciliadas con alumna y saldo pendiente).');
        }
    }

    public function clearXeroPreview(): void
    {
        $this->xero_file = null;
        $this->xeroPreviewRows = [];
        $this->xeroSummary = [];
        $this->xeroFilename = '';
        $this->xeroReportType = '';
        $this->xeroLastResult = null;
        $this->resetValidation();
    }

    public function downloadXeroSample(XeroImportService $xeroService)
    {
        abort_unless(Auth::user()->hasEffectivePermission('finanzas.view'), 403);
        $content = $xeroService->sampleCsvContent();

        return response()->streamDownload(function () use ($content): void {
            echo $content;
        }, 'Plantilla-Ejemplo-Xero-CeCap.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function render(FinanceService $financeService)
    {
        if ($this->tab === 'overdue') {
            $financeService->applyOverdueLateFees();
        }

        $studentId = filled($this->pay_student_id) ? (int) $this->pay_student_id : null;
        $studentCharges = $studentId
            ? $financeService->openChargesInPriorityOrder($studentId)
            : collect();

        $overdueCharges = FeeCharge::with(['student', 'enrollment.edition.course'])
            ->whereIn('status', ['pendiente', 'parcial'])
            ->whereDate('due_date', '<', now()->toDateString())
            ->orderBy('due_date')
            ->get();

        $scholarships = Scholarship::with(['enrollment.student', 'enrollment.edition.course', 'payer', 'requester', 'approver'])
            ->orderByRaw("CASE WHEN status = 'pendiente_autorizacion' THEN 0 ELSE 1 END")
            ->latest()
            ->limit(60)
            ->get();

        return view('livewire.finance-page', [
            'students' => Student::orderBy('first_name')->limit(100)->get(),
            'studentCharges' => $studentCharges,
            'enrollments' => Enrollment::with(['student', 'edition.course'])->whereIn('status', ['confirmada', 'en_curso'])->latest()->limit(80)->get(),
            'payers' => Payer::where('is_active', true)
                ->withCount(['sponsoredStudents', 'scholarships' => fn ($q) => $q->where('status', 'activa')])
                ->orderBy('full_name')
                ->get(),
            'scholarships' => $scholarships,
            'pendingScholarshipsCount' => $scholarships->where('status', 'pendiente_autorizacion')->count(),
            'scholarshipThreshold' => $financeService->scholarshipApprovalThreshold(),
            'lateFeePercent' => $financeService->lateFeePercent(),
            'monthlyDueDay' => $financeService->monthlyDueDay(),
            'canAuthorizeHighScholarship' => $financeService->userCanAuthorizeHighScholarship(Auth::user()),
            'receipts' => PaymentReceipt::with(['student', 'payer', 'cashier'])->latest('paid_at')->limit(60)->get(),
            'overdueCharges' => $overdueCharges,
            'paymentMethods' => Picklist::optionsFor('payment_method'),
            'payerTypes' => Picklist::optionsFor('payer_type'),
        ]);
    }
}
