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
    Livewire::test(FinancePage::class)
        ->set('pay_student_id', $studentA->id)
        ->set('pay_student_id', $studentB->id)
        ->set('charge_allocations', [
            $chargeA->id => '15000',
            $chargeBMat->id => '1250',
            $chargeBMon->id => '25000',
        ])
        ->set('pay_method', 'sinpe_movil')
        ->set('pay_reference', '1212')
        ->call('collectPayment')
        ->assertHasNoErrors();

    $receipt = PaymentReceipt::where('student_id', $studentB->id)->firstOrFail();
    expect((float) $receipt->total_amount)->toBe(26250.0);
    expect((float) $chargeA->fresh()->paid_amount)->toBe(0.0);
    expect((float) $chargeBMat->fresh()->paid_amount)->toBe(1250.0);
    expect($chargeBMat->fresh()->status)->toBe('parcial');
    expect((float) $chargeBMon->fresh()->paid_amount)->toBe(25000.0);
    expect($chargeBMon->fresh()->status)->toBe('pagado');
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

