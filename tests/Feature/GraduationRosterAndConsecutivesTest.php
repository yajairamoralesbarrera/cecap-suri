<?php

use App\Livewire\GraduationPage;
use App\Models\AcademicCategory;
use App\Models\AcademicModality;
use App\Models\AcademicShift;
use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\CourseEdition;
use App\Models\GradeRecord;
use App\Models\GraduationRecord;
use App\Models\InstitutionSetting;
use App\Models\Student;
use App\Models\User;
use App\Services\EnrollmentService;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('lists course students for inline exception approval, updates historical book consecutives, and allows manual act/tomo/folio/asiento with uniqueness guards', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $this->actingAs($admin);

    $cat = AcademicCategory::create(['code' => 'CAT-GRAD', 'name' => 'Gastronomía', 'created_by' => $admin->id]);
    $shift = AcademicShift::create(['code' => 'MAN-GRAD', 'name' => 'Mañana', 'start_time' => '08:00', 'end_time' => '12:00']);
    $mod = AcademicModality::create(['code' => 'PRES-GRAD', 'name' => 'Presencial']);

    $course = Course::create([
        'academic_category_id' => $cat->id,
        'code' => 'COC-301',
        'name' => 'Cocina Internacional',
        'program_type' => 'curso_corto',
        'min_passing_grade' => 70,
        'min_attendance_percent' => 80,
        'required_documents' => ['cedula_dimex'],
        'created_by' => $admin->id,
    ]);

    $edition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'COC-2026-G',
        'name' => 'Cohorte Graduación I',
        'shift_id' => $shift->id,
        'modality_id' => $mod->id,
        'start_date' => '2026-08-01',
        'end_date' => '2026-11-30',
        'max_capacity' => 20,
        'enrollment_fee' => 15000,
        'monthly_fee' => 25000,
        'installments_count' => 1,
        'status' => 'abierta',
        'created_by' => $admin->id,
    ]);

    $st1 = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Lale',
        'last_name' => 'Bendayan',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-2121-3434',
        'email' => 'lale@cecap.or.cr',
        'phone' => '8888-2121',
        'gender' => 'femenino',
        'birth_date' => '1995-05-10',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    $st2 = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Vicky',
        'last_name' => 'Bendayan',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-2121-3435',
        'email' => 'vicky@cecap.or.cr',
        'phone' => '8888-2122',
        'gender' => 'femenino',
        'birth_date' => '1996-06-12',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    $enrService = app(EnrollmentService::class);
    $enr1 = $enrService->createPresencialEnrollment($st1, $edition, ['cedula_dimex'], true);
    $enr2 = $enrService->createPresencialEnrollment($st2, $edition, ['cedula_dimex'], true);

    foreach ([$enr1, $enr2] as $enr) {
        AttendanceRecord::create([
            'enrollment_id' => $enr->id,
            'student_id' => $enr->student_id,
            'course_edition_id' => $edition->id,
            'session_date' => '2026-09-10',
            'status' => 'presente',
            'version' => 1,
            'is_current' => true,
            'recorded_by' => $admin->id,
        ]);

        GradeRecord::create([
            'enrollment_id' => $enr->id,
            'student_id' => $enr->student_id,
            'evaluation_name' => 'Examen Final',
            'score' => 88,
            'weight_percent' => 100,
            'version' => 1,
            'is_current' => true,
            'recorded_by' => $admin->id,
        ]);
    }

    // 1. Actualizar consecutivos históricos del libro físico (Tomo IV, Folio 28, Asiento 145, Acta 145)
    Livewire::test(GraduationPage::class)
        ->set('selected_edition_id', $edition->id)
        ->assertSee('Lale Bendayan')
        ->assertSee('Vicky Bendayan')
        ->assertSee('Aprobar por Excepción')
        ->call('toggleConsecutivesPanel')
        ->set('cfg_tomo', 'IV')
        ->set('cfg_folio', '28')
        ->set('cfg_next_asiento', 145)
        ->set('cfg_act_prefix', 'ACTA')
        ->set('cfg_next_act_number', 145)
        ->call('saveBookConsecutives')
        ->assertHasNoErrors();

    $cfg = InstitutionSetting::current()->graduationBookConsecutives();
    expect($cfg['tomo'])->toBe('IV');
    expect($cfg['folio'])->toBe('28');
    expect($cfg['asiento'])->toBe('145');

    // 2. Emitir graduación por excepción inline para Lale usando el consecutivo histórico precargado (145)
    $expectedAct = sprintf('ACTA-%s-0145', now()->format('Y'));
    Livewire::test(GraduationPage::class)
        ->set('selected_edition_id', $edition->id)
        ->call('startIssueForEnrollment', $enr1->id, true)
        ->assertSet('solvency_exception', true)
        ->assertSet('tomo', 'IV')
        ->assertSet('folio', '28')
        ->assertSet('asiento', '145')
        ->assertSet('act_number', $expectedAct)
        ->set('solvency_exception_reason', 'Arreglo de pago autorizado por Dirección')
        ->call('issue')
        ->assertHasNoErrors();

    $grad1 = GraduationRecord::where('enrollment_id', $enr1->id)->firstOrFail();
    expect($grad1->tomo)->toBe('IV');
    expect($grad1->folio)->toBe('28');
    expect($grad1->asiento)->toBe('145');
    expect($grad1->act_number)->toBe($expectedAct);
    expect($grad1->solvency_exception_authorized)->toBeTrue();

    // Consecutivo de Asiento avanzó a 146 y Acta nueva a 146 (pero esta cohorte conserva su Acta 0145 abierta)
    expect(InstitutionSetting::current()->graduationBookConsecutives()['asiento'])->toBe('146');
    expect(InstitutionSetting::current()->graduationBookConsecutives()['next_act_int'])->toBe(146);

    // 3. Al abrir emisión para Vicky (mismo curso/cohorte), precarga automáticamente la misma Acta del curso (0145) y el nuevo Asiento (146)
    Livewire::test(GraduationPage::class)
        ->set('selected_edition_id', $edition->id)
        ->call('startIssueForEnrollment', $enr2->id, true)
        ->assertSet('edition_existing_act_number', $expectedAct)
        ->assertSet('act_number', $expectedAct)
        ->assertSet('asiento', '146')
        ->set('solvency_exception_reason', 'Autorizado Dirección')
        ->call('issue')
        ->assertHasNoErrors();

    $grad2 = GraduationRecord::where('enrollment_id', $enr2->id)->firstOrFail();
    expect($grad2->act_number)->toBe($expectedAct);
    expect($grad2->asiento)->toBe('146');
    // Como reutilizó el Acta abierta del curso, el consecutivo de próxima Acta nueva sigue en 146 (no saltó a 147)
    expect(InstitutionSetting::current()->graduationBookConsecutives()['next_act_int'])->toBe(146);
    expect(InstitutionSetting::current()->graduationBookConsecutives()['asiento'])->toBe('147');

    // El Acta PDF consolidada del curso muestra a AMBAS graduadas
    $this->get(route('pdf.acta', $grad1).'?vista=html')
        ->assertOk()
        ->assertSee($expectedAct)
        ->assertSee('Lale Bendayan')
        ->assertSee('Vicky Bendayan');

    $this->get(route('diploma.verify', $grad2->verification_token))
        ->assertOk()
        ->assertSee($expectedAct);

    // 4. Intentar reutilizar esa misma Acta en OTRO curso/cohorte -> BLOQUEADO
    $otherEdition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'COC-2026-G2',
        'name' => 'Cohorte Graduación II',
        'shift_id' => $shift->id,
        'modality_id' => $mod->id,
        'start_date' => '2026-08-15',
        'end_date' => '2026-12-15',
        'max_capacity' => 20,
        'enrollment_fee' => 15000,
        'monthly_fee' => 25000,
        'installments_count' => 1,
        'status' => 'abierta',
        'created_by' => $admin->id,
    ]);

    $st3 = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Sofia',
        'last_name' => 'Mora',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-2121-3436',
        'email' => 'sofia.mora@cecap.or.cr',
        'phone' => '8888-2123',
        'gender' => 'femenino',
        'birth_date' => '1997-07-12',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    $enr3 = $enrService->createPresencialEnrollment($st3, $otherEdition, ['cedula_dimex'], true);
    AttendanceRecord::create([
        'enrollment_id' => $enr3->id,
        'student_id' => $enr3->student_id,
        'course_edition_id' => $otherEdition->id,
        'session_date' => '2026-09-12',
        'status' => 'presente',
        'version' => 1,
        'is_current' => true,
        'recorded_by' => $admin->id,
    ]);
    GradeRecord::create([
        'enrollment_id' => $enr3->id,
        'student_id' => $enr3->student_id,
        'evaluation_name' => 'Examen Final',
        'score' => 92,
        'weight_percent' => 100,
        'version' => 1,
        'is_current' => true,
        'recorded_by' => $admin->id,
    ]);

    Livewire::test(GraduationPage::class)
        ->set('selected_edition_id', $otherEdition->id)
        ->call('startIssueForEnrollment', $enr3->id, true)
        ->assertSet('edition_existing_act_number', null)
        ->set('solvency_exception_reason', 'Autorizado Dirección')
        ->set('act_number', $expectedAct)
        ->call('issue')
        ->assertHasErrors('act_number');
});

