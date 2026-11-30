<?php

namespace App\Livewire;

use App\Models\Course;
use App\Models\ImasDisbursement;
use App\Models\ImasMonthlyLetter;
use App\Models\Student;
use App\Services\ImasService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Control IMAS')]
class ImasPage extends Component
{
    public string $tab = 'matrix';

    public ?string $feedback = null;

    // Filtros de período y búsqueda compartidos
    public int $filter_year;

    public int $filter_month;

    public int|string $filter_course_id = '';

    public string $filter_search = '';

    public string $filter_category = '';

    public string $filter_status = '';

    // Registro rápido Multi-Rubro IMAS por alumna
    public int|string|null $form_student_id = null;

    public int|string|null $form_enrollment_id = null;

    public string $form_deposit_date = '';

    public string $form_bank_reference = '';

    public string $form_imas_file_number = '';

    public string $form_status = 'abonado';

    public string $form_other_concept = '';

    public string $form_notes = '';

    public bool $form_apply_to_finance = false;

    /** @var array<string, string> */
    public array $rubro_deposited = [];

    /** @var array<string, string> */
    public array $rubro_approved = [];

    // Vincular alumna existente como patrocinada IMAS
    public int|string|null $sponsor_student_id = null;

    // Anulación auditada (cero borrado físico)
    public ?int $voidingDisbursementId = null;

    public string $void_reason = '';

    // Observaciones inline por alumna para la Carta Mensual de Asistencia IMAS
    public ?int $editingLetterStudentId = null;

    public string $letter_observations = '';

    // Firmante seleccionable de la Carta Mensual IMAS (directora | coordinadora_academica | asistente_administrativo)
    public string $letter_signer = 'directora';

    public function mount(): void
    {
        $this->filter_year = (int) now()->year;
        $this->filter_month = (int) now()->month;
        $this->form_deposit_date = now()->toDateString();
        $this->resetRubroInputs();
    }

    protected function resetRubroInputs(): void
    {
        $this->rubro_deposited = [];
        $this->rubro_approved = [];
        foreach (array_keys(ImasDisbursement::CATEGORIES) as $key) {
            $this->rubro_deposited[$key] = '';
            $this->rubro_approved[$key] = '';
        }
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->feedback = null;
        $this->resetValidation();
    }

    public function openRegisterForStudent(int $studentId): void
    {
        $this->form_student_id = $studentId;
        $this->updatedFormStudentId();
        $this->tab = 'register';
        $this->feedback = null;
        $this->resetValidation();
    }

    public function updatedFormStudentId(): void
    {
        $this->form_enrollment_id = null;
        $studentId = filled($this->form_student_id) ? (int) $this->form_student_id : null;
        if (! $studentId) {
            return;
        }

        $student = Student::with('enrollments.edition.course')->find($studentId);
        if ($student) {
            $primary = app(ImasService::class)->primaryEnrollmentFor($student);
            $this->form_enrollment_id = $primary?->id;
        }
    }

    public function linkStudentToImas(ImasService $imasService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('imas.manage'), 403);
        $this->resetValidation();

        $studentId = filled($this->sponsor_student_id) ? (int) $this->sponsor_student_id : null;
        if (! $studentId) {
            $this->addError('sponsor_student_id', 'Seleccione una alumna para vincularla al control IMAS.');

            return;
        }

        $student = Student::findOrFail($studentId);
        $imasService->markStudentAsImasSponsored(Auth::user(), $student);

