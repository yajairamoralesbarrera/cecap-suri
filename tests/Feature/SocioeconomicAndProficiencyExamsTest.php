<?php

use App\Livewire\AcademicPage;
use App\Livewire\AdmissionsPage;
use App\Livewire\DirectionPage;
use App\Livewire\PublicEnrollmentPage;
use App\Models\AcademicCategory;
use App\Models\AcademicModality;
use App\Models\AcademicShift;
use App\Models\Course;
use App\Models\CourseEdition;
use App\Models\Enrollment;
use App\Models\InstitutionSetting;
use App\Models\ProficiencyExamSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
});

it('parametrizes socioeconomic brackets, exam fees, and blocks English/Computing exam scheduling on the same day', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $teacher = User::whereHas('roles', fn ($q) => $q->where('name', 'docente'))->first() ?? $admin;

    $customBrackets = [
        ['label' => 'Alta prioridad', 'min_net_income' => 0, 'max_net_income' => 100000, 'scholarship_percent' => 80],
        ['label' => 'Prioridad media', 'min_net_income' => 100000.01, 'max_net_income' => 250000, 'scholarship_percent' => 40],
        ['label' => 'Sin beca', 'min_net_income' => 250000.01, 'max_net_income' => null, 'scholarship_percent' => 0],
    ];

    $this->actingAs($admin);

    Livewire::test(DirectionPage::class)
        ->set('tab', 'configuracion')
        ->set('set_socioeconomic_brackets', $customBrackets)
        ->set('set_english_exam_fee', 18000)
        ->set('set_computing_exam_fee', 20000)
        ->call('saveSettings')
        ->assertHasNoErrors();

    InstitutionSetting::clearCache();
    $settings = InstitutionSetting::current();
    expect($settings->englishProficiencyExamFee())->toBe(18000.0);
    expect($settings->computingProficiencyExamFee())->toBe(20000.0);
    expect($settings->socioeconomicScholarshipBrackets())->toHaveCount(3);
    expect((float) $settings->socioeconomicScholarshipBrackets()[1]['scholarship_percent'])->toBe(40.0);

    $dateA = now()->addDays(15)->toDateString();
    $dateB = now()->addDays(17)->toDateString();

    // 1. Programar examen de Inglés en dateA
    Livewire::test(DirectionPage::class)
        ->set('tab', 'configuracion')
        ->set('exam_subject_type', ProficiencyExamSession::TYPE_ENGLISH)
        ->set('exam_date', $dateA)
        ->set('exam_start_time', '09:00')
        ->set('exam_end_time', '11:00')
        ->set('exam_teacher_id', $teacher->id)
        ->set('exam_location', 'Aula 2')
        ->call('saveProficiencyExamSession')
        ->assertHasNoErrors();

    expect(ProficiencyExamSession::where('subject_type', 'ingles')->count())->toBe(1);

    // 2. Intentar programar examen de Computación el MISMO DÍA (aunque sea en otra hora) → bloqueado
    Livewire::test(DirectionPage::class)
        ->set('tab', 'configuracion')
        ->set('exam_subject_type', ProficiencyExamSession::TYPE_COMPUTING)
        ->set('exam_date', $dateA)
        ->set('exam_start_time', '14:00')
        ->set('exam_end_time', '16:00')
        ->set('exam_teacher_id', $teacher->id)
        ->set('exam_location', 'Lab Cómputo')
        ->call('saveProficiencyExamSession')
        ->assertHasErrors('exam_date');

    expect(ProficiencyExamSession::where('subject_type', 'computacion')->count())->toBe(0);

    // 3. Programar examen de Computación en otro día → permitido
    Livewire::test(DirectionPage::class)
        ->set('tab', 'configuracion')
        ->set('exam_subject_type', ProficiencyExamSession::TYPE_COMPUTING)
        ->set('exam_date', $dateB)
        ->set('exam_start_time', '09:00')
        ->set('exam_end_time', '11:00')
        ->set('exam_teacher_id', $teacher->id)
        ->set('exam_location', 'Lab Cómputo')
        ->call('saveProficiencyExamSession')
        ->assertHasNoErrors();

    expect(ProficiencyExamSession::where('subject_type', 'computacion')->count())->toBe(1);
});