it('supports two-step draft approval per student, definitive course Acta submission, Academic Excellence diploma for top average, and course-specific templates', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $this->actingAs($admin);

    $cat = AcademicCategory::create(['code' => 'CAT-EXC', 'name' => 'Pastelería', 'created_by' => $admin->id]);
    $shift = AcademicShift::create(['code' => 'TAR-EXC', 'name' => 'Tarde', 'start_time' => '13:00', 'end_time' => '17:00']);
    $mod = AcademicModality::create(['code' => 'PRES-EXC', 'name' => 'Presencial']);

    $course = Course::create([
        'academic_category_id' => $cat->id,
        'code' => 'PAS-401',
        'name' => 'Pastelería Fina',
        'program_type' => 'curso_corto',
        'min_passing_grade' => 70,
        'min_attendance_percent' => 80,
        'required_documents' => ['cedula_dimex'],
        'created_by' => $admin->id,
    ]);

    $edition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'PAS-2026-01',
        'name' => 'Cohorte Excelencia',
        'shift_id' => $shift->id,
        'modality_id' => $mod->id,
        'start_date' => '2026-08-01',
        'end_date' => '2026-11-30',
        'max_capacity' => 20,
        'enrollment_fee' => 0,
        'monthly_fee' => 0,
        'installments_count' => 1,
        'status' => 'abierta',
        'created_by' => $admin->id,
    ]);

    $stTop = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Camila',
        'last_name' => 'Vargas',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-5555-0001',
        'email' => 'camila.vargas@cecap.or.cr',
        'phone' => '8888-5501',
        'gender' => 'femenino',
        'birth_date' => '1994-03-10',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    $stSecond = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Valeria',
        'last_name' => 'Rojas',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-5555-0002',
        'email' => 'valeria.rojas@cecap.or.cr',
        'phone' => '8888-5502',
        'gender' => 'femenino',
        'birth_date' => '1995-04-15',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    $enrService = app(EnrollmentService::class);
    $enrTop = $enrService->createPresencialEnrollment($stTop, $edition, ['cedula_dimex'], true);
    $enrSecond = $enrService->createPresencialEnrollment($stSecond, $edition, ['cedula_dimex'], true);

    foreach ([[$enrTop, 96], [$enrSecond, 84]] as [$enr, $score]) {
        AttendanceRecord::create([
            'enrollment_id' => $enr->id,
            'student_id' => $enr->student_id,
            'course_edition_id' => $edition->id,
            'session_date' => '2026-09-10',
            'status' => 'presente',
            'version' => 1,
            'is_current' => true,
            'recorded_by' => $admin->id,
        ]);

        GradeRecord::create([
            'enrollment_id' => $enr->id,
            'student_id' => $enr->student_id,
            'evaluation_name' => 'Evaluación Final',
            'score' => $score,
            'weight_percent' => 100,
            'version' => 1,
            'is_current' => true,
            'recorded_by' => $admin->id,
        ]);
    }

    // Plantilla específica para este curso (Egreso) y para Excelencia
    Livewire::test(GraduationPage::class)
        ->set('tab', 'templates')
        ->set('tpl_name', 'Plantilla Pastelería Fina')
        ->set('tpl_course_id', $course->id)
        ->set('tpl_type', 'egreso')
        ->set('tpl_header', 'Certificado Especial de Pastelería Fina')
        ->call('createTemplate')
        ->assertHasNoErrors();

    $resolvedCourseTpl = \App\Models\DiplomaTemplate::resolveForCourse($course->id, 'egreso');
    expect($resolvedCourseTpl?->name)->toBe('Plantilla Pastelería Fina');

    // Paso 1: Aprobar a ambas alumnas en Borrador para el Acta del curso
    Livewire::test(GraduationPage::class)
        ->set('selected_edition_id', $edition->id)
        ->call('approveCandidateDirect', $enrTop->id)
        ->assertHasNoErrors()
        ->call('approveCandidateDirect', $enrSecond->id)
        ->assertHasNoErrors()
        ->assertSee('Borrador de Acta del Curso listo para Envío Definitivo')
        ->assertSee('Mejor Promedio (Excelencia)');

    expect(GraduationRecord::where('status', 'borrador')->count())->toBe(2);

    // Paso 2: Envío definitivo en 1 sola Acta para el curso con Asientos consecutivos 010 y 011
    Livewire::test(GraduationPage::class)
        ->set('selected_edition_id', $edition->id)
        ->call('startFinalizeEdition', $edition->id)
        ->assertSet('final_template_id', $resolvedCourseTpl->id)
        ->set('final_act_number', 'ACTA-2026-0500')
        ->set('final_tomo', 'II')
        ->set('final_folio', '05')
        ->set('final_starting_asiento', '010')
        ->call('finalizeEdition')
        ->assertHasNoErrors();

    $gradTop = GraduationRecord::where('enrollment_id', $enrTop->id)->firstOrFail();
    $gradSecond = GraduationRecord::where('enrollment_id', $enrSecond->id)->firstOrFail();

    expect($gradTop->status)->toBe('emitido');
    expect($gradSecond->status)->toBe('emitido');
    expect($gradTop->act_number)->toBe('ACTA-2026-0500');
    expect($gradSecond->act_number)->toBe('ACTA-2026-0500');
    expect($gradTop->asiento)->toBe('010');
    expect($gradSecond->asiento)->toBe('011');
    expect($gradTop->diploma_template_id)->toBe($resolvedCourseTpl->id);

    // Excelencia Académica asignada únicamente al mejor promedio (Camila 96 vs Valeria 84)
    expect($gradTop->is_academic_excellence)->toBeTrue();
    expect($gradSecond->is_academic_excellence)->toBeFalse();

    // Diploma de Excelencia PDF disponible para Camila y 404 para Valeria
    $this->get(route('pdf.diploma-excelencia', $gradTop).'?vista=html')
        ->assertOk()
        ->assertSee('Diploma de Excelencia Académica')
        ->assertSee('Camila Vargas')
        ->assertSee('96.00 / 100');

    $this->get(route('pdf.diploma-excelencia', $gradSecond))
        ->assertNotFound();

    // Descarga en lote de todos los Diplomas del Curso en un solo PDF (incluye Egreso de ambas + Excelencia de Camila)
    $this->get(route('pdf.diplomas-curso', $gradTop).'?vista=html')
        ->assertOk()
        ->assertSee('Camila Vargas')
        ->assertSee('Valeria Rojas')
        ->assertSee('Diploma de Excelencia Académica');

    $this->get(route('pdf.diplomas-curso', $gradTop))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    // Verificación pública QR incluye mención de Excelencia Académica
    $this->get(route('diploma.verify', $gradTop->verification_token))
        ->assertOk()
        ->assertSee('EXCELENCIA ACADÉMICA');
});

