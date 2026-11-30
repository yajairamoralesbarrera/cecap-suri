<?php

use App\Livewire\FinancePage;
use App\Models\AcademicCategory;
use App\Models\AcademicModality;
use App\Models\AcademicShift;
use App\Models\Course;
use App\Models\CourseEdition;
use App\Models\FeeCharge;
use App\Models\PaymentReceipt;
use App\Models\Student;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\XeroImportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('imports Xero Account Transactions CSV with preview, manual matching, strict payment priority, and anti-duplication', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $this->actingAs($admin);

    $cat = AcademicCategory::create(['code' => 'CAT-XERO', 'name' => 'Administración', 'created_by' => $admin->id]);
    $shift = AcademicShift::create(['code' => 'MAN-XERO', 'name' => 'Mañana', 'start_time' => '08:00', 'end_time' => '12:00']);
    $mod = AcademicModality::create(['code' => 'PRES-XERO', 'name' => 'Presencial']);

    $course = Course::create([
        'academic_category_id' => $cat->id,
        'code' => 'ADM-X1',
        'name' => 'Contabilidad Práctica',
        'program_type' => 'curso_corto',
        'min_passing_grade' => 70,
        'min_attendance_percent' => 80,
        'required_documents' => ['cedula_dimex'],
        'created_by' => $admin->id,
    ]);

    $edition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'ADM-X1-2026',
        'name' => 'Cohorte Xero',
        'shift_id' => $shift->id,
        'modality_id' => $mod->id,
        'start_date' => '2026-10-01',
        'end_date' => '2026-12-30',
        'max_capacity' => 20,
        'enrollment_fee' => 15000,
        'monthly_fee' => 25000,
        'installments_count' => 2,
        'status' => 'abierta',
        'created_by' => $admin->id,
    ]);

    $st1 = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Lucia',
        'last_name' => 'Montero',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-3344-5566',
        'email' => 'lucia.montero@cecap.or.cr',
        'phone' => '8888-3344',
        'gender' => 'femenino',
        'birth_date' => '1995-05-10',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    $st2 = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Paola',
        'last_name' => 'Chaves',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-3344-7788',
        'email' => 'paola.chaves@cecap.or.cr',
        'phone' => '8888-3355',
        'gender' => 'femenino',
        'birth_date' => '1994-06-15',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    $enrService = app(EnrollmentService::class);
    $enrService->createPresencialEnrollment($st1, $edition, ['cedula_dimex'], true);
    $enrService->createPresencialEnrollment($st2, $edition, ['cedula_dimex'], true);

    // Simular archivo real de Xero Account Transactions (con filas de encabezado, Opening Balance, un egreso Spend Money a ignorar,
    // un cobro por cédula y un cobro sin nombre que se asigna manualmente en vista previa)
    $csvContent = implode("\n", [
        'CeCap SURI Proyecto Educativo',
        'Account Transactions',
        'From 1 Nov 2026 to 30 Nov 2026',
        '',
        'Date,Source,Description,Reference,Debit,Credit,Invoice Number,Account',
        'Banco Nacional SINPE,,,,,,,',
        '01 Nov 2026,,Opening Balance,,100000.00,,,',
        '10 Nov 2026,Spend Money,Pago electricidad ICE,ICE-99,,18000.00,,Banco Nacional SINPE',
        '12 Nov 2026,Receivable Payment,Pago alumna matricula y cuota,1-3344-5566,25000.00,,INV-1001,Banco Nacional SINPE',
        '14 Nov 2026,Receive Money,Deposito sin identificar en ventanilla,DEP-8821,15000.00,,,Banco Nacional SINPE',
        'Total Banco Nacional SINPE,,,,140000.00,18000.00,,',
    ]);

    $upload = UploadedFile::fake()->createWithContent('xero-account-transactions.csv', $csvContent);

    $component = Livewire::test(FinancePage::class)
        ->set('tab', 'xero')
        ->set('xero_file', $upload)
        ->call('analyzeXeroFile')
        ->assertHasNoErrors();

    $rows = $component->get('xeroPreviewRows');
    expect($rows)->toHaveCount(2);
    expect($rows[0]['student_id'])->toBe($st1->id);
    expect($rows[0]['status'])->toBe('ready');
    expect($rows[0]['payment_method'])->toBe('sinpe_movil');
    expect($rows[1]['student_id'])->toBeNull();
    expect($rows[1]['status'])->toBe('needs_student');

    // Asignar manualmente Paola Chaves a la fila 2 y aplicar
    $component
        ->set('xeroManualStudentIds.1', (string) $st2->id)
        ->call('applyXeroImport')
        ->assertHasNoErrors();

    expect(PaymentReceipt::where('import_source', 'xero')->count())->toBe(2);

    // Verificar prelación en Lucia (pagó ₡25,000: ₡15,000 Matrícula pagada + ₡10,000 a Mensualidad 1)
    $st1Matricula = FeeCharge::where('student_id', $st1->id)->where('charge_type', 'matricula')->firstOrFail();
    $st1Mens1 = FeeCharge::where('student_id', $st1->id)->where('charge_type', 'mensualidad')->orderBy('installment_number')->firstOrFail();
    expect((float) $st1Matricula->paid_amount)->toBe(15000.0);
    expect($st1Matricula->status)->toBe('pagado');
    expect((float) $st1Mens1->paid_amount)->toBe(10000.0);
    expect($st1Mens1->status)->toBe('parcial');

    // Re-subir el MISMO archivo de Xero -> ambas filas deben quedar marcadas como duplicadas (0 recibos nuevos)
    $upload2 = UploadedFile::fake()->createWithContent('xero-account-transactions.csv', $csvContent);
    $component2 = Livewire::test(FinancePage::class)
        ->set('tab', 'xero')
        ->set('xero_file', $upload2)
        ->call('analyzeXeroFile')
        ->assertHasNoErrors();

    $rows2 = $component2->get('xeroPreviewRows');
    expect($rows2[0]['status'])->toBe('duplicate');
    expect($rows2[1]['status'])->toBe('duplicate');
    expect($component2->get('xeroSummary')['duplicate'])->toBe(2);
});

