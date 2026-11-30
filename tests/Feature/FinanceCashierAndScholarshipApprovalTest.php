<?php

use App\Livewire\DirectionPage;
use App\Livewire\FinancePage;
use App\Models\AcademicCategory;
use App\Models\AcademicModality;
use App\Models\AcademicShift;
use App\Models\Course;
use App\Models\CourseEdition;
use App\Models\FeeCharge;
use App\Models\InstitutionSetting;
use App\Models\PaymentReceipt;
use App\Models\Scholarship;
use App\Models\Student;
use App\Models\User;
use App\Services\EnrollmentService;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('switches cleanly between students in Caja without stale charge errors and emits REC receipt for the selected student only', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $this->actingAs($admin);

    $cat = AcademicCategory::create(['code' => 'CAT-CAJA', 'name' => 'Gastronomía', 'created_by' => $admin->id]);
    $shift = AcademicShift::create(['code' => 'MAN-CAJA', 'name' => 'Mañana', 'start_time' => '08:00', 'end_time' => '12:00']);
    $mod = AcademicModality::create(['code' => 'PRES-CAJA', 'name' => 'Presencial']);

    $course = Course::create([
        'academic_category_id' => $cat->id,
        'code' => 'COC-201',
        'name' => 'Cocina Internacional',
        'program_type' => 'curso_corto',
        'required_documents' => ['cedula_dimex'],
        'created_by' => $admin->id,
    ]);

    $edition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'COC-2026-12',
        'name' => 'Cohorte 2026-12',
        'shift_id' => $shift->id,
        'modality_id' => $mod->id,
        'start_date' => '2026-11-27',
        'end_date' => '2027-01-27',
        'max_capacity' => 20,
        'enrollment_fee' => 15000,
        'monthly_fee' => 25000,
        'installments_count' => 1,
        'status' => 'abierta',
        'created_by' => $admin->id,
    ]);

    $studentA = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Keki',
        'last_name' => 'Etted',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-1111-2222',
        'email' => 'keki@cecap.or.cr',
        'phone' => '8888-1001',
        'gender' => 'femenino',
        'birth_date' => '1995-03-10',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    $studentB = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Vicky',
        'last_name' => 'Bendayan',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-3333-4444',
        'email' => 'vicky@cecap.or.cr',
        'phone' => '8888-1002',
        'gender' => 'femenino',
        'birth_date' => '1996-05-12',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    $enrService = app(EnrollmentService::class);
    $enrService->createPresencialEnrollment($studentA, $edition, ['cedula_dimex'], true);
    $enrService->createPresencialEnrollment($studentB, $edition, ['cedula_dimex'], true);

    $chargeA = FeeCharge::where('student_id', $studentA->id)->where('charge_type', 'matricula')->firstOrFail();
    $chargeBMat = FeeCharge::where('student_id', $studentB->id)->where('charge_type', 'matricula')->firstOrFail();
    $chargeBMon = FeeCharge::where('student_id', $studentB->id)->where('charge_type', 'mensualidad')->firstOrFail();

    // Selecciona Alumna A, luego cambia a Alumna B e incluso simula una clave rezagada de Alumna A en charge_allocations
    // Respeta orden de prelación: Matrícula completa (15,000) + abono parcial a Mensualidad 1 (11,250)
    Livewire::test(FinancePage::class)
        ->set('pay_student_id', $studentA->id)
        ->set('pay_student_id', $studentB->id)
        ->set('charge_allocations', [
            $chargeA->id => '15000',
            $chargeBMat->id => '15000',
            $chargeBMon->id => '11250',
        ])
        ->set('pay_method', 'sinpe_movil')
        ->set('pay_reference', '1212')
        ->call('collectPayment')
        ->assertHasNoErrors();

    $receipt = PaymentReceipt::where('student_id', $studentB->id)->firstOrFail();
    expect((float) $receipt->total_amount)->toBe(26250.0);
    expect((float) $chargeA->fresh()->paid_amount)->toBe(0.0);
    expect((float) $chargeBMat->fresh()->paid_amount)->toBe(15000.0);
    expect($chargeBMat->fresh()->status)->toBe('pagado');
    expect((float) $chargeBMon->fresh()->paid_amount)->toBe(11250.0);
    expect($chargeBMon->fresh()->status)->toBe('parcial');
});

