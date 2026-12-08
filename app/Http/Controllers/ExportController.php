<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\PaymentReceipt;
use App\Models\StaffPayment;
use App\Models\Student;
use App\Services\AttendanceReportService;
use App\Services\AuditService;
use App\Services\SimpleXlsxWriter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function exportAttendanceExcel(Request $request, AttendanceReportService $reportService): Response
    {
        abort_unless($request->user()->hasEffectivePermission('seguimiento.view'), 403);

        $editions = $reportService->accessibleEditionsFor($request->user());
        $filters = [
            'course_id' => $request->query('course_id'),
            'edition_id' => $request->query('edition_id'),
            'subject_id' => $request->query('subject_id', ''),
            'student_id' => $request->query('student_id'),
            'student_search' => $request->query('student_search', ''),
            'status' => $request->query('status', ''),
            'date_from' => $request->query('date_from', ''),
            'date_to' => $request->query('date_to', ''),
        ];

        $result = $reportService->query($editions->pluck('id')->all(), $filters);

        $summaryRows = [];
        foreach ($result['byStudent'] as $row) {
            $summaryRows[] = [
                $row['student']?->student_code ?? '',
                $row['student']?->full_name ?? '',
                $row['student']?->identification_number ?? '',
                $row['course_name'],
                $row['edition_name'],
                $row['subject_label'],
                (int) $row['presente'],
                (int) $row['tardia'],
                (int) $row['justificada'],
                (int) $row['ausente'],
                (int) $row['total'],
                (float) $row['percent'],
                (float) $row['min_percent'],
                $row['passed'] ? 'Cumple' : 'Bajo mínimo',
            ];
        }

        $detailRows = [];
        foreach ($result['records'] as $rec) {
            $detailRows[] = [
                $rec->session_date?->format('d/m/Y') ?? '',
                $rec->student?->student_code ?? '',
                $rec->student?->full_name ?? '',
                $rec->student?->identification_number ?? '',
                $rec->edition?->course?->name ?? '—',
                $rec->edition?->name ?? '—',
                $rec->subject ? ($rec->subject->code.' — '.$rec->subject->name) : 'General del curso',
                $rec->status_label,
                'v'.$rec->version,
                $rec->recorder?->name ?? 'Sistema',
                $rec->rectification_reason ?? '',
            ];
        }

        $binary = SimpleXlsxWriter::build([
            [
                'title' => 'Resumen Asistencia',
                'headers' => [
                    'Código Alumna',
                    'Estudiante',
                    'Identificación',
                    'Curso',
                    'Cohorte / Edición',
                    'Materia',
                    'Presentes',
                    'Tardías',
                    'Justificadas',
                    'Ausentes',
                    'Total Sesiones',
                    '% Asistencia',
                    'Mínimo (%)',
                    'Condición',
                ],
                'rows' => $summaryRows,
            ],
            [
                'title' => 'Detalle por Fecha',
                'headers' => [
                    'Fecha',
                    'Código Alumna',
                    'Estudiante',
                    'Identificación',
                    'Curso',
                    'Cohorte / Edición',
                    'Materia',
                    'Estado',
                    'Versión',
                    'Registrado por',
                    'Motivo Rectificación',
                ],
                'rows' => $detailRows,
            ],
        ]);

        AuditService::log('seguimiento.attendance_excel_exported', 'seguimiento', null, null, [
            'filters' => array_filter($filters, fn ($v) => $v !== null && $v !== ''),
            'summary_rows' => count($summaryRows),
            'detail_rows' => count($detailRows),
        ]);

        $filename = sprintf('cecap_asistencias_%s.xlsx', now()->format('Ymd_His'));

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportSoftSkillsAttendanceExcel(Request $request): Response
    {
        abort_unless($request->user()->hasEffectivePermission('seguimiento.view'), 403);

        $weekId = $request->query('week_id') ? (int) $request->query('week_id') : null;
        $courseId = $request->query('course_id') ? (int) $request->query('course_id') : null;
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $query = \App\Models\SoftSkillAttendance::query()
            ->with([
                'week',
                'recorder',
                'student.enrollments' => fn ($q) => $q->whereIn('status', ['confirmada', 'en_curso', 'finalizada'])->with('edition.course'),
                'student.softSkillAttendances.week',
                'student.workshopParticipations.workshop',
            ])
            ->whereHas('week', fn ($q) => $q->where('has_session', true));

        if ($weekId) {
            $query->where('soft_skill_week_id', $weekId);
        }
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($courseId) {
            $query->whereHas('student.enrollments', function ($q) use ($courseId) {
                $q->whereIn('status', ['confirmada', 'en_curso', 'finalizada'])
                    ->whereHas('edition', fn ($eq) => $eq->where('course_id', $courseId));
            });
        }
        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $query->whereHas('student', function ($q) use ($term) {
                $q->whereRaw("LOWER(TRIM(COALESCE(first_name, '') || ' ' || COALESCE(last_name, '') || ' ' || COALESCE(second_last_name, ''))) LIKE ?", [$term])
                    ->orWhereRaw('LOWER(identification_number) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(student_code) LIKE ?', [$term]);
            });
        }

        $records = $query->latest('id')->get()
            ->sortByDesc(fn ($r) => $r->week?->week_start_date?->toDateString() ?? '')
            ->values();

        $summaryRows = [];
        $grouped = $records->groupBy('student_id');
        foreach ($grouped as $group) {
            $st = $group->first()->student;
            if (! $st) {
                continue;
            }
            $sum = $st->softSkillsAttendanceSummary();
            $courses = $st->enrollments
                ->map(fn ($enr) => trim(($enr->edition?->course?->name ?? 'Curso').($enr->edition?->name ? ' ('.$enr->edition->name.')' : '')))
                ->unique()
                ->implode(' | ');

            $summaryRows[] = [
                $st->student_code,
                $st->full_name,
                $st->identification_number,
                $courses ?: '—',
                (int) $sum['present'],
                (int) $sum['justified'],
                (int) $sum['gross_absences'],
                (int) $sum['workshop_credits'],
                (int) $sum['net_absences'],
                implode(' | ', $sum['credited_workshops']),
            ];
        }

        $detailRows = [];
        foreach ($records as $rec) {
            $st = $rec->student;
            $courses = $st
                ? $st->enrollments
                    ->map(fn ($enr) => $enr->edition?->course?->name ?? 'Curso')
                    ->unique()
                    ->implode(' | ')
                : '—';

            $detailRows[] = [
                $rec->week?->range_label ?? '—',
                $rec->week?->label ?? '',
                $st?->student_code ?? '',
                $st?->full_name ?? '',
                $st?->identification_number ?? '',
                $courses ?: '—',
                $rec->status_label,
                $rec->schedule_notes ?? '',
                $rec->recorder?->name ?? 'Sistema',
            ];
        }

        $binary = SimpleXlsxWriter::build([
            [
                'title' => 'Resumen Habilidades Blandas',
                'headers' => [
                    'Código Alumna',
                    'Alumna',
                    'Identificación',
                    'Curso(s)',
                    'Asistió (Sem.)',
                    'Justificadas',
                    'Ausencias Brutas',
                    'Compensadas (Talleres)',
                    'Ausencias Netas',
                    'Talleres / Actividades Acreditados',
                ],
                'rows' => $summaryRows,
            ],
            [
                'title' => 'Detalle por Semana',
                'headers' => [
                    'Semana (Desde - Hasta)',
                    'Tema / Etiqueta',
                    'Código Alumna',
                    'Alumna',
                    'Identificación',
                    'Curso(s)',
                    'Estado',
                    'Horario Asistido',
                    'Registrado por',
                ],
                'rows' => $detailRows,
            ],
        ]);

        AuditService::log('seguimiento.soft_skills_excel_exported', 'seguimiento', null, null, [
            'week_id' => $weekId,
            'course_id' => $courseId,
            'summary_rows' => count($summaryRows),
            'detail_rows' => count($detailRows),
        ]);

        $filename = sprintf('cecap_habilidades_blandas_%s.xlsx', now()->format('Ymd_His'));

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportPayersExcel(Request $request): Response
    {
        abort_unless($request->user()->hasEffectivePermission('finanzas.view'), 403);

        $payerId = $request->query('payer_id') ? (int) $request->query('payer_id') : null;
        $payerTypes = \App\Models\Picklist::optionsFor('payer_type');
        $paymentMethods = \App\Models\Picklist::optionsFor('payment_method');

        $payersQuery = \App\Models\Payer::query()
            ->with([
                'sponsoredStudents.enrollments.edition.course',
                'scholarships.enrollment.student',
                'scholarships.enrollment.edition.course',
                'feeCharges.student',
                'feeCharges.enrollment.edition.course',
                'paymentReceipts.student',
            ])
            ->orderBy('full_name');

        if ($payerId) {
            $payersQuery->whereKey($payerId);
        }

        $payers = $payersQuery->get();

        // Participaciones en talleres cubiertas por IMAS (si aplica)
        $imasWorkshops = \App\Models\WorkshopParticipant::query()
            ->with(['workshop', 'student'])
            ->where('payment_method', 'imas')
            ->latest('id')
            ->get();

        $summaryRows = [];
        $studentRows = [];
        $receiptRows = [];

        foreach ($payers as $payer) {
            $typeLabel = $payerTypes[$payer->payer_type] ?? $payer->payer_type;
            $isImasPayer = str_contains(mb_strtolower((string) $payer->full_name), 'imas');

            // Consolidar todas las alumnas asociadas a este pagador (expediente, becas, cargos o recibos)
            $relatedStudentIds = collect()
                ->merge($payer->sponsoredStudents->pluck('id'))
                ->merge($payer->scholarships->map(fn ($s) => $s->enrollment?->student_id))
                ->merge($payer->feeCharges->pluck('student_id'))
                ->merge($payer->paymentReceipts->pluck('student_id'))
                ->filter()
                ->unique()
                ->values();

            $relatedStudents = $relatedStudentIds->isNotEmpty()
                ? Student::with(['enrollments.edition.course'])->whereIn('id', $relatedStudentIds)->orderBy('first_name')->get()
                : collect();

            $activeScholarships = $payer->scholarships->where('status', 'activa');
            $pendingScholarships = $payer->scholarships->where('status', 'pendiente_autorizacion');

            $totalGross = round((float) $payer->feeCharges->sum('gross_amount'), 2);
            $totalDiscount = round((float) $payer->feeCharges->sum('scholarship_discount'), 2);
            $totalNet = round((float) $payer->feeCharges->sum('net_amount'), 2);
            $totalPending = round((float) $payer->feeCharges->whereIn('status', ['pendiente', 'parcial'])->sum(fn ($c) => $c->balance), 2);
            $totalReceipts = round((float) $payer->paymentReceipts->where('status', 'emitido')->sum('total_amount'), 2);
            $workshopImasTotal = $isImasPayer ? round((float) $imasWorkshops->sum('amount_charged'), 2) : 0.0;

            $summaryRows[] = [
                $payer->full_name,
                $typeLabel,
                $payer->identification_number ?: '—',
                $payer->email ?: '—',
                $payer->phone ?: '—',
                $payer->is_active ? 'Activo' : 'Inactivo',
                $relatedStudents->count(),
                $activeScholarships->count(),
                $pendingScholarships->count(),
                $totalGross,
                $totalDiscount,
                $totalNet,
                $totalReceipts,
                $totalPending,
                $workshopImasTotal,
            ];

            foreach ($relatedStudents as $st) {
                $stCourses = $st->enrollments
                    ->whereIn('status', ['confirmada', 'en_curso', 'finalizada', 'graduada'])
                    ->map(fn ($enr) => trim(($enr->edition?->course?->name ?? 'Curso').($enr->edition?->name ? ' ('.$enr->edition->name.')' : '')))
                    ->unique()
                    ->implode(' | ');

                $stSchols = $payer->scholarships
                    ->filter(fn ($sc) => (int) ($sc->enrollment?->student_id ?? 0) === (int) $st->id)
                    ->map(fn ($sc) => sprintf(
                        '%s (%s · %s)',
                        $sc->name,
                        $sc->discount_type === 'porcentaje' ? rtrim(rtrim(number_format((float) $sc->discount_value, 2), '0'), '.').'%' : '₡'.number_format((float) $sc->discount_value, 2),
                        $sc->status_label
                    ))
                    ->implode(' | ');

                $stCharges = $payer->feeCharges->where('student_id', $st->id);
                $stGross = round((float) $stCharges->sum('gross_amount'), 2);
                $stDisc = round((float) $stCharges->sum('scholarship_discount'), 2);
                $stPaid = round((float) $stCharges->sum('paid_amount'), 2);
                $stBal = round((float) $stCharges->whereIn('status', ['pendiente', 'parcial'])->sum(fn ($c) => $c->balance), 2);

                $studentRows[] = [
                    $payer->full_name,
                    $typeLabel,
                    $st->student_code,
                    $st->full_name,
                    $st->identification_number,
                    trim(collect([$st->email, $st->phone])->filter()->implode(' · ')) ?: '—',
                    $stCourses ?: '—',
                    (float) ($st->scholarship_percent ?? 0),
                    $st->scholarship_notes ?: '—',
                    $stSchols ?: '—',
                    $stGross,
                    $stDisc,
                    $stPaid,
                    $stBal,
                ];
            }

            foreach ($payer->paymentReceipts->sortByDesc('paid_at') as $rec) {
                $receiptRows[] = [
                    $rec->paid_at?->format('d/m/Y H:i') ?? '',
                    $payer->full_name,
                    'Recibo '.$rec->receipt_number,
                    $rec->student?->full_name ?? '—',
                    $rec->student?->identification_number ?? '—',
                    $paymentMethods[$rec->payment_method] ?? $rec->payment_method,
                    $rec->reference_number ?: '—',
                    strtoupper((string) $rec->status),
                    (float) $rec->total_amount,
                ];
            }

            if ($isImasPayer) {
                foreach ($imasWorkshops as $wp) {
                    $receiptRows[] = [
                        $wp->created_at?->format('d/m/Y H:i') ?? '',
                        $payer->full_name,
                        'Actividad: '.($wp->workshop?->title ?? 'Taller'),
                        $wp->student?->full_name ?? $wp->participant_name,
                        $wp->student?->identification_number ?? ($wp->identification_number ?: '—'),
                        $paymentMethods['imas'] ?? 'IMAS',
                        $wp->payment_reference ?: '—',
                        strtoupper((string) $wp->payment_status),
                        (float) $wp->amount_charged,
                    ];
                }
            }
        }

        $binary = SimpleXlsxWriter::build([
            [
                'title' => 'Resumen Patrocinantes',
                'headers' => [
                    'Nombre / Razón Social',
                    'Tipo',
                    'Identificación',
                    'Correo',
                    'Teléfono',
                    'Estado',
                    'Alumnas Asociadas',
                    'Becas Activas',
                    'Becas Pend. Dirección',
                    'Cargos Brutos (CRC)',
                    'Becas Aplicadas (CRC)',
                    'Neto Cargos (CRC)',
                    'Recibos Emitidos (CRC)',
                    'Saldo Pendiente (CRC)',
                    'Talleres Cubiertos (CRC)',
                ],
                'rows' => $summaryRows,
            ],
            [
                'title' => 'Alumnas y Becas',
                'headers' => [
                    'Pagador / Patrocinante',
                    'Tipo',
                    'Código Alumna',
                    'Alumna',
                    'Identificación',
                    'Contacto',
                    'Curso(s) / Cohorte(s)',
                    '% Beca Expediente',
                    'Detalle / Oficio de Beca',
                    'Becas Registradas',
                    'Cargos Brutos (CRC)',
                    'Descuento Beca (CRC)',
                    'Pagado (CRC)',
                    'Saldo Pendiente (CRC)',
                ],
                'rows' => $studentRows,
            ],
            [
                'title' => 'Recibos y Aportes',
                'headers' => [
                    'Fecha',
                    'Pagador / Patrocinante',
                    'Concepto / N.° Recibo',
                    'Alumna',
                    'Identificación',
                    'Método de Pago',
                    'Referencia',
                    'Estado',
                    'Monto (CRC)',
                ],
                'rows' => $receiptRows,
            ],
        ]);

        AuditService::log('finanzas.payers_excel_exported', 'finanzas', null, null, [
            'payer_id' => $payerId,
            'payers_count' => count($summaryRows),
            'students_rows' => count($studentRows),
            'receipts_rows' => count($receiptRows),
        ]);

        $slug = $payerId && $payers->first()
            ? '_'.\Illuminate\Support\Str::slug($payers->first()->full_name, '_')
            : '';
        $filename = sprintf('cecap_pagadores_patrocinantes%s_%s.xlsx', $slug, now()->format('Ymd_His'));

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportCsv(Request $request, string $type): StreamedResponse
    {
        abort_unless($request->user()->hasEffectivePermission('direccion.exports.csv'), 403);

        $filename = sprintf('cecap_%s_%s.csv', $type, now()->format('Ymd_His'));

        AuditService::log('direccion.csv_exported', 'direccion', null, null, ['type' => $type]);

        return response()->streamDownload(function () use ($type): void {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM para apertura correcta con tildes y ₡ en Excel Costa Rica
            fwrite($out, "\xEF\xBB\xBF");

            match ($type) {
                'students' => $this->writeStudents($out),
                'enrollments' => $this->writeEnrollments($out),
                'payments' => $this->writePayments($out),
                'staff_payments' => $this->writeStaffPayments($out),
                'audit_logs' => $this->writeAuditLogs($out),
                default => fputcsv($out, ['Tipo de exportación no soportado']),
            };

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function writeStudents($out): void
    {
        fputcsv($out, ['Código', 'Nombre Completo', 'Identificación', 'Correo', 'Teléfono', 'Género', 'Escolaridad', 'Estado']);
        Student::query()->orderBy('id')->chunk(200, function ($rows) use ($out): void {
            foreach ($rows as $s) {
                fputcsv($out, [$s->student_code, $s->full_name, $s->identification_number, $s->email, $s->phone, $s->gender, $s->education_level, $s->status]);
            }
        });
    }

    private function writeEnrollments($out): void
    {
        fputcsv($out, ['Código Matrícula', 'Alumna', 'Identificación', 'Curso', 'Cohorte', 'Origen', 'Estado', 'Docs Completos', 'Excepción']);
        Enrollment::query()->with(['student', 'edition.course'])->orderBy('id')->chunk(200, function ($rows) use ($out): void {
            foreach ($rows as $e) {
                fputcsv($out, [
                    $e->enrollment_code,
                    $e->student?->full_name,
                    $e->student?->identification_number,
                    $e->edition?->course?->name,
                    $e->edition?->name,
                    $e->source,
                    $e->status,
                    $e->documents_complete ? 'Sí' : 'No',
                    $e->exception_authorized ? 'Sí' : 'No',
                ]);
            }
        });
    }

    private function writePayments($out): void
    {
        fputcsv($out, ['Recibo', 'Fecha', 'Alumna', 'Método', 'Referencia', 'Monto CRC', 'Estado', 'Cajera']);
        PaymentReceipt::query()->with(['student', 'cashier'])->orderBy('id')->chunk(200, function ($rows) use ($out): void {
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->receipt_number,
                    $r->paid_at?->format('Y-m-d H:i'),
                    $r->student?->full_name,
                    $r->payment_method,
                    $r->reference_number,
                    number_format((float) $r->total_amount, 2, '.', ''),
                    $r->status,
                    $r->cashier?->name,
                ]);
            }
        });
    }

    private function writeStaffPayments($out): void
    {
        fputcsv($out, ['Comprobante', 'Fecha', 'Colaboradora', 'Régimen CR', 'Bruto', 'CCSS', 'BP', 'Renta', 'IVA', 'Clave Hacienda 50d', 'Neto']);
        StaffPayment::query()->with('staffMember')->orderBy('id')->chunk(200, function ($rows) use ($out): void {
            foreach ($rows as $p) {
                fputcsv($out, [
                    $p->voucher_number,
                    $p->payment_date?->format('Y-m-d'),
                    $p->staffMember?->full_name,
                    $p->hiring_regime,
                    $p->gross_amount,
                    $p->ccss_deduction,
                    $p->banco_popular_deduction,
                    $p->income_tax_deduction,
                    $p->iva_amount,
                    $p->hacienda_electronic_invoice_key,
                    $p->net_amount,
                ]);
            }
        });
    }

    private function writeAuditLogs($out): void
    {
        fputcsv($out, ['ID', 'Fecha', 'Usuario', 'Módulo', 'Evento', 'Entidad', 'Motivo', 'IP']);
        AuditLog::query()->latest('id')->limit(2000)->get()->each(function (AuditLog $a) use ($out): void {
            fputcsv($out, [
                $a->id,
                $a->created_at?->format('Y-m-d H:i:s'),
                $a->actor_name,
                $a->module,
                $a->event,
                $a->auditable_type ? class_basename($a->auditable_type).'#'.$a->auditable_id : '',
                $a->reason,
                $a->ip_address,
            ]);
        });
    }

    public function exportImasExcel(Request $request, \App\Services\ImasService $imasService): Response
    {
        abort_unless($request->user()->hasEffectivePermission('imas.view'), 403);

        $year = max(2020, min(2100, (int) $request->query('year', now()->year)));
        $month = max(1, min(12, (int) $request->query('month', now()->month)));
        $courseId = $request->filled('course_id') ? (int) $request->query('course_id') : null;
        $search = $request->filled('search') ? (string) $request->query('search') : null;
        $studentId = $request->filled('student_id') ? (int) $request->query('student_id') : null;

        $matrix = $imasService->monthlyMatrix($year, $month, $courseId, $search, $studentId);
        $categories = \App\Models\ImasDisbursement::CATEGORIES;
        $periodLabel = \App\Services\ImasService::periodLabel($year, $month);

        $matrixRows = [];
        foreach ($matrix['rows'] as $row) {
            /** @var Student $st */
            $st = $row['student'];
            $att = $row['attendance'];
            $line = [
                $st->student_code,
                $st->full_name,
                $st->identification_number,
                $row['course_name'],
                $row['edition_name'],
            ];
            foreach (array_keys($categories) as $catKey) {
                $line[] = (float) ($row['by_category'][$catKey] ?? 0.0);
            }
            $line[] = $row['other_descriptions'] ?: '—';
            $line[] = (float) $row['approved_total'];
            $line[] = (float) $row['deposited_total'];
            $line[] = (float) $row['pending_total'];
            $line[] = $att['total_sessions'] > 0 ? (float) $att['attendance_percent'] : 0.0;
            $line[] = $att['level_label'];
            $line[] = $row['letter']?->letter_number ?? 'Pendiente';
            $line[] = $row['letter']?->delivered_at?->format('d/m/Y') ?? 'No entregada';

            $matrixRows[] = $line;
        }

        // Fila totalizadora
        $totalLine = ['TOTALES', $periodLabel, '', '', ''];
        foreach (array_keys($categories) as $catKey) {
            $totalLine[] = (float) ($matrix['categoryTotals'][$catKey] ?? 0.0);
        }
        $totalLine[] = '';
        $totalLine[] = (float) $matrix['kpis']['approved_total'];
        $totalLine[] = (float) $matrix['kpis']['deposited_total'];
        $totalLine[] = (float) $matrix['kpis']['pending_total'];
        $totalLine[] = '';
        $totalLine[] = '';
        $totalLine[] = sprintf('%d/%d', $matrix['kpis']['letters_issued'], $matrix['kpis']['students_count']);
        $totalLine[] = sprintf('%d entregadas', $matrix['kpis']['letters_delivered']);
        $matrixRows[] = $totalLine;

        $detailRows = [];
        foreach ($matrix['disbursements'] as $d) {
            $detailRows[] = [
                $d->deposit_date?->format('d/m/Y') ?? 'Pendiente',
                sprintf('%04d-%02d', $d->period_year, $d->period_month),
                $d->student?->student_code ?? '',
                $d->student?->full_name ?? '',
                $d->student?->identification_number ?? '',
                $d->enrollment?->edition?->course?->name ?? '—',
                $d->category_label,
                $d->concept ?? '',
                (float) $d->approved_amount,
                (float) $d->deposited_amount,
                (float) $d->pending_difference,
                $d->bank_reference ?? '',
                $d->imas_file_number ?? '',
                $d->status_label,
                $d->linkedReceipt?->receipt_number ?? '',
                $d->recorder?->name ?? 'Sistema',
                $d->notes ?? '',
            ];
        }

        $rubroRows = [];
        $activeDisb = $matrix['disbursements']->where('status', '!=', 'anulado');
        foreach ($categories as $catKey => $catLabel) {
            $catGroup = $activeDisb->where('category', $catKey);
            $rubroRows[] = [
                $catLabel,
                $catGroup->count(),
                round((float) $catGroup->sum('approved_amount'), 2),
                round((float) $catGroup->sum('deposited_amount'), 2),
                round(max(0.0, (float) $catGroup->sum('approved_amount') - (float) $catGroup->sum('deposited_amount')), 2),
            ];
        }

        $binary = SimpleXlsxWriter::build([
            [
                'title' => 'Matriz Mensual IMAS',
                'headers' => array_merge(
                    ['Código', 'Alumna', 'Identificación', 'Curso', 'Cohorte'],
                    array_values($categories),
                    ['Detalle Otros', 'Total Aprobado (₡)', 'Total Abonado (₡)', 'Pendiente (₡)', '% Asistencia Mes', 'Nivel Asistencia', 'N.° Carta IMAS', 'Entrega Carta']
                ),
                'rows' => $matrixRows,
            ],
            [
                'title' => 'Detalle de Abonos',
                'headers' => [
                    'Fecha Depósito',
                    'Período',
                    'Código Alumna',
                    'Alumna',
                    'Identificación',
                    'Curso',
                    'Rubro IMAS',
                    'Concepto / Detalle',
                    'Aprobado (₡)',
                    'Abonado (₡)',
                    'Diferencia (₡)',
                    'Ref. Bancaria / Oficio',
                    'Expediente IMAS',
                    'Estado',
                    'Recibo Caja Vinculado',
                    'Registrado por',
                    'Observaciones',
                ],
                'rows' => $detailRows,
            ],
            [
                'title' => 'Resumen por Rubro',
                'headers' => ['Rubro IMAS', 'Movimientos', 'Aprobado (₡)', 'Abonado (₡)', 'Pendiente (₡)'],
                'rows' => $rubroRows,
            ],
        ]);

        AuditService::log('imas.excel_exported', 'imas', null, null, [
            'period' => sprintf('%04d-%02d', $year, $month),
            'student_id' => $studentId,
            'students' => $matrix['kpis']['students_count'],
            'movements' => count($detailRows),
        ]);

        $singleCode = $studentId ? ($matrix['rows']->first()['student']?->student_code ?? ('alumna_'.$studentId)) : null;
        $filename = $singleCode
            ? sprintf('emgb_campus_imas_%s_%04d_%02d.xlsx', $singleCode, $year, $month)
            : sprintf('emgb_campus_control_imas_%04d_%02d.xlsx', $year, $month);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportDropoutExcel(Request $request, \App\Services\DropoutReportService $dropoutService): Response
    {
        $user = $request->user();
        abort_unless($user->hasEffectivePermission('seguimiento.view') || $user->hasEffectivePermission('direccion.view'), 403);

        $scopedCategoryIds = $user->isCategoryScopedCoordinator() ? $user->activeAcademicCategoryIds() : null;
        $courseId = $request->integer('course_id') ?: null;
        $editionId = $request->integer('edition_id') ?: null;
        $reasonCode = trim((string) $request->string('reason_code')) ?: null;
        $dateFrom = trim((string) $request->string('date_from')) ?: null;
        $dateTo = trim((string) $request->string('date_to')) ?: null;

        $report = $dropoutService->buildReport(
            courseId: $courseId,
            editionId: $editionId,
            reasonCode: $reasonCode,
            dateFrom: $dateFrom,
            dateTo: $dateTo,
            scopedCategoryIds: $scopedCategoryIds
        );

        $courseRows = $report['by_course']->map(fn (array $row): array => [
            $row['course_code'],
            $row['course_name'],
            $row['category_name'],
            $row['total_enrolled'],
            $row['active_or_completed'],
            $row['dropouts_count'],
            number_format((float) $row['dropout_rate'], 1).'%',
            $row['top_reason'],
        ])->all();

        $reasonRows = $report['by_reason']->map(fn (array $row): array => [
            $row['label'],
            $row['count'],
            number_format((float) $row['share_percent'], 1).'%',
        ])->all();

        $detailRows = $report['records']->map(fn (\App\Models\Enrollment $enr): array => [
            $enr->dropped_out_at?->format('d/m/Y') ?? '—',
            $enr->enrollment_code,
            $enr->student?->full_name ?? '—',
            $enr->student?->identification_number ?? '—',
            $enr->edition?->course?->code ?? '—',
            $enr->edition?->course?->name ?? '—',
            $enr->edition?->name ?? '—',
            $enr->dropout_reason_label ?? $enr->dropout_reason_code ?? '—',
            $enr->dropout_notes ?? '',
            $enr->droppedOutByUser?->name ?? '—',
        ])->all();

        $binary = SimpleXlsxWriter::build([
            [
                'title' => 'Deserción por Curso',
                'headers' => ['Código', 'Curso', 'Categoría', 'Total Matriculadas', 'Activas / Graduadas', 'Deserciones', '% Deserción', 'Motivo Principal'],
                'rows' => $courseRows,
            ],
            [
                'title' => 'Resumen por Motivo',
                'headers' => ['Motivo de Deserción', 'Cantidad de Alumnas', '% del Total'],
                'rows' => $reasonRows,
            ],
            [
                'title' => 'Detalle de Deserciones',
                'headers' => ['Fecha Deserción', 'Matrícula', 'Alumna', 'Identificación', 'Cód. Curso', 'Curso', 'Cohorte', 'Motivo (Picklist)', 'Observaciones', 'Registrado por'],
                'rows' => $detailRows,
            ],
        ]);

        AuditService::log('seguimiento.dropout_excel_exported', 'seguimiento', null, null, [
            'course_id' => $courseId,
            'edition_id' => $editionId,
            'reason_code' => $reasonCode,
            'dropouts' => $report['summary']['total_dropouts'],
        ]);

        $filename = 'emgb_campus_reporte_desercion_cursos_'.now()->format('Ymd_His').'.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
