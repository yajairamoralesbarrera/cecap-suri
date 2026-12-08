<?php

use App\Livewire\StaffPage;
use App\Models\AcademicCategory;
use App\Models\AcademicModality;
use App\Models\AcademicShift;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseEdition;
use App\Models\EditionSchedule;
use App\Models\StaffAttendance;
use App\Models\StaffContract;
use App\Models\StaffMember;
use App\Models\StaffPayment;
use App\Models\User;
use App\Services\StaffPayrollService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

afterEach(function () {
    Carbon::setTestNow();
});

function createProjectionFixture(User $admin): array
{
    $teacher = User::create([
        'name' => 'Elena Proyección Docente',
        'email' => 'elena.proy@proyectosuri.org',
        'password' => Hash::make('Secret123!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $teacher->assignRole('profesora');

    $staff = StaffMember::create([
        'user_id' => $teacher->id,
        'staff_code' => StaffMember::nextCode(),
        'staff_role_type' => 'teacher',
        'first_name' => 'Elena',
        'last_name' => 'Proyección',
        'second_last_name' => 'Docente',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-9988-7766',
        'birth_date' => '1989-04-12',
        'email' => 'elena.proy@proyectosuri.org',
        'phone' => '8888-9900',
        'hiring_regime' => 'servicios_profesionales',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    $contract = StaffContract::create([
        'staff_member_id' => $staff->id,
        'contract_number' => StaffContract::nextNumber(),
        'hiring_regime' => 'servicios_profesionales',
        'contract_mode' => 'editable',
        'title' => 'Contrato Servicios Profesionales Proyección',
        'start_date' => '2026-10-01',
        'gross_salary_or_rate' => 10000,
        'technical_hourly_rate' => 10000,
        'soft_skills_flat_rate' => 15000,
        'iva_rate' => 2.00,
        'status' => 'vigente',
        'created_by' => $admin->id,
    ]);

    $cat = AcademicCategory::first() ?? AcademicCategory::create([
        'code' => 'CAT-PRY',
        'name' => 'Repostería Proyección',
        'is_active' => true,
    ]);
    $shift = AcademicShift::first() ?? AcademicShift::create([
        'code' => 'MAN-P',
        'name' => 'Mañana',
        'start_time' => '08:00',
        'end_time' => '12:00',
        'is_active' => true,
    ]);
    $modality = AcademicModality::first() ?? AcademicModality::create([
        'code' => 'PRES-P',
        'name' => 'Presencial',
        'is_active' => true,
    ]);
    $classroom = Classroom::first() ?? Classroom::create([
        'code' => 'AULA-PRY',
        'name' => 'Aula Proyección',
        'capacity' => 20,
        'is_active' => true,
    ]);

    $course = Course::create([
        'academic_category_id' => $cat->id,
        'code' => 'CUR-PRY-01',
        'name' => 'Panadería Artesanal',
        'program_type' => 'curso_tecnico',
        'duration_hours' => 48,
        'base_enrollment_fee' => 15000,
        'base_monthly_fee' => 25000,
        'required_documents' => ['cedula_dimex'],
        'is_active' => true,
        'created_by' => $admin->id,
    ]);

    $edition = CourseEdition::create([
        'course_id' => $course->id,
        'shift_id' => $shift->id,
        'modality_id' => $modality->id,
        'classroom_id' => $classroom->id,
        'teacher_id' => $teacher->id,
        'code' => 'ED-PRY-2026',
        'name' => 'Cohorte Q4 2026',
        'start_date' => '2026-11-01',
        'end_date' => '2026-12-31',
        'max_capacity' => 20,
        'status' => 'en_curso',
    ]);

    // Horario habitual: todos los Lunes (day_of_week = 1) de 08:00 a 11:00 (3 horas)
    EditionSchedule::create([
        'course_edition_id' => $edition->id,
        'classroom_id' => $classroom->id,
        'teacher_id' => $teacher->id,
        'day_of_week' => 1,
        'start_minute' => 480,
        'end_minute' => 660,
        'start_date' => '2026-11-01',
        'end_date' => '2026-12-31',
        'is_active' => true,
        'is_makeup' => false,
        'approval_status' => 'aprobada',
    ]);

    return [$teacher, $staff, $contract, $edition];
}

it('projects validated + scheduled hours up to cutoff day 15, records invoice, and auto-reconciles days 12-15 attendance to prevent double payment', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    [$teacher, $staff, $contract, $edition] = createProjectionFixture($admin);

    // Hoy es 08/12/2026 (antes de la fecha límite día 11 y del pago día 15):
    // La profesora ya impartió y tiene validada su clase del lunes 7 de diciembre (3 horas)
    $payrollService = app(StaffPayrollService::class);
    $attDec07 = $payrollService->recordStaffAttendance(
        member: $staff,
        classType: StaffAttendance::TYPE_TECHNICAL,
        attendanceDate: '2026-12-07',
        hoursWorked: 3.0,
        courseEditionId: $edition->id,
        startTime: '08:00',
        endTime: '11:00',
        topic: 'Fermentación lenta',
        recordedBy: $teacher->id
    );
    $payrollService->reviewStaffAttendance($attDec07, 'validada', 'Validada previo a facturación', $admin->id);

    // En /personal -> Pagos y Facturas CR se proyecta el período 01/12/2026 al 15/12/2026:
    // - Lunes 07/12 ya validada (3h reales)
    // - Lunes 14/12 programada en horario (3h proyectadas) -> Total autorizado = 6h = ₡60,000 bruto + 2% IVA = ₡61,200
    $clave50 = '50608122600310100000000100001010000000009123456789';
    $xmlContent = <<<XML
<?xml version="1.0" encoding="utf-8"?>
<FacturaElectronica xmlns="https://cdn.comprobanteselectronicos.go.cr/xml-schemas/v4.3/facturaElectronica">
  <Clave>{$clave50}</Clave>
  <NumeroConsecutivo>00100001010000000009</NumeroConsecutivo>
  <ResumenFactura>
    <TotalComprobante>61200.00</TotalComprobante>
  </ResumenFactura>
</FacturaElectronica>
XML;
    $xmlUpload = UploadedFile::fake()->createWithContent('factura_elena_dic2026.xml', $xmlContent);

    Livewire::actingAs($admin)
        ->test(StaffPage::class)
        ->set('tab', 'payments')
        ->set('pay_contract_id', $contract->id)
        ->set('pay_period_start', '2026-12-01')
        ->set('pay_period_end', '2026-12-15')
        ->call('projectPeriodForPayment')
        ->assertHasNoErrors()
        ->assertSet('pay_validated_technical_hours', 3.0)
        ->assertSet('pay_projected_technical_hours', 3.0)
        ->assertSet('pay_technical_hours', 6.0)
        ->assertSet('pay_gross_amount', 60000.0)
        ->set('pay_date', '2026-12-15')
        ->set('pay_hacienda_key', $clave50)
        ->set('pay_invoice_file', $xmlUpload)
        ->call('recordPayment')
        ->assertHasNoErrors()
        ->assertSee('En curso: 3.00h / 6.00h respaldadas');

    $payment = StaffPayment::with('attendances')
        ->where('staff_member_id', $staff->id)
        ->latest('id')
        ->firstOrFail();

    expect($payment->period_start_date?->toDateString())->toBe('2026-12-01');
    expect($payment->period_end_date?->toDateString())->toBe('2026-12-15');
    expect((float) $payment->validated_technical_hours)->toBe(3.0);
    expect((float) $payment->projected_technical_hours)->toBe(3.0);
    expect((float) $payment->technical_hours)->toBe(6.0);
    expect((float) $payment->net_amount)->toBe(61200.0);

    // Antes del lunes 14 todavía falta respaldar esa clase -> estado 'en_curso' (3h / 6h)
    $recBefore = $payment->reconciliationStatus();
    expect($recBefore['status'])->toBe('en_curso');
    expect($recBefore['reconciled_hours'])->toBe(3.0);
    expect($recBefore['missing_hours'])->toBe(3.0);

    // La profesora imparte su clase del lunes 14 de diciembre y se valida su asistencia
    $attDec14 = $payrollService->recordStaffAttendance(
        member: $staff,
        classType: StaffAttendance::TYPE_TECHNICAL,
        attendanceDate: '2026-12-14',
        hoursWorked: 3.0,
        courseEditionId: $edition->id,
        startTime: '08:00',
        endTime: '11:00',
        topic: 'Horneado artesanal',
        recordedBy: $teacher->id
    );

    Livewire::actingAs($admin)
        ->test(StaffPage::class)
        ->set('tab', 'attendance')
        ->call('approveStaffAttendance', $attDec14->id)
        ->assertHasNoErrors();

    // Conciliación automática anti-doble pago verificada
    $attDec14->refresh();
    expect($attDec14->validation_status)->toBe('validada');
    expect($attDec14->staff_payment_id)->toBe($payment->id);

    $recAfter = $payment->fresh('attendances')->reconciliationStatus();
    expect($recAfter['status'])->toBe('conciliado');
    expect($recAfter['reconciled_hours'])->toBe(6.0);
    expect($recAfter['missing_hours'])->toBe(0.0);

    // Al mes siguiente no quedan asistencias sin pagar de este período (cero doble pago)
    $unpaidSummary = $payrollService->summarizeValidatedUnpaidAttendance($staff->id);
    expect($unpaidSummary['count'])->toBe(0);
    expect($unpaidSummary['technical_hours'])->toBe(0.0);
});

it('flags missing projected hours as faltante once cutoff date passes without attendance validation', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $this->actingAs($admin);
    [$teacher, $staff, $contract, $edition] = createProjectionFixture($admin);

    Carbon::setTestNow(Carbon::parse('2026-12-11 09:00:00'));
    $payrollService = app(StaffPayrollService::class);

    $proj = $payrollService->projectProfessionalPeriod($contract, '2026-12-11', '2026-12-15', '2026-12-11');
    expect($proj['projected_technical_hours'])->toBe(3.0);

    $pdfUpload = UploadedFile::fake()->createWithContent('factura_faltante.pdf', "%PDF-1.4\n%Factura Faltante\n%%EOF");
    $payment = $payrollService->recordPayment(
        contract: $contract,
        periodLabel: '11/12/2026 al 15/12/2026',
        paymentDate: '2026-12-15',
        grossAmount: $proj['gross_amount'],
        paymentMethod: 'transferencia',
        haciendaInvoiceKey: '50611122600310100000000100001010000000008123456789',
        invoiceFile: $pdfUpload,
        requireInvoiceFile: true,
        technicalHours: $proj['total_technical_hours'],
        technicalHourlyRate: $contract->effectiveTechnicalHourlyRate(),
        periodStartDate: '2026-12-11',
        periodEndDate: '2026-12-15',
        validatedTechnicalHours: 0.0,
        projectedTechnicalHours: 3.0
    );

    // El día 16 (pasado el corte) nunca se registró/validó la clase del lunes 14 -> alerta FALTANTE
    Carbon::setTestNow(Carbon::parse('2026-12-16 09:00:00'));
    $rec = $payment->fresh('attendances')->reconciliationStatus();

    expect($rec['status'])->toBe('faltante');
    expect($rec['reconciled_hours'])->toBe(0.0);
    expect($rec['missing_hours'])->toBe(3.0);
});
