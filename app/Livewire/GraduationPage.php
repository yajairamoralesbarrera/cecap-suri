<?php

namespace App\Livewire;

use App\Models\Course;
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
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Graduación y Diplomas')]
class GraduationPage extends Component
{
    use WithFileUploads;

    public string $tab = 'issue';

    public ?string $feedback = null;

    // Filtro por curso / cohorte para listar todas las alumnas y aprobar por excepción
    public int|string|null $selected_edition_id = '';

    // Paso 1: Aprobación inline por excepción (Borrador por alumna)
    public int|string|null $draft_exception_enrollment_id = null;

    public bool $draft_solvency_exception = true;

    public string $draft_solvency_exception_reason = '';

    // Paso 1: Registro de solvencia física entregada en oficina CeCap (cuando Finanzas está apagado)
    public int|string|null $office_solvency_enrollment_id = null;

    public string $office_solvency_notes = '';

    // Paso 2: Envío definitivo del Acta consolidada del Curso
    public int|string|null $finalizing_edition_id = null;

    public string $final_act_number = '';

    public ?string $final_existing_act_number = null;

    public string $final_tomo = 'I';

    public string $final_folio = '01';

    public string $final_starting_asiento = '001';

    public string $final_graduation_date = '';

    public int|string|null $final_template_id = null;

    // Emisión directa individual (para rezagadas o emisión en 1 paso)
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

    public float|string $cfg_soft_skills_min_attendance = 80;

    // Plantilla gráfica de diploma (general o por curso, egreso o excelencia)
    public string $tpl_name = '';

    public int|string|null $tpl_course_id = '';

    public string $tpl_type = 'egreso';

    public string $tpl_header = 'Certificado Oficial de Aprovechamiento';

    public string $tpl_body = 'CeCap — SURÍ Proyecto Educativo hace constar que {{student_name}} ({{student_id}}) completó y aprobó "{{course_name}}" con nota final de {{final_grade}}.';

    public string $tpl_primary_color = '#107050';

    public string $tpl_accent_color = '#68A040';

    public string $tpl_signatory_one_name = 'Dirección General CeCap';

    public string $tpl_signatory_one_title = 'Directora General';

    public string $tpl_signatory_two_name = 'Coordinación Académica';

    public string $tpl_signatory_two_title = 'Coordinación Académica';

    public $tpl_background_image = null;

    public function mount(): void
    {
        $this->graduation_date = now()->toDateString();
        $this->final_graduation_date = now()->toDateString();
        $this->template_id = DiplomaTemplate::where('is_default', true)->value('id');
        $this->final_template_id = $this->template_id;
        $this->loadConsecutivesFromSettings();
    }

    protected function loadConsecutivesFromSettings(): void
    {
        $settings = InstitutionSetting::current();
        $cfg = $settings->graduationBookConsecutives();
        $this->cfg_tomo = $cfg['tomo'];
        $this->cfg_folio = $cfg['folio'];
        $this->cfg_next_asiento = $cfg['next_asiento_int'];
        $this->cfg_act_prefix = $cfg['act_prefix'];
        $this->cfg_next_act_number = $cfg['next_act_int'];
        $this->cfg_soft_skills_min_attendance = (float) $settings->softSkillsMinAttendancePercent();

        $this->tomo = $cfg['tomo'];
        $this->folio = $cfg['folio'];
        $this->asiento = $cfg['asiento'];
        $this->act_number = GraduationRecord::nextActNumber();

        $this->final_tomo = $cfg['tomo'];
        $this->final_folio = $cfg['folio'];
        $this->final_starting_asiento = $cfg['asiento'];
        $this->final_act_number = $this->act_number;
    }

