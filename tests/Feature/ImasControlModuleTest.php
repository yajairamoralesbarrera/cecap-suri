<?php

use App\Livewire\ImasPage;
use App\Models\AcademicCategory;
use App\Models\AcademicModality;
use App\Models\AcademicShift;
use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\CourseEdition;
use App\Models\ImasDisbursement;
use App\Models\ImasMonthlyLetter;
use App\Models\Student;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\ImasService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

function createImasTestFixture(User $admin): array
{
    $cat = AcademicCategory::create(['code' => 'CAT-IMAS', 'name' => 'Belleza Integral', 'created_by' => $admin->id]);
    $shift = AcademicShift::create(['code' => 'MAN-IMAS', 'name' => 'Mañana', 'start_time' => '08:00', 'end_time' => '12:00']);
    $mod = AcademicModality::create(['code' => 'PRES-IMAS', 'name' => 'Presencial']);

    $course = Course::create([
        'academic_category_id' => $cat->id,
        'code' => 'EST-IM1',
        'name' => 'Estética Facial y Corporal',
        'program_type' => 'curso_tecnico',
        'min_passing_grade' => 70,
        'min_attendance_percent' => 80,
        'required_documents' => ['cedula_dimex'],
        'created_by' => $admin->id,
    ]);

    $edition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'EST-IM1-2026',
        'name' => 'Cohorte IMAS 2026',
        'shift_id' => $shift->id,
        'modality_id' => $mod->id,
        'start_date' => '2026-10-01',
        'end_date' => '2026-12-30',
        'max_capacity' => 20,
        'enrollment_fee' => 25000,
        'monthly_fee' => 35000,
        'installments_count' => 3,
        'status' => 'abierta',
        'created_by' => $admin->id,
    ]);

    $student = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'María',
        'last_name' => 'Solís',
        'second_last_name' => 'Vargas',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-1555-0888',
        'email' => 'maria.solis.imas@test.cr',
        'phone' => '8888-1111',
        'gender' => 'femenino',
        'birth_date' => '1996-04-12',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    $enrollment = app(EnrollmentService::class)->createPresencialEnrollment($student, $edition, ['cedula_dimex'], true);

    return [$student, $enrollment, $edition, $course];
}

