<?php

use App\Livewire\AcademicPage;
use App\Livewire\TrackingPage;
use App\Models\AcademicCategory;
use App\Models\AcademicModality;
use App\Models\AcademicShift;
use App\Models\AttendanceRecord;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseEdition;
use App\Models\CourseSubject;
use App\Models\EditionEvaluation;
use App\Models\EditionSchedule;
use App\Models\EditionSubjectAssignment;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('allows area coordinator (and academic coord/direction backup) to manage multi-teacher subject dates, non-overlapping schedules, and scoped teacher tracking', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();

    $category = AcademicCategory::first() ?? AcademicCategory::create([
        'code' => 'CAT-MT',
        'name' => 'Gastronomía Técnica',
        'is_active' => true,
    ]);
    $shift = AcademicShift::first() ?? AcademicShift::create([
        'code' => 'MAN-MT',
        'name' => 'Mañana',
        'start_time' => '08:00',
        'end_time' => '12:00',
        'is_active' => true,
    ]);
    $modality = AcademicModality::first() ?? AcademicModality::create([
        'code' => 'PRES-MT',
        'name' => 'Presencial',
        'is_active' => true,
    ]);
    $classroom = Classroom::first() ?? Classroom::create([
        'code' => 'AULA-MT',
        'name' => 'Cocina Técnica 1',
        'capacity' => 20,
        'is_active' => true,
    ]);

    $coordArea = User::create([
        'name' => 'Laura Coord Área',
        'email' => 'laura.coordarea@proyectosuri.org',
        'password' => Hash::make('Secret123!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $coordArea->assignRole('coordinador_categoria');
    $coordArea->academicCategories()->attach($category->id, ['is_active' => true]);

    $coordAcad = User::create([
        'name' => 'Paola Coord Académica',
        'email' => 'paola.coordacad@proyectosuri.org',
        'password' => Hash::make('Secret123!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $coordAcad->assignRole('coordinacion_academica');

    $secretaria = User::create([
        'name' => 'Silvia Secretaría',
        'email' => 'silvia.sec@proyectosuri.org',
        'password' => Hash::make('Secret123!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $secretaria->assignRole('secretaria');

    $prof1 = User::create([
        'name' => 'Prof. Carmen Panadería',
        'email' => 'carmen.prof@proyectosuri.org',
        'password' => Hash::make('Secret123!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $prof1->assignRole('profesora');

    $prof2 = User::create([
        'name' => 'Prof. Rosa Pastelería',
        'email' => 'rosa.prof@proyectosuri.org',
        'password' => Hash::make('Secret123!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $prof2->assignRole('profesora');

    $course = Course::create([
        'academic_category_id' => $category->id,
        'code' => 'TEC-MT-01',
        'name' => 'Técnico en Panadería y Pastelería',
        'program_type' => 'curso_tecnico',
        'duration_hours' => 120,
        'duration_months' => 3,
        'base_enrollment_fee' => 20000,
        'base_monthly_fee' => 30000,
        'required_documents' => ['cedula_dimex', 'atestado_academico'],
        'coordinator_user_id' => $coordArea->id,
        'is_active' => true,
        'created_by' => $admin->id,
    ]);

    $sub1 = CourseSubject::create([
        'course_id' => $course->id,
        'code' => 'MAT-01',
        'name' => 'Panadería Artesanal',
        'hours' => 60,
        'sessions_count' => 12,
        'order_index' => 1,
        'is_active' => true,
    ]);

    $sub2 = CourseSubject::create([
        'course_id' => $course->id,
        'code' => 'MAT-02',
        'name' => 'Pastelería Fina',
        'hours' => 60,
        'sessions_count' => 12,
        'order_index' => 2,
        'is_active' => true,
    ]);

    // 1. Coordinadora de Área crea cohorte multi-docente (se autoselecciona como responsable)
    $areaPage = Livewire::actingAs($coordArea)
        ->test(AcademicPage::class)
        ->set('tab', 'editions')
        ->set('ed_course_id', $course->id)
        ->set('ed_has_multiple_teachers', true)
        ->assertSet('ed_teacher_id', $coordArea->id)
        ->set('ed_code', 'ED-MT-2026')
        ->set('ed_name', 'Cohorte Multi-Docente 2026')
        ->set('ed_shift_id', $shift->id)
        ->set('ed_modality_id', $modality->id)
        ->set('ed_classroom_id', $classroom->id)
        ->set('ed_start_date', '2026-03-01')
        ->set('ed_end_date', '2026-05-31')
        ->call('createEdition')
        ->assertHasNoErrors();

    $edition = CourseEdition::where('code', 'ED-MT-2026')->firstOrFail();
    expect($edition->has_multiple_teachers)->toBeTrue();
    expect($edition->teacher_id)->toBe($coordArea->id);

    // 2. Coordinadora de Área intenta fecha fuera del rango de la cohorte -> rechazado
    $areaPage
        ->set('assign_subject_id', $sub1->id)
        ->set('assign_teacher_id', $prof1->id)
        ->set('assign_start_date', '2026-02-01')
        ->set('assign_end_date', '2026-04-15')
        ->call('saveEditionAssignment')
        ->assertHasErrors(['assign_start_date']);

    // Asigna MAT-01 a Prof. 1 (01/03 al 15/04)
    $areaPage
        ->set('assign_subject_id', $sub1->id)
        ->set('assign_teacher_id', $prof1->id)
        ->set('assign_start_date', '2026-03-01')
        ->set('assign_end_date', '2026-04-15')
        ->call('saveEditionAssignment')
        ->assertHasNoErrors();

    // 3. Opción A: Coordinación Académica (respaldo) asigna MAT-02 a Prof. 2 (16/04 al 31/05)
    Livewire::actingAs($coordAcad)
        ->test(AcademicPage::class)
        ->set('tab', 'editions')
        ->call('openEditionAssignments', $edition->id)
        ->set('assign_subject_id', $sub2->id)
        ->set('assign_teacher_id', $prof2->id)
        ->set('assign_start_date', '2026-04-16')
        ->set('assign_end_date', '2026-05-31')
        ->call('saveEditionAssignment')
        ->assertHasNoErrors();

    // Secretaría NO tiene permiso academico.edition_subjects.manage -> 403
    Livewire::actingAs($secretaria)
        ->test(AcademicPage::class)
        ->set('managingEditionAssignmentsId', $edition->id)
        ->set('assign_subject_id', $sub1->id)
        ->set('assign_teacher_id', $prof1->id)
        ->set('assign_start_date', '2026-03-01')
        ->set('assign_end_date', '2026-04-01')
        ->call('saveEditionAssignment')
        ->assertForbidden();

    $asg1 = EditionSubjectAssignment::where('course_edition_id', $edition->id)->where('course_subject_id', $sub1->id)->firstOrFail();
    $asg2 = EditionSubjectAssignment::where('course_edition_id', $edition->id)->where('course_subject_id', $sub2->id)->firstOrFail();

    // 4. Horarios anti-choque en MISMA AULA y MISMO DÍA/HORA sin choque porque cada materia usa sus fechas exactas
    Livewire::actingAs($coordArea)
        ->test(AcademicPage::class)
        ->set('tab', 'schedules')
        ->set('sch_edition_id', $edition->id)
        ->set('sch_assignment_id', $asg1->id)
        ->assertSet('sch_teacher_id', $prof1->id)
        ->set('sch_classroom_id', $classroom->id)
        ->set('sch_day_of_week', 1)
        ->set('sch_start_time', '08:00')
        ->set('sch_end_time', '11:00')
        ->call('createSchedule')
        ->assertHasNoErrors()
        ->set('sch_assignment_id', $asg2->id)
        ->assertSet('sch_teacher_id', $prof2->id)
        ->call('createSchedule')
        ->assertHasNoErrors();

    $schedules = EditionSchedule::where('course_edition_id', $edition->id)->orderBy('start_date')->get();
    expect($schedules)->toHaveCount(2);
    expect($schedules[0]->teacher_id)->toBe($prof1->id);
    expect($schedules[0]->start_date->toDateString())->toBe('2026-03-01');
    expect($schedules[0]->end_date->toDateString())->toBe('2026-04-15');
    expect($schedules[1]->teacher_id)->toBe($prof2->id);
    expect($schedules[1]->start_date->toDateString())->toBe('2026-04-16');
    expect($schedules[1]->end_date->toDateString())->toBe('2026-05-31');

    // 5. En /seguimiento, Prof. 1 ve la cohorte, solo su materia MAT-01, y NO puede tocar MAT-02
    $student = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Andrea',
        'last_name' => 'Alumna',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-7777-8888',
        'email' => 'andrea.alumna@correo.cr',
        'phone' => '8877-8888',
        'gender' => 'femenino',
    ]);

    Enrollment::create([
        'enrollment_code' => Enrollment::nextCode(),
        'student_id' => $student->id,
        'course_edition_id' => $edition->id,
        'status' => 'en_curso',
        'required_documents_snapshot' => ['cedula_dimex'],
        'submitted_documents' => ['cedula_dimex'],
        'enrolled_at' => now(),
    ]);

    $prof1Track = Livewire::actingAs($prof1)
        ->test(TrackingPage::class)
        ->set('selected_edition_id', $edition->id)
        ->assertSet('attendance_subject_id', $sub1->id)
        ->assertSet('eval_subject_id', $sub1->id)
        ->set('session_date', '2026-03-09')
        ->call('saveAttendance')
        ->assertHasNoErrors()
        ->set('eval_name', 'Práctica Masas')
        ->set('eval_weight', 50)
        ->call('createEvaluation')
        ->assertHasNoErrors();

    expect(AttendanceRecord::where('course_edition_id', $edition->id)->where('course_subject_id', $sub1->id)->count())->toBe(1);
    expect(EditionEvaluation::where('course_edition_id', $edition->id)->where('course_subject_id', $sub1->id)->count())->toBe(1);

    // Prof. 1 intenta registrar asistencia o evaluación en MAT-02 (de Prof. 2) -> bloqueado
    $prof1Track
        ->set('attendance_subject_id', $sub2->id)
        ->call('saveAttendance')
        ->assertHasErrors(['attendance_subject_id'])
        ->set('eval_subject_id', $sub2->id)
        ->set('eval_name', 'Intento Ajeno')
        ->set('eval_weight', 20)
        ->call('createEvaluation')
        ->assertHasErrors(['eval_subject_id']);

    // Prof. 2 sí accede a la misma cohorte y tiene preseleccionada MAT-02
    Livewire::actingAs($prof2)
        ->test(TrackingPage::class)
        ->set('selected_edition_id', $edition->id)
        ->assertSet('attendance_subject_id', $sub2->id)
        ->assertSet('eval_subject_id', $sub2->id)
        ->set('eval_name', 'Proyecto Pastelería')
        ->set('eval_weight', 40)
        ->call('createEvaluation')
        ->assertHasNoErrors();

    expect(EditionEvaluation::where('course_edition_id', $edition->id)->where('course_subject_id', $sub2->id)->count())->toBe(1);
});

it('rejects subject date assignments on single-teacher editions', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();

    $category = AcademicCategory::first() ?? AcademicCategory::create(['code' => 'CAT-ST', 'name' => 'General', 'is_active' => true]);
    $shift = AcademicShift::first() ?? AcademicShift::create(['code' => 'MAN-ST', 'name' => 'Mañana', 'start_time' => '08:00', 'end_time' => '12:00', 'is_active' => true]);
    $modality = AcademicModality::first() ?? AcademicModality::create(['code' => 'PRES-ST', 'name' => 'Presencial', 'is_active' => true]);

    $course = Course::create([
        'academic_category_id' => $category->id,
        'code' => 'CUR-ST-01',
        'name' => 'Curso Corto Individual',
        'program_type' => 'curso_corto',
        'duration_hours' => 24,
        'base_enrollment_fee' => 10000,
        'base_monthly_fee' => 15000,
        'required_documents' => ['cedula_dimex'],
        'is_active' => true,
        'created_by' => $admin->id,
    ]);

    $singleEdition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'ED-SINGLE-01',
        'name' => 'Cohorte 1 Profesora',
        'shift_id' => $shift->id,
        'modality_id' => $modality->id,
        'has_multiple_teachers' => false,
        'start_date' => '2026-04-01',
        'end_date' => '2026-04-30',
        'max_capacity' => 20,
        'status' => 'abierta',
        'created_by' => $admin->id,
    ]);

    Livewire::actingAs($admin)
        ->test(AcademicPage::class)
        ->call('openEditionAssignments', $singleEdition->id)
        ->assertHasErrors(['assign_teacher_id'])
        ->assertSet('managingEditionAssignmentsId', null);
});