it('filters online courses by is_public_enrollment_open, shows validation exam fees/dates, evaluates socioeconomic scholarship live, and displays results in Admissions', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $teacher = User::whereHas('roles', fn ($q) => $q->where('name', 'docente'))->first() ?? $admin;
    $cat = AcademicCategory::firstOrCreate(['code' => 'CAT-SOC'], ['name' => 'Tecnología', 'created_by' => $admin->id]);
    $shift = AcademicShift::firstOrFail();
    $modality = AcademicModality::firstOrFail();

    // Parametrizar tabla socioeconómica y costos de exámenes
    $settings = InstitutionSetting::current();
    $settings->update([
        'socioeconomic_scholarship_brackets' => [
            ['label' => 'Alta prioridad', 'min_net_income' => 0, 'max_net_income' => 100000, 'scholarship_percent' => 80],
            ['label' => 'Prioridad media', 'min_net_income' => 100000.01, 'max_net_income' => 250000, 'scholarship_percent' => 40],
            ['label' => 'Sin beca', 'min_net_income' => 250000.01, 'max_net_income' => null, 'scholarship_percent' => 0],
        ],
        'english_proficiency_exam_fee' => 18000,
        'computing_proficiency_exam_fee' => 20000,
    ]);
    InstitutionSetting::clearCache();

    // Crear sesiones de suficiencia en días distintos
    $engSession = ProficiencyExamSession::create([
        'subject_type' => ProficiencyExamSession::TYPE_ENGLISH,
        'exam_date' => now()->addDays(12)->toDateString(),
        'start_time' => '09:00',
        'end_time' => '11:00',
        'teacher_id' => $teacher->id,
        'teacher_name' => $teacher->name,
        'location' => 'Aula Inglés',
        'is_active' => true,
        'created_by' => $admin->id,
    ]);

    $compSession = ProficiencyExamSession::create([
        'subject_type' => ProficiencyExamSession::TYPE_COMPUTING,
        'exam_date' => now()->addDays(14)->toDateString(),
        'start_time' => '13:00',
        'end_time' => '15:00',
        'teacher_id' => $teacher->id,
        'teacher_name' => $teacher->name,
        'location' => 'Lab Cómputo',
        'is_active' => true,
        'created_by' => $admin->id,
    ]);

    // Curso A NO ofertado en línea (creado vía AcademicPage)
    $this->actingAs($admin);
    Livewire::test(AcademicPage::class)
        ->set('course_category_id', $cat->id)
        ->set('course_code', 'CRS-PRIV-01')
        ->set('course_name', 'Curso Exclusivo Presencial')
        ->set('course_program_type', 'curso_corto')
        ->set('course_education_level', 'sin_requisito')
        ->set('course_is_public_enrollment_open', false)
        ->set('course_requires_english_validation', false)
        ->set('course_requires_computing_validation', false)
        ->call('createCourse')
        ->assertHasNoErrors();

    $privateCourse = Course::where('code', 'CRS-PRIV-01')->firstOrFail();
    expect($privateCourse->is_public_enrollment_open)->toBeFalse();

    $privateEdition = CourseEdition::create([
        'course_id' => $privateCourse->id,
        'code' => 'ED-PRIV-01',
        'name' => 'Cohorte Presencial',
        'shift_id' => $shift->id,
        'modality_id' => $modality->id,
        'start_date' => now()->addDays(5)->toDateString(),
        'end_date' => now()->addMonths(2)->toDateString(),
        'max_capacity' => 20,
        'enrollment_fee' => 10000,
        'monthly_fee' => 20000,
        'installments_count' => 2,
        'status' => 'abierta',
        'is_public_enrollment_open' => true,
        'created_by' => $admin->id,
    ]);

    // Curso B SÍ ofertado en línea y requiere convalidar Inglés y Computación
    Livewire::test(AcademicPage::class)
        ->set('course_category_id', $cat->id)
        ->set('course_code', 'CRS-PUB-02')
        ->set('course_name', 'Técnico en Administración Bilingüe')
        ->set('course_program_type', 'curso_tecnico')
        ->set('course_education_level', 'noveno_aprobado')
        ->set('technical_subjects', [
            ['code' => 'MAT-01', 'name' => 'Gestión Administrativa', 'hours' => 40, 'sessions_count' => 10],
        ])
        ->set('course_is_public_enrollment_open', true)
        ->set('course_requires_english_validation', true)
        ->set('course_requires_computing_validation', true)
        ->call('createCourse')
        ->assertHasNoErrors();

    $publicCourse = Course::where('code', 'CRS-PUB-02')->firstOrFail();
    expect($publicCourse->is_public_enrollment_open)->toBeTrue();
    expect($publicCourse->requires_english_validation)->toBeTrue();
    expect($publicCourse->requires_computing_validation)->toBeTrue();

    $publicEdition = CourseEdition::create([
        'course_id' => $publicCourse->id,
        'code' => 'ED-PUB-02',
        'name' => 'Cohorte 2026-I',
        'shift_id' => $shift->id,
        'modality_id' => $modality->id,
        'start_date' => now()->addDays(5)->toDateString(),
        'end_date' => now()->addMonths(3)->toDateString(),
        'max_capacity' => 20,
        'enrollment_fee' => 15000,
        'monthly_fee' => 30000,
        'installments_count' => 2,
        'status' => 'abierta',
        'is_public_enrollment_open' => true,
        'created_by' => $admin->id,
    ]);

    // Verificar en /inscripcion que el curso privado NO aparece y su envío directo se rechaza
    auth()->logout();
    Livewire::test(PublicEnrollmentPage::class)
        ->assertDontSee('Curso Exclusivo Presencial')
        ->assertSee('Técnico en Administración Bilingüe')
        ->set('course_edition_id', $privateEdition->id)
        ->set('gender', 'femenino')
        ->set('identification_number', '1-5555-6666')
        ->set('first_name', 'Paula')
        ->set('last_name', 'Mora')
        ->set('email', 'paula.mora@correo.cr')
        ->set('phone', '8822-3344')
        ->set('birth_date', '1994-03-10')
        ->call('submit')
        ->assertHasErrors('course_edition_id');

    // Inscripción en línea en el curso público con estudio socioeconómico y ambos exámenes de suficiencia
    Livewire::test(PublicEnrollmentPage::class)
        ->set('course_edition_id', $publicEdition->id)
        ->assertSee('₡18,000')
        ->assertSee('₡20,000')
        ->assertSee($engSession->exam_date->format('d/m/Y'))
        ->assertSee($compSession->exam_date->format('d/m/Y'))
        ->set('gender', 'femenino')
        ->set('identification_number', '1-7777-8888')
        ->set('first_name', 'Camila')
        ->set('last_name', 'Vargas')
        ->set('email', 'camila.vargas@correo.cr')
        ->set('phone', '8899-1122')
        ->set('birth_date', '1996-08-20')
        ->set('education_level', 'bachillerato_secundaria')
        ->set('requests_scholarship', true)
        ->set('socioeconomic_monthly_income', 350000)
        ->set('socioeconomic_monthly_expenses', 200000)
        ->set('socioeconomic_household_size', 4)
        ->set('socioeconomic_notes', 'Madre soltera con dos hijos')
        ->assertSee('40%')
        ->assertSee('Prioridad media')
        ->assertDontSee('Ver tabla vigente de referencia de becas')
        ->assertDontSee('Alta prioridad')
        ->set('wants_english_exam', true)
        ->set('english_exam_session_id', $engSession->id)
        ->set('wants_computing_exam', true)
        ->set('computing_exam_session_id', $compSession->id)
        ->call('submit')
        ->assertHasNoErrors();

    $enrollment = Enrollment::where('course_edition_id', $publicEdition->id)->firstOrFail();
    expect($enrollment->requests_scholarship)->toBeTrue();
    expect((float) $enrollment->socioeconomic_monthly_income)->toBe(350000.0);
    expect((float) $enrollment->socioeconomic_monthly_expenses)->toBe(200000.0);
    expect((float) $enrollment->socioeconomic_net_income)->toBe(150000.0);
    expect((float) $enrollment->suggested_scholarship_percent)->toBe(40.0);
    expect($enrollment->suggested_scholarship_bracket)->toBe('Prioridad media');
    expect($enrollment->wants_english_exam)->toBeTrue();
    expect($enrollment->english_exam_session_id)->toBe($engSession->id);
    expect((float) $enrollment->english_exam_fee_snapshot)->toBe(18000.0);
    expect($enrollment->wants_computing_exam)->toBeTrue();
    expect($enrollment->computing_exam_session_id)->toBe($compSession->id);
    expect((float) $enrollment->computing_exam_fee_snapshot)->toBe(20000.0);

    // Verificar visualización en /admisiones (badge de estudio socioeconómico + exámenes + botón 1-clic en edición)
    $this->actingAs($admin);
    Livewire::test(AdmissionsPage::class)
        ->assertSee('Estudio Socioec.: Sugiere 40%')
        ->assertSee('Suf. Inglés ₡18,000')
        ->assertSee('Suf. Comp. ₡20,000')
        ->call('startEditEnrollment', $enrollment->id)
        ->assertSee('Aplicar 40% Sugerido');
});