it('enforces RBAC access control for Control IMAS module', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();

    $caja = User::create([
        'name' => 'Cajera Test',
        'email' => 'caja.imas@test.cr',
        'password' => Hash::make('Secret123!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $caja->assignRole('administracion_caja');

    $coordAcad = User::create([
        'name' => 'Coordinadora Académica Test',
        'email' => 'coordinacion.imas@proyectosuri.org',
        'password' => Hash::make('Secret123!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $coordAcad->assignRole('coordinacion_academica');

    $alumna = User::create([
        'name' => 'Alumna Test',
        'email' => 'alumna.imas@test.cr',
        'password' => Hash::make('Secret123!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $alumna->assignRole('alumna');

    expect($coordAcad->hasEffectivePermission('imas.view'))->toBeTrue();
    expect($coordAcad->hasEffectivePermission('imas.manage'))->toBeTrue();

    $this->actingAs($admin)->get(route('imas'))->assertOk()->assertSee('Control Mensual IMAS');
    $this->actingAs($caja)->get(route('imas'))->assertOk();
    $this->actingAs($coordAcad)->get(route('imas'))->assertOk()->assertSee('Registrar Abono IMAS');
    $this->actingAs($alumna)->get(route('imas'))->assertForbidden();
});

it('records monthly IMAS disbursements across all 9 rubros, aggregates matrix, enforces Otros concept, and voids without physical delete', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $this->actingAs($admin);

    [$student] = createImasTestFixture($admin);
    $service = app(ImasService::class);
    $service->markStudentAsImasSponsored($admin, $student);

    // Exige detalle cuando el rubro "Otros" tiene monto > 0
    expect(fn () => $service->recordMultiRubroDisbursement($admin, [
        'student_id' => $student->id,
        'period_year' => 2026,
        'period_month' => 11,
        'items' => [
            'otros' => ['deposited' => 12000],
        ],
    ]))->toThrow(ValidationException::class);

    // Registra los 9 rubros en una sola operación mensual
    $result = $service->recordMultiRubroDisbursement($admin, [
        'student_id' => $student->id,
        'period_year' => 2026,
        'period_month' => 11,
        'deposit_date' => '2026-11-12',
        'bank_reference' => 'TRF-IMAS-2026-9901',
        'imas_file_number' => 'EXP-IMAS-4410',
        'status' => 'abonado',
        'other_concept' => 'Uniforme y delantal de práctica',
        'apply_to_finance' => false,
        'items' => [
            'matricula' => ['deposited' => 25000, 'approved' => 25000],
            'mensualidad' => ['deposited' => 35000, 'approved' => 35000],
            'seminarios' => ['deposited' => 10000],
            'talleres' => ['deposited' => 8000],
            'equipos' => ['deposited' => 45000],
            'materiales' => ['deposited' => 18500],
            'seguro_accidentes' => ['deposited' => 6500],
            'graduacion' => ['deposited' => 15000],
            'otros' => ['deposited' => 12000],
        ],
    ]);

    expect($result['disbursements'])->toHaveCount(9);
    expect($result['linked_receipt'])->toBeNull();

    $matrix = $service->monthlyMatrix(2026, 11);
    expect($matrix['kpis']['deposited_total'])->toBe(175000.0);
    expect($matrix['categoryTotals']['matricula'])->toBe(25000.0);
    expect($matrix['categoryTotals']['mensualidad'])->toBe(35000.0);
    expect($matrix['categoryTotals']['seminarios'])->toBe(10000.0);
    expect($matrix['categoryTotals']['talleres'])->toBe(8000.0);
    expect($matrix['categoryTotals']['equipos'])->toBe(45000.0);
    expect($matrix['categoryTotals']['materiales'])->toBe(18500.0);
    expect($matrix['categoryTotals']['seguro_accidentes'])->toBe(6500.0);
    expect($matrix['categoryTotals']['graduacion'])->toBe(15000.0);
    expect($matrix['categoryTotals']['otros'])->toBe(12000.0);

    // Política cero borrado físico + anulación auditada
    $otrosDisb = ImasDisbursement::where('student_id', $student->id)->where('category', 'otros')->firstOrFail();
    expect(fn () => $otrosDisb->delete())->toThrow(\RuntimeException::class);

    $voided = $service->voidDisbursement($admin, $otrosDisb, 'Error de digitación en rubro otros');
    expect($voided->status)->toBe('anulado');

    $matrixAfter = $service->monthlyMatrix(2026, 11);
    expect($matrixAfter['kpis']['deposited_total'])->toBe(163000.0);
    expect($matrixAfter['categoryTotals']['otros'])->toBe(0.0);
});

it('optionally applies matricula and mensualidad IMAS deposit directly to Finance pending charges', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $this->actingAs($admin);

    [$student] = createImasTestFixture($admin);
    $service = app(ImasService::class);
    $service->markStudentAsImasSponsored($admin, $student);

    $balanceBefore = $student->fresh()->total_pending_balance;
    expect($balanceBefore)->toBeGreaterThan(0);

    $result = $service->recordMultiRubroDisbursement($admin, [
        'student_id' => $student->id,
        'period_year' => 2026,
        'period_month' => 11,
        'deposit_date' => '2026-11-14',
        'bank_reference' => 'TRF-IMAS-CAJA-001',
        'status' => 'abonado',
        'apply_to_finance' => true,
        'items' => [
            'matricula' => ['deposited' => 25000],
            'mensualidad' => ['deposited' => 10000],
            'materiales' => ['deposited' => 7500],
        ],
    ]);

    expect($result['linked_receipt'])->not->toBeNull();
    expect($result['linked_receipt']->payment_method)->toBe('imas');
    expect($student->fresh()->total_pending_balance)->toBe($balanceBefore - 35000.0);
});

it('calculates monthly attendance and generates individual and batch IMAS monthly attendance letters PDF plus Excel export', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $this->actingAs($admin);

    [$student, $enrollment] = createImasTestFixture($admin);
    $service = app(ImasService::class);
    $service->markStudentAsImasSponsored($admin, $student);

    // Registrar 4 sesiones de asistencia en noviembre 2026 (2 presentes, 1 tardía, 1 ausente = 75.0%)
    $dates = [
        ['2026-11-03', 'presente'],
        ['2026-11-05', 'presente'],
        ['2026-11-10', 'tardia'],
        ['2026-11-12', 'ausente'],
    ];
    foreach ($dates as [$date, $status]) {
        AttendanceRecord::create([
            'course_edition_id' => $enrollment->course_edition_id,
            'enrollment_id' => $enrollment->id,
            'student_id' => $student->id,
            'session_date' => $date,
            'status' => $status,
            'version' => 1,
            'is_current' => true,
            'recorded_by' => $admin->id,
        ]);
    }

    // Interacción Livewire: guardar observaciones y marcar entrega
    Livewire::test(ImasPage::class)
        ->set('filter_year', 2026)
        ->set('filter_month', 11)
        ->call('setTab', 'letters')
        ->assertSee($student->full_name)
        ->assertSee('75.0%')
        ->call('openLetterObservations', $student->id)
        ->set('letter_observations', 'Excelente disposición en clases prácticas.')
        ->call('saveLetterObservations')
        ->call('markMonthlyLetterDelivered', $student->id);

    $letter = ImasMonthlyLetter::where('student_id', $student->id)
        ->where('period_year', 2026)
        ->where('period_month', 11)
        ->firstOrFail();

    expect((float) $letter->attendance_percent)->toBe(75.0);
    expect($letter->total_sessions)->toBe(4);
    expect($letter->absent_count)->toBe(1);
    expect($letter->delivered_at)->not->toBeNull();
    expect($letter->observations)->toBe('Excelente disposición en clases prácticas.');

    // Carta individual HTML preview & PDF binario (con los 3 firmantes posibles: Directora, Coordinadora Académica y Asistente Administrativo)
    \App\Models\InstitutionSetting::query()->firstOrFail()->update([
        'director_name' => 'Ana Directora SURÍ',
        'academic_coordinator_name' => 'Karla Coordinadora Académica',
        'administrative_assistant_name' => 'Laura Asistente Admin',
    ]);
    \App\Models\InstitutionSetting::clearCache();

    $this->get(route('pdf.imas.carta-asistencia', ['student' => $student, 'year' => 2026, 'month' => 11, 'signer' => 'directora', 'vista' => 'html']))
        ->assertOk()
        ->assertSee('Constancia Mensual de Asistencia')
        ->assertSee($student->full_name)
        ->assertSee('75.0%')
        ->assertSee('Noviembre de 2026')
        ->assertSee('Excelente disposición en clases prácticas.')
        ->assertSee('Ana Directora SURÍ');

    $this->get(route('pdf.imas.carta-asistencia', ['student' => $student, 'year' => 2026, 'month' => 11, 'signer' => 'coordinadora_academica', 'vista' => 'html']))
        ->assertOk()
        ->assertSee('Karla Coordinadora Académica');

    $this->get(route('pdf.imas.carta-asistencia', ['student' => $student, 'year' => 2026, 'month' => 11, 'signer' => 'asistente_administrativo', 'vista' => 'html']))
        ->assertOk()
        ->assertSee('Laura Asistente Admin')
        ->assertSee('Asistente Administrativo');

    // Descarga directa PDF individual por alumna (?descargar=1)
    $pdfResp = $this->get(route('pdf.imas.carta-asistencia', ['student' => $student, 'year' => 2026, 'month' => 11, 'signer' => 'asistente_administrativo', 'descargar' => 1]));
    $pdfResp->assertOk();
    expect((string) $pdfResp->headers->get('Content-Type'))->toContain('application/pdf');
    expect((string) $pdfResp->headers->get('Content-Disposition'))->toContain('attachment');

    // Lote mensual completo PDF (1 hoja por alumna)
    $batchResp = $this->get(route('pdf.imas.cartas-mes', ['year' => 2026, 'month' => 11, 'signer' => 'coordinadora_academica']));
    $batchResp->assertOk();
    expect((string) $batchResp->headers->get('Content-Type'))->toContain('application/pdf');

    // Exportación Excel general (.xlsx) y por alumna (?student_id=)
    $xlsxResp = $this->get(route('imas.export.excel', ['year' => 2026, 'month' => 11]));
    $xlsxResp->assertOk();
    expect((string) $xlsxResp->headers->get('Content-Type'))->toContain('spreadsheetml.sheet');
    expect(substr((string) $xlsxResp->getContent(), 0, 2))->toBe('PK');

    $xlsxStudentResp = $this->get(route('imas.export.excel', ['year' => 2026, 'month' => 11, 'student_id' => $student->id]));
    $xlsxStudentResp->assertOk();
    expect((string) $xlsxStudentResp->headers->get('Content-Disposition'))->toContain($student->student_code);
});

it('displays the EMGB Campus logo on public enrollment, login, password change, and logout screen without a standalone welcome page', function () {
    $this->get('/')->assertRedirect(route('inscripcion.publica'));

    $this->get(route('inscripcion.publica'))
        ->assertOk()
        ->assertSee('/images/logo-emgb-campus.png');

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('/images/logo-emgb-campus.png');

    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('password.change'))
        ->assertOk()
        ->assertSee('/images/logo-emgb-campus.png');

    $this->actingAs($admin)
        ->post(route('logout'))
        ->assertRedirect(route('login'));
});