it('enforces parametrizable Direction authorization threshold for scholarships >= 80% and respects customized thresholds', function () {
    $superAdmin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();

    $contador = User::create([
        'name' => 'Contador Prueba',
        'email' => 'contador.test@cecap.or.cr',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-5555-6666',
        'phone' => '8888-5555',
        'gender' => 'femenino',
        'password' => bcrypt('ClaveSegura2026!'),
        'must_change_password' => false,
        'is_active' => true,
        'created_by' => $superAdmin->id,
    ]);
    $contador->syncRoles(['administracion_caja']);

    $directora = User::create([
        'name' => 'Directora Prueba',
        'email' => 'directora.test@cecap.or.cr',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-7777-8888',
        'phone' => '8888-7777',
        'gender' => 'femenino',
        'password' => bcrypt('ClaveSegura2026!'),
        'must_change_password' => false,
        'is_active' => true,
        'created_by' => $superAdmin->id,
    ]);
    $directora->syncRoles(['direccion']);

    $cat = AcademicCategory::create(['code' => 'CAT-DIR', 'name' => 'Administración', 'created_by' => $superAdmin->id]);
    $shift = AcademicShift::create(['code' => 'MAN-DIR', 'name' => 'Mañana', 'start_time' => '08:00', 'end_time' => '12:00']);
    $mod = AcademicModality::create(['code' => 'PRES-DIR', 'name' => 'Presencial']);

    $course = Course::create([
        'academic_category_id' => $cat->id,
        'code' => 'ADM-301',
        'name' => 'Asistencia Administrativa',
        'program_type' => 'curso_corto',
        'required_documents' => ['cedula_dimex'],
        'created_by' => $superAdmin->id,
    ]);

    $edition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'ADM-2026-I',
        'name' => 'Cohorte ADM I',
        'shift_id' => $shift->id,
        'modality_id' => $mod->id,
        'start_date' => '2026-06-01',
        'end_date' => '2026-10-01',
        'max_capacity' => 20,
        'enrollment_fee' => 20000,
        'monthly_fee' => 30000,
        'installments_count' => 1,
        'status' => 'abierta',
        'created_by' => $superAdmin->id,
    ]);

    $student1 = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Laura',
        'last_name' => 'Méndez',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-4444-5555',
        'email' => 'laura.mendez@cecap.or.cr',
        'phone' => '8888-4444',
        'gender' => 'femenino',
        'birth_date' => '1998-01-15',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $superAdmin->id,
    ]);

    $student2 = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Sofía',
        'last_name' => 'Arias',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-4444-5556',
        'email' => 'sofia.arias@cecap.or.cr',
        'phone' => '8888-4445',
        'gender' => 'femenino',
        'birth_date' => '1999-02-20',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $superAdmin->id,
    ]);

    $this->actingAs($superAdmin);
    $enr1 = app(EnrollmentService::class)->createPresencialEnrollment($student1, $edition, ['cedula_dimex'], true);
    $enr2 = app(EnrollmentService::class)->createPresencialEnrollment($student2, $edition, ['cedula_dimex'], true);

    expect(InstitutionSetting::current()->scholarshipApprovalThreshold())->toBe(80.0);

    // 1. Contabilidad aplica beca de 80% -> queda PENDIENTE DE AUTORIZACIÓN DE DIRECCIÓN y NO rebaja cargos aún
    Livewire::actingAs($contador)
        ->test(FinancePage::class)
        ->call('setTab', 'scholarships')
        ->set('schol_enrollment_id', $enr1->id)
        ->set('schol_name', 'Beca Especial 80%')
        ->set('schol_type', 'porcentaje')
        ->set('schol_value', 80)
        ->set('schol_reason', 'Caso socioeconómico prioritario')
        ->call('applyScholarship')
        ->assertHasNoErrors();

    $pendingSchol = Scholarship::where('enrollment_id', $enr1->id)->firstOrFail();
    expect($pendingSchol->status)->toBe('pendiente_autorizacion');
    expect($pendingSchol->approved_by)->toBeNull();

    $charge1 = FeeCharge::where('enrollment_id', $enr1->id)->where('charge_type', 'matricula')->firstOrFail();
    expect((float) $charge1->scholarship_discount)->toBe(0.0);
    expect((float) $charge1->net_amount)->toBe(20000.0);

    // 2. Contabilidad NO puede auto-autorizarla
    Livewire::actingAs($contador)
        ->test(FinancePage::class)
        ->call('startReviewScholarship', $pendingSchol->id, 'approve')
        ->call('submitReviewScholarship')
        ->assertHasErrors('scholarship');

    expect($pendingSchol->fresh()->status)->toBe('pendiente_autorizacion');

    // 3. Dirección autoriza la beca -> pasa a ACTIVA y rebaja el 80% sin alterar gross_amount
    Livewire::actingAs($directora)
        ->test(FinancePage::class)
        ->call('startReviewScholarship', $pendingSchol->id, 'approve')
        ->set('review_notes', 'Aprobada por Dirección Académica')
        ->call('submitReviewScholarship')
        ->assertHasNoErrors();

    $pendingSchol->refresh();
    $charge1->refresh();
    expect($pendingSchol->status)->toBe('activa');
    expect($pendingSchol->approved_by)->toBe($directora->id);
    expect((float) $charge1->gross_amount)->toBe(20000.0);
    expect((float) $charge1->scholarship_discount)->toBe(16000.0);
    expect((float) $charge1->net_amount)->toBe(4000.0);

    // 4. Parametrizar el umbral desde Dirección Tab 5 a 60% y comprobar que una beca de 65% ahora requiere Dirección
    Livewire::actingAs($directora)
        ->test(DirectionPage::class)
        ->set('set_scholarship_approval_threshold', 60)
        ->call('saveSettings')
        ->assertHasNoErrors();

    expect(InstitutionSetting::current()->scholarshipApprovalThreshold())->toBe(60.0);

    Livewire::actingAs($contador)
        ->test(FinancePage::class)
        ->set('schol_enrollment_id', $enr2->id)
        ->set('schol_name', 'Beca 65%')
        ->set('schol_type', 'porcentaje')
        ->set('schol_value', 65)
        ->call('applyScholarship')
        ->assertHasNoErrors();

    $schol2 = Scholarship::where('enrollment_id', $enr2->id)->firstOrFail();
    expect($schol2->status)->toBe('pendiente_autorizacion');
});

