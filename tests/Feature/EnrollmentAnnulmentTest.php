<?php

use App\Livewire\AdmissionsPage;
use App\Models\AcademicCategory;
use App\Models\AcademicModality;
use App\Models\AcademicShift;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseEdition;
use App\Models\Enrollment;
use App\Models\FeeCharge;
use App\Models\Student;
use App\Models\StudentLifecycleEvent;
use App\Models\User;
use App\Services\DropoutReportService;
use App\Services\EnrollmentService;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

function createConfirmedEnrollmentForAnnulment(string $cedula = '1-6000-7000'): Enrollment
{
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $cat = AcademicCategory::firstOrCreate(['code' => 'CAT-ANN'], ['name' => 'Oficios', 'created_by' => $admin->id]);

    $course = Course::create([
        'academic_category_id' => $cat->id,
        'code' => 'CRS-ANN-'.uniqid(),
        'name' => 'Curso Repostería Básica',
        'program_type' => 'curso_corto',
        'required_education_level' => 'sin_requisito',
        'default_max_capacity' => 10,
        'base_enrollment_fee' => 12000,
        'base_monthly_fee' => 25000,
        'required_documents' => ['cedula_dimex'],
        'is_public_enrollment_open' => true,
        'created_by' => $admin->id,
    ]);

    $edition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'ED-ANN-'.uniqid(),
        'name' => 'Cohorte 2026-I',
        'shift_id' => AcademicShift::firstOrFail()->id,
        'modality_id' => AcademicModality::firstOrFail()->id,
        'start_date' => now()->addDays(5)->toDateString(),
        'end_date' => now()->addMonths(2)->toDateString(),
        'max_capacity' => 10,
        'enrollment_fee' => 12000,
        'monthly_fee' => 25000,
        'installments_count' => 2,
        'status' => 'abierta',
        'is_public_enrollment_open' => true,
        'created_by' => $admin->id,
    ]);

    $student = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Sofía',
        'last_name' => 'Ramírez',
        'identification_type' => 'cedula_nacional',
        'identification_number' => $cedula,
        'email' => 'sofia.'.uniqid().'@correo.cr',
        'phone' => '8800-9900',
        'gender' => 'femenino',
        'birth_date' => '1994-06-15',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    test()->actingAs($admin);

    $enrollment = app(EnrollmentService::class)->createPresencialEnrollment(
        student: $student,
        edition: $edition,
        submittedDocuments: ['cedula_dimex']
    );

    return $enrollment->fresh(['student', 'edition.course', 'feeCharges']);
}

it('annuls a confirmed enrollment due to error, frees seat, cancels unpaid charges, excludes it from dropout reports, and allows re-enrollment', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $enrollment = createConfirmedEnrollmentForAnnulment('1-6001-7001');
    $edition = $enrollment->edition;
    $student = $enrollment->student;

    expect($enrollment->status)->toBe('confirmada');
    expect($edition->fresh()->availableSeats())->toBe(9);
    expect($enrollment->feeCharges()->where('status', 'pendiente')->count())->toBeGreaterThan(0);

    $this->actingAs($admin);

    Livewire::test(AdmissionsPage::class)
        ->call('startAnnulEnrollment', $enrollment->id)
        ->set('annulment_reason', 'Error de digitación: se matriculó en la cohorte equivocada')
        ->call('submitAnnulment')
        ->assertHasNoErrors()
        ->assertSee('ANULADA (ERROR)')
        ->assertSee('Error de digitación: se matriculó en la cohorte equivocada');

    $enrollment->refresh();
    expect($enrollment->status)->toBe('anulada');
    expect($enrollment->annulment_reason)->toBe('Error de digitación: se matriculó en la cohorte equivocada');
    expect($enrollment->annulled_at)->not->toBeNull();
    expect($enrollment->annulled_by)->toBe($admin->id);

    // Cupo liberado y cargos pendientes anulados
    expect($edition->fresh()->availableSeats())->toBe(10);
    expect($enrollment->feeCharges()->where('status', 'pendiente')->count())->toBe(0);
    expect($enrollment->feeCharges()->where('status', 'anulado')->count())->toBeGreaterThan(0);

    // No cuenta como deserción ni en el universo de matrículas efectivas del reporte de deserción
    $dropoutReport = app(DropoutReportService::class)->buildReport(courseId: $edition->course_id);
    expect($dropoutReport['summary']['total_dropouts'])->toBe(0);
    expect($dropoutReport['summary']['total_enrolled'])->toBe(0);

    // No bloquea una nueva inscripción en el mismo curso ni marca curso sin aprobar
    expect($student->fresh()->activeEnrollmentInCourse($edition->course_id))->toBeNull();
    expect($student->fresh()->priorUnapprovedEnrollmentInCourse($edition->course_id))->toBeNull();

    // Auditoría y evento de ciclo de vida registrados
    expect(StudentLifecycleEvent::where('enrollment_id', $enrollment->id)->where('event_type', 'matricula_anulada')->exists())->toBeTrue();
    expect(AuditLog::where('event', 'enrollment.annulled')->where('auditable_id', $enrollment->id)->exists())->toBeTrue();
});

it('blocks annulment when enrollment has paid charges or recorded attendance', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();

    // Caso 1: tiene pagos aplicados
    $enrPaid = createConfirmedEnrollmentForAnnulment('1-6002-7002');
    $charge = $enrPaid->feeCharges()->firstOrFail();
    $charge->update(['paid_amount' => 5000, 'status' => 'parcial']);

    $this->actingAs($admin);
    Livewire::test(AdmissionsPage::class)
        ->call('startAnnulEnrollment', $enrPaid->id)
        ->set('annulment_reason', 'Intento anular matrícula con pago')
        ->call('submitAnnulment')
        ->assertHasErrors('annulment_reason');

    expect($enrPaid->fresh()->status)->toBe('confirmada');

    // Caso 2: tiene asistencia registrada (debe usar Deserción)
    $enrAtt = createConfirmedEnrollmentForAnnulment('1-6003-7003');
    AttendanceRecord::create([
        'enrollment_id' => $enrAtt->id,
        'course_edition_id' => $enrAtt->course_edition_id,
        'student_id' => $enrAtt->student_id,
        'session_date' => now()->toDateString(),
        'status' => 'presente',
        'recorded_by' => $admin->id,
    ]);

    Livewire::test(AdmissionsPage::class)
        ->call('startAnnulEnrollment', $enrAtt->id)
        ->set('annulment_reason', 'Intento anular matrícula con asistencia')
        ->call('submitAnnulment')
        ->assertHasErrors('annulment_reason');

    expect($enrAtt->fresh()->status)->toBe('confirmada');
});
