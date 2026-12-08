<?php

namespace App\Livewire;

use App\Models\CourseEdition;
use App\Models\InstitutionSetting;
use App\Models\Picklist;
use App\Models\StaffAttendance;
use App\Models\StaffContract;
use App\Models\StaffMember;
use App\Models\StaffPayment;
use App\Services\AttachmentService;
use App\Services\AuditService;
use App\Services\StaffPayrollService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Colaboradores')]
class StaffPage extends Component
{
    use WithFileUploads;

    public string $tab = 'directory';

    public ?string $feedback = null;

    // Alta de Personal (correo obligatorio + atestados profesionales OBLIGATORIOS para teacher/both)
    public string $staff_role_type = 'teacher';

    public string $first_name = '';

    public string $last_name = '';

    public string $second_last_name = '';

    public string $identification_type = 'cedula_nacional';

    public string $identification_number = '';

    public string $email = '';

    public string $recovery_email = '';

    public string $phone = '';

    public string $birth_date = '';

    public string $specialty = '';

    public string $specialty_1 = '';

    public string $specialty_2 = '';

    public string $specialty_3 = '';

    public string $academic_degree = '';

    public string $hiring_regime = 'planilla_laboral';

    public $identification_file = null;

    public $credentials_file = null;

    public array $credentials_files = [];

    public $signed_contract_file = null;

    // Filtros de consulta en Expedientes de Colaboradores
    public string $search = '';

    public string $filter_role_type = '';

    public string $filter_regime = '';

    // Carga inline de atestados adicionales en un expediente existente
    public ?int $attachingCredentialsStaffId = null;

    public array $extra_credentials_files = [];

    public string $extra_credentials_notes = '';

    // Edición inline auditada de colaborador existente
    public ?int $editingStaffId = null;

    public string $edit_staff_role_type = 'teacher';

    public string $edit_hiring_regime = 'planilla_laboral';

    public string $edit_status = 'activo';

    public string $edit_identification_type = 'cedula_nacional';

    public string $edit_identification_number = '';

    public string $edit_first_name = '';

    public string $edit_last_name = '';

    public string $edit_second_last_name = '';

    public string $edit_birth_date = '';

    public string $edit_email = '';

    public string $edit_recovery_email = '';

    public string $edit_phone = '';

    public string $edit_academic_degree = '';

    public string $edit_specialty_1 = '';

    public string $edit_specialty_2 = '';

    public string $edit_specialty_3 = '';

    public string $edit_notes = '';

    public $edit_identification_file = null;

    public array $edit_credentials_files = [];

    public $edit_signed_contract_file = null;

    // Carga inline de contrato firmado sobre un contrato existente
    public ?int $attachingContractId = null;

    public $existing_contract_signed_file = null;

    public string $existing_contract_signed_notes = '';

    // Contrato CR (Planilla Laboral vs Servicios Profesionales; editable o archivo adjunto)
    public ?int $contract_staff_id = null;

    public string $contract_regime = 'planilla_laboral';

    public string $contract_mode = 'editable';

    public string $contract_title = 'Contrato de Docencia Técnica CeCap SURÍ';

    public string $contract_start_date = '';

    public ?string $contract_end_date = null;

    public float $contract_gross = 450000;

    public float|string|null $contract_technical_hourly_rate = '';

    public float|string|null $contract_soft_skills_flat_rate = '';

    public string $contract_rate_unit = 'mensual';

    public float $contract_ccss_rate = 10.67;

    public float $contract_bp_rate = 1.00;

    public float $contract_income_tax_rate = 0.00;

    public bool $contract_aguinaldo = true;

    public bool $contract_vacations = true;

    public float $contract_iva_rate = 2.00;

    public string $contract_body = "Entre CeCap — SURÍ Proyecto Educativo y la persona contratada se acuerdan las funciones docentes/administrativas bajo la legislación vigente de Costa Rica.";

    public $contract_pdf_file = null;

    // Asistencia Docente y Validación
    public ?int $att_staff_id = null;

    public string $att_class_type = 'clase_tecnica';

    public ?int $att_edition_id = null;

    public string $att_date = '';

    public string $att_start_time = '08:00';

    public string $att_end_time = '11:00';

    public float|string $att_hours = 3;

    public string $att_topic = '';

    public string $att_notes = '';

    public string $att_filter_status = '';

    public ?int $rejectingAttendanceId = null;

    public string $reject_attendance_reason = '';

    // Pago CR (Planilla Laboral vs Servicios Profesionales con Factura Electrónica CR adjunta y validada)
    public ?int $pay_contract_id = null;

    public string $pay_period_label = '';

    public string $pay_period_start = '';

    public string $pay_period_end = '';

    public string $pay_date = '';

    public float|string $pay_gross_amount = 0;

    public float|string $pay_technical_hours = 0;

    public float|string $pay_validated_technical_hours = 0;

    public float|string $pay_projected_technical_hours = 0;

    public float|string $pay_technical_hourly_rate = 0;

    public int|string $pay_soft_skills_sessions = 0;

    public int|string $pay_projected_soft_skills_sessions = 0;

    public float|string $pay_soft_skills_flat_rate = 0;

    public array $pay_attendance_ids = [];

    /** @var array<string, mixed>|null */
    public ?array $projectionPreview = null;

    public string $pay_method = 'transferencia';

    public string $pay_hacienda_key = '';

    public string $pay_reference = '';

    public $pay_invoice_file = null;

    public $pay_invoice_xml_file = null;

    public function mount(): void
    {
        $settings = InstitutionSetting::current();
        $this->contract_start_date = now()->toDateString();
        $this->contract_technical_hourly_rate = (float) $settings->profTechnicalHourlyRate();
        $this->contract_soft_skills_flat_rate = (float) $settings->profSoftSkillsFlatRate();
        $this->att_date = now()->toDateString();
        $this->pay_date = now()->toDateString();
        $this->pay_period_label = now()->translatedFormat('F Y');

        // Ciclo habitual CeCap (pago día 15, recepción de factura hasta día 11): 16 mes anterior -> 15 mes actual
        $today = now();
        if ($today->day <= 15) {
            $this->pay_period_start = $today->copy()->subMonthNoOverflow()->day(16)->toDateString();
            $this->pay_period_end = $today->copy()->day(15)->toDateString();
        } else {
            $this->pay_period_start = $today->copy()->day(16)->toDateString();
            $this->pay_period_end = $today->copy()->addMonthNoOverflow()->day(15)->toDateString();
        }
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->feedback = null;
        $this->resetValidation();
    }