it('exports a 3-sheet Excel (.xlsx) report of payers and sponsors both globally and filtered by payer', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $this->actingAs($admin);

    $imas = \App\Models\Payer::whereRaw('LOWER(full_name) LIKE ?', ['%imas%'])->firstOrFail();

    $student = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Elena',
        'last_name' => 'Rojas',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-9090-1212',
        'email' => 'elena.rojas@cecap.or.cr',
        'phone' => '8888-9090',
        'gender' => 'femenino',
        'birth_date' => '1997-09-10',
        'education_level' => 'bachillerato_secundaria',
        'sponsor_payer_id' => $imas->id,
        'scholarship_percent' => 100,
        'scholarship_notes' => 'Oficio IMAS-2026-777',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    // Reporte general de pagadores y patrocinantes
    $response = $this->get(route('finanzas.payers.excel'));
    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('spreadsheetml.sheet');
    $content = $response->getContent();
    expect(substr($content, 0, 2))->toBe('PK');

    // Verificar que el archivo ZIP contiene las 3 hojas y los datos de IMAS y la alumna
    $tmpPath = tempnam(sys_get_temp_dir(), 'cecap_payers_').'.xlsx';
    file_put_contents($tmpPath, $content);
    $zip = new ZipArchive;
    expect($zip->open($tmpPath))->toBeTrue();
    $workbookXml = (string) $zip->getFromName('xl/workbook.xml');
    $sheet1 = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
    $sheet2 = (string) $zip->getFromName('xl/worksheets/sheet2.xml');
    $sheet3 = (string) $zip->getFromName('xl/worksheets/sheet3.xml');
    $zip->close();
    @unlink($tmpPath);

    expect($workbookXml)->toContain('Resumen Patrocinantes');
    expect($workbookXml)->toContain('Alumnas y Becas');
    expect($workbookXml)->toContain('Recibos y Aportes');
    expect($sheet1)->toContain('IMAS');
    expect($sheet2)->toContain('Elena Rojas');
    expect($sheet2)->toContain('Oficio IMAS-2026-777');
    expect($sheet3)->not->toBeEmpty();

    // Reporte filtrado por un patrocinante específico
    $filtered = $this->get(route('finanzas.payers.excel', ['payer_id' => $imas->id]));
    $filtered->assertOk();
    expect(substr($filtered->getContent(), 0, 2))->toBe('PK');
});