it('parses native Xero Paid Invoices Excel (.xlsx) files accurately', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $this->actingAs($admin);

    $student = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Daniela',
        'last_name' => 'Araya',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-9090-1212',
        'email' => 'daniela.araya@cecap.or.cr',
        'phone' => '8888-9090',
        'gender' => 'femenino',
        'birth_date' => '1996-02-02',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    $xlsxBytes = \App\Services\SimpleXlsxWriter::build([
        [
            'title' => 'Paid Invoices',
            'headers' => ['ContactName', 'InvoiceNumber', 'Reference', 'InvoiceDate', 'AmountPaid', 'Status'],
            'rows' => [
                ['Daniela Araya', 'INV-2026-77', '1-9090-1212', '2026-11-14', 20000, 'PAID'],
                ['Sin Pagar', 'INV-2026-78', '0-0000-0000', '2026-11-14', 0, 'AWAITING PAYMENT'],
            ],
        ],
    ]);
    $xlsxPath = tempnam(sys_get_temp_dir(), 'xero_test_').'.xlsx';
    file_put_contents($xlsxPath, $xlsxBytes);

    $parsed = app(XeroImportService::class)->parseAndMatchFile($xlsxPath, 'Xero-Paid-Invoices.xlsx');
    @unlink($xlsxPath);

    expect($parsed['report_type'])->toBe('invoices');
    expect($parsed['rows'])->toHaveCount(1);
    expect($parsed['rows'][0]['student_id'])->toBe($student->id);
    expect((float) $parsed['rows'][0]['amount'])->toBe(20000.0);
    expect($parsed['rows'][0]['invoice_number'])->toBe('INV-2026-77');
});