    public function updatedPayContractId($value): void
    {
        $this->pay_attendance_ids = [];
        $this->pay_technical_hours = 0;
        $this->pay_validated_technical_hours = 0;
        $this->pay_projected_technical_hours = 0;
        $this->pay_soft_skills_sessions = 0;
        $this->pay_projected_soft_skills_sessions = 0;
        $this->projectionPreview = null;

        if (! $value) {
            return;
        }
        $contract = StaffContract::find($value);
        if ($contract) {
            $this->pay_gross_amount = (float) $contract->gross_salary_or_rate;
            if ($contract->hiring_regime === 'servicios_profesionales') {
                $this->pay_technical_hourly_rate = $contract->effectiveTechnicalHourlyRate();
                $this->pay_soft_skills_flat_rate = $contract->effectiveSoftSkillsFlatRate();
            }
        }
    }

    public function updatedPayTechnicalHours(): void
    {
        $this->recalculateProfessionalGross();
    }

    public function updatedPayTechnicalHourlyRate(): void
    {
        $this->recalculateProfessionalGross();
    }

    public function updatedPaySoftSkillsSessions(): void
    {
        $this->recalculateProfessionalGross();
    }

    public function updatedPaySoftSkillsFlatRate(): void
    {
        $this->recalculateProfessionalGross();
    }

    protected function recalculateProfessionalGross(): void
    {
        if (! $this->pay_contract_id) {
            return;
        }
        $contract = StaffContract::find($this->pay_contract_id);
        if (! $contract || $contract->hiring_regime !== 'servicios_profesionales') {
            return;
        }

        $hours = max(0.0, (float) $this->pay_technical_hours);
        $techRate = max(0.0, (float) $this->pay_technical_hourly_rate);
        $sessions = max(0, (int) $this->pay_soft_skills_sessions);
        $hbRate = max(0.0, (float) $this->pay_soft_skills_flat_rate);

        if ($hours > 0 || $sessions > 0) {
            $this->pay_gross_amount = round(($hours * $techRate) + ($sessions * $hbRate), 2);
        }
    }

    public function loadValidatedAttendanceForPayment(StaffPayrollService $payrollService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('personal.payroll.manage'), 403);
        if (! $this->pay_contract_id) {
            return;
        }

        $contract = StaffContract::with('staffMember')->findOrFail($this->pay_contract_id);
        $summary = $payrollService->summarizeValidatedUnpaidAttendance($contract->staff_member_id);

        if ($summary['count'] === 0) {
            $this->addError('pay_contract_id', 'No hay asistencias docentes validadas pendientes de liquidar para esta colaboradora.');

            return;
        }

        $this->projectionPreview = null;
        $this->pay_technical_hours = $summary['technical_hours'];
        $this->pay_validated_technical_hours = $summary['technical_hours'];
        $this->pay_projected_technical_hours = 0;
        $this->pay_soft_skills_sessions = $summary['soft_skills_sessions'];
        $this->pay_projected_soft_skills_sessions = 0;
        $this->pay_technical_hourly_rate = $contract->effectiveTechnicalHourlyRate();
        $this->pay_soft_skills_flat_rate = $contract->effectiveSoftSkillsFlatRate();
        $this->pay_attendance_ids = $summary['attendance_ids'];

