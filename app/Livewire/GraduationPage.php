<?php

namespace App\Livewire;

use App\Models\CourseEdition;
use App\Models\DiplomaTemplate;
use App\Models\Enrollment;
use App\Models\GraduationRecord;
use App\Models\InstitutionSetting;
use App\Services\AuditService;
use App\Services\GraduationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Graduación y Diplomas')]
class GraduationPage extends Component
{
    public string $tab = 'issue';

    public ?string $feedback = null;

    // Filtro por curso / cohorte para listar todas las alumnas y aprobar por excepción
    public int|string|null $selected_edition_id = '';

    // Emisión inline de acta y diploma
    public int|string|null $enrollment_id = null;

    public int|string|null $template_id = null;

    public string $act_number = '';

    public ?string $edition_existing_act_number = null;

    public string $tomo = 'I';

    public string $folio = '01';

    public string $asiento = '001';

    public string $graduation_date = '';

    public bool $solvency_exception = false;

    public string $solvency_exception_reason = '';

    // Configuración / actualización de consecutivos históricos del libro
    public bool $showConsecutivesPanel = false;

    public string $cfg_tomo = 'I';

    public string $cfg_folio = '01';

    public int|string $cfg_next_asiento = 1;

    public string $cfg_act_prefix = 'ACTA';

    public int|string $cfg_next_act_number = 1;

    // Plantilla gráfica de diploma
    public string $tpl_name = '';

    public string $tpl_header = 'Certificado Oficial de Aprovechamiento';

    public string $tpl_body = 'CeCap — SURÍ Proyecto Educativo hace constar que {{student_name}} ({{student_id}}) completó y aprobó "{{course_name}}" con nota final de {{final_grade}}.';

    public string $tpl_primary_color = '#107050';

    public string $tpl_accent_color = '#68A040';

    public string $tpl_signatory_one_name = 'Dirección General CeCap';

    public string $tpl_signatory_one_title = 'Directora General';

    public string $tpl_signatory_two_name = 'Coordinación Académica';

    public string $tpl_signatory_two_title = 'Coordinación Académica';

    public function mount(): void
    {
        $this->graduation_date = now()->toDateString();
        $this->template_id = DiplomaTemplate::where('is_default', true)->value('id');
        $this->loadConsecutivesFromSettings();
    }

    protected function loadConsecutivesFromSettings(): void
    {
        $cfg = InstitutionSetting::current()->graduationBookConsecutives();
        $this->cfg_tomo = $cfg['tomo'];
        $this->cfg_folio = $cfg['folio'];
        $this->cfg_next_asiento = $cfg['next_asiento_int'];
        $this->cfg_act_prefix = $cfg['act_prefix'];
        $this->cfg_next_act_number = $cfg['next_act_int'];

        $this->tomo = $cfg['tomo'];
        $this->folio = $cfg['folio'];
        $this->asiento = $cfg['asiento'];
        $this->act_number = GraduationRecord::nextActNumber();
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->feedback = null;
        $this->resetValidation();
    }

    public function updatedSelectedEditionId(): void
    {
        $this->enrollment_id = null;
        $this->edition_existing_act_number = null;
        $this->solvency_exception = false;
        $this->solvency_exception_reason = '';
        $this->resetValidation();
    }

    public function toggleConsecutivesPanel(): void
    {
        $this->showConsecutivesPanel = ! $this->showConsecutivesPanel;
        if ($this->showConsecutivesPanel) {
            $this->loadConsecutivesFromSettings();
        }
        $this->resetValidation();
    }

