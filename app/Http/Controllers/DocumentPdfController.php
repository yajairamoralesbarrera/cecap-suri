<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\GraduationRecord;
use App\Models\InstitutionSetting;
use App\Models\PaymentReceipt;
use App\Models\Picklist;
use App\Models\StaffContract;
use App\Models\StaffPayment;
use App\Models\Student;
use App\Models\Workshop;
use App\Models\WorkshopParticipant;
use App\Services\GraduationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DocumentPdfController extends Controller
{
    public function publicEnrollmentForm(Request $request, Enrollment $enrollment): Response|View
    {
        $hasValidSignature = $request->hasValidSignatureWhileIgnoring(['vista', 'descargar'], false)
            || $request->hasValidSignatureWhileIgnoring(['vista', 'descargar'], true);

        abort_unless($hasValidSignature, 403, 'El enlace de descarga de su Planilla de Inscripción ha expirado o no es válido.');

        return $this->renderEnrollmentForm($request, $enrollment);
    }

    public function enrollmentForm(Request $request, Enrollment $enrollment): Response|View
    {
        $user = $request->user();
        $isOwner = $enrollment->student?->user_id === $user->id;
        abort_unless(
            $isOwner || $user->hasEffectivePermission('admisiones.view') || $user->hasEffectivePermission('consultas.view'),
            403
        );

        return $this->renderEnrollmentForm($request, $enrollment);
    }

    protected function renderEnrollmentForm(Request $request, Enrollment $enrollment): Response|View
    {
        $enrollment->load([
            'student.province',
            'student.canton',
            'student.district',
            'edition.course.category',
            'edition.shift',
            'edition.modality',
            'edition.schedules',
        ]);

        $data = [
            'enrollment' => $enrollment,
            'settings' => InstitutionSetting::current(),
            'documentTypes' => config('cecap.document_types'),
        ];

        return $this->outputDocument($request, 'pdf.enrollment-form', $data, 'Planilla-'.$enrollment->enrollment_code.'.pdf');
    }

    public function paymentReceipt(Request $request, PaymentReceipt $receipt): Response|View
    {
        $user = $request->user();
        $isOwner = $receipt->student?->user_id === $user->id;
        abort_unless(
            $isOwner || $user->hasEffectivePermission('finanzas.view') || $user->hasEffectivePermission('consultas.view'),
            403
        );

        $receipt->load(['student', 'payer', 'cashier', 'allocations.charge', 'enrollment.edition.course']);

        return $this->outputDocument($request, 'pdf.payment-receipt', [
            'receipt' => $receipt,
            'settings' => InstitutionSetting::current(),
        ], $receipt->receipt_number.'.pdf');
    }

    public function softSkillsCertificate(Request $request, Student $student, GraduationService $service): Response|View
    {
        $user = $request->user();
        $isOwner = $student->user_id === $user->id;
        abort_unless(
            $isOwner || $user->hasEffectivePermission('seguimiento.view') || $user->hasEffectivePermission('graduacion.view') || $user->hasEffectivePermission('consultas.view'),
            403
        );

        $eval = $service->evaluateSoftSkillsLetterEligibility($student);
        abort_unless($eval['eligible'], 422, $eval['reason'] ?: 'La alumna no cumple el mínimo de asistencia requerido en Habilidades Blandas.');

        $student->load(['softSkills.evaluator', 'softSkills.enrollment.edition.course', 'enrollments.edition.course.category']);

        $course = null;
        if ($request->filled('course_id')) {
            $course = \App\Models\Course::with('category')->find((int) $request->query('course_id'));
        }
        if (! $course) {
            $latestEnr = $student->enrollments
                ->whereIn('status', ['graduada', 'finalizada', 'en_curso', 'confirmada'])
                ->sortByDesc('id')
                ->first();
            $course = $latestEnr?->edition?->course;
        }

        $settings = InstitutionSetting::current();

        return $this->outputDocument($request, 'pdf.soft-skills', [
            'student' => $student,
            'course' => $course,
            'softSkillsEval' => $eval,
            'directorSignatory' => $settings->resolveDirectorSignatory(),
            'academicCoordinatorSignatory' => $settings->resolveAcademicCoordinatorSignatory(),
            'settings' => $settings,
        ], 'Carta-Habilidades-Blandas-'.$student->student_code.'.pdf');
    }

    public function courseSoftSkillsLetters(Request $request, \App\Models\CourseEdition $edition, GraduationService $service): Response|View
    {
        $user = $request->user();
        abort_unless(
            $user->hasEffectivePermission('graduacion.view')
            || $user->hasEffectivePermission('seguimiento.view')
            || $user->hasEffectivePermission('consultas.view'),
            403
        );

        $edition->loadMissing('course');
        $enrollments = Enrollment::with(['student.softSkills.evaluator', 'student.softSkills.enrollment.edition.course'])
            ->where('course_edition_id', $edition->id)
            ->whereIn('status', ['confirmada', 'en_curso', 'finalizada', 'graduada'])
            ->get()
            ->unique('student_id')
            ->sortBy(fn (Enrollment $e) => mb_strtolower((string) $e->student?->full_name))
            ->values();

        $settings = InstitutionSetting::current();
        $letters = [];

        foreach ($enrollments as $enr) {
            if (! $enr->student) {
                continue;
            }
            $eval = $service->evaluateSoftSkillsLetterEligibility($enr->student);
            if (! $eval['eligible']) {
                continue;
            }
            $letters[] = [
                'student' => $enr->student,
                'softSkillsEval' => $eval,
            ];
        }

        abort_unless(
            ! empty($letters),
            422,
            sprintf(
                'Ninguna alumna de %s cumple aún el mínimo de asistencia (%.0f%%) para emitir la Carta de Habilidades Blandas.',
                $edition->course?->name ?? $edition->name,
                $settings->softSkillsMinAttendancePercent()
            )
        );

        return $this->outputDocument($request, 'pdf.soft-skills-batch', [
            'edition' => $edition,
            'course' => $edition->course,
            'letters' => $letters,
            'directorSignatory' => $settings->resolveDirectorSignatory(),
            'academicCoordinatorSignatory' => $settings->resolveAcademicCoordinatorSignatory(),
            'settings' => $settings,
        ], 'Cartas-Habilidades-Blandas-'.$edition->code.'.pdf');
    }

    public function graduationAct(Request $request, GraduationRecord $graduation): Response|View
    {
        abort_unless($request->user()->hasEffectivePermission('graduacion.view'), 403);
        abort_unless($graduation->status === 'emitido', 404);
        $graduation->load(['student', 'enrollment.edition.course.category', 'issuer', 'solvencyExceptionAuthorizer']);

        $actGraduations = GraduationRecord::with(['student', 'enrollment.edition.course.category', 'issuer', 'solvencyExceptionAuthorizer'])
            ->where('status', 'emitido')
            ->where('act_number', $graduation->act_number)
            ->orderBy('tomo')
            ->orderBy('folio')
            ->orderBy('asiento')
            ->orderBy('id')
            ->get();

        $settings = InstitutionSetting::current();
        $course = $graduation->enrollment?->edition?->course;

        return $this->outputDocument($request, 'pdf.graduation-act', [
            'graduation' => $graduation,
            'actGraduations' => $actGraduations,
            'directorSignatory' => $settings->resolveDirectorSignatory(),
            'coordinatorSignatory' => $settings->resolveCoordinatorSignatory($course),
            'settings' => $settings,
        ], 'Acta-'.$graduation->act_number.'.pdf');
    }

    public function diploma(Request $request, GraduationRecord $graduation, GraduationService $service): Response|View
    {
        $user = $request->user();
        $isOwner = $graduation->student?->user_id === $user->id;
        abort_unless($isOwner || $user->hasEffectivePermission('graduacion.view') || $user->hasEffectivePermission('consultas.view'), 403);
        abort_unless($graduation->status === 'emitido', 404);

        $graduation->load(['student', 'enrollment.edition.course.category', 'template']);
        $course = $graduation->enrollment?->edition?->course;
        $courseId = $course?->id;
        $template = $graduation->template ?? \App\Models\DiplomaTemplate::resolveForCourse($courseId, 'egreso');
        $settings = InstitutionSetting::current();

        $verifyUrl = route('diploma.verify', ['token' => $graduation->verification_token]);
        $qrSvg = $service->generateVerificationQrSvg($verifyUrl, 130);
        $qrDataUri = 'data:image/svg+xml;base64,'.base64_encode($qrSvg);

        return $this->outputDocument($request, 'pdf.diploma', [
            'graduation' => $graduation,
            'template' => $template,
            'templateBackgroundDataUri' => $template?->backgroundImageDataUri(),
            'directorSignatory' => $settings->resolveDirectorSignatory(),
            'coordinatorSignatory' => $settings->resolveCoordinatorSignatory($course),
            'settings' => $settings,
            'verifyUrl' => $verifyUrl,
            'qrDataUri' => $qrDataUri,
        ], 'Diploma-'.$graduation->act_number.'.pdf', 'landscape');
    }

    public function excellenceDiploma(Request $request, GraduationRecord $graduation, GraduationService $service): Response|View
    {
        $user = $request->user();
        $isOwner = $graduation->student?->user_id === $user->id;
        abort_unless($isOwner || $user->hasEffectivePermission('graduacion.view') || $user->hasEffectivePermission('consultas.view'), 403);
        abort_unless($graduation->status === 'emitido' && $graduation->is_academic_excellence, 404);

        $graduation->load(['student', 'enrollment.edition.course.category', 'template']);
        $course = $graduation->enrollment?->edition?->course;
        $courseId = $course?->id;
        $template = \App\Models\DiplomaTemplate::resolveForCourse($courseId, 'excelencia') ?? $graduation->template;
        $settings = InstitutionSetting::current();

        $verifyUrl = route('diploma.verify', ['token' => $graduation->verification_token]);
        $qrSvg = $service->generateVerificationQrSvg($verifyUrl, 130);
        $qrDataUri = 'data:image/svg+xml;base64,'.base64_encode($qrSvg);

        return $this->outputDocument($request, 'pdf.diploma-excelencia', [
            'graduation' => $graduation,
            'template' => $template,
            'templateBackgroundDataUri' => $template?->backgroundImageDataUri(),
            'directorSignatory' => $settings->resolveDirectorSignatory(),
            'coordinatorSignatory' => $settings->resolveCoordinatorSignatory($course),
            'settings' => $settings,
            'verifyUrl' => $verifyUrl,
            'qrDataUri' => $qrDataUri,
        ], 'Diploma-Excelencia-'.$graduation->act_number.'.pdf', 'landscape');
    }

    public function courseDiplomas(Request $request, GraduationRecord $graduation, GraduationService $service): Response|View
    {
        abort_unless($request->user()->hasEffectivePermission('graduacion.view'), 403);
        abort_unless($graduation->status === 'emitido', 404);

        $actGraduations = GraduationRecord::with(['student', 'enrollment.edition.course.category', 'template'])
            ->where('status', 'emitido')
            ->where('act_number', $graduation->act_number)
            ->orderBy('tomo')
            ->orderBy('folio')
            ->orderBy('asiento')
            ->orderBy('id')
            ->get();

        $settings = InstitutionSetting::current();
        $director = $settings->resolveDirectorSignatory();
        $pages = [];

        foreach ($actGraduations as $grad) {
            $course = $grad->enrollment?->edition?->course;
            $courseId = $course?->id;
            $egresoTemplate = $grad->template ?? \App\Models\DiplomaTemplate::resolveForCourse($courseId, 'egreso');
            $coordinator = $settings->resolveCoordinatorSignatory($course);

            $verifyUrl = route('diploma.verify', ['token' => $grad->verification_token]);
            $qrSvg = $service->generateVerificationQrSvg($verifyUrl, 130);
            $qrDataUri = 'data:image/svg+xml;base64,'.base64_encode($qrSvg);

            $pages[] = [
                'kind' => 'egreso',
                'graduation' => $grad,
                'template' => $egresoTemplate,
                'templateBackgroundDataUri' => $egresoTemplate?->backgroundImageDataUri(),
                'directorSignatory' => $director,
                'coordinatorSignatory' => $coordinator,
                'verifyUrl' => $verifyUrl,
                'qrDataUri' => $qrDataUri,
            ];

            if ($grad->is_academic_excellence) {
                $excTemplate = \App\Models\DiplomaTemplate::resolveForCourse($courseId, 'excelencia') ?? $egresoTemplate;
                $pages[] = [
                    'kind' => 'excelencia',
                    'graduation' => $grad,
                    'template' => $excTemplate,
                    'templateBackgroundDataUri' => $excTemplate?->backgroundImageDataUri(),
                    'directorSignatory' => $director,
                    'coordinatorSignatory' => $coordinator,
                    'verifyUrl' => $verifyUrl,
                    'qrDataUri' => $qrDataUri,
                ];
            }
        }

        return $this->outputDocument($request, 'pdf.diplomas-batch', [
            'graduation' => $graduation,
            'pages' => $pages,
            'settings' => $settings,
        ], 'Diplomas-Curso-'.$graduation->act_number.'.pdf', 'landscape');
    }

    public function staffContract(Request $request, StaffContract $contract): Response|View
    {
        abort_unless($request->user()->hasEffectivePermission('personal.view'), 403);
        $contract->load('staffMember');

        return $this->outputDocument($request, 'pdf.staff-contract', [
            'contract' => $contract,
            'settings' => InstitutionSetting::current(),
        ], 'Contrato-'.$contract->contract_number.'.pdf');
    }

    public function staffPaymentVoucher(Request $request, StaffPayment $payment): Response|View
    {
        abort_unless($request->user()->hasEffectivePermission('personal.view'), 403);
        $payment->load(['staffMember', 'contract', 'recorder']);

        return $this->outputDocument($request, 'pdf.staff-payment', [
            'payment' => $payment,
            'settings' => InstitutionSetting::current(),
        ], $payment->voucher_number.'.pdf');
    }

    public function imasMonthlyAttendanceLetter(Request $request, Student $student, \App\Services\ImasService $imasService): Response|View
    {
        $user = $request->user();
        $isOwner = $student->user_id === $user->id;
        abort_unless(
            $isOwner
            || $user->hasEffectivePermission('imas.view')
            || $user->hasEffectivePermission('seguimiento.view')
            || $user->hasEffectivePermission('consultas.view'),
            403
        );

        $year = max(2020, min(2100, (int) $request->query('year', now()->year)));
        $month = max(1, min(12, (int) $request->query('month', now()->month)));
        $enrollmentId = $request->filled('enrollment_id') ? (int) $request->query('enrollment_id') : null;
        $requestedSigner = $request->filled('signer') ? (string) $request->query('signer') : null;

        $student->loadMissing(['sponsorPayer', 'enrollments.edition.course', 'enrollments.edition.shift', 'enrollments.edition.modality']);
        $enrollment = $imasService->primaryEnrollmentFor($student, $enrollmentId);
        $attendance = $imasService->calculateMonthlyAttendance($student, $year, $month, $enrollmentId);

        $settings = InstitutionSetting::current();

        // Registrar / actualizar el consecutivo oficial de la carta mensual al emitirla (para personal con permisos)
        $letter = null;
        if (! $isOwner || $user->hasEffectivePermission('imas.view')) {
            $letter = $imasService->generateOrRefreshMonthlyLetter(
                actor: $user,
                student: $student,
                year: $year,
                month: $month,
                enrollmentId: $enrollment?->id,
                signerRole: $requestedSigner
            );
        } else {
            $letter = \App\Models\ImasMonthlyLetter::query()
                ->where('student_id', $student->id)
                ->where('period_year', $year)
                ->where('period_month', $month)
                ->first();
        }

        $signatory = $settings->resolveImasLetterSignatory(
            $requestedSigner ?? $letter?->signer_role ?? 'directora'
        );

        return $this->outputDocument($request, 'pdf.imas-attendance-letter', [
            'student' => $student,
            'enrollment' => $enrollment,
            'attendance' => $attendance,
            'letter' => $letter,
            'signatory' => $signatory,
            'settings' => $settings,
        ], sprintf('Carta-IMAS-%s-%04d-%02d.pdf', $student->student_code, $year, $month));
    }

    public function imasMonthlyAttendanceLettersBatch(Request $request, \App\Services\ImasService $imasService): Response|View
    {
        $user = $request->user();
        abort_unless(
            $user->hasEffectivePermission('imas.view')
            || $user->hasEffectivePermission('seguimiento.view')
            || $user->hasEffectivePermission('consultas.view'),
            403
        );

        $year = max(2020, min(2100, (int) $request->query('year', now()->year)));
        $month = max(1, min(12, (int) $request->query('month', now()->month)));
        $courseId = $request->filled('course_id') ? (int) $request->query('course_id') : null;
        $search = $request->filled('search') ? (string) $request->query('search') : null;
        $requestedSigner = $request->filled('signer') ? (string) $request->query('signer') : 'directora';

        $students = $imasService->sponsoredStudents($search, $courseId);
        abort_unless($students->isNotEmpty(), 422, 'No se encontraron alumnas patrocinadas por IMAS para el filtro seleccionado.');

        $settings = InstitutionSetting::current();
        $signatory = $settings->resolveImasLetterSignatory($requestedSigner);
        $letters = [];

        foreach ($students as $student) {
            $enrollment = $imasService->primaryEnrollmentFor($student);
            $attendance = $imasService->calculateMonthlyAttendance($student, $year, $month);
            $letter = $imasService->generateOrRefreshMonthlyLetter(
                actor: $user,
                student: $student,
                year: $year,
                month: $month,
                enrollmentId: $enrollment?->id,
                signerRole: $signatory['role']
            );

            $letters[] = [
                'student' => $student,
                'enrollment' => $enrollment,
                'attendance' => $attendance,
                'letter' => $letter,
            ];
        }

        $periodLabel = \App\Services\ImasService::periodLabel($year, $month);

        return $this->outputDocument($request, 'pdf.imas-attendance-letters-batch', [
            'periodLabel' => $periodLabel,
            'letters' => $letters,
            'signatory' => $signatory,
            'settings' => $settings,
        ], sprintf('Cartas-Asistencia-IMAS-%04d-%02d.pdf', $year, $month));
    }

    public function workshopAttendanceSheet(Request $request, Workshop $workshop): Response|View
    {
        $user = $request->user();
        abort_unless(
            $user->hasEffectivePermission('actividades.view') || $user->hasEffectivePermission('actividades.manage'),
            403
        );

        $participants = $workshop->participants()
            ->with('student')
            ->orderBy('participant_name')
            ->get();

        $totals = [
            'registered' => $participants->count(),
            'attended' => $participants->filter(fn (WorkshopParticipant $p) => $p->isAttended())->count(),
            'absent' => $participants->where('attendance_status', WorkshopParticipant::STATUS_ABSENT)->count(),
            'pending' => $participants->where('attendance_status', WorkshopParticipant::STATUS_REGISTERED)->count(),
        ];

        $workshopTypes = Picklist::optionsFor('workshop_type');
        $settings = InstitutionSetting::current();

        return $this->outputDocument($request, 'pdf.workshop-attendance-sheet', [
            'workshop' => $workshop,
            'workshopTypeLabel' => $workshopTypes[$workshop->workshop_type] ?? ucfirst((string) $workshop->workshop_type),
            'durationHours' => $workshop->durationHours(),
            'participants' => $participants,
            'totals' => $totals,
            'directorSignatory' => $settings->resolveDirectorSignatory(),
            'settings' => $settings,
        ], 'Lista-Asistencia-'.$workshop->code.'.pdf');
    }

    public function workshopCertificate(Request $request, WorkshopParticipant $participant): Response|View
    {
        $user = $request->user();
        $participant->loadMissing(['workshop', 'student']);
        $isOwner = $participant->student && $participant->student->user_id === $user->id;

        abort_unless(
            $isOwner
            || $user->hasEffectivePermission('actividades.view')
            || $user->hasEffectivePermission('actividades.manage'),
            403
        );

        // Regla estricta: solo asistentes confirmadas (Asistió) reciben certificado; nunca inscritas ni ausentes.
        abort_unless(
            $participant->isAttended(),
            422,
            'Solo se puede emitir certificado de participación a personas con asistencia confirmada (Asistió). Las personas únicamente inscritas o ausentes no son elegibles.'
        );

        $participant->ensureCertificateCode($user->id);
        $participant->refresh();

        $workshop = $participant->workshop;
        $workshopTypes = Picklist::optionsFor('workshop_type');
        $settings = InstitutionSetting::current();

        return $this->outputDocument($request, 'pdf.workshop-certificate', [
            'workshop' => $workshop,
            'participant' => $participant,
            'workshopTypeLabel' => $workshopTypes[$workshop->workshop_type] ?? ucfirst((string) $workshop->workshop_type),
            'durationHours' => $workshop->durationHours(),
            'directorSignatory' => $settings->resolveDirectorSignatory(),
            'settings' => $settings,
        ], 'Certificado-'.$participant->certificate_code.'.pdf', 'landscape');
    }

    public function workshopCertificatesBatch(Request $request, Workshop $workshop): Response|View
    {
        $user = $request->user();
        abort_unless(
            $user->hasEffectivePermission('actividades.view') || $user->hasEffectivePermission('actividades.manage'),
            403
        );

        // Regla estricta: emitir certificados UNICAMENTE a las asistentes confirmadas, nunca a las inscritas o ausentes.
        $attendees = $workshop->attendees()->with('student')->get();

        abort_unless(
            $attendees->isNotEmpty(),
            422,
            'No hay asistentes confirmadas en la lista de asistencia de este taller. Marque primero quiénes asistieron antes de emitir certificados.'
        );

        foreach ($attendees as $attendee) {
            $attendee->ensureCertificateCode($user->id);
        }
        $attendees = $workshop->attendees()->with('student')->get();

        $workshopTypes = Picklist::optionsFor('workshop_type');
        $settings = InstitutionSetting::current();

        return $this->outputDocument($request, 'pdf.workshop-certificates-batch', [
            'workshop' => $workshop,
            'attendees' => $attendees,
            'workshopTypeLabel' => $workshopTypes[$workshop->workshop_type] ?? ucfirst((string) $workshop->workshop_type),
            'durationHours' => $workshop->durationHours(),
            'directorSignatory' => $settings->resolveDirectorSignatory(),
            'settings' => $settings,
        ], 'Certificados-Asistentes-'.$workshop->code.'.pdf', 'landscape');
    }

    protected function outputDocument(
        Request $request,
        string $view,
        array $data,
        string $filename,
        string $orientation = 'portrait'
    ): Response|View {
        $shared = array_merge($data, [
            'logoDataUri' => ($data['settings'] ?? InstitutionSetting::current())->logoDataUri(),
        ]);

        $pdf = Pdf::loadView($view, array_merge($shared, ['isHtmlPreview' => false]))
            ->setPaper('letter', $orientation);

        if ($request->query('vista') === 'html') {
            $html = view($view, array_merge($shared, ['isHtmlPreview' => true]))->render();
            $pdfDataUri = 'data:application/pdf;base64,'.base64_encode($pdf->output());
            $safeFilename = e($filename);

            $toolbar = <<<HTML
<style>
    @media print { .cecap-doc-toolbar { display: none !important; } }
    .cecap-doc-toolbar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
        background: #0F4C4C; color: #ffffff; padding: 10px 16px; border-radius: 10px;
        margin-bottom: 16px; font-family: Arial, Helvetica, sans-serif; font-size: 12px;
    }
    .cecap-doc-toolbar-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .cecap-doc-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 8px;
        font-size: 12px; font-weight: bold; text-decoration: none; cursor: pointer; border: 1px solid rgba(255,255,255,0.35);
    }
    .cecap-doc-btn-primary { background: #107050; color: #ffffff; border-color: #6ee7b7; }
    .cecap-doc-btn-secondary { background: #ffffff; color: #0F4C4C; border-color: #ffffff; }
</style>
<div class="cecap-doc-toolbar">
    <div><strong>Vista previa lista para imprimir o descargar</strong> · {$safeFilename}</div>
    <div class="cecap-doc-toolbar-actions">
        <button type="button" id="cecap-doc-print-btn" class="cecap-doc-btn cecap-doc-btn-secondary">Imprimir</button>
        <a href="{$pdfDataUri}" download="{$safeFilename}" class="cecap-doc-btn cecap-doc-btn-primary">Descargar PDF</a>
    </div>
</div>
<script>
    (function () {
        var btn = document.getElementById('cecap-doc-print-btn');
        if (btn) {
            btn.addEventListener('click', function () {
                try { window.focus(); window.print(); } catch (e) {}
            });
        }
    })();
</script>
HTML;

            $injected = preg_replace('/<body([^>]*)>/i', '<body$1>'.$toolbar, $html, 1) ?? ($toolbar.$html);

            return response($injected, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        if ($request->boolean('descargar')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }
}