    public function saveSoftSkillsMinAttendance(): void
    {
        abort_unless(
            Auth::user()->hasEffectivePermission('graduacion.manage')
            || Auth::user()->hasEffectivePermission('direccion.settings.manage'),
            403
        );

        $this->validate([
            'cfg_soft_skills_min_attendance' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'cfg_soft_skills_min_attendance.required' => 'Indique el porcentaje mínimo de asistencia para la Carta de Habilidades Blandas.',
        ]);

        $setting = InstitutionSetting::query()->firstOrFail();
        $old = ['soft_skills_min_attendance_percent' => $setting->soft_skills_min_attendance_percent];
        $clean = round((float) $this->cfg_soft_skills_min_attendance, 2);

        $setting->update([
            'soft_skills_min_attendance_percent' => $clean,
            'updated_by' => Auth::id(),
        ]);
        InstitutionSetting::clearCache();

        AuditService::log(
            event: 'graduation.soft_skills_min_attendance_updated',
            module: 'graduacion',
            auditable: $setting,
            oldValues: $old,
            newValues: ['soft_skills_min_attendance_percent' => $clean],
            reason: 'Actualización de % mínimo de asistencia para Carta de Habilidades Blandas'
        );

        $this->feedback = sprintf('Mínimo de asistencia para Carta de Habilidades Blandas actualizado a %.0f%%.', $clean);
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->feedback = null;
        $this->resetValidation();
    }

    public function updatedTplType(): void
    {
        if ($this->tpl_type === 'excelencia') {
            $this->tpl_header = 'Diploma de Excelencia Académica';
            $this->tpl_body = 'CeCap — SURÍ Proyecto Educativo otorga la presente distinción honorífica a {{student_name}} ({{student_id}}) por haber alcanzado el Mejor Promedio del curso "{{course_name}}" con una calificación sobresaliente de {{final_grade}} / 100.';
            $this->tpl_primary_color = '#107050';
            $this->tpl_accent_color = '#68A040';
        } else {
            $this->tpl_header = 'Certificado Oficial de Aprovechamiento';
            $this->tpl_body = 'CeCap — SURÍ Proyecto Educativo hace constar que {{student_name}} ({{student_id}}) completó y aprobó "{{course_name}}" con nota final de {{final_grade}}.';
            $this->tpl_primary_color = '#107050';
            $this->tpl_accent_color = '#68A040';
        }
    }

    public function updatedSelectedEditionId(): void
    {
        $this->enrollment_id = null;
        $this->edition_existing_act_number = null;
        $this->draft_exception_enrollment_id = null;
        $this->finalizing_edition_id = null;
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

    // -------------------------------------------------------------------------
    // PASO 1: APROBAR POR ALUMNA EN BORRADOR DEL ACTA DEL CURSO
    // -------------------------------------------------------------------------

    public function approveCandidateDirect(int $enrollmentId, GraduationService $graduationService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('graduacion.manage'), 403);
        $this->resetValidation();

        $enrollment = Enrollment::with(['student', 'edition.course'])->findOrFail($enrollmentId);

        try {
            $graduationService->approveForDraftAct(
                enrollment: $enrollment,
                solvencyException: false,
                solvencyExceptionReason: null,
                actor: Auth::user()
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0]);
            }

