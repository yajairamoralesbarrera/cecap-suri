<?php

use App\Livewire\PanelPage;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('opens and toggles live drilldown details when clicking any KPI card on Panel Principal', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $this->actingAs($admin);

    Livewire::test(PanelPage::class)
        ->assertSet('activeMetric', null)
        ->call('selectMetric', 'students')
        ->assertSet('activeMetric', 'students')
        ->assertSee('Alumnas Registradas (Directorio Confirmado)')
        ->call('selectMetric', 'overdue_charges')
        ->assertSet('activeMetric', 'overdue_charges')
        ->assertSee('Cargos en Morosidad (Vencidos con Saldo)')
        ->call('selectMetric', 'graduations')
        ->assertSet('activeMetric', 'graduations')
        ->assertSee('Graduadas Emitidas (Libro Oficial)')
        ->call('selectMetric', 'graduations')
        ->assertSet('activeMetric', null);
});
