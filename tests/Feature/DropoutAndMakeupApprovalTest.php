<?php

use App\Livewire\AcademicPage;
use App\Livewire\TrackingPage;
use App\Models\AcademicCategory;
use App\Models\AcademicModality;
use App\Models\AcademicShift;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseEdition;
use App\Models\EditionSchedule;
use App\Models\Enrollment;
use App\Models\Picklist;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\StudentLifecycleEvent;
use App\Models\User;
use App\Services\DropoutReportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('allows teacher to request a 1-date makeup class and authorizes or rejects via Dirección, Coordinación, Área or Asistente Administrativo', function () {
    // Verificar matriz exacta de permisos de autorización de reposiciones
    foreach (['super_admin', 'direccion', 'coordinacion_academica', 'coordinador_categoria', 'secretaria', 'administracion_caja'] as $roleName) {
        expect(Role::findByName($roleName, 'web')->hasPermissionTo('academico.makeup.approve'))->toBeTrue();
    }
    expect(Role::findByName('profesora', 'web')->hasPermissionTo('academico.makeup.approve'))->toBeFalse();
    expect(Role::findByName('alumna', 'web')->hasPermissionTo('academico.makeup.approve'))->toBeFalse();

    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();

    $teacher = User::create([
        'name' => 'Prof. Carmen Solicita',
        'email' => 'carmen.solicita@proyectosuri.org',
        'password' => Hash::make('DemoCeCap2026!'),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $teacher->syncRoles(['profesora']);

    StaffMember::create([
        'user_id' => $teacher->id,
        'staff_code' => 'COL-MK-02',
        'first_name' => 'Carmen',
        'last_name' => 'Solicita',
        'identification_number' => '1-2233-4455',
        'email' => 'carmen.solicita@proyectosuri.org',
        'phone' => '8822-4455',
        'recovery_email' => 'carmen.personal@gmail.com',
    ]);

    $assistant = User::create([
        'name' => 'Asistente Admin SURÍ',
        'email' => 'asistente@proyectosuri.org',
        'password' => Hash::make('DemoCeCap2026!'),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $assistant->syncRoles(['secretaria']);

    $coordAcad = User::create([
        'name' => 'Coord. Académica SURÍ',
        'email' => 'coord@proyectosuri.org',
        'password' => Hash::make('DemoCeCap2026!'),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $coordAcad->syncRoles(['coordinacion_academica']);

    $cat = AcademicCategory::create(['code' => 'CAT-REQ', 'name' => 'Estética', 'created_by' => $admin->id]);
    $shift = AcademicShift::where('is_active', true)->firstOrFail();
    $modality = AcademicModality::where('is_active', true)->firstOrFail();
    $room = Classroom::create(['code' => 'AULA-REQ', 'name' => 'Aula Estética', 'capacity' => 15, 'is_active' => true]);

    $course = Course::create([
        'academic_category_id' => $cat->id,
        'code' => 'EST-01',
        'name' => 'Estética Integral',
        'program_type' => 'curso_corto',
        'required_documents' => ['cedula_dimex'],
        'min_passing_grade' => 70,
        'min_attendance_percent' => 80,
        'is_active' => true,
        'created_by' => $admin->id,
    ]);

    $edition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'EST-01-2026-I',
        'name' => 'Estética 2026-I',
        'shift_id' => $shift->id,
        'modality_id' => $modality->id,
        'classroom_id' => $room->id,
        'teacher_id' => $teacher->id,
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
        'max_capacity' => 15,
        'status' => 'en_curso',
    ]);

    // Horario habitual: Lunes (1) 08:00 - 11:00
    EditionSchedule::create([
        'course_edition_id' => $edition->id,
        'shift_id' => $shift->id,
        'modality_id' => $modality->id,
        'classroom_id' => $room->id,
        'teacher_id' => $teacher->id,
        'day_of_week' => 1,
        'start_minute' => 480,
        'end_minute' => 660,
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
        'is_active' => true,
        'is_makeup' => false,
    ]);

    // 1) Profesora carga solicitud de reposición en /seguimiento (Miércoles 16/12 14:00-17:00, fuera del horario habitual)
    Livewire::actingAs($teacher)
        ->test(TrackingPage::class)
        ->call('setTab', 'teacher_attendance')
        ->set('mk_edition_id', $edition->id)
        ->set('mk_classroom_id', $room->id)
        ->set('mk_replaces_date', '2026-12-14')
        ->set('mk_makeup_date', '2026-12-16')
        ->set('mk_start_time', '14:00')
        ->set('mk_end_time', '17:00')
        ->set('mk_reason', 'Incapacidad médica docente')
        ->call('requestMakeupSchedule')
        ->assertHasNoErrors();

    $req1 = EditionSchedule::where('is_makeup', true)->firstOrFail();
    expect($req1->approval_status)->toBe('pendiente');
    expect($req1->is_active)->toBeFalse();
    expect($req1->teacher_id)->toBe($teacher->id);

    // 2) Asistente Administrativo (secretaria) autoriza la solicitud en /academico
    Livewire::actingAs($assistant)
        ->test(AcademicPage::class)
        ->call('setTab', 'schedules')
        ->assertSee('Pendiente de Autorización')
        ->call('approveMakeupSchedule', $req1->id)
        ->assertHasNoErrors();

    $req1->refresh();
    expect($req1->approval_status)->toBe('aprobada');
    expect($req1->is_active)->toBeTrue();
    expect($req1->approved_by)->toBe($assistant->id);
    expect(AuditLog::where('event', 'academic.makeup_schedule_approved')->exists())->toBeTrue();

    // 3) Profesora carga una 2da solicitud (Jueves 17/12) y Coordinación Académica la rechaza con motivo
    Livewire::actingAs($teacher)
        ->test(TrackingPage::class)
        ->call('setTab', 'teacher_attendance')
        ->set('mk_edition_id', $edition->id)
        ->set('mk_classroom_id', $room->id)
        ->set('mk_replaces_date', '2026-12-21')
        ->set('mk_makeup_date', '2026-12-17')
        ->set('mk_start_time', '14:00')
        ->set('mk_end_time', '17:00')
        ->set('mk_reason', 'Cita médica especialista')
        ->call('requestMakeupSchedule')
        ->assertHasNoErrors();

    $req2 = EditionSchedule::where('is_makeup', true)->where('approval_status', 'pendiente')->firstOrFail();

    Livewire::actingAs($coordAcad)
        ->test(AcademicPage::class)
        ->call('setTab', 'schedules')
        ->call('startRejectMakeupSchedule', $req2->id)
        ->set('makeup_reject_reason', 'Aula reservada para actividad institucional ese día')
        ->call('confirmRejectMakeupSchedule')
        ->assertHasNoErrors();

    $req2->refresh();
    expect($req2->approval_status)->toBe('rechazada');
    expect($req2->is_active)->toBeFalse();
    expect($req2->approval_notes)->toBe('Aula reservada para actividad institucional ese día');
});

it('records student dropout with picklist reason, builds course dropout report, exports Excel, and allows audited reinstatement', function () {
    $reasons = Picklist::optionsFor('dropout_reason');
    expect(count($reasons))->toBeGreaterThanOrEqual(9);
    expect($reasons)->toHaveKey('motivo_laboral');
    expect($reasons)->toHaveKey('situacion_economica');

    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $cat = AcademicCategory::create(['code' => 'CAT-DRP', 'name' => 'Gastronomía', 'created_by' => $admin->id]);
    $shift = AcademicShift::where('is_active', true)->firstOrFail();
    $modality = AcademicModality::where('is_active', true)->firstOrFail();

    $course = Course::create([
        'academic_category_id' => $cat->id,
        'code' => 'PAN-01',
        'name' => 'Panadería Artesanal',
        'program_type' => 'curso_corto',
        'required_documents' => ['cedula_dimex'],
        'min_passing_grade' => 70,
        'min_attendance_percent' => 80,
        'is_active' => true,
        'created_by' => $admin->id,
    ]);

    $edition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'PAN-01-2026-I',
        'name' => 'Panadería 2026-I',
        'shift_id' => $shift->id,
        'modality_id' => $modality->id,
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
        'max_capacity' => 20,
        'status' => 'en_curso',
    ]);

    $st1 = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Elena',
        'last_name' => 'Mora',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-5511-2233',
        'email' => 'elena.mora@correo.cr',
        'phone' => '8811-2233',
        'gender' => 'femenino',
        'education_level' => 'bachillerato_secundaria',
    ]);

    $st2 = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Lucía',
        'last_name' => 'Solano',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-5511-2244',
        'email' => 'lucia.solano@correo.cr',
        'phone' => '8811-2244',
        'gender' => 'femenino',
        'education_level' => 'bachillerato_secundaria',
    ]);

    $enr1 = Enrollment::create([
        'enrollment_code' => Enrollment::nextCode(),
        'student_id' => $st1->id,
        'course_edition_id' => $edition->id,
        'source' => 'presencial',
        'status' => 'en_curso',
        'required_documents_snapshot' => ['cedula_dimex'],
        'submitted_documents' => ['cedula_dimex'],
        'documents_complete' => true,
    ]);

    Enrollment::create([
        'enrollment_code' => Enrollment::nextCode(),
        'student_id' => $st2->id,
        'course_edition_id' => $edition->id,
        'source' => 'presencial',
        'status' => 'en_curso',
        'required_documents_snapshot' => ['cedula_dimex'],
        'submitted_documents' => ['cedula_dimex'],
        'documents_complete' => true,
    ]);

    // Registrar deserción desde TrackingPage
    Livewire::actingAs($admin)
        ->test(TrackingPage::class)
        ->call('setTab', 'dropout')
        ->set('dropout_edition_id', $edition->id)
        ->set('dropout_enrollment_id', $enr1->id)
        ->set('dropout_reason_code', 'motivo_laboral')
        ->set('dropout_date', '2026-12-08')
        ->set('dropout_notes', 'Consiguió empleo tiempo completo')
        ->call('recordStudentDropout')
        ->assertHasNoErrors();

    $enr1->refresh();
    expect($enr1->status)->toBe('desertora');
    expect($enr1->dropout_reason_code)->toBe('motivo_laboral');
    expect($enr1->dropped_out_by)->toBe($admin->id);
    expect(StudentLifecycleEvent::where('enrollment_id', $enr1->id)->where('event_type', 'desercion')->exists())->toBeTrue();
    expect(AuditLog::where('event', 'enrollment.dropout_recorded')->exists())->toBeTrue();

    // Reporte de deserción por cursos: 1 de 2 matriculadas = 50.0%
    $report = app(DropoutReportService::class)->buildReport(courseId: $course->id);
    expect($report['summary']['total_enrolled'])->toBe(2);
    expect($report['summary']['total_dropouts'])->toBe(1);
    expect($report['summary']['dropout_rate_percent'])->toBe(50.0);
    expect($report['by_course']->first()['course_name'])->toBe('Panadería Artesanal');
    expect($report['by_course']->first()['dropout_rate'])->toBe(50.0);
    expect($report['by_reason']->first()['code'])->toBe('motivo_laboral');

    // Descarga Excel (.xlsx) del reporte de deserción por cursos
    $response = $this->actingAs($admin)->get(route('seguimiento.dropout.excel', ['course_id' => $course->id]));
    $response->assertOk();
    expect(substr((string) $response->getContent(), 0, 2))->toBe('PK');

    // Reintegro auditado
    Livewire::actingAs($admin)
        ->test(TrackingPage::class)
        ->call('setTab', 'dropout')
        ->call('startReinstateDropout', $enr1->id)
        ->set('reinstate_reason', 'Alumna ajustó su horario laboral y retoma el curso')
        ->call('confirmReinstateDropout')
        ->assertHasNoErrors();

    expect($enr1->fresh()->status)->toBe('confirmada');
    expect($enr1->fresh()->dropout_reason_code)->toBeNull();
    expect(AuditLog::where('event', 'enrollment.dropout_reinstated')->exists())->toBeTrue();
});