            return;
        }

        $this->enrollment_id = null;
        $this->draft_exception_enrollment_id = null;
        $this->feedback = sprintf(
            'Alumna %s aprobada en Borrador para el Acta del curso (%s). Cuando termines de aprobar a las alumnas, pulsa "Emitir Acta Definitiva del Curso".',
            $enrollment->student?->full_name,
            $enrollment->edition?->course?->name
        );
    }

    public function startApproveException(int $enrollmentId): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('graduacion.manage'), 403);

        $this->draft_exception_enrollment_id = $enrollmentId;
        $this->enrollment_id = null;
        $this->draft_solvency_exception = Auth::user()->hasAnyRole(['direccion', 'super_admin']);
        $this->draft_solvency_exception_reason = '';
        $this->resetValidation();
        $this->feedback = null;
    }

    public function cancelApproveException(): void
    {
        $this->draft_exception_enrollment_id = null;
        $this->draft_solvency_exception = true;
        $this->draft_solvency_exception_reason = '';
        $this->resetValidation();
    }

    public function approveCandidateException(GraduationService $graduationService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('graduacion.manage'), 403);
        $this->resetValidation();

        $enrollment = Enrollment::with(['student', 'edition.course'])->findOrFail((int) $this->draft_exception_enrollment_id);

        try {
            $graduationService->approveForDraftAct(
                enrollment: $enrollment,
                solvencyException: $this->draft_solvency_exception,
                solvencyExceptionReason: $this->draft_solvency_exception_reason ?: null,
                actor: Auth::user()
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0]);
            }

            return;
        }

        $this->cancelApproveException();
        $this->feedback = sprintf(
            'Alumna %s aprobada por Excepción en Borrador para el Acta del curso (%s). Lista para el Envío Definitivo.',
            $enrollment->student?->full_name,
            $enrollment->edition?->course?->name
        );
    }

    public function withdrawDraft(int $graduationRecordId, GraduationService $graduationService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('graduacion.manage'), 403);
        $draft = GraduationRecord::with('student')->findOrFail($graduationRecordId);

        try {
            $graduationService->withdrawFromDraftAct($draft, Auth::user());
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0]);
            }

            return;
        }

        $this->feedback = sprintf('Alumna %s retirada del borrador pendiente.', $draft->student?->full_name);
    }

    // -------------------------------------------------------------------------
    // REGISTRO DE SOLVENCIA FÍSICA ENTREGADA EN OFICINA CECAP
    // (Directora, Coord. Académica, Coord. de Área, Secretaría, Asistente Admin.)
    // -------------------------------------------------------------------------

    public function startRecordOfficeSolvency(int $enrollmentId): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('graduacion.solvency_certificate.record'), 403);

        $enrollment = Enrollment::findOrFail($enrollmentId);
        $this->office_solvency_enrollment_id = $enrollment->id;
        $this->office_solvency_notes = (string) ($enrollment->office_solvency_notes ?? '');
        $this->draft_exception_enrollment_id = null;
        $this->enrollment_id = null;
        $this->resetValidation();
        $this->feedback = null;
    }

    public function cancelRecordOfficeSolvency(): void
    {
        $this->office_solvency_enrollment_id = null;
        $this->office_solvency_notes = '';
        $this->resetValidation();
    }

    public function saveOfficeSolvencyDelivery(GraduationService $graduationService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('graduacion.solvency_certificate.record'), 403);

        $this->validate([
            'office_solvency_enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'office_solvency_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $enrollment = Enrollment::with('student')->findOrFail((int) $this->office_solvency_enrollment_id);
        $graduationService->recordOfficeSolvencyDelivery(
            enrollment: $enrollment,
            delivered: true,
            notes: $this->office_solvency_notes ?: null,
            actor: Auth::user()
        );

        $this->cancelRecordOfficeSolvency();
        $this->feedback = sprintf(
            'Solvencia física entregada en oficina registrada para %s. La alumna queda solvente para graduación.',
            $enrollment->student?->full_name
        );
    }

    public function revertOfficeSolvencyDelivery(int $enrollmentId, GraduationService $graduationService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('graduacion.solvency_certificate.record'), 403);

        $enrollment = Enrollment::with('student')->findOrFail($enrollmentId);
        $graduationService->recordOfficeSolvencyDelivery(
            enrollment: $enrollment,
            delivered: false,
            notes: 'Reversión de entrega de solvencia en oficina',
            actor: Auth::user()
        );

        $this->feedback = sprintf(
            'Registro de solvencia en oficina revertido para %s.',
            $enrollment->student?->full_name
        );
    }

    // -------------------------------------------------------------------------
    // PASO 2: ENVÍO DEFINITIVO DEL ACTA CONSOLIDADA DEL CURSO
    // -------------------------------------------------------------------------

    public function startFinalizeEdition(int $courseEditionId, GraduationService $graduationService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('graduacion.manage'), 403);

        $edition = CourseEdition::with('course')->findOrFail($courseEditionId);
        $this->finalizing_edition_id = $edition->id;
        $this->loadConsecutivesFromSettings();

        $existingAct = $graduationService->existingActNumberForEdition($edition->id);
        $this->final_existing_act_number = $existingAct;
        $this->final_act_number = $existingAct ?? GraduationRecord::nextActNumber();
        $this->final_graduation_date = $this->final_graduation_date ?: now()->toDateString();

        $resolvedTemplate = DiplomaTemplate::resolveForCourse($edition->course_id, 'egreso');
        $this->final_template_id = $resolvedTemplate?->id ?? DiplomaTemplate::where('is_default', true)->value('id');
        $this->resetValidation();
        $this->feedback = null;
    }

    public function cancelFinalizeEdition(): void
    {
        $this->finalizing_edition_id = null;
        $this->final_existing_act_number = null;
        $this->resetValidation();
    }

    public function finalizeEdition(GraduationService $graduationService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('graduacion.manage'), 403);

        $this->validate([
            'finalizing_edition_id' => ['required', 'integer', 'exists:course_editions,id'],
            'final_act_number' => ['required', 'string', 'max:60'],
            'final_tomo' => ['required', 'string', 'max:30'],
            'final_folio' => ['required', 'string', 'max:30'],
            'final_starting_asiento' => ['required', 'string', 'max:30'],
            'final_graduation_date' => ['required', 'date'],
        ], [
            'final_act_number.required' => 'Indique el N.° de Acta oficial del curso.',
            'final_tomo.required' => 'Indique el Tomo del libro.',
            'final_folio.required' => 'Indique el Folio del libro.',
            'final_starting_asiento.required' => 'Indique el Asiento inicial para las graduadas.',
        ]);

        try {
            $emitted = $graduationService->finalizeEditionAct(
                courseEditionId: (int) $this->finalizing_edition_id,
                tomo: $this->final_tomo,
                folio: $this->final_folio,
                startingAsiento: $this->final_starting_asiento,
                graduationDate: $this->final_graduation_date,
                templateId: filled($this->final_template_id) ? (int) $this->final_template_id : null,
                actNumber: $this->final_act_number,
                actor: Auth::user()
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0]);
            }

            return;
        }

        $actNum = $emitted->first()?->act_number;
        $topNames = GraduationRecord::with('student')
            ->where('status', 'emitido')
            ->where('act_number', $actNum)
            ->where('is_academic_excellence', true)
            ->get()
            ->pluck('student.full_name')
            ->filter()
            ->implode(', ');

        $this->finalizing_edition_id = null;
        $this->final_existing_act_number = null;
        $this->loadConsecutivesFromSettings();

        $this->feedback = sprintf(
            'Envío definitivo completado: Acta %s emitida para %d graduada(s) con sus Asientos y Diplomas QR.%s',
            $actNum,
            $emitted->count(),
            $topNames ? ' ★ Diploma de Excelencia Académica asignado a: '.$topNames.'.' : ''
        );
    }

    // -------------------------------------------------------------------------
    // EMISIÓN INDIVIDUAL DIRECTA (compatibilidad / rezagadas)
    // -------------------------------------------------------------------------

    public function startIssueForEnrollment(int $enrollmentId, bool $withSolvencyException = false): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('graduacion.manage'), 403);

        $enrollment = Enrollment::with('edition')->findOrFail($enrollmentId);
        $this->enrollment_id = $enrollment->id;
        $this->draft_exception_enrollment_id = null;
        $this->loadConsecutivesFromSettings();

        $existingAct = app(GraduationService::class)->existingActNumberForEdition((int) $enrollment->course_edition_id);
        $this->edition_existing_act_number = $existingAct;
        if ($existingAct !== null) {
            $this->act_number = $existingAct;
        }

        $resolvedTemplate = DiplomaTemplate::resolveForCourse($enrollment->edition?->course_id, 'egreso');
        if ($resolvedTemplate) {
            $this->template_id = $resolvedTemplate->id;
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

    // -------------------------------------------------------------------------
    // PLANTILLAS GRÁFICAS DE DIPLOMA (GENERAL O POR CURSO / EGRESO O EXCELENCIA)
    // -------------------------------------------------------------------------

    public function createTemplate(): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('graduacion.manage'), 403);

        $this->validate([
            'tpl_name' => ['required', 'string', 'max:140'],
            'tpl_course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'tpl_type' => ['required', 'in:egreso,excelencia'],
            'tpl_header' => ['required', 'string', 'max:200'],
            'tpl_body' => ['required', 'string'],
            'tpl_background_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:10240'],
        ], [
            'tpl_background_image.image' => 'El fondo de la plantilla debe ser una imagen válida (PNG, JPG o WEBP).',
            'tpl_background_image.max' => 'La imagen de plantilla no debe exceder 10 MB.',
        ]);

        $bgPath = null;
        if ($this->tpl_background_image) {
            $bgPath = $this->tpl_background_image->store('diploma-templates', 'public');
        }

        $tpl = DiplomaTemplate::create([
            'name' => trim($this->tpl_name),
            'course_id' => filled($this->tpl_course_id) ? (int) $this->tpl_course_id : null,
            'template_type' => $this->tpl_type,
            'header_title' => trim($this->tpl_header),
            'body_template' => trim($this->tpl_body),
            'primary_color' => $this->tpl_primary_color,
            'accent_color' => $this->tpl_accent_color,
            'background_image_path' => $bgPath,
            'signatory_one_name' => $this->tpl_signatory_one_name,
            'signatory_one_title' => $this->tpl_signatory_one_title,
            'signatory_two_name' => $this->tpl_signatory_two_name ?: null,
            'signatory_two_title' => $this->tpl_signatory_two_title ?: null,
            'is_default' => false,
            'is_active' => true,
        ]);

        AuditService::log('graduation.template_created', 'graduacion', $tpl, newValues: $tpl->only(['name', 'course_id', 'template_type', 'background_image_path']));
        $this->reset(['tpl_name', 'tpl_course_id', 'tpl_background_image']);
        $this->tpl_type = 'egreso';
        $this->updatedTplType();
        $this->feedback = 'Plantilla gráfica de diploma creada correctamente.';
    }

    public function render(GraduationService $graduationService)
    {
        $editions = CourseEdition::with('course')
            ->whereHas('enrollments', fn ($q) => $q->whereIn('status', ['confirmada', 'en_curso', 'finalizada', 'graduada']))
            ->orderByDesc('id')
            ->get();

        $selectedEditionId = filled($this->selected_edition_id) ? (int) $this->selected_edition_id : null;

        // Candidatas que aún no están en 'borrador' ni en 'emitido'
        $candidates = Enrollment::with(['student', 'edition.course', 'feeCharges', 'gradeRecords', 'attendanceRecords', 'graduationRecord', 'officeSolvencyRecordedByUser'])
            ->whereIn('status', ['confirmada', 'en_curso', 'finalizada'])
            ->where(function ($q) {
                $q->whereDoesntHave('graduationRecord')
                    ->orWhereHas('graduationRecord', fn ($sub) => $sub->where('status', 'retirada_borrador'));
            })
            ->when($selectedEditionId !== null, fn ($q) => $q->where('course_edition_id', $selectedEditionId))
            ->orderBy('course_edition_id')
            ->orderBy('id')
            ->limit(120)
            ->get();

        $candidateRows = $candidates->map(fn (Enrollment $enr) => [
            'enrollment' => $enr,
            'eval' => $graduationService->evaluateEligibility($enr),
        ]);

        // Paso 1 -> Paso 2: Alumnas aprobadas en Borrador pendientes de Envío Definitivo del Curso
        $draftRecords = GraduationRecord::with(['student', 'enrollment.edition.course', 'approver', 'solvencyExceptionAuthorizer'])
            ->where('status', 'borrador')
            ->when($selectedEditionId !== null, fn ($q) => $q->whereHas('enrollment', fn ($sub) => $sub->where('course_edition_id', $selectedEditionId)))
            ->orderBy('id')
            ->get();

        $draftsByEdition = $draftRecords->groupBy(fn (GraduationRecord $g) => $g->enrollment?->course_edition_id);

        // Libro Oficial: solo Actas definitivas emitidas
        $graduations = GraduationRecord::with(['student', 'enrollment.edition.course.category', 'template', 'solvencyExceptionAuthorizer'])
            ->where('status', 'emitido')
            ->latest('graduation_date')
            ->latest('id')
            ->limit(120)
            ->get();

        // Elegibilidad para Carta de Habilidades Blandas (por alumna y su curso)
        $ssEnrollments = Enrollment::with(['student', 'edition.course.category'])
            ->whereIn('status', ['confirmada', 'en_curso', 'finalizada', 'graduada'])
            ->when($selectedEditionId !== null, fn ($q) => $q->where('course_edition_id', $selectedEditionId))
            ->orderByDesc('id')
            ->limit(150)
            ->get()
            ->unique('student_id')
            ->values();

        $softSkillsLetterRows = $ssEnrollments->map(function (Enrollment $enr) use ($graduationService) {
            return [
                'student' => $enr->student,
                'course' => $enr->edition?->course,
                'edition' => $enr->edition,
                'eval' => $enr->student ? $graduationService->evaluateSoftSkillsLetterEligibility($enr->student) : null,
            ];
        })->filter(fn ($row) => $row['student'] !== null)->values();

        $softSkillsEligibilityByStudentId = [];
        foreach ($graduations as $grad) {
            if ($grad->student && ! isset($softSkillsEligibilityByStudentId[$grad->student_id])) {
                $softSkillsEligibilityByStudentId[$grad->student_id] = $graduationService->evaluateSoftSkillsLetterEligibility($grad->student);
            }
        }

        $settings = InstitutionSetting::current();

        return view('livewire.graduation-page', [
            'editions' => $editions,
            'courses' => Course::query()->where('is_active', true)->orderBy('name')->get(),
            'candidateRows' => $candidateRows,
            'draftRecords' => $draftRecords,
            'draftsByEdition' => $draftsByEdition,
            'bookConsecutives' => $settings->graduationBookConsecutives(),
            'nextActPreview' => GraduationRecord::nextActNumber(),
            'selectedEditionExistingAct' => $selectedEditionId ? $graduationService->existingActNumberForEdition($selectedEditionId) : null,
            'graduations' => $graduations,
            'graduationsByAct' => $graduations->groupBy('act_number'),
            'softSkillsLetterRows' => $softSkillsLetterRows,
            'softSkillsEligibilityByStudentId' => $softSkillsEligibilityByStudentId,
            'softSkillsMinAttendance' => $settings->softSkillsMinAttendancePercent(),
            'directorSignatory' => $settings->resolveDirectorSignatory(),
            'academicCoordinatorSignatory' => $settings->resolveAcademicCoordinatorSignatory(),
            'softSkillsTeacherSignatory' => $settings->resolveSoftSkillsTeacherSignatory(null),
            'defaultCoordinatorSignatory' => $settings->resolveCoordinatorSignatory(null),
            'templates' => DiplomaTemplate::with('course')->where('is_active', true)->orderByDesc('is_default')->orderByDesc('id')->get(),
            'canAuthorizeSolvencyException' => Auth::user()->hasAnyRole(['direccion', 'super_admin']),
            'financeModuleEnabled' => $settings->isModuleEnabled('finanzas'),
            'solvencyRequired' => (bool) $settings->require_financial_solvency_for_graduation,
            'canRecordOfficeSolvency' => Auth::user()->hasEffectivePermission('graduacion.solvency_certificate.record'),
        ]);
    }
}