it('enforces parametrizable soft skills minimum attendance for the Soft Skills Letter and uses dynamic Director and Course Coordinator signatories', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $this->actingAs($admin);

    $cat = AcademicCategory::create(['code' => 'CAT-HB', 'name' => 'Desarrollo Humano', 'created_by' => $admin->id]);
    $shift = AcademicShift::create(['code' => 'MAN-HB', 'name' => 'Mañana', 'start_time' => '08:00', 'end_time' => '12:00']);
    $mod = AcademicModality::create(['code' => 'PRES-HB', 'name' => 'Presencial']);

    $course = Course::create([
        'academic_category_id' => $cat->id,
        'code' => 'EMP-101',
        'name' => 'Emprendimiento Femenino',
        'program_type' => 'curso_corto',
        'min_passing_grade' => 70,
        'min_attendance_percent' => 80,
        'coordinator_name' => 'Licda. Mariana Solís',
        'coordinator_title' => 'Coordinadora de Emprendimiento',
        'required_documents' => ['cedula_dimex'],
        'created_by' => $admin->id,
    ]);

    $edition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'EMP-2026-01',
        'name' => 'Cohorte HB',
        'shift_id' => $shift->id,
        'modality_id' => $mod->id,
        'start_date' => '2026-08-01',
        'end_date' => '2026-11-30',
        'max_capacity' => 20,
        'enrollment_fee' => 0,
        'monthly_fee' => 0,
        'installments_count' => 1,
        'status' => 'abierta',
        'created_by' => $admin->id,
    ]);

    $student = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Elena',
        'last_name' => 'Quesada',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-7777-8888',
        'email' => 'elena.quesada@cecap.or.cr',
        'phone' => '8888-7788',
        'gender' => 'femenino',
        'birth_date' => '1993-02-14',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    app(EnrollmentService::class)->createPresencialEnrollment($student, $edition, ['cedula_dimex'], true);

    // Configurar Coordinadora Académica y Profesora de Habilidades Blandas (la Carta HB NO la firma la coordinadora de área/curso)
    $setting = InstitutionSetting::query()->firstOrFail();
    $setting->update([
        'director_name' => 'MSc. Gabriela Jiménez',
        'director_title' => 'Directora General CeCap',
        'academic_coordinator_name' => 'Licda. Carolina Alvarado',
        'academic_coordinator_title' => 'Coordinadora Académica',
        'soft_skills_teacher_name' => 'Prof. Laura Méndez',
        'soft_skills_teacher_title' => 'Profesora de Habilidades Blandas',
        'soft_skills_min_attendance_percent' => 80.00,
    ]);
    InstitutionSetting::clearCache();

    // Crear 4 semanas de Habilidades Blandas: Elena asiste a 3 (75%) y falta a 1
    $topics = [
        ['Comunicación Asertiva', 'presente', '2026-09-07'],
        ['Inteligencia Emocional', 'presente', '2026-09-14'],
        ['Liderazgo y Trabajo en Equipo', 'justificada', '2026-09-21'],
        ['Finanzas Personales', 'ausente', '2026-09-28'],
    ];

    foreach ($topics as [$label, $status, $date]) {
        $week = \App\Models\SoftSkillWeek::create([
            'week_start_date' => $date,
            'week_end_date' => $date,
            'label' => $label,
            'has_session' => true,
            'created_by' => $admin->id,
        ]);

        \App\Models\SoftSkillAttendance::create([
            'soft_skill_week_id' => $week->id,
            'student_id' => $student->id,
            'status' => $status,
            'attended_date' => $date,
            'recorded_by' => $admin->id,
        ]);
    }

    // Con mínimo en 80% -> Elena tiene 75% -> BLOQUEADA (HTTP 422)
    $this->get(route('pdf.habilidades', ['student' => $student, 'course_id' => $course->id]))
        ->assertStatus(422);

    // Parametrizar mínimo de asistencia a 75% desde Graduación
    Livewire::test(GraduationPage::class)
        ->set('tab', 'soft_skills')
        ->set('cfg_soft_skills_min_attendance', 75)
        ->call('saveSoftSkillsMinAttendance')
        ->assertHasNoErrors()
        ->assertSee('Elena Quesada')
        ->assertSee('Carta Hab. Blandas PDF');

    expect(InstitutionSetting::current()->softSkillsMinAttendancePercent())->toBe(75.0);

    // Ahora sí puede emitir la Carta con las 3 habilidades cursadas + Directora y Coordinadora Académica (NO la coordinadora de área/curso)
    $this->get(route('pdf.habilidades', ['student' => $student, 'course_id' => $course->id, 'vista' => 'html']))
        ->assertOk()
        ->assertSee('Carta Oficial de Habilidades Blandas Cursadas')
        ->assertSee('Elena Quesada')
        ->assertSee('Comunicación Asertiva')
        ->assertSee('Inteligencia Emocional')
        ->assertSee('Liderazgo y Trabajo en Equipo')
        ->assertDontSee('Finanzas Personales')
        ->assertSee('75.0%')
        ->assertSee('MSc. Gabriela Jiménez')
        ->assertSee('Directora General CeCap')
        ->assertSee('Licda. Carolina Alvarado')
        ->assertSee('Coordinadora Académica')
        ->assertDontSee('Licda. Mariana Solís');

    // Descarga en lote de todas las Cartas de Habilidades Blandas del Curso en 1 solo PDF
    $this->get(route('pdf.habilidades-curso', $edition).'?vista=html')
        ->assertOk()
        ->assertSee('Elena Quesada')
        ->assertSee('Comunicación Asertiva')
        ->assertSee('MSc. Gabriela Jiménez')
        ->assertSee('Licda. Carolina Alvarado');

    $this->get(route('pdf.habilidades-curso', $edition))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});