it('captures Beca IMAS section in online enrollment, stores IMAS letter attachment, pre-links IMAS sponsor, and displays badge in Admissions', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $cat = AcademicCategory::firstOrCreate(['code' => 'CAT-IMAS'], ['name' => 'Oficios', 'created_by' => $admin->id]);
    $shift = AcademicShift::firstOrFail();
    $modality = AcademicModality::firstOrFail();

    $course = Course::create([
        'academic_category_id' => $cat->id,
        'code' => 'CRS-IMAS-01',
        'name' => 'Curso Corto Costura Industrial',
        'program_type' => 'curso_corto',
        'required_education_level' => 'sin_requisito',
        'default_max_capacity' => 20,
        'base_enrollment_fee' => 10000,
        'base_monthly_fee' => 20000,
        'required_documents' => Course::defaultRequiredDocumentsFor('curso_corto'),
        'is_public_enrollment_open' => true,
        'created_by' => $admin->id,
    ]);

    $edition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'ED-IMAS-01',
        'name' => 'Cohorte IMAS 2026',
        'shift_id' => $shift->id,
        'modality_id' => $modality->id,
        'start_date' => now()->addDays(5)->toDateString(),
        'end_date' => now()->addMonths(2)->toDateString(),
        'max_capacity' => 20,
        'enrollment_fee' => 10000,
        'monthly_fee' => 20000,
        'installments_count' => 2,
        'status' => 'abierta',
        'is_public_enrollment_open' => true,
        'created_by' => $admin->id,
    ]);

    $imasPdf = \Illuminate\Http\UploadedFile::fake()->create('carta_imas.pdf', 120, 'application/pdf');

    Livewire::test(PublicEnrollmentPage::class)
        ->set('course_edition_id', $edition->id)
        ->set('gender', 'femenino')
        ->set('identification_number', '1-8888-9999')
        ->set('first_name', 'Valeria')
        ->set('last_name', 'Solís')
        ->set('email', 'valeria.solis@correo.cr')
        ->set('phone', '8844-5566')
        ->set('birth_date', '1993-02-14')
        ->set('has_imas_scholarship', true)
        ->set('imas_file_number', 'IMAS-2026-00987')
        ->set('imas_office', 'Desamparados')
        ->set('imas_notes', 'Cubre matrícula y mensualidades')
        ->set('file_imas_carta', $imasPdf)
        ->call('submit')
        ->assertHasNoErrors();

    $enrollment = Enrollment::with('student.sponsorPayer', 'student.attachments')
        ->where('course_edition_id', $edition->id)
        ->firstOrFail();

    expect($enrollment->has_imas_scholarship)->toBeTrue();
    expect($enrollment->imas_file_number)->toBe('IMAS-2026-00987');
    expect($enrollment->imas_office)->toBe('Desamparados');
    expect($enrollment->imas_notes)->toBe('Cubre matrícula y mensualidades');
    expect($enrollment->student->hasImasSponsor())->toBeTrue();
    expect($enrollment->student->attachments()->where('document_type', 'carta_imas')->count())->toBe(1);

    $this->actingAs($admin);
    Livewire::test(AdmissionsPage::class)
        ->assertSee('Beca IMAS')
        ->assertSee('IMAS-2026-00987')
        ->assertSee('Desamparados')
        ->call('startEditEnrollment', $enrollment->id)
        ->assertSee('Beca IMAS declarada en línea:');
});
