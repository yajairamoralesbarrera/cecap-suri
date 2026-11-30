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