it('sets mensualidad due date to parametrizable day (default 15) and applies parametrizable late fee (default 10%) strictly once per overdue month', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $this->actingAs($admin);

    expect(InstitutionSetting::current()->monthlyDueDay())->toBe(15);
    expect(InstitutionSetting::current()->lateFeePercent())->toBe(10.0);

    $cat = AcademicCategory::create(['code' => 'CAT-MORA', 'name' => 'Costura', 'created_by' => $admin->id]);
    $shift = AcademicShift::create(['code' => 'MAN-MORA', 'name' => 'Mañana', 'start_time' => '08:00', 'end_time' => '12:00']);
    $mod = AcademicModality::create(['code' => 'PRES-MORA', 'name' => 'Presencial']);

    $course = Course::create([
        'academic_category_id' => $cat->id,
        'code' => 'MOD-101',
        'name' => 'Corte y Confección',
        'program_type' => 'curso_corto',
        'required_documents' => ['cedula_dimex'],
        'created_by' => $admin->id,
    ]);

    // Cohorte que inició hace 2 meses para que Mensualidad 1 esté vencida (día 15 de hace 2 meses)
    $startTwoMonthsAgo = now()->copy()->subMonthsNoOverflow(2)->startOfMonth()->addDays(2);
    $edition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'MOD-2026-I',
        'name' => 'Cohorte Modas I',
        'shift_id' => $shift->id,
        'modality_id' => $mod->id,
        'start_date' => $startTwoMonthsAgo->toDateString(),
        'end_date' => $startTwoMonthsAgo->copy()->addMonths(4)->toDateString(),
        'max_capacity' => 20,
        'enrollment_fee' => 15000,
        'monthly_fee' => 30000,
        'installments_count' => 2,
        'status' => 'abierta',
        'created_by' => $admin->id,
    ]);

    $student = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Valeria',
        'last_name' => 'Castro',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-8181-9292',
        'email' => 'valeria.castro@cecap.or.cr',
        'phone' => '8888-8181',
        'gender' => 'femenino',
        'birth_date' => '1996-06-15',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    $enrollment = app(EnrollmentService::class)->createPresencialEnrollment($student, $edition, ['cedula_dimex'], true);

    $mensualidad1 = FeeCharge::where('enrollment_id', $enrollment->id)->where('installment_number', 1)->firstOrFail();
    $mensualidad2 = FeeCharge::where('enrollment_id', $enrollment->id)->where('installment_number', 2)->firstOrFail();
    $matricula = FeeCharge::where('enrollment_id', $enrollment->id)->where('charge_type', 'matricula')->firstOrFail();

    // Ambas mensualidades deben vencer el día 15 de su respectivo mes
    expect((int) $mensualidad1->due_date->day)->toBe(15);
    expect((int) $mensualidad2->due_date->day)->toBe(15);

    // Poner matrícula vencida también para confirmar que el recargo mensual NO aplica a matrícula
    $matricula->update(['due_date' => now()->subDays(10)->toDateString()]);

    // Abrir tab Morosidad aplica el 10% UNA SOLA VEZ a los meses vencidos
    Livewire::test(FinancePage::class)
        ->call('setTab', 'overdue')
        ->assertSee('Valeria Castro')
        ->assertSee('día 15')
        ->assertSee('10%');

    $mensualidad1->refresh();
    $matricula->refresh();
    expect((float) $mensualidad1->gross_amount)->toBe(30000.0);
    expect((float) $mensualidad1->late_fee_amount)->toBe(3000.0);
    expect((float) $mensualidad1->late_fee_percent_applied)->toBe(10.0);
    expect($mensualidad1->late_fee_applied_at)->not->toBeNull();
    expect((float) $mensualidad1->net_amount)->toBe(33000.0);
    expect((float) $matricula->late_fee_amount)->toBe(0.0);

    // Volver a ejecutar verificación/aplicación NO debe volver a recargar (estrictamente UNA SOLA VEZ)
    $secondRun = app(\App\Services\FinanceService::class)->applyOverdueLateFees();
    expect($secondRun)->toBe(0);
    expect((float) $mensualidad1->fresh()->late_fee_amount)->toBe(3000.0);
    expect((float) $mensualidad1->fresh()->net_amount)->toBe(33000.0);

    // Parametrizar desde Dirección Tab 5: recargo 15% y día de vencimiento 20
    Livewire::test(DirectionPage::class)
        ->set('set_late_fee_percent', 15)
        ->set('set_monthly_due_day', 20)
        ->call('saveSettings')
        ->assertHasNoErrors();

    expect(InstitutionSetting::current()->lateFeePercent())->toBe(15.0);
    expect(InstitutionSetting::current()->monthlyDueDay())->toBe(20);

    // Nueva matrícula usa día 20 y si vence recibe 15% una sola vez
    $student2 = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Natalia',
        'last_name' => 'Gómez',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-8181-9293',
        'email' => 'natalia.gomez@cecap.or.cr',
        'phone' => '8888-8182',
        'gender' => 'femenino',
        'birth_date' => '1997-07-15',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    $enr2 = app(EnrollmentService::class)->createPresencialEnrollment($student2, $edition, ['cedula_dimex'], true);
    $natM1 = FeeCharge::where('enrollment_id', $enr2->id)->where('installment_number', 1)->firstOrFail();
    expect((int) $natM1->due_date->day)->toBe(20);

    $appliedCustom = app(\App\Services\FinanceService::class)->applyOverdueLateFees($student2->id);
    expect($appliedCustom)->toBeGreaterThanOrEqual(1);
    $natM1->refresh();
    expect((float) $natM1->late_fee_percent_applied)->toBe(15.0);
    expect((float) $natM1->late_fee_amount)->toBe(4500.0);
    expect((float) $natM1->net_amount)->toBe(34500.0);
});

