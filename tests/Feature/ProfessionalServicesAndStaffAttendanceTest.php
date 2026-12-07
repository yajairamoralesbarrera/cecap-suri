<?php

use App\Livewire\DirectionPage;
use App\Livewire\StaffPage;
use App\Livewire\TrackingPage;
use App\Models\InstitutionSetting;
use App\Models\StaffAttendance;
use App\Models\StaffContract;
use App\Models\StaffMember;
use App\Models\StaffPayment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

function buildHaciendaXml(string $clave, string $consecutivo, float $totalComprobante, string $issuerId = '112340567'): string
{
    return <<<XML
<?xml version="1.0" encoding="utf-8"?>
<FacturaElectronica xmlns="https://cdn.comprobanteselectronicos.go.cr/xml-schemas/v4.3/facturaElectronica">
  <Clave>{$clave}</Clave>
  <CodigoActividad>854901</CodigoActividad>
  <NumeroConsecutivo>{$consecutivo}</NumeroConsecutivo>
  <FechaEmision>2026-12-07T10:00:00-06:00</FechaEmision>
  <Emisor>
    <Nombre>Profesora Servicios CR</Nombre>
    <Identificacion>
      <Tipo>01</Tipo>
      <Numero>{$issuerId}</Numero>
    </Identificacion>
  </Emisor>
  <ResumenFactura>
    <TotalComprobante>{$totalComprobante}</TotalComprobante>
  </ResumenFactura>
</FacturaElectronica>
XML;
}

it('parametrizes late fee percent and professional services hourly/soft-skills rates from DirectionPage Tab 5', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();

    Livewire::actingAs($admin)
        ->test(DirectionPage::class)
        ->set('set_late_fee_percent', 15)
        ->set('set_prof_technical_hourly_rate', 12500)
        ->set('set_prof_soft_skills_flat_rate', 18000)
        ->call('saveSettings')
        ->assertHasNoErrors();

    $settings = InstitutionSetting::current();
    expect($settings->lateFeePercent())->toBe(15.0);
    expect($settings->profTechnicalHourlyRate())->toBe(12500.0);
    expect($settings->profSoftSkillsFlatRate())->toBe(18000.0);
});

