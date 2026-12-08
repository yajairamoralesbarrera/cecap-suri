<?php

use App\Livewire\AcademicPage;
use App\Livewire\TrackingPage;
use App\Models\AcademicCategory;
use App\Models\AcademicModality;
use App\Models\AcademicShift;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseEdition;
use App\Models\EditionSchedule;
use App\Models\StaffMember;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('schedules a 1-date makeup class outside regular schedule without extending cohort dates and blocks conflicts', function () {
    $coord = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();

    $teacher = User::create([
        'name' => 'Prof. Laura Repone',
        'email' => 'laura.repone@proyectosuri.org',
        'password' => Hash::make('DemoCeCap2026!'),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $teacher->syncRoles(['profesora']);

    $otherTeacher = User::create([
        'name' => 'Prof. Sofía Tarde',
        'email' => 'sofia.tarde@proyectosuri.org',
        'password' => Hash::make('DemoCeCap2026!'),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $otherTeacher->syncRoles(['profesora']);

    StaffMember::create([
        'user_id' => $teacher->id,
        'staff_code' => 'COL-MK-01',
        'first_name' => 'Laura',
        'last_name' => 'Repone',
        'identification_number' => '1-1234-5678',
        'email' => 'laura.repone@proyectosuri.org',
        'phone' => '8888-1234',
        'recovery_email' => 'laura.personal@gmail.com',
    ]);

    $cat = AcademicCategory::create(['code' => 'CAT-MK', 'name' => 'Gastronomía', 'created_by' => $coord->id]);
    $shifts = AcademicShift::where('is_active', true)->orderBy('id')->get();
    $shiftMorning = $shifts->first();
    $shiftAfternoon = $shifts->skip(1)->first() ?? $shiftMorning;
    $modality = AcademicModality::where('is_active', true)->firstOrFail();

    $room1 = Classroom::create(['code' => 'AULA-MK1', 'name' => 'Aula Cocina 1', 'capacity' => 20, 'is_active' => true]);
    $room2 = Classroom::create(['code' => 'AULA-MK2', 'name' => 'Aula Cocina 2', 'capacity' => 20, 'is_active' => true]);

    $course = Course::create([
        'academic_category_id' => $cat->id,
        'code' => 'COC-MK',
        'name' => 'Cocina Práctica',
        'program_type' => 'curso_corto',
        'required_documents' => ['cedula_dimex'],
        'min_passing_grade' => 70,
        'min_attendance_percent' => 80,
        'is_active' => true,
        'created_by' => $coord->id,
    ]);

    // Cohorte Mañana: 2026-12-01 al 2026-12-31, horario habitual Martes (2) 08:00-11:00 en Aula 1
    $edition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'COC-MK-2026-I',
        'name' => 'Cocina 2026-I',
        'shift_id' => $shiftMorning->id,
        'modality_id' => $modality->id,
        'classroom_id' => $room1->id,
        'teacher_id' => $teacher->id,
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
        'max_capacity' => 20,
        'status' => 'en_curso',
    ]);

    EditionSchedule::create([
        'course_edition_id' => $edition->id,
        'shift_id' => $shiftMorning->id,
        'modality_id' => $modality->id,
        'classroom_id' => $room1->id,
        'teacher_id' => $teacher->id,
        'day_of_week' => 2, // Martes
        'start_minute' => 480, // 08:00
        'end_minute' => 660, // 11:00
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
        'is_active' => true,
        'is_makeup' => false,
    ]);

    // Otra cohorte en turno Tarde ocupando Aula 1 los Jueves (4) 14:00-17:00
    $afternoonEdition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'COC-MK-2026-TAR',
        'name' => 'Cocina Tarde',
        'shift_id' => $shiftAfternoon->id,
        'modality_id' => $modality->id,
        'classroom_id' => $room1->id,
        'teacher_id' => $otherTeacher->id,
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
        'max_capacity' => 20,
        'status' => 'en_curso',
    ]);

    EditionSchedule::create([
        'course_edition_id' => $afternoonEdition->id,
        'shift_id' => $shiftAfternoon->id,
        'modality_id' => $modality->id,
        'classroom_id' => $room1->id,
        'teacher_id' => $otherTeacher->id,
        'day_of_week' => 4, // Jueves
        'start_minute' => 840, // 14:00
        'end_minute' => 1020, // 17:00
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
        'is_active' => true,
        'is_makeup' => false,
    ]);

    // 1) BLOQUEADO: intentar programar reposición dentro del horario habitual del mismo grupo (Martes 15/12 08:00-11:00)
    Livewire::actingAs($coord)
        ->test(AcademicPage::class)
        ->call('setScheduleMode', 'makeup')
        ->set('sch_edition_id', $edition->id)
        ->set('sch_classroom_id', $room2->id)
        ->set('sch_teacher_id', $teacher->id)
        ->set('sch_replaces_date', '2026-12-08')
        ->set('sch_makeup_date', '2026-12-15') // Martes (día habitual)
        ->set('sch_start_time', '08:00')
        ->set('sch_end_time', '11:00')
        ->set('sch_makeup_reason', 'Incapacidad médica docente')
        ->call('createMakeupSchedule')
        ->assertHasErrors('schedule');

    // 2) BLOQUEADO: intentar extender el calendario después del cierre de la cohorte (2027-01-05)
    Livewire::actingAs($coord)
        ->test(AcademicPage::class)
        ->call('setScheduleMode', 'makeup')
        ->set('sch_edition_id', $edition->id)
        ->set('sch_classroom_id', $room2->id)
        ->set('sch_teacher_id', $teacher->id)
        ->set('sch_replaces_date', '2026-12-08')
        ->set('sch_makeup_date', '2027-01-05')
        ->set('sch_start_time', '14:00')
        ->set('sch_end_time', '17:00')
        ->set('sch_makeup_reason', 'Incapacidad médica docente')
        ->call('createMakeupSchedule')
        ->assertHasErrors('schedule');

    // 3) BLOQUEADO: choque físico de Aula 1 contra otro turno (Tarde) el Jueves 17/12 14:00-17:00
    Livewire::actingAs($coord)
        ->test(AcademicPage::class)
        ->call('setScheduleMode', 'makeup')
        ->set('sch_edition_id', $edition->id)
        ->set('sch_classroom_id', $room1->id)
        ->set('sch_teacher_id', $teacher->id)
        ->set('sch_replaces_date', '2026-12-08')
        ->set('sch_makeup_date', '2026-12-17') // Jueves
        ->set('sch_start_time', '14:00')
        ->set('sch_end_time', '17:00')
        ->set('sch_makeup_reason', 'Incapacidad médica docente')
        ->call('createMakeupSchedule')
        ->assertHasErrors('schedule');

    // 4) VÁLIDO: programar reposición fuera del horario habitual en Aula 2 libre (Jueves 17/12 14:00-17:00)
    Livewire::actingAs($coord)
        ->test(AcademicPage::class)
        ->call('setScheduleMode', 'makeup')
        ->set('sch_edition_id', $edition->id)
        ->set('sch_classroom_id', $room2->id)
        ->set('sch_teacher_id', $teacher->id)
        ->set('sch_replaces_date', '2026-12-08')
        ->set('sch_makeup_date', '2026-12-17')
        ->set('sch_start_time', '14:00')
        ->set('sch_end_time', '17:00')
        ->set('sch_makeup_reason', 'Incapacidad médica docente')
        ->call('createMakeupSchedule')
        ->assertHasNoErrors();

    $makeup = EditionSchedule::where('is_makeup', true)->firstOrFail();
    expect($makeup->start_date->toDateString())->toBe('2026-12-17');
    expect($makeup->end_date->toDateString())->toBe('2026-12-17');
    expect($makeup->replaces_date->toDateString())->toBe('2026-12-08');
    expect($makeup->day_of_week)->toBe(4);
    expect($makeup->duration_hours)->toBe(3.0);

    // La cohorte NO cambió ni extendió sus fechas
    $edition->refresh();
    expect($edition->start_date->toDateString())->toBe('2026-12-01');
    expect($edition->end_date->toDateString())->toBe('2026-12-31');

    // 5) En /seguimiento, la profesora ve su reposición y puede precargar Mi Asistencia o abrir Lista de Alumnas en 1 clic
    Livewire::actingAs($teacher)
        ->test(TrackingPage::class)
        ->call('setTab', 'teacher_attendance')
        ->assertSee('Clases de Reposición Programadas')
        ->assertSee('08/12/2026')
        ->call('prefillFromMakeupSchedule', $makeup->id)
        ->assertSet('teacher_att_date', '2026-12-17')
        ->assertSet('teacher_att_hours', 3.0)
        ->assertSet('teacher_att_start_time', '14:00')
        ->assertSet('teacher_att_end_time', '17:00')
        ->assertSet('teacher_att_topic', 'Reposición clase del 08/12/2026 — Incapacidad médica docente')
        ->call('openMakeupStudentAttendance', $makeup->id)
        ->assertSet('tab', 'attendance')
        ->assertSet('selected_edition_id', $edition->id)
        ->assertSet('session_date', '2026-12-17');
});