it('strictly enforces payment priority: Matrícula first, then oldest Mensualidad, and distributes totals automatically', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $this->actingAs($admin);

    $cat = AcademicCategory::create(['code' => 'CAT-PREL', 'name' => 'Belleza', 'created_by' => $admin->id]);
    $shift = AcademicShift::create(['code' => 'MAN-PREL', 'name' => 'Mañana', 'start_time' => '08:00', 'end_time' => '12:00']);
    $mod = AcademicModality::create(['code' => 'PRES-PREL', 'name' => 'Presencial']);

    $course = Course::create([
        'academic_category_id' => $cat->id,
        'code' => 'BEL-101',
        'name' => 'Estilismo Profesional',
        'program_type' => 'curso_corto',
        'required_documents' => ['cedula_dimex'],
        'created_by' => $admin->id,
    ]);

    $nextMonthStart = now()->copy()->addMonthNoOverflow()->startOfMonth();
    $edition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'BEL-2027-I',
        'name' => 'Cohorte Belleza I',
        'shift_id' => $shift->id,
        'modality_id' => $mod->id,
        'start_date' => $nextMonthStart->toDateString(),
        'end_date' => $nextMonthStart->copy()->addMonths(3)->toDateString(),
        'max_capacity' => 20,
        'enrollment_fee' => 15000,
        'monthly_fee' => 25000,
        'installments_count' => 2,
        'status' => 'abierta',
        'created_by' => $admin->id,
    ]);

    $student = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Camila',
        'last_name' => 'Brenes',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-6262-7373',
        'email' => 'camila.brenes@cecap.or.cr',
        'phone' => '8888-6262',
        'gender' => 'femenino',
        'birth_date' => '1998-03-10',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    $enrollment = app(EnrollmentService::class)->createPresencialEnrollment($student, $edition, ['cedula_dimex'], true);

    $mat = FeeCharge::where('enrollment_id', $enrollment->id)->where('charge_type', 'matricula')->firstOrFail();
    $m1 = FeeCharge::where('enrollment_id', $enrollment->id)->where('installment_number', 1)->firstOrFail();
    $m2 = FeeCharge::where('enrollment_id', $enrollment->id)->where('installment_number', 2)->firstOrFail();

    // 1. Intentar pagar Mensualidad 1 sin cancelar Matrícula -> BLOQUEADO
    Livewire::test(FinancePage::class)
        ->set('pay_student_id', $student->id)
        ->set('charge_allocations', [
            $mat->id => '5000',
            $m1->id => '10000',
            $m2->id => '0',
        ])
        ->call('collectPayment')
        ->assertHasErrors('allocations');

    // 2. Intentar pagar Mensualidad 2 saltándose Mensualidad 1 (aunque Matrícula esté completa) -> BLOQUEADO
    Livewire::test(FinancePage::class)
        ->set('pay_student_id', $student->id)
        ->set('charge_allocations', [
            $mat->id => '15000',
            $m1->id => '0',
            $m2->id => '10000',
        ])
        ->call('collectPayment')
        ->assertHasErrors('allocations');

    // 3. Usar Distribución Automática por Prelación con ₡25,000 -> aplica ₡15,000 a Matrícula y ₡10,000 a Mensualidad 1 (₡0 a Mensualidad 2)
    Livewire::test(FinancePage::class)
        ->set('pay_student_id', $student->id)
        ->set('pay_total_amount', 25000)
        ->call('distributeTotalAmount')
        ->assertSet('charge_allocations.'.$mat->id, '15000')
        ->assertSet('charge_allocations.'.$m1->id, '10000')
        ->assertSet('charge_allocations.'.$m2->id, '0')
        ->call('collectPayment')
        ->assertHasNoErrors();

    expect($mat->fresh()->status)->toBe('pagado');
    expect((float) $m1->fresh()->paid_amount)->toBe(10000.0);
    expect($m1->fresh()->status)->toBe('parcial');
    expect((float) $m2->fresh()->paid_amount)->toBe(0.0);

    // 4. Siguiente abono de ₡20,000 distribuido automáticamente -> liquida saldo de Mensualidad 1 (₡15,000) y abona ₡5,000 a Mensualidad 2
    Livewire::test(FinancePage::class)
        ->set('pay_student_id', $student->id)
        ->set('pay_total_amount', 20000)
        ->call('distributeTotalAmount')
        ->assertSet('charge_allocations.'.$m1->id, '15000')
        ->assertSet('charge_allocations.'.$m2->id, '5000')
        ->call('collectPayment')
        ->assertHasNoErrors();

    expect($m1->fresh()->status)->toBe('pagado');
    expect((float) $m2->fresh()->paid_amount)->toBe(5000.0);
    expect($m2->fresh()->status)->toBe('parcial');
});



