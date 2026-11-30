<?php

namespace App\Livewire;

use App\Models\CourseEdition;
use App\Models\Enrollment;
use App\Models\FeeCharge;
use App\Models\GraduationRecord;
use App\Models\PaymentReceipt;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\Workshop;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Panel Principal')]
class PanelPage extends Component
{
    public ?string $activeMetric = null;

    // Restablecimiento rápido de clave a CeCap1234* (Dirección, Coordinadora Académica, Asistente Administrativo)
    public int|string|null $reset_user_id = '';

    public ?string $reset_feedback = null;

    public function resetUserPassword(\App\Services\GovernanceService $governance): void
    {
        $actor = Auth::user();
        abort_unless($governance->canResetUserPasswords($actor), 403);
        $this->resetValidation();
        $this->reset_feedback = null;

        $targetId = filled($this->reset_user_id) ? (int) $this->reset_user_id : null;
        if (! $targetId) {
            $this->addError('reset_user_id', 'Seleccione el usuario al cual desea borrar la clave.');

            return;
        }

        $target = \App\Models\User::findOrFail($targetId);

        try {
            $temp = $governance->issueTemporaryPassword($actor, $target);
            $this->reset_user_id = '';
            $this->reset_feedback = sprintf(
                'Clave de %s (%s) borrada y restablecida automáticamente a: %s. Deberá cambiarla en su próximo ingreso.',
                $target->name,
                $target->email,
                $temp
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->addError('reset_user_id', collect($e->errors())->flatten()->first() ?? 'No autorizado.');
        }
    }

    public function selectMetric(string $metric): void
    {
        $allowed = [
            'students',
            'pending_admissions',
            'confirmed_enrollments',
            'collected_month',
            'active_editions',
            'overdue_charges',
            'graduations',
            'staff',
        ];

        if (! in_array($metric, $allowed, true)) {
            return;
        }

        $this->activeMetric = $this->activeMetric === $metric ? null : $metric;
    }

    public function closeMetricDetail(): void
    {
        $this->activeMetric = null;
    }

    protected function buildMetricDetail($user): ?array
    {
        if (! $this->activeMetric) {
            return null;
        }

        return match ($this->activeMetric) {
            'students' => [
                'key' => 'students',
                'title' => 'Alumnas Registradas (Directorio Confirmado)',
                'subtitle' => 'Alumnas con matrícula confirmada, en curso, finalizada o graduada.',
                'route' => $user->hasEffectivePermission('consultas.view') ? route('consultas') : null,
                'route_label' => 'Ir a Expediente Alumnas',
                'authorized' => $user->hasEffectivePermission('consultas.view') || $user->hasEffectivePermission('admisiones.view') || $user->hasEffectivePermission('seguimiento.view'),
                'items' => Student::confirmedDirectory()
                    ->with(['sponsorPayer'])
                    ->orderByDesc('id')
                    ->limit(50)
                    ->get(),
            ],
            'pending_admissions' => [
                'key' => 'pending_admissions',
                'title' => 'Admisiones Pendientes de Confirmación',
                'subtitle' => 'Solicitudes en estado preinscrita o con documentación pendiente.',
                'route' => $user->hasEffectivePermission('admisiones.view') ? route('admisiones') : null,
                'route_label' => 'Ir a Admisiones',
                'authorized' => $user->hasEffectivePermission('admisiones.view'),
                'items' => Enrollment::with(['student', 'edition.course'])
                    ->whereIn('status', ['preinscrita', 'documentacion_pendiente'])
                    ->orderByDesc('id')
                    ->limit(50)
                    ->get(),
            ],
            'confirmed_enrollments' => [
                'key' => 'confirmed_enrollments',
                'title' => 'Matrículas Activas (Confirmadas / En Curso)',
                'subtitle' => 'Inscripciones vigentes en cursos y programas activos.',
                'route' => $user->hasEffectivePermission('seguimiento.view') ? route('seguimiento') : ($user->hasEffectivePermission('admisiones.view') ? route('admisiones') : null),
                'route_label' => 'Ir a Seguimiento Académico',
                'authorized' => $user->hasEffectivePermission('seguimiento.view') || $user->hasEffectivePermission('admisiones.view') || $user->hasEffectivePermission('consultas.view'),
                'items' => Enrollment::with(['student', 'edition.course'])
                    ->whereIn('status', ['confirmada', 'en_curso'])
                    ->orderByDesc('id')
                    ->limit(50)
                    ->get(),
            ],
            'collected_month' => [
                'key' => 'collected_month',
                'title' => 'Recaudación del Mes Actual ('.now()->translatedFormat('F Y').')',
                'subtitle' => 'Recibos emitidos durante el mes en curso.',
                'route' => $user->hasEffectivePermission('finanzas.view') ? route('finanzas') : null,
                'route_label' => 'Ir a Finanzas y Caja',
                'authorized' => $user->hasEffectivePermission('finanzas.view'),
                'items' => $user->hasEffectivePermission('finanzas.view')
                    ? PaymentReceipt::with(['student', 'payer', 'enrollment.edition.course'])
                        ->where('status', 'emitido')
                        ->whereMonth('paid_at', now()->month)
                        ->whereYear('paid_at', now()->year)
                        ->orderByDesc('paid_at')
                        ->orderByDesc('id')
                        ->limit(50)
                        ->get()
                    : collect(),
            ],
            'active_editions' => [
                'key' => 'active_editions',
                'title' => 'Cohortes Abiertas y En Curso',
                'subtitle' => 'Ediciones de cursos actualmente abiertas para matrícula o en ejecución.',
                'route' => $user->hasEffectivePermission('academico.view') ? route('academico') : null,
                'route_label' => 'Ir a Gestión Académica',
                'authorized' => $user->hasEffectivePermission('academico.view') || $user->hasEffectivePermission('admisiones.view') || $user->hasEffectivePermission('seguimiento.view'),
                'items' => CourseEdition::with(['course', 'teacher', 'shift', 'modality'])
                    ->whereIn('status', ['abierta', 'en_curso'])
                    ->orderByDesc('id')
                    ->limit(50)
                    ->get(),
            ],
            'overdue_charges' => [
                'key' => 'overdue_charges',
                'title' => 'Cargos en Morosidad (Vencidos con Saldo)',
                'subtitle' => 'Cuotas pendientes o parciales cuya fecha de vencimiento ya pasó.',
                'route' => $user->hasEffectivePermission('finanzas.view') ? route('finanzas') : null,
                'route_label' => 'Ir a Finanzas / Morosidad',
                'authorized' => $user->hasEffectivePermission('finanzas.view'),
                'items' => $user->hasEffectivePermission('finanzas.view')
                    ? FeeCharge::with(['student', 'enrollment.edition.course'])
                        ->whereIn('status', ['pendiente', 'parcial'])
                        ->whereDate('due_date', '<', now()->toDateString())
                        ->orderBy('due_date')
                        ->limit(50)
                        ->get()
                    : collect(),
            ],
            'graduations' => [
                'key' => 'graduations',
                'title' => 'Graduadas Emitidas (Libro Oficial)',
                'subtitle' => 'Registros definitivos con Acta del curso, Asiento y Diploma QR.',
                'route' => $user->hasEffectivePermission('graduacion.view') ? route('graduacion') : null,
                'route_label' => 'Ir a Graduación y Diplomas',
                'authorized' => $user->hasEffectivePermission('graduacion.view') || $user->hasEffectivePermission('consultas.view'),
                'items' => GraduationRecord::with(['student', 'enrollment.edition.course'])
                    ->where('status', 'emitido')
                    ->orderByDesc('graduation_date')
                    ->orderByDesc('id')
                    ->limit(50)
                    ->get(),
            ],
            'staff' => [
                'key' => 'staff',
                'title' => 'Colaboradores Activos',
                'subtitle' => 'Personal administrativo, docente y servicios profesionales activos.',
                'route' => $user->hasEffectivePermission('personal.view') ? route('personal') : null,
                'route_label' => 'Ir a Colaboradores',
                'authorized' => $user->hasEffectivePermission('personal.view'),
                'items' => $user->hasEffectivePermission('personal.view')
                    ? StaffMember::where('status', 'activo')
                        ->orderBy('first_name')
                        ->orderBy('last_name')
                        ->limit(50)
                        ->get()
                    : collect(),
            ],
            default => null,
        };
    }

    public function render()
    {
        $user = Auth::user();
        $isAlumnaOnly = $user->hasRole('alumna') && ! $user->hasAnyRole([
            'super_admin', 'direccion', 'secretaria', 'administracion_caja',
            'coordinacion_academica', 'coordinador_categoria', 'profesora',
        ]);

        $studentProfile = Student::query()
            ->where('user_id', $user->id)
            ->orWhere('email', $user->email)
            ->with([
                'enrollments.edition.course',
                'enrollments.edition.schedules',
                'enrollments.gradeRecords',
                'enrollments.attendanceRecords',
                'feeCharges',
                'paymentReceipts',
                'softSkills',
                'graduations',
            ])
            ->first();

        $stats = [
            'students' => Student::confirmedDirectory()->count(),
            'active_editions' => CourseEdition::whereIn('status', ['abierta', 'en_curso'])->count(),
            'pending_admissions' => Enrollment::whereIn('status', ['preinscrita', 'documentacion_pendiente'])->count(),
            'confirmed_enrollments' => Enrollment::whereIn('status', ['confirmada', 'en_curso'])->count(),
            'collected_month' => (float) PaymentReceipt::where('status', 'emitido')
                ->whereMonth('paid_at', now()->month)
                ->whereYear('paid_at', now()->year)
                ->sum('total_amount'),
            'overdue_charges' => FeeCharge::whereIn('status', ['pendiente', 'parcial'])
                ->whereDate('due_date', '<', now()->toDateString())
                ->count(),
            'graduations' => GraduationRecord::where('status', 'emitido')->count(),
            'staff' => StaffMember::where('status', 'activo')->count(),
            'upcoming_workshops' => Workshop::where('status', 'programado')->count(),
        ];

        $teacherEditions = $user->hasRole('profesora')
            ? CourseEdition::where('teacher_id', $user->id)->with(['course', 'schedules'])->latest()->get()
            : collect();

        $governance = app(\App\Services\GovernanceService::class);
        $canResetPasswords = ! $isAlumnaOnly && $governance->canResetUserPasswords($user);
        $resettableUsers = $canResetPasswords
            ? \App\Models\User::query()
                ->with('roles')
                ->where('is_active', true)
                ->when(! $user->hasRole('super_admin'), fn ($q) => $q->whereDoesntHave('roles', fn ($rq) => $rq->where('name', 'super_admin')))
                ->orderBy('name')
                ->get()
            : collect();

        return view('livewire.panel-page', [
            'user' => $user,
            'isAlumnaOnly' => $isAlumnaOnly,
            'studentProfile' => $studentProfile,
            'stats' => $stats,
            'metricDetail' => $isAlumnaOnly ? null : $this->buildMetricDetail($user),
            'teacherEditions' => $teacherEditions,
            'canResetPasswords' => $canResetPasswords,
            'resettableUsers' => $resettableUsers,
        ]);
    }
}