    public function saveBookConsecutives(): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('graduacion.manage'), 403);

        $this->validate([
            'cfg_tomo' => ['required', 'string', 'max:30'],
            'cfg_folio' => ['required', 'string', 'max:30'],
            'cfg_next_asiento' => ['required', 'integer', 'min:1', 'max:999999'],
            'cfg_act_prefix' => ['required', 'string', 'max:30'],
            'cfg_next_act_number' => ['required', 'integer', 'min:1', 'max:999999'],
        ], [
            'cfg_tomo.required' => 'Indique el Tomo actual del libro.',
            'cfg_folio.required' => 'Indique el Folio actual del libro.',
            'cfg_next_asiento.required' => 'Indique el siguiente número de Asiento.',
            'cfg_act_prefix.required' => 'Indique el prefijo de Acta (ej. ACTA).',
            'cfg_next_act_number.required' => 'Indique el siguiente número consecutivo de Acta.',
        ]);

        $setting = InstitutionSetting::query()->firstOrFail();
        $old = $setting->only([
            'graduation_current_tomo',
            'graduation_current_folio',
            'graduation_next_asiento',
            'graduation_act_prefix',
            'graduation_next_act_number',
        ]);

        $newValues = [
            'graduation_current_tomo' => trim($this->cfg_tomo),
            'graduation_current_folio' => trim($this->cfg_folio),
            'graduation_next_asiento' => (int) $this->cfg_next_asiento,
            'graduation_act_prefix' => strtoupper(trim($this->cfg_act_prefix)),
            'graduation_next_act_number' => (int) $this->cfg_next_act_number,
            'updated_by' => Auth::id(),
        ];

        $setting->update($newValues);
        InstitutionSetting::clearCache();

        AuditService::log(
            event: 'graduation.consecutives_updated',
            module: 'graduacion',
            auditable: $setting,
            oldValues: $old,
            newValues: $newValues,
            reason: 'Actualización de consecutivos históricos del Libro de Graduaciones'
        );

        $this->loadConsecutivesFromSettings();
        $this->showConsecutivesPanel = false;
        $this->feedback = sprintf(
            'Consecutivos actualizados: Tomo %s · Folio %s · Próximo Asiento %s · Próxima Acta %s.',
            $this->tomo,
            $this->folio,
            $this->asiento,
            $this->act_number
        );
    }

    public function startIssueForEnrollment(int $enrollmentId, bool $withSolvencyException = false): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('graduacion.manage'), 403);

        $enrollment = Enrollment::findOrFail($enrollmentId);
        $this->enrollment_id = $enrollment->id;
        $this->loadConsecutivesFromSettings();

        $existingAct = app(GraduationService::class)->existingActNumberForEdition((int) $enrollment->course_edition_id);
        $this->edition_existing_act_number = $existingAct;
        if ($existingAct !== null) {
            $this->act_number = $existingAct;
        }

        $this->graduation_date = $this->graduation_date ?: now()->toDateString();
        $this->solvency_exception = $withSolvencyException && Auth::user()->hasAnyRole(['direccion', 'super_admin']);
        $this->solvency_exception_reason = '';
        $this->resetValidation();
        $this->feedback = null;
    }

    public function cancelIssue(): void
    {
        $this->enrollment_id = null;
        $this->edition_existing_act_number = null;
        $this->solvency_exception = false;
        $this->solvency_exception_reason = '';
        $this->resetValidation();
    }

    public function issue(GraduationService $graduationService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('graduacion.manage'), 403);

        $this->validate([
            'enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'act_number' => ['required', 'string', 'max:60'],
            'tomo' => ['required', 'string', 'max:30'],
            'folio' => ['required', 'string', 'max:30'],
            'asiento' => ['required', 'string', 'max:30'],
            'graduation_date' => ['required', 'date'],
        ], [
            'act_number.required' => 'Indique el número de Acta (puede usar el sugerido o digitarlo manualmente).',
            'tomo.required' => 'Indique el número de Tomo.',
            'folio.required' => 'Indique el número de Folio.',
            'asiento.required' => 'Indique el número de Asiento.',
        ]);

        $enrollment = Enrollment::with(['student', 'edition.course'])->findOrFail((int) $this->enrollment_id);

        try {
            $record = $graduationService->issueGraduation(
                enrollment: $enrollment,
                tomo: $this->tomo,
                folio: $this->folio,
                asiento: $this->asiento,
                graduationDate: $this->graduation_date,
                templateId: filled($this->template_id) ? (int) $this->template_id : null,
                solvencyException: $this->solvency_exception,
                solvencyExceptionReason: $this->solvency_exception_reason ?: null,
                actor: Auth::user(),
                actNumber: $this->act_number
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0]);
            }

            return;
        }

        $this->reset(['enrollment_id', 'edition_existing_act_number', 'solvency_exception', 'solvency_exception_reason']);
        $this->loadConsecutivesFromSettings();
        $this->feedback = sprintf(
            'Graduación emitida e incorporada al Acta del curso %s (Tomo %s, Folio %s, Asiento %s) con Diploma QR verificable.',
            $record->act_number,
            $record->tomo,
            $record->folio,
            $record->asiento
        );
    }

    public function createTemplate(): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('graduacion.manage'), 403);

        $this->validate([
            'tpl_name' => ['required', 'string', 'max:140'],
            'tpl_header' => ['required', 'string', 'max:200'],
            'tpl_body' => ['required', 'string'],
        ]);

        $tpl = DiplomaTemplate::create([
            'name' => trim($this->tpl_name),
            'header_title' => trim($this->tpl_header),
            'body_template' => trim($this->tpl_body),
            'primary_color' => $this->tpl_primary_color,
            'accent_color' => $this->tpl_accent_color,
            'signatory_one_name' => $this->tpl_signatory_one_name,
            'signatory_one_title' => $this->tpl_signatory_one_title,
            'signatory_two_name' => $this->tpl_signatory_two_name ?: null,
            'signatory_two_title' => $this->tpl_signatory_two_title ?: null,
            'is_default' => false,
            'is_active' => true,
        ]);

        AuditService::log('graduation.template_created', 'graduacion', $tpl);
        $this->tpl_name = '';
        $this->feedback = 'Plantilla gráfica de diploma creada correctamente.';
    }

    public function render(GraduationService $graduationService)
    {
        $editions = CourseEdition::with('course')
            ->whereHas('enrollments', fn ($q) => $q->whereIn('status', ['confirmada', 'en_curso', 'finalizada', 'graduada']))
            ->orderByDesc('id')
            ->get();

        $selectedEditionId = filled($this->selected_edition_id) ? (int) $this->selected_edition_id : null;

        $candidates = Enrollment::with(['student', 'edition.course', 'feeCharges', 'gradeRecords', 'attendanceRecords'])
            ->whereIn('status', ['confirmada', 'en_curso', 'finalizada'])
            ->whereDoesntHave('graduationRecord')
            ->when($selectedEditionId !== null, fn ($q) => $q->where('course_edition_id', $selectedEditionId))
            ->orderBy('course_edition_id')
            ->orderBy('id')
            ->limit(120)
            ->get();

        $candidateRows = $candidates->map(fn (Enrollment $enr) => [
            'enrollment' => $enr,
            'eval' => $graduationService->evaluateEligibility($enr),
        ]);

        $graduations = GraduationRecord::with(['student', 'enrollment.edition.course', 'template', 'solvencyExceptionAuthorizer'])
            ->latest('graduation_date')
            ->latest('id')
            ->limit(120)
            ->get();

        return view('livewire.graduation-page', [
            'editions' => $editions,
            'candidateRows' => $candidateRows,
            'bookConsecutives' => InstitutionSetting::current()->graduationBookConsecutives(),
            'nextActPreview' => GraduationRecord::nextActNumber(),
            'selectedEditionExistingAct' => $selectedEditionId ? $graduationService->existingActNumberForEdition($selectedEditionId) : null,
            'graduations' => $graduations,
            'graduationsByAct' => $graduations->groupBy('act_number'),
            'templates' => DiplomaTemplate::where('is_active', true)->orderByDesc('is_default')->get(),
            'canAuthorizeSolvencyException' => Auth::user()->hasAnyRole(['direccion', 'super_admin']),
        ]);
    }
}