        $this->sponsor_student_id = null;
        $this->feedback = sprintf('Alumna %s (%s) vinculada exitosamente como patrocinada por IMAS.', $student->full_name, $student->student_code);
    }

    public function saveDisbursements(ImasService $imasService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('imas.manage'), 403);
        $this->resetValidation();

        $this->validate([
            'form_student_id' => ['required', 'integer', 'exists:students,id'],
            'form_status' => ['required', 'in:abonado,pendiente,parcial'],
            'form_deposit_date' => ['nullable', 'date'],
            'form_bank_reference' => ['nullable', 'string', 'max:120'],
            'form_imas_file_number' => ['nullable', 'string', 'max:80'],
            'form_other_concept' => ['nullable', 'string', 'max:255'],
            'form_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'form_student_id.required' => 'Seleccione la alumna beneficiaria del IMAS.',
        ]);

        $items = [];
        foreach (array_keys(ImasDisbursement::CATEGORIES) as $key) {
            $dep = trim((string) ($this->rubro_deposited[$key] ?? ''));
            $app = trim((string) ($this->rubro_approved[$key] ?? ''));
            if ($dep !== '' || $app !== '') {
                $items[$key] = [
                    'deposited' => $dep === '' ? 0 : (float) $dep,
                    'approved' => $app === '' ? 0 : (float) $app,
                    'concept' => $key === 'otros' ? $this->form_other_concept : null,
                ];
            }
        }

        try {
            $result = $imasService->recordMultiRubroDisbursement(Auth::user(), [
                'student_id' => (int) $this->form_student_id,
                'enrollment_id' => filled($this->form_enrollment_id) ? (int) $this->form_enrollment_id : null,
                'period_year' => (int) $this->filter_year,
                'period_month' => (int) $this->filter_month,
                'deposit_date' => $this->form_deposit_date ?: now()->toDateString(),
                'bank_reference' => $this->form_bank_reference,
                'imas_file_number' => $this->form_imas_file_number,
                'status' => $this->form_status,
                'other_concept' => $this->form_other_concept,
                'notes' => $this->form_notes,
                'apply_to_finance' => $this->form_apply_to_finance,
                'items' => $items,
            ]);

            $count = count($result['disbursements']);
            $totalDeposited = round(collect($result['disbursements'])->sum('deposited_amount'), 2);
            $receiptNote = $result['linked_receipt']
                ? sprintf(' · Recibo de Caja emitido: %s.', $result['linked_receipt']->receipt_number)
                : '';

            $this->resetRubroInputs();
            $this->form_bank_reference = '';
            $this->form_other_concept = '';
            $this->form_notes = '';
            $this->form_apply_to_finance = false;
            $this->tab = 'matrix';
            $this->feedback = sprintf(
                'Se registraron %d rubro(s) IMAS para %s por un total abonado de ₡%s.%s',
                $count,
                ImasService::periodLabel($this->filter_year, $this->filter_month),
                number_format($totalDeposited, 2),
                $receiptNote
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0] ?? 'Error de validación.');
            }
        }
    }

    public function startVoidDisbursement(int $disbursementId): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('imas.manage'), 403);
        $this->voidingDisbursementId = $disbursementId;
        $this->void_reason = '';
        $this->resetValidation();
    }

    public function cancelVoidDisbursement(): void
    {
        $this->voidingDisbursementId = null;
        $this->void_reason = '';
        $this->resetValidation();
    }

    public function confirmVoidDisbursement(ImasService $imasService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('imas.manage'), 403);
        if (! $this->voidingDisbursementId) {
            return;
        }

        $disb = ImasDisbursement::findOrFail($this->voidingDisbursementId);
        try {
            $imasService->voidDisbursement(Auth::user(), $disb, $this->void_reason);
            $this->voidingDisbursementId = null;
            $this->void_reason = '';
            $this->feedback = sprintf('Movimiento IMAS #%d (%s) anulado con respaldo de auditoría.', $disb->id, $disb->category_label);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0] ?? 'Motivo requerido.');
            }
        }
    }

    public function openLetterObservations(int $studentId): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('imas.manage'), 403);
        $existing = ImasMonthlyLetter::query()
            ->where('student_id', $studentId)
            ->where('period_year', $this->filter_year)
            ->where('period_month', $this->filter_month)
            ->first();

        $this->editingLetterStudentId = $studentId;
        $this->letter_observations = (string) ($existing?->observations ?? '');
        $this->resetValidation();
    }

    public function cancelLetterObservations(): void
    {
        $this->editingLetterStudentId = null;
        $this->letter_observations = '';
    }

    public function saveLetterObservations(ImasService $imasService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('imas.manage'), 403);
        if (! $this->editingLetterStudentId) {
            return;
        }

        $student = Student::findOrFail($this->editingLetterStudentId);
        $letter = $imasService->generateOrRefreshMonthlyLetter(
            actor: Auth::user(),
            student: $student,
            year: $this->filter_year,
            month: $this->filter_month,
            observations: $this->letter_observations,
            signerRole: $this->letter_signer
        );

        $this->editingLetterStudentId = null;
        $this->letter_observations = '';
        $this->feedback = sprintf('Observaciones guardadas en carta oficial %s para %s.', $letter->letter_number, $student->full_name);
    }

    public function markMonthlyLetterDelivered(int $studentId, ImasService $imasService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('imas.manage'), 403);
        $student = Student::findOrFail($studentId);
        $letter = $imasService->generateOrRefreshMonthlyLetter(
            actor: Auth::user(),
            student: $student,
            year: $this->filter_year,
            month: $this->filter_month,
            markDelivered: true,
            signerRole: $this->letter_signer
        );

        $this->feedback = sprintf(
            'Carta mensual %s marcada como entregada a %s (%s).',
            $letter->letter_number,
            $student->full_name,
            ImasService::periodLabel($this->filter_year, $this->filter_month)
        );
    }

    public function render(ImasService $imasService)
    {
        $courseId = filled($this->filter_course_id) ? (int) $this->filter_course_id : null;
        $matrix = $imasService->monthlyMatrix(
            year: $this->filter_year,
            month: $this->filter_month,
            courseId: $courseId,
            search: $this->filter_search
        );

        $filteredDisbursements = $matrix['disbursements']
            ->when($this->filter_category !== '', fn ($col) => $col->where('category', $this->filter_category))
            ->when($this->filter_status !== '', fn ($col) => $col->where('status', $this->filter_status))
            ->values();

        $allImasStudents = $imasService->sponsoredStudents();
        $imasIds = $allImasStudents->pluck('id')->all();

        $nonImasStudents = Student::query()
            ->where('status', '!=', 'inactivo')
            ->when(! empty($imasIds), fn ($q) => $q->whereNotIn('id', $imasIds))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $selectedStudentEnrollments = collect();
        if (filled($this->form_student_id)) {
            $selStudent = Student::with('enrollments.edition.course')->find((int) $this->form_student_id);
            $selectedStudentEnrollments = $selStudent?->enrollments ?? collect();
        }

        $courses = Course::query()->orderBy('name')->get(['id', 'name']);

        $currentYear = (int) now()->year;
        $years = range($currentYear - 2, $currentYear + 1);

        $excelUrl = route('imas.export.excel', array_filter([
            'year' => $this->filter_year,
            'month' => $this->filter_month,
            'course_id' => $courseId,
            'search' => trim($this->filter_search) !== '' ? trim($this->filter_search) : null,
        ], fn ($v) => $v !== null && $v !== ''));

        $batchLettersUrl = route('pdf.imas.cartas-mes', array_filter([
            'year' => $this->filter_year,
            'month' => $this->filter_month,
            'course_id' => $courseId,
            'search' => trim($this->filter_search) !== '' ? trim($this->filter_search) : null,
            'signer' => $this->letter_signer,
        ], fn ($v) => $v !== null && $v !== ''));

        $signatoryOptions = \App\Models\InstitutionSetting::current()->imasSignatoryOptions();

        return view('livewire.imas-page', [
            'matrix' => $matrix,
            'filteredDisbursements' => $filteredDisbursements,
            'allImasStudents' => $allImasStudents,
            'nonImasStudents' => $nonImasStudents,
            'selectedStudentEnrollments' => $selectedStudentEnrollments,
            'courses' => $courses,
            'months' => ImasService::MONTHS,
            'years' => $years,
            'categories' => ImasDisbursement::CATEGORIES,
            'shortCategories' => ImasDisbursement::SHORT_LABELS,
            'statusLabels' => ImasDisbursement::STATUS_LABELS,
            'periodLabel' => ImasService::periodLabel($this->filter_year, $this->filter_month),
            'excelUrl' => $excelUrl,
            'batchLettersUrl' => $batchLettersUrl,
            'signatoryOptions' => $signatoryOptions,
            'canManage' => Auth::user()->hasEffectivePermission('imas.manage'),
        ]);
    }
}