it('handles teacher self-attendance from /seguimiento, validation by Secretaria/Coordinacion, rate calculation, and validated non-duplicate Hacienda CR electronic invoice upload', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();

    $profUser = User::create([
        'name' => 'Ana Prof Servicios',
        'email' => 'ana.prof@proyectosuri.org',
        'password' => Hash::make('Secret123!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $profUser->assignRole('profesora');

    $secretaria = User::create([
        'name' => 'Asistente Secretaria',
        'email' => 'asistente.sec@proyectosuri.org',
        'password' => Hash::make('Secret123!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $secretaria->assignRole('secretaria');

    $staff = StaffMember::create([
        'user_id' => $profUser->id,
        'staff_code' => StaffMember::nextCode(),
        'staff_role_type' => 'teacher',
        'first_name' => 'Ana',
        'last_name' => 'Prof',
        'second_last_name' => 'Servicios',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-2233-4455',
        'birth_date' => '1988-05-10',
        'email' => 'ana.prof@proyectosuri.org',
        'phone' => '8888-2222',
        'hiring_regime' => 'servicios_profesionales',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    // Contrato Servicios Profesionales con tarifas parametrizables (₡11,000/h técnica + ₡16,000 tarifa única HB)
    $contract = StaffContract::create([
        'staff_member_id' => $staff->id,
        'contract_number' => StaffContract::nextNumber(),
        'hiring_regime' => 'servicios_profesionales',
        'contract_mode' => 'editable',
        'title' => 'Contrato Servicios Profesionales Técnico + HB',
        'start_date' => '2026-11-01',
        'gross_salary_or_rate' => 11000,
        'technical_hourly_rate' => 11000,
        'soft_skills_flat_rate' => 16000,
        'iva_rate' => 2.00,
        'status' => 'vigente',
        'created_by' => $admin->id,
    ]);

    // 1. La profesora registra su propia asistencia desde /seguimiento (cualquier dispositivo):
    //    - 4 horas de clase técnica + 1 sesión de Habilidades Blandas
    Livewire::actingAs($profUser)
        ->test(TrackingPage::class)
        ->set('tab', 'teacher_attendance')
        ->set('teacher_att_class_type', 'clase_tecnica')
        ->set('teacher_att_date', '2026-12-03')
        ->set('teacher_att_hours', 4)
        ->set('teacher_att_topic', 'Módulo Pastelería Práctica')
        ->call('recordMyTeacherAttendance')
        ->assertHasNoErrors();

    Livewire::actingAs($profUser)
        ->test(TrackingPage::class)
        ->set('tab', 'teacher_attendance')
        ->set('teacher_att_class_type', 'habilidades_blandas')
        ->set('teacher_att_date', '2026-12-04')
        ->set('teacher_att_topic', 'Sesión Comunicación Asertiva')
        ->call('recordMyTeacherAttendance')
        ->assertHasNoErrors();

    $attendances = StaffAttendance::where('staff_member_id', $staff->id)->orderBy('id')->get();
    expect($attendances)->toHaveCount(2);
    expect($attendances[0]->validation_status)->toBe('pendiente');
    expect($attendances[1]->validation_status)->toBe('pendiente');

    // 2. Secretaría / Asistente Administrativa valida ambas asistencias desde /personal
    expect($secretaria->hasEffectivePermission('personal.attendance.validate'))->toBeTrue();
    Livewire::actingAs($secretaria)
        ->test(StaffPage::class)
        ->set('tab', 'attendance')
        ->call('approveStaffAttendance', $attendances[0]->id)
        ->call('approveStaffAttendance', $attendances[1]->id)
        ->assertHasNoErrors();

    expect($attendances[0]->fresh()->validation_status)->toBe('validada');
    expect($attendances[1]->fresh()->validation_status)->toBe('validada');

    // 3. Cargar asistencias validadas en Pagos calcula automáticamente: (4 × 11,000) + (1 × 16,000) = 60,000 bruto (+2% IVA = 61,200)
    $clave1 = '50607122600112340567001000010100000000011112222333';
    $consecutivo1 = '00100001010000000001';

    // Primero rechaza XML con TotalComprobante incorrecto (ej. ₡99,999 vs ₡61,200)
    $wrongXml = UploadedFile::fake()->createWithContent('fe_erronea.xml', buildHaciendaXml($clave1, $consecutivo1, 99999.00));
    Livewire::actingAs($admin)
        ->test(StaffPage::class)
        ->set('tab', 'payments')
        ->set('pay_contract_id', $contract->id)
        ->call('loadValidatedAttendanceForPayment')
        ->assertSet('pay_gross_amount', 60000.0)
        ->set('pay_invoice_file', $wrongXml)
        ->call('recordPayment')
        ->assertHasErrors(['pay_invoice_file']);

    // Ahora adjunta XML Hacienda CR válido con total exacto ₡61,200.00 (extrae automáticamente <Clave> y <NumeroConsecutivo>)
    $validXml = UploadedFile::fake()->createWithContent('fe_valida.xml', buildHaciendaXml($clave1, $consecutivo1, 61200.00));
    Livewire::actingAs($admin)
        ->test(StaffPage::class)
        ->set('tab', 'payments')
        ->set('pay_contract_id', $contract->id)
        ->call('loadValidatedAttendanceForPayment')
        ->set('pay_period_label', 'Diciembre 2026')
        ->set('pay_date', '2026-12-07')
        ->set('pay_invoice_file', $validXml)
        ->call('recordPayment')
        ->assertHasNoErrors()
        ->assertSee('✓ Factura Validada')
        ->assertSee('Ver Factura')
        ->assertDontSee('Comprobante PDF');

    $payment = StaffPayment::where('staff_contract_id', $contract->id)->firstOrFail();
    expect((float) $payment->gross_amount)->toBe(60000.0);
    expect((float) $payment->technical_hours)->toBe(4.0);
    expect((int) $payment->soft_skills_sessions)->toBe(1);
    expect((float) $payment->iva_amount)->toBe(1200.0);
    expect((float) $payment->net_amount)->toBe(61200.0);
    expect($payment->hacienda_electronic_invoice_key)->toBe($clave1);
    expect($payment->electronic_invoice_number)->toBe($consecutivo1);
    expect($payment->electronic_invoice_attachment_id)->not->toBeNull();
    expect($attendances[0]->fresh()->staff_payment_id)->toBe($payment->id);
    expect($attendances[1]->fresh()->staff_payment_id)->toBe($payment->id);

    // 4. Anti-duplicación estricta: intentar registrar la misma factura electrónica de nuevo DEBE FALLAR
    $dupXml = UploadedFile::fake()->createWithContent('fe_duplicada.xml', buildHaciendaXml($clave1, $consecutivo1, 61200.00));
    Livewire::actingAs($admin)
        ->test(StaffPage::class)
        ->set('tab', 'payments')
        ->set('pay_contract_id', $contract->id)
        ->set('pay_period_label', 'Diciembre 2026 (Intento 2)')
        ->set('pay_date', '2026-12-07')
        ->set('pay_gross_amount', 60000)
        ->set('pay_invoice_file', $dupXml)
        ->call('recordPayment')
        ->assertHasErrors(['hacienda_electronic_invoice_key']);
});