        $calc = $payrollService->calculateProfessionalServicesFromClasses(
            contract: $contract,
            technicalHours: $summary['technical_hours'],
            softSkillsSessions: $summary['soft_skills_sessions'],
            technicalHourlyRate: (float) $this->pay_technical_hourly_rate,
            softSkillsFlatRate: (float) $this->pay_soft_skills_flat_rate
        );
        $this->pay_gross_amount = $calc['gross_amount'];
        $this->feedback = sprintf(
            'Cargadas %d asistencia(s) validada(s): %.2f h técnicas + %d sesión(es) Habilidades Blandas = ₡%s bruto.',
            $summary['count'],
            $summary['technical_hours'],
            $summary['soft_skills_sessions'],
            number_format($calc['gross_amount'], 2)
        );
    }

    public function projectPeriodForPayment(StaffPayrollService $payrollService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('personal.payroll.manage'), 403);
        if (! $this->pay_contract_id) {
            $this->addError('pay_contract_id', 'Seleccione primero el contrato de Servicios Profesionales.');

            return;
        }

        $this->validate([
            'pay_period_start' => ['required', 'date'],
            'pay_period_end' => ['required', 'date', 'after_or_equal:pay_period_start'],
        ], [
            'pay_period_start.required' => 'Indique la fecha de inicio del período de facturación.',
            'pay_period_end.required' => 'Indique la fecha de corte / pago del período (ej. día 15).',
            'pay_period_end.after_or_equal' => 'La fecha de corte debe ser igual o posterior al inicio del período.',
        ]);

        $contract = StaffContract::with('staffMember')->findOrFail($this->pay_contract_id);
        if ($contract->hiring_regime !== 'servicios_profesionales') {
            $this->addError('pay_contract_id', 'La proyección de período aplica únicamente a contratos de Servicios Profesionales.');

            return;
        }

        try {
            $proj = $payrollService->projectProfessionalPeriod(
                contract: $contract,
                periodStart: $this->pay_period_start,
                periodEnd: $this->pay_period_end
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0]);
            }

            return;
        }

        $this->projectionPreview = $proj;
        $this->pay_technical_hourly_rate = $contract->effectiveTechnicalHourlyRate();
        $this->pay_soft_skills_flat_rate = $contract->effectiveSoftSkillsFlatRate();
        $this->pay_technical_hours = $proj['total_technical_hours'];
        $this->pay_validated_technical_hours = $proj['validated_technical_hours'];
        $this->pay_projected_technical_hours = $proj['projected_technical_hours'];
        $this->pay_soft_skills_sessions = $proj['total_soft_skills_sessions'];
        $this->pay_projected_soft_skills_sessions = 0;
        $this->pay_attendance_ids = $proj['validated_attendance_ids'];
        $this->pay_gross_amount = $proj['gross_amount'];
        $this->pay_period_label = sprintf(
            '%s al %s',
            \Carbon\Carbon::parse($this->pay_period_start)->format('d/m/Y'),
            \Carbon\Carbon::parse($this->pay_period_end)->format('d/m/Y')
        );

        if ($proj['total_technical_hours'] <= 0 && $proj['total_soft_skills_sessions'] <= 0) {
            $this->feedback = sprintf(
                'Proyección del %s al %s: no se encontraron asistencias validadas ni clases programadas en horario activo para %s.',
                \Carbon\Carbon::parse($this->pay_period_start)->format('d/m/Y'),
                \Carbon\Carbon::parse($this->pay_period_end)->format('d/m/Y'),
                $contract->staffMember?->full_name ?? 'la profesora'
            );

            return;
        }

        $this->feedback = sprintf(
            'Pre-Liquidación lista (%s): %.2f h validadas + %.2f h proyectadas hasta corte = %.2f h totales · Monto Autorizado a Facturar (c/IVA): ₡%s.',
            $this->pay_period_label,
            $proj['validated_technical_hours'],
            $proj['projected_technical_hours'],
            $proj['total_technical_hours'],
            number_format($proj['net_amount'], 2)
        );
    }

    public function createStaff(AttachmentService $attachmentService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('personal.manage'), 403);

        $validIdTypes = array_keys(Picklist::optionsFor('id_type'));

        $rules = [
            'staff_role_type' => ['required', 'in:teacher,administrative,both'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'identification_type' => ['required', 'string', 'max:40', \Illuminate\Validation\Rule::in($validIdTypes)],
            'identification_number' => ['required', 'string', 'max:40', new \App\Rules\ValidIdentificationNumber($this->identification_type), 'unique:staff_members,identification_number'],
            'birth_date' => ['required', 'date', 'before:today'],
            'email' => ['required', 'email', 'max:255', new \App\Rules\InstitutionalEmailDomain()],
            'recovery_email' => ['nullable', 'email', 'max:255', new \App\Rules\ValidEmailDomain()],
            'phone' => ['required', 'string', 'max:30'],
            'academic_degree' => ['nullable', 'string', 'max:140'],
            'specialty' => ['nullable', 'string', 'max:140'],
            'specialty_1' => ['nullable', 'string', 'max:140'],
            'specialty_2' => ['nullable', 'string', 'max:140'],
            'specialty_3' => ['nullable', 'string', 'max:140'],
            'hiring_regime' => ['required', 'in:planilla_laboral,servicios_profesionales'],
            'identification_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:256000'],
            'credentials_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:256000'],
            'credentials_files' => ['nullable', 'array', 'max:10'],
            'credentials_files.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:256000'],
            'signed_contract_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:256000'],
        ];

        // Atestados Profesionales OBLIGATORIOS para Profesoras (teacher / both)
        if (in_array($this->staff_role_type, ['teacher', 'both'], true) && empty($this->credentials_files)) {
            $rules['credentials_file'] = ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:256000'];
        }

        $this->validate($rules, [
            'identification_type.in' => 'Seleccione un tipo de identificación válido.',
            'birth_date.required' => 'La fecha de nacimiento es obligatoria en el expediente de Colaboradores.',
            'birth_date.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
            'email.required' => 'El correo institucional (@proyectosuri.org) es obligatorio en Colaboradores.',
            'identification_file.required' => 'Debe adjuntar el documento de identificación (Cédula / DIMEX / Pasaporte).',
            'credentials_file.required' => 'Los Atestados Profesionales (títulos/certificaciones) son OBLIGATORIOS para Profesoras (docente o mixto).',
            'credentials_files.max' => 'Puede adjuntar hasta 10 archivos de atestados por carga.',
            'credentials_files.*.mimes' => 'Cada atestado debe ser PDF, JPG, PNG o WebP.',
        ]);

        $cleanEmail = strtolower(trim($this->email));
        $cleanRecovery = filled($this->recovery_email) ? strtolower(trim($this->recovery_email)) : null;
        if ($cleanRecovery && $cleanRecovery === $cleanEmail) {
            $this->addError('recovery_email', 'El correo de recuperación debe ser distinto al correo institucional.');

            return;
        }

        $rawSpecialties = [
            trim($this->specialty_1 !== '' ? $this->specialty_1 : $this->specialty),
            trim($this->specialty_2),
            trim($this->specialty_3),
        ];
        $specialties = [];
        $seen = [];
        foreach ($rawSpecialties as $spec) {
            if ($spec === '') {
                continue;
            }
            $norm = mb_strtolower($spec);
            if (! isset($seen[$norm])) {
                $seen[$norm] = true;
                $specialties[] = $spec;
            }
            if (count($specialties) === 3) {
                break;
            }
        }

        $member = StaffMember::create([
            'staff_code' => StaffMember::nextCode(),
            'staff_role_type' => $this->staff_role_type,
            'first_name' => trim($this->first_name),
            'last_name' => trim($this->last_name),
            'second_last_name' => $this->second_last_name ?: null,
            'identification_type' => $this->identification_type,
            'identification_number' => trim($this->identification_number),
            'birth_date' => $this->birth_date,
            'email' => $cleanEmail,
            'recovery_email' => $cleanRecovery,
            'phone' => trim($this->phone),
            'academic_degree' => trim($this->academic_degree) !== '' ? trim($this->academic_degree) : null,
            'specialty' => ! empty($specialties) ? implode(' · ', $specialties) : null,
            'specialties' => ! empty($specialties) ? $specialties : null,
            'hiring_regime' => $this->hiring_regime,
            'status' => 'activo',
            'created_by' => Auth::id(),
        ]);

        if ($this->identification_file) {
            $attachmentService->store($member, $this->identification_file, 'cedula_dimex', 'Documento de identificación personal');
        }

        $credentialUploads = [];
        if ($this->credentials_file) {
            $credentialUploads[] = $this->credentials_file;
        }
        foreach ($this->credentials_files as $credFile) {
            if ($credFile) {
                $credentialUploads[] = $credFile;
            }
        }
        foreach ($credentialUploads as $credFile) {
            $attachmentService->store(
                attachable: $member,
                file: $credFile,
                documentType: 'atestado_profesional',
                notes: 'Atestado profesional verificado al ingreso',
                replaceExisting: false
            );
        }

        if ($this->signed_contract_file) {
            $attachmentService->store($member, $this->signed_contract_file, 'contrato_pdf', 'Contrato existente / firmado adjunto al ingreso');
        }

        AuditService::log('staff.member_created', 'personal', $member, null, $member->only(['staff_code', 'staff_role_type', 'email', 'recovery_email', 'hiring_regime', 'birth_date', 'academic_degree', 'specialties']));
        $this->reset(['first_name', 'last_name', 'second_last_name', 'identification_number', 'birth_date', 'email', 'recovery_email', 'phone', 'specialty', 'specialty_1', 'specialty_2', 'specialty_3', 'academic_degree', 'identification_file', 'credentials_file', 'credentials_files', 'signed_contract_file']);
        $this->identification_type = 'cedula_nacional';
        $this->feedback = 'Colaboradora registrada correctamente con su expediente y documentos privados.';
    }

    public function clearDirectoryFilters(): void
    {
        $this->reset(['search', 'filter_role_type', 'filter_regime']);
    }

    public function startAttachCredentials(int $staffId): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('personal.manage'), 403);
        $this->editingStaffId = null;
        $this->attachingCredentialsStaffId = $staffId;
        $this->extra_credentials_files = [];
        $this->extra_credentials_notes = '';
        $this->resetValidation();
        $this->feedback = null;
    }

    public function cancelAttachCredentials(): void
    {
        $this->attachingCredentialsStaffId = null;
        $this->reset(['extra_credentials_files', 'extra_credentials_notes']);
        $this->resetValidation();
    }

    public function uploadExtraCredentials(AttachmentService $attachmentService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('personal.manage'), 403);
        if (! $this->attachingCredentialsStaffId) {
            return;
        }

        $this->validate([
            'extra_credentials_files' => ['required', 'array', 'min:1', 'max:10'],
            'extra_credentials_files.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:256000'],
            'extra_credentials_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'extra_credentials_files.required' => 'Seleccione al menos un archivo de atestado (PDF o imagen).',
            'extra_credentials_files.min' => 'Seleccione al menos un archivo de atestado (PDF o imagen).',
            'extra_credentials_files.max' => 'Puede adjuntar hasta 10 atestados por carga.',
            'extra_credentials_files.*.mimes' => 'Cada atestado debe ser PDF, JPG, PNG o WebP.',
        ]);

        $member = StaffMember::findOrFail($this->attachingCredentialsStaffId);
        $notes = trim($this->extra_credentials_notes) !== ''
            ? trim($this->extra_credentials_notes)
            : 'Atestado profesional adicional adjuntado al expediente';

        $uploadedCount = 0;
        foreach ($this->extra_credentials_files as $file) {
            if (! $file) {
                continue;
            }
            $attachmentService->store(
                attachable: $member,
                file: $file,
                documentType: 'atestado_profesional',
                notes: $notes,
                replaceExisting: false
            );
            $uploadedCount++;
        }

        AuditService::log(
            event: 'staff.credentials_added',
            module: 'personal',
            auditable: $member,
            newValues: ['count' => $uploadedCount, 'notes' => $notes]
        );

        $this->cancelAttachCredentials();
        $this->feedback = sprintf(
            '%d %s agregado(s) al expediente de %s sin reemplazar los anteriores.',
            $uploadedCount,
            $uploadedCount === 1 ? 'atestado profesional' : 'atestados profesionales',
            $member->full_name
        );
    }

    public function startEditStaff(int $staffId): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('personal.manage'), 403);
        $member = StaffMember::findOrFail($staffId);

        $this->attachingCredentialsStaffId = null;
        $this->editingStaffId = $member->id;
        $this->edit_staff_role_type = in_array($member->staff_role_type, ['teacher', 'administrative', 'both'], true)
            ? $member->staff_role_type
            : 'administrative';
        $this->edit_hiring_regime = $member->hiring_regime ?: 'planilla_laboral';
        $this->edit_status = in_array($member->status, ['activo', 'inactivo'], true) ? $member->status : 'activo';
        $this->edit_identification_type = $member->identification_type ?: 'cedula_nacional';
        $this->edit_identification_number = (string) $member->identification_number;
        $this->edit_first_name = (string) $member->first_name;
        $this->edit_last_name = (string) $member->last_name;
        $this->edit_second_last_name = (string) ($member->second_last_name ?? '');
        $this->edit_birth_date = $member->birth_date?->toDateString() ?? '';
        $this->edit_email = (string) $member->email;
        $this->edit_recovery_email = (string) ($member->recovery_email ?? '');
        $this->edit_phone = (string) ($member->phone ?? '');
        $this->edit_academic_degree = (string) ($member->academic_degree ?? '');

        $specs = $member->specialties_list;
        $this->edit_specialty_1 = $specs[0] ?? '';
        $this->edit_specialty_2 = $specs[1] ?? '';
        $this->edit_specialty_3 = $specs[2] ?? '';
        $this->edit_notes = (string) ($member->notes ?? '');
        $this->edit_identification_file = null;
        $this->edit_credentials_files = [];
        $this->edit_signed_contract_file = null;

        $this->resetValidation();
        $this->feedback = null;
    }

    public function cancelEditStaff(): void
    {
        $this->editingStaffId = null;
        $this->reset([
            'edit_identification_file',
            'edit_credentials_files',
            'edit_signed_contract_file',
        ]);
        $this->resetValidation();
    }

    public function saveStaffEdit(AttachmentService $attachmentService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('personal.manage'), 403);
        if (! $this->editingStaffId) {
            return;
        }

        $member = StaffMember::findOrFail($this->editingStaffId);
        $validIdTypes = array_keys(Picklist::optionsFor('id_type'));

        $rules = [
            'edit_staff_role_type' => ['required', 'in:teacher,administrative,both'],
            'edit_hiring_regime' => ['required', 'in:planilla_laboral,servicios_profesionales'],
            'edit_status' => ['required', 'in:activo,inactivo'],
            'edit_first_name' => ['required', 'string', 'max:100'],
            'edit_last_name' => ['required', 'string', 'max:100'],
            'edit_second_last_name' => ['nullable', 'string', 'max:100'],
            'edit_identification_type' => ['required', 'string', 'max:40', \Illuminate\Validation\Rule::in($validIdTypes)],
            'edit_identification_number' => [
                'required',
                'string',
                'max:40',
                new \App\Rules\ValidIdentificationNumber($this->edit_identification_type),
                \Illuminate\Validation\Rule::unique('staff_members', 'identification_number')->ignore($member->id),
            ],
            'edit_birth_date' => ['required', 'date', 'before:today'],
            'edit_email' => ['required', 'email', 'max:255', new \App\Rules\InstitutionalEmailDomain()],
            'edit_recovery_email' => ['nullable', 'email', 'max:255', new \App\Rules\ValidEmailDomain()],
            'edit_phone' => ['required', 'string', 'max:30'],
            'edit_academic_degree' => ['nullable', 'string', 'max:140'],
            'edit_specialty_1' => ['nullable', 'string', 'max:140'],
            'edit_specialty_2' => ['nullable', 'string', 'max:140'],
            'edit_specialty_3' => ['nullable', 'string', 'max:140'],
            'edit_notes' => ['nullable', 'string', 'max:1000'],
            'edit_identification_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:256000'],
            'edit_credentials_files' => ['nullable', 'array', 'max:10'],
            'edit_credentials_files.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:256000'],
            'edit_signed_contract_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:256000'],
        ];

        $this->validate($rules, [
            'edit_identification_type.in' => 'Seleccione un tipo de identificación válido.',
            'edit_birth_date.required' => 'La fecha de nacimiento es obligatoria en el expediente de Colaboradores.',
            'edit_birth_date.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
            'edit_email.required' => 'El correo institucional (@proyectosuri.org) es obligatorio en Colaboradores.',
            'edit_credentials_files.max' => 'Puede adjuntar hasta 10 archivos de atestados por carga.',
            'edit_credentials_files.*.mimes' => 'Cada atestado debe ser PDF, JPG, PNG o WebP.',
        ]);

        $cleanEditEmail = strtolower(trim($this->edit_email));
        $cleanEditRecovery = filled($this->edit_recovery_email) ? strtolower(trim($this->edit_recovery_email)) : null;
        if ($cleanEditRecovery && $cleanEditRecovery === $cleanEditEmail) {
            $this->addError('edit_recovery_email', 'El correo de recuperación debe ser distinto al correo institucional.');

            return;
        }

        if (
            in_array($this->edit_staff_role_type, ['teacher', 'both'], true)
            && ! $member->hasActiveProfessionalCredentials()
            && empty($this->edit_credentials_files)
        ) {
            $this->addError('edit_credentials_files', 'Para asignar el perfil de Profesora o Docente + Administrativo debe existir al menos un Atestado Profesional activo en el expediente.');

            return;
        }

        $specialties = [];
        $seen = [];
        foreach ([$this->edit_specialty_1, $this->edit_specialty_2, $this->edit_specialty_3] as $spec) {
            $clean = trim($spec);
            if ($clean === '') {
                continue;
            }
            $norm = mb_strtolower($clean);
            if (! isset($seen[$norm])) {
                $seen[$norm] = true;
                $specialties[] = $clean;
            }
            if (count($specialties) === 3) {
                break;
            }
        }

        $oldValues = $member->only([
            'staff_role_type',
            'hiring_regime',
            'status',
            'first_name',
            'last_name',
            'second_last_name',
            'identification_type',
            'identification_number',
            'birth_date',
            'email',
            'recovery_email',
            'phone',
            'academic_degree',
            'specialties',
            'notes',
        ]);

        $member->update([
            'staff_role_type' => $this->edit_staff_role_type,
            'hiring_regime' => $this->edit_hiring_regime,
            'status' => $this->edit_status,
            'first_name' => trim($this->edit_first_name),
            'last_name' => trim($this->edit_last_name),
            'second_last_name' => trim($this->edit_second_last_name) !== '' ? trim($this->edit_second_last_name) : null,
            'identification_type' => $this->edit_identification_type,
            'identification_number' => trim($this->edit_identification_number),
            'birth_date' => $this->edit_birth_date,
            'email' => $cleanEditEmail,
            'recovery_email' => $cleanEditRecovery,
            'phone' => trim($this->edit_phone),
            'academic_degree' => trim($this->edit_academic_degree) !== '' ? trim($this->edit_academic_degree) : null,
            'specialty' => ! empty($specialties) ? implode(' · ', $specialties) : null,
            'specialties' => ! empty($specialties) ? $specialties : null,
            'notes' => trim($this->edit_notes) !== '' ? trim($this->edit_notes) : null,
        ]);

        if ($member->user) {
            $member->user->update([
                'email' => $cleanEditEmail,
                'recovery_email' => $cleanEditRecovery ?? $member->user->recovery_email,
                'updated_by' => Auth::id(),
            ]);
        }

        if ($this->edit_identification_file) {
            $attachmentService->store($member, $this->edit_identification_file, 'cedula_dimex', 'Documento de identificación actualizado');
        }

        foreach ($this->edit_credentials_files as $credFile) {
            if ($credFile) {
                $attachmentService->store(
                    attachable: $member,
                    file: $credFile,
                    documentType: 'atestado_profesional',
                    notes: 'Atestado profesional agregado al editar expediente',
                    replaceExisting: false
                );
            }
        }

        if ($this->edit_signed_contract_file) {
            $attachmentService->store($member, $this->edit_signed_contract_file, 'contrato_pdf', 'Contrato firmado adjunto al editar expediente');
        }

        AuditService::log(
            event: 'staff.member_updated',
            module: 'personal',
            auditable: $member,
            oldValues: $oldValues,
            newValues: $member->fresh()->only(array_keys($oldValues))
        );

        $fullName = $member->fresh()->full_name;
        $this->cancelEditStaff();
        $this->feedback = sprintf('Expediente de %s actualizado correctamente (con trazabilidad auditada).', $fullName);
    }

    public function createContract(AttachmentService $attachmentService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('personal.manage'), 403);

        $rules = [
            'contract_staff_id' => ['required', 'integer', 'exists:staff_members,id'],
            'contract_regime' => ['required', 'in:planilla_laboral,servicios_profesionales'],
            'contract_mode' => ['required', 'in:editable,pdf_adjunto'],
            'contract_title' => ['required', 'string', 'max:180'],
            'contract_start_date' => ['required', 'date'],
            'contract_gross' => ['required', 'numeric', 'min:1'],
            'contract_technical_hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'contract_soft_skills_flat_rate' => ['nullable', 'numeric', 'min:0'],
            'contract_pdf_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:256000'],
        ];

        if ($this->contract_mode === 'pdf_adjunto') {
            $rules['contract_pdf_file'] = ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:256000'];
        }

        $this->validate($rules, [
            'contract_pdf_file.required' => 'Seleccione el archivo del contrato existente o ya firmado (PDF o imagen).',
        ]);

        $member = StaffMember::findOrFail($this->contract_staff_id);
        if ($member->requiresProfessionalCredentials() && ! $member->hasActiveProfessionalCredentials()) {
            $this->addError('contract_staff_id', 'No se puede emitir contrato docente sin Atestados Profesionales vigentes adjuntos.');

            return;
        }

        $attachmentId = null;
        if ($this->contract_pdf_file) {
            $att = $attachmentService->store($member, $this->contract_pdf_file, 'contrato_pdf', 'Contrato existente / firmado adjunto');
            $attachmentId = $att->id;
        }

        $isProf = $this->contract_regime === 'servicios_profesionales';
        $techRate = $isProf && is_numeric($this->contract_technical_hourly_rate) && (float) $this->contract_technical_hourly_rate > 0
            ? round((float) $this->contract_technical_hourly_rate, 2)
            : null;
        $hbRate = $isProf && is_numeric($this->contract_soft_skills_flat_rate) && (float) $this->contract_soft_skills_flat_rate > 0
            ? round((float) $this->contract_soft_skills_flat_rate, 2)
            : null;

        $contract = StaffContract::create([
            'staff_member_id' => $member->id,
            'contract_number' => StaffContract::nextNumber(),
            'hiring_regime' => $this->contract_regime,
            'contract_mode' => $this->contract_mode,
            'title' => trim($this->contract_title),
            'start_date' => $this->contract_start_date,
            'end_date' => $this->contract_end_date ?: null,
            'gross_salary_or_rate' => $this->contract_gross,
            'technical_hourly_rate' => $techRate,
            'soft_skills_flat_rate' => $hbRate,
            'rate_unit' => $this->contract_rate_unit,
            'ccss_employee_rate' => $this->contract_regime === 'planilla_laboral' ? $this->contract_ccss_rate : 0,
            'banco_popular_rate' => $this->contract_regime === 'planilla_laboral' ? $this->contract_bp_rate : 0,
            'income_tax_rate' => $this->contract_regime === 'planilla_laboral' ? $this->contract_income_tax_rate : 0,
            'accrues_aguinaldo' => $this->contract_regime === 'planilla_laboral' ? $this->contract_aguinaldo : false,
            'accrues_vacations' => $this->contract_regime === 'planilla_laboral' ? $this->contract_vacations : false,
            'iva_rate' => $isProf ? $this->contract_iva_rate : 0,
            'contract_body' => $this->contract_mode === 'editable' ? $this->contract_body : null,
            'attachment_id' => $attachmentId,
            'status' => 'vigente',
            'created_by' => Auth::id(),
        ]);

        AuditService::log('staff.contract_created', 'personal', $contract, null, $contract->only(['contract_number', 'hiring_regime', 'contract_mode', 'technical_hourly_rate', 'soft_skills_flat_rate', 'attachment_id']));
        $this->contract_pdf_file = null;
        $this->feedback = sprintf('Contrato %s creado bajo régimen %s.', $contract->contract_number, $contract->hiring_regime);
    }

    public function startAttachContractFile(int $contractId): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('personal.manage'), 403);
        $this->attachingContractId = $contractId;
        $this->existing_contract_signed_file = null;
        $this->existing_contract_signed_notes = '';
        $this->resetValidation();
        $this->feedback = null;
    }

    public function cancelAttachContractFile(): void
    {
        $this->attachingContractId = null;
        $this->reset(['existing_contract_signed_file', 'existing_contract_signed_notes']);
        $this->resetValidation();
    }

    public function uploadSignedContractFile(AttachmentService $attachmentService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('personal.manage'), 403);
        if (! $this->attachingContractId) {
            return;
        }

        $this->validate([
            'existing_contract_signed_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:256000'],
            'existing_contract_signed_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'existing_contract_signed_file.required' => 'Seleccione el archivo del contrato firmado (PDF, JPG, PNG o WebP).',
        ]);

        $contract = StaffContract::with('staffMember')->findOrFail($this->attachingContractId);
        $att = $attachmentService->store(
            attachable: $contract->staffMember,
            file: $this->existing_contract_signed_file,
            documentType: 'contrato_pdf',
            notes: $this->existing_contract_signed_notes ?: ('Contrato firmado adjunto a '.$contract->contract_number)
        );

        $oldAttachmentId = $contract->attachment_id;
        $contract->update(['attachment_id' => $att->id]);

        AuditService::log(
            event: 'staff.contract_signed_uploaded',
            module: 'personal',
            auditable: $contract,
            oldValues: ['attachment_id' => $oldAttachmentId],
            newValues: ['attachment_id' => $att->id, 'version' => $att->version],
            reason: $this->existing_contract_signed_notes ?: 'Archivo de contrato firmado adjuntado'
        );

        $this->cancelAttachContractFile();
        $this->feedback = sprintf('Archivo de contrato firmado (v%d) adjuntado correctamente al contrato %s.', $att->version, $contract->contract_number);
    }

    public function recordStaffAttendance(StaffPayrollService $payrollService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('personal.attendance.record'), 403);

        $this->validate([
            'att_staff_id' => ['required', 'integer', 'exists:staff_members,id'],
            'att_class_type' => ['required', 'in:clase_tecnica,habilidades_blandas'],
            'att_edition_id' => ['nullable', 'integer', 'exists:course_editions,id'],
            'att_date' => ['required', 'date'],
            'att_hours' => ['required', 'numeric', 'min:0.25', 'max:24'],
            'att_start_time' => ['nullable', 'string', 'max:10'],
            'att_end_time' => ['nullable', 'string', 'max:10'],
            'att_topic' => ['nullable', 'string', 'max:255'],
            'att_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'att_staff_id.required' => 'Seleccione la profesora o colaboradora.',
        ]);

        $member = StaffMember::findOrFail($this->att_staff_id);
        $payrollService->recordStaffAttendance(
            member: $member,
            classType: $this->att_class_type,
            attendanceDate: $this->att_date,
            hoursWorked: (float) $this->att_hours,
            courseEditionId: $this->att_edition_id ?: null,
            startTime: $this->att_start_time ?: null,
            endTime: $this->att_end_time ?: null,
            topic: $this->att_topic ?: null,
            notes: $this->att_notes ?: null
        );

        $this->reset(['att_topic', 'att_notes']);
        $this->feedback = sprintf(
            'Asistencia docente de %s registrada en estado PENDIENTE de validación.',
            $member->full_name
        );
    }

    public function approveStaffAttendance(int $attendanceId, StaffPayrollService $payrollService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('personal.attendance.validate'), 403);
        $att = StaffAttendance::with('staffMember')->findOrFail($attendanceId);

        try {
            $reviewed = $payrollService->reviewStaffAttendance($att, 'validada', 'Validada desde módulo de Colaboradores');
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0]);
            }

            return;
        }

        $this->rejectingAttendanceId = null;
        if ($reviewed->staff_payment_id) {
            $linkedVoucher = $reviewed->payment?->voucher_number ?? ('#'.$reviewed->staff_payment_id);
            $this->feedback = sprintf(
                'Asistencia de %s (%s) VALIDADA y conciliada automáticamente contra la factura proyectada %s (sin doble pago).',
                $att->staffMember?->full_name ?? 'Profesora',
                $att->attendance_date?->format('d/m/Y') ?? '',
                $linkedVoucher
            );
        } else {
            $this->feedback = sprintf(
                'Asistencia de %s (%s) VALIDADA correctamente.',
                $att->staffMember?->full_name ?? 'Profesora',
                $att->attendance_date?->format('d/m/Y') ?? ''
            );
        }
    }

    public function startRejectStaffAttendance(int $attendanceId): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('personal.attendance.validate'), 403);
        $this->rejectingAttendanceId = $attendanceId;
        $this->reject_attendance_reason = '';
        $this->resetValidation();
    }

    public function cancelRejectStaffAttendance(): void
    {
        $this->rejectingAttendanceId = null;
        $this->reject_attendance_reason = '';
    }

    public function confirmRejectStaffAttendance(StaffPayrollService $payrollService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('personal.attendance.validate'), 403);
        if (! $this->rejectingAttendanceId) {
            return;
        }

        $this->validate([
            'reject_attendance_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reject_attendance_reason.required' => 'Indique el motivo del rechazo de la asistencia docente.',
            'reject_attendance_reason.min' => 'El motivo debe tener al menos 5 caracteres.',
        ]);

        $att = StaffAttendance::with('staffMember')->findOrFail($this->rejectingAttendanceId);
        try {
            $payrollService->reviewStaffAttendance($att, 'rechazada', trim($this->reject_attendance_reason));
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0]);
            }

            return;
        }

        $this->cancelRejectStaffAttendance();
        $this->feedback = sprintf(
            'Asistencia de %s marcada como RECHAZADA con trazabilidad auditada.',
            $att->staffMember?->full_name ?? 'Profesora'
        );
    }

    public function recordPayment(StaffPayrollService $payrollService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('personal.payroll.manage'), 403);

        $contract = $this->pay_contract_id ? StaffContract::with('staffMember')->find($this->pay_contract_id) : null;
        $isProf = $contract && $contract->hiring_regime === 'servicios_profesionales';

        $rules = [
            'pay_contract_id' => ['required', 'integer', 'exists:staff_contracts,id'],
            'pay_period_label' => ['required', 'string', 'max:100'],
            'pay_date' => ['required', 'date'],
            'pay_gross_amount' => ['required', 'numeric', 'min:1'],
            'pay_method' => ['required', 'string', 'max:40'],
            'pay_invoice_file' => ['nullable', 'file', 'mimes:pdf,xml,txt', 'max:51200'],
            'pay_invoice_xml_file' => ['nullable', 'file', 'mimes:xml,txt', 'max:20480'],
        ];

        if ($isProf && ! $this->pay_invoice_xml_file) {
            $rules['pay_invoice_file'] = ['required', 'file', 'mimes:pdf,xml,txt', 'max:51200'];
        }

        $this->validate($rules, [
            'pay_invoice_file.required' => 'Para Servicios Profesionales debe adjuntar la Factura Electrónica emitida por la profesora (PDF y/o XML Hacienda CR).',
            'pay_invoice_file.mimes' => 'La Factura Electrónica debe ser un archivo PDF o XML oficial de Hacienda CR.',
            'pay_invoice_xml_file.mimes' => 'El archivo complementario de Hacienda CR debe ser un archivo XML.',
        ]);

        if (! $contract) {
            return;
        }

        try {
            $payment = $payrollService->recordPayment(
                contract: $contract,
                periodLabel: trim($this->pay_period_label),
                paymentDate: $this->pay_date,
                grossAmount: (float) $this->pay_gross_amount,
                paymentMethod: $this->pay_method,
                haciendaInvoiceKey: $this->pay_hacienda_key ?: null,
                referenceNumber: $this->pay_reference ?: null,
                invoiceFile: $this->pay_invoice_file,
                invoiceXmlFile: $this->pay_invoice_xml_file,
                requireInvoiceFile: $isProf,
                technicalHours: $isProf ? max(0.0, (float) $this->pay_technical_hours) : 0.0,
                technicalHourlyRate: $isProf && (float) $this->pay_technical_hourly_rate > 0 ? (float) $this->pay_technical_hourly_rate : null,
                softSkillsSessions: $isProf ? max(0, (int) $this->pay_soft_skills_sessions) : 0,
                softSkillsFlatRate: $isProf && (float) $this->pay_soft_skills_flat_rate > 0 ? (float) $this->pay_soft_skills_flat_rate : null,
                attendanceIds: $isProf ? $this->pay_attendance_ids : [],
                periodStartDate: $isProf && $this->pay_period_start !== '' ? $this->pay_period_start : null,
                periodEndDate: $isProf && $this->pay_period_end !== '' ? $this->pay_period_end : null,
                validatedTechnicalHours: $isProf ? max(0.0, (float) $this->pay_validated_technical_hours) : 0.0,
                projectedTechnicalHours: $isProf ? max(0.0, (float) $this->pay_projected_technical_hours) : 0.0,
                projectedSoftSkillsSessions: $isProf ? max(0, (int) $this->pay_projected_soft_skills_sessions) : 0
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0]);
            }

            return;
        }

        $hadProjection = $isProf && (float) $payment->projected_technical_hours > 0;
        $this->reset([
            'pay_hacienda_key',
            'pay_reference',
            'pay_invoice_file',
            'pay_invoice_xml_file',
            'pay_technical_hours',
            'pay_validated_technical_hours',
            'pay_projected_technical_hours',
            'pay_soft_skills_sessions',
            'pay_projected_soft_skills_sessions',
            'pay_attendance_ids',
            'projectionPreview',
        ]);
        $this->feedback = $isProf
            ? ($hadProjection
                ? sprintf(
                    'Factura Electrónica CR validada y pago proyectado %s registrado por total ₡%s (%.2f h proyectadas se conciliarán automáticamente al validar asistencias hasta el %s).',
                    $payment->voucher_number,
                    number_format((float) $payment->net_amount, 2),
                    (float) $payment->projected_technical_hours,
                    $payment->period_end_date?->format('d/m/Y') ?? 'corte'
                )
                : sprintf('Factura Electrónica CR validada y pago %s registrado por total ₡%s (sin duplicados).', $payment->voucher_number, number_format((float) $payment->net_amount, 2)))
            : sprintf('Comprobante de planilla %s registrado por neto ₡%s.', $payment->voucher_number, number_format((float) $payment->net_amount, 2));
    }

    public function reconcilePayment(int $paymentId, StaffPayrollService $payrollService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('personal.payroll.manage'), 403);

        $payment = StaffPayment::with('attendances')->findOrFail($paymentId);
        $count = $payrollService->reconcilePaymentAttendances($payment);
        $rec = $payment->fresh('attendances')->reconciliationStatus();

        if ($count > 0) {
            $this->feedback = sprintf(
                'Pago %s: se conciliaron %d asistencia(s) validada(s) nueva(s). Estado actual: %.2f h / %.2f h respaldadas.',
                $payment->voucher_number,
                $count,
                $rec['reconciled_hours'],
                $rec['billed_hours']
            );
        } else {
            $this->feedback = sprintf(
                'Pago %s revisado: no había asistencias validadas pendientes de vincular en su período (respaldado: %.2f h / %.2f h).',
                $payment->voucher_number,
                $rec['reconciled_hours'],
                $rec['billed_hours']
            );
        }
    }

    public function render()
    {
        $selectedPayContract = $this->pay_contract_id ? StaffContract::with('staffMember')->find($this->pay_contract_id) : null;
        $settings = InstitutionSetting::current();

        $allStaffMembers = StaffMember::orderBy('first_name')->orderBy('last_name')->get();

        $staffQuery = StaffMember::with('attachments')->latest();

        if (trim($this->search) !== '') {
            $term = '%'.mb_strtolower(trim($this->search)).'%';
            $staffQuery->where(function ($q) use ($term) {
                $q->whereRaw("LOWER(TRIM(COALESCE(first_name, '') || ' ' || COALESCE(last_name, '') || ' ' || COALESCE(second_last_name, ''))) LIKE ?", [$term])
                    ->orWhereRaw('LOWER(identification_number) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(staff_code) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$term])
                    ->orWhereRaw("LOWER(COALESCE(academic_degree, '')) LIKE ?", [$term])
                    ->orWhereRaw("LOWER(COALESCE(specialty, '')) LIKE ?", [$term]);
            });
        }

        if ($this->filter_role_type !== '') {
            $staffQuery->where('staff_role_type', $this->filter_role_type);
        }

        if ($this->filter_regime !== '') {
            $staffQuery->where('hiring_regime', $this->filter_regime);
        }

        $attQuery = StaffAttendance::with(['staffMember', 'edition.course', 'recorder', 'validator', 'payment'])
            ->latest('attendance_date')
            ->latest('id');

        if ($this->att_filter_status !== '') {
            $attQuery->where('validation_status', $this->att_filter_status);
        }

        $pendingAttendanceCount = StaffAttendance::where('validation_status', 'pendiente')->count();

        return view('livewire.staff-page', [
            'staffMembers' => $staffQuery->get(),
            'allStaffMembers' => $allStaffMembers,
            'roleTypeLabels' => StaffMember::roleTypeLabels(),
            'contracts' => StaffContract::with(['staffMember', 'attachment'])->latest()->get(),
            'payments' => StaffPayment::with(['staffMember', 'contract', 'attendances', 'electronicInvoiceAttachment', 'electronicInvoiceXmlAttachment'])->latest('payment_date')->limit(50)->get(),
            'staffAttendances' => $attQuery->limit(100)->get(),
            'pendingAttendanceCount' => $pendingAttendanceCount,
            'activeEditions' => CourseEdition::with('course')->whereIn('status', ['planificada', 'abierta', 'en_curso'])->orderByDesc('start_date')->get(),
            'selectedPayContract' => $selectedPayContract,
            'defaultTechHourlyRate' => $settings->profTechnicalHourlyRate(),
            'defaultSoftSkillsFlatRate' => $settings->profSoftSkillsFlatRate(),
            'idTypes' => Picklist::optionsFor('id_type'),
            'paymentMethods' => Picklist::optionsFor('payment_method'),
        ]);
    }
}
