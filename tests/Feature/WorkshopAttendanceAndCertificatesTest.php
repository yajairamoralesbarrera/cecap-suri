<?php

use App\Livewire\ActivitiesPage;
use App\Models\Student;
use App\Models\User;
use App\Models\Workshop;
use App\Models\WorkshopParticipant;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('tracks workshop attendance list separately from registration and issues certificates strictly to confirmed attendees only', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();

    $studentA = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Mariana',
        'last_name' => 'Asistente',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-1111-2222',
        'email' => 'mariana.asistente@correo.cr',
        'phone' => '8811-2222',
        'gender' => 'femenino',
    ]);

    $studentB = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Daniela',
        'last_name' => 'Ausente',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-3333-4444',
        'email' => 'daniela.ausente@correo.cr',
        'phone' => '8833-4444',
        'gender' => 'femenino',
    ]);

    // 1. Crear taller e inscribir 3 participantes (2 alumnas + 1 externa)
    $page = Livewire::actingAs($admin)
        ->test(ActivitiesPage::class)
        ->set('title', 'Taller de Etiqueta y Atención al Cliente')
        ->set('workshop_type', 'taller')
        ->set('facilitator_name', 'Licda. Sofía Morales')
        ->set('event_date', now()->addDays(2)->toDateString())
        ->set('start_time', '09:00')
        ->set('end_time', '12:00')
        ->call('createWorkshop')
        ->assertHasNoErrors();

    $workshop = Workshop::where('title', 'Taller de Etiqueta y Atención al Cliente')->firstOrFail();

    $page
        ->set('participant_student_id', $studentA->id)
        ->call('addParticipant')
        ->assertHasNoErrors()
        // Bloquea inscripción duplicada de la misma alumna
        ->set('participant_student_id', $studentA->id)
        ->call('addParticipant')
        ->assertHasErrors(['participant_student_id'])
        ->set('participant_student_id', $studentB->id)
        ->call('addParticipant')
        ->assertHasNoErrors()
        ->set('participant_student_id', null)
        ->set('participant_name', 'Karla Inscrita Externa')
        ->set('participant_id_num', '1-5555-6666')
        ->call('addParticipant')
        ->assertHasNoErrors();

    $pA = WorkshopParticipant::where('workshop_id', $workshop->id)->where('student_id', $studentA->id)->firstOrFail();
    $pB = WorkshopParticipant::where('workshop_id', $workshop->id)->where('student_id', $studentB->id)->firstOrFail();
    $pC = WorkshopParticipant::where('workshop_id', $workshop->id)->where('participant_name', 'Karla Inscrita Externa')->firstOrFail();

    // Todas inician como 'inscrita' (attended = false) -> 0 certificados habilitados
    expect($pA->attendance_status)->toBe(WorkshopParticipant::STATUS_REGISTERED);
    expect($pA->attended)->toBeFalse();
    expect($pB->attended)->toBeFalse();
    expect($pC->attended)->toBeFalse();

    // Antes de pasar lista, NO se pueden emitir certificados individuales ni en lote
    $this->actingAs($admin)->get(route('pdf.taller-certificado', $pA))->assertStatus(422);
    $this->actingAs($admin)->get(route('pdf.taller-certificados', $workshop))->assertStatus(422);

    // 2. Pasar lista de asistencia: Mariana Asistió, Daniela Ausente, Karla sigue Inscrita (sin marcar)
    $page
        ->call('markAttendance', $pA->id, 'asistio')
        ->call('markAttendance', $pB->id, 'ausente')
        ->assertHasNoErrors()
        ->assertSee('Emitir Certificados (1 asistente)');

    expect($pA->fresh()->isAttended())->toBeTrue();
    expect($pB->fresh()->isAttended())->toBeFalse();
    expect($pB->fresh()->attendance_status)->toBe(WorkshopParticipant::STATUS_ABSENT);
    expect($pC->fresh()->isAttended())->toBeFalse();

    // 3. Lista oficial de asistencia PDF muestra a las 3 inscritas con su estado real
    $sheetResp = $this->actingAs($admin)
        ->get(route('pdf.taller-asistencia', ['workshop' => $workshop->id, 'vista' => 'html']));
    $sheetResp->assertOk()
        ->assertSee('Mariana Asistente')
        ->assertSee('Daniela Ausente')
        ->assertSee('Karla Inscrita Externa')
        ->assertSee('Asistió')
        ->assertSee('Ausente');

    // 4. Certificado individual: permitido SOLO para Mariana (Asistió), bloqueado (422) para Daniela (Ausente) y Karla (Inscrita)
    $certAResp = $this->actingAs($admin)
        ->get(route('pdf.taller-certificado', ['participant' => $pA->id, 'vista' => 'html']));
    $certAResp->assertOk()
        ->assertSee('Certificado de Participación')
        ->assertSee('Mariana Asistente')
        ->assertSee('Taller de Etiqueta y Atención al Cliente');

    expect($pA->fresh()->certificate_code)->toStartWith('CERT-TAL-');

    $this->actingAs($admin)->get(route('pdf.taller-certificado', $pB))->assertStatus(422);
    $this->actingAs($admin)->get(route('pdf.taller-certificado', $pC))->assertStatus(422);
    expect($pB->fresh()->certificate_code)->toBeNull();
    expect($pC->fresh()->certificate_code)->toBeNull();

    // 5. Certificados en lote del taller: incluye EXCLUSIVAMENTE a Mariana (asistente) y excluye a Daniela y Karla
    $batchResp = $this->actingAs($admin)
        ->get(route('pdf.taller-certificados', ['workshop' => $workshop->id, 'vista' => 'html']));
    $batchResp->assertOk()
        ->assertSee('Mariana Asistente')
        ->assertDontSee('Daniela Ausente')
        ->assertDontSee('Karla Inscrita Externa');

    // 6. Botón masivo "Pendientes como Ausentes" marca a Karla como ausente sin tocar a Mariana
    $page->call('markPendingAsAbsent')->assertHasNoErrors();
    expect($pC->fresh()->attendance_status)->toBe(WorkshopParticipant::STATUS_ABSENT);
    expect($pA->fresh()->attendance_status)->toBe(WorkshopParticipant::STATUS_ATTENDED);
});
