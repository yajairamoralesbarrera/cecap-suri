<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Carta Mensual de Asistencia IMAS — {{ $student->student_code }} ({{ $attendance['period_label'] }})</title>
<style>
    @page { size: letter portrait; margin: 26px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; margin: 0; line-height: 1.48; }
    .header { text-align: center; border-bottom: 3px solid #107050; padding-bottom: 10px; margin-bottom: 14px; }
    .title { font-size: 15.5px; font-weight: bold; color: #107050; }
    .doc-title { font-size: 12.5px; font-weight: bold; margin-top: 6px; text-transform: uppercase; color: #68A040; letter-spacing: 0.3px; }
    .meta-bar { width: 100%; border: none; margin-bottom: 12px; }
    .meta-bar td { border: none; padding: 0; font-size: 10px; color: #475569; }
    .highlight-box { background: #F4FAF2; border: 1.5px solid #68A040; border-radius: 6px; padding: 10px 14px; margin: 12px 0; }
    .highlight-title { font-size: 10.5px; font-weight: bold; color: #107050; text-transform: uppercase; margin-bottom: 6px; }
    .kpi-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
    .kpi-table th, .kpi-table td { border: 1px solid #cbd5e1; padding: 6px 5px; text-align: center; font-size: 9.5px; }
    .kpi-table th { background: #107050; color: #ffffff; font-weight: bold; }
    .kpi-pct { font-size: 14px; font-weight: bold; color: #107050; }
    .data-table { width: 100%; border-collapse: collapse; margin-top: 8px; margin-bottom: 12px; }
    .data-table th, .data-table td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; font-size: 9.5px; }
    .data-table th { background: #107050; color: #ffffff; }
    .section-title { font-size: 10.5px; font-weight: bold; color: #107050; margin-top: 12px; margin-bottom: 4px; text-transform: uppercase; }
    .obs-box { background: #f8fafc; border-left: 3px solid #107050; padding: 8px 10px; margin: 10px 0; font-size: 9.8px; color: #334155; }
    .sig-table { width: 100%; border: none; margin-top: 34px; page-break-inside: avoid; }
    .sig-table td { border: none; text-align: center; width: 50%; vertical-align: top; padding-top: 24px; }
    .sig-line { border-top: 1px solid #334155; width: 82%; margin: 0 auto 5px auto; }
    .footer-note { margin-top: 18px; border-top: 1px solid #e2e8f0; padding-top: 6px; font-size: 8.5px; color: #64748b; text-align: center; }
</style>
</head>
<body>
    @php
        $director = $directorSignatory ?? $settings->resolveDirectorSignatory();
        $academicCoordinator = $academicCoordinatorSignatory ?? $settings->resolveAcademicCoordinatorSignatory();
        $courseName = $enrollment?->edition?->course?->name ?? 'Programa de Capacitación CeCap SURÍ';
        $editionName = $enrollment?->edition?->name ?? null;
        $modalityName = $enrollment?->edition?->modality?->name ?? null;
        $shiftName = $enrollment?->edition?->shift?->name ?? null;
        $absentDates = $attendance['records']->where('status', 'ausente')->pluck('session_date')->filter()->map(fn ($d) => $d->format('d/m/Y'))->values();
    @endphp

    <div class="header">
        @if(!empty($logoDataUri))
            <img src="{{ $logoDataUri }}" alt="SURÍ" style="height:64px; margin-bottom:5px;"><br>
        @endif
        <div class="title">{{ $settings->institution_name }}</div>
        <div style="font-size:9.5px; color:#475569;">
            Cédula Jurídica: {{ $settings->legal_id ?: '—' }} · {{ $settings->address }} · {{ $settings->country }} · Tel: {{ $settings->phone }}
        </div>
        <div class="doc-title">Constancia Mensual de Asistencia — Alumna Patrocinada IMAS</div>
    </div>

    <table class="meta-bar">
        <tr>
            <td><strong>Oficio N.°:</strong> {{ $letter?->letter_number ?? sprintf('IMAS-%04d-%02d', $attendance['year'], $attendance['month']) }}</td>
            <td style="text-align:right;">{{ $settings->country }}, {{ now()->format('d/m/Y') }}</td>
        </tr>
    </table>

    <p style="margin-bottom:8px;">
        <strong>Señores Instituto Mixto de Ayuda Social (IMAS)</strong><br>
        <span style="color:#475569;">A quien corresponda</span>
    </p>

    <p style="margin-bottom:10px; text-align:justify;">
        Por medio de la presente, <strong>{{ $settings->institution_name }}</strong> hace constar que la estudiante
        <strong>{{ $student->full_name }}</strong>, portadora del documento de identificación
        <strong>{{ $student->identification_number }}</strong> (código estudiantil <strong>{{ $student->student_code }}</strong>),
        beneficiaria patrocinada por el <strong>Instituto Mixto de Ayuda Social (IMAS)</strong>, se encuentra matriculada en el programa
        <strong>{{ $courseName }}</strong>@if($editionName) (Cohorte: {{ $editionName }})@endif
        @if($modalityName || $shiftName) — {{ trim(implode(' · ', array_filter([$modalityName, $shiftName]))) }}@endif,
        y registró el siguiente nivel de asistencia durante el mes de <strong>{{ $attendance['period_label'] }}</strong>
        (del {{ $attendance['start_date'] }} al {{ $attendance['end_date'] }}):
    </p>

    <div class="highlight-box">
        <div class="highlight-title">Resumen Oficial de Asistencia — {{ $attendance['period_label'] }}</div>
        <table class="kpi-table">
            <thead>
                <tr>
                    <th style="width:22%;">Nivel de Asistencia</th>
                    <th style="width:16%;">Total Sesiones</th>
                    <th style="width:15%;">Presentes</th>
                    <th style="width:15%;">Tardías</th>
                    <th style="width:16%;">Justificadas</th>
                    <th style="width:16%;">Ausentes</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="kpi-pct">
                            {{ $attendance['total_sessions'] > 0 ? number_format((float) $attendance['attendance_percent'], 1).'%' : 'N/A' }}
                        </div>
                        <div style="font-size:9px; font-weight:bold; color:#334155;">{{ $attendance['level_label'] }}</div>
                    </td>
                    <td><strong>{{ $attendance['total_sessions'] }}</strong></td>
                    <td>{{ $attendance['present'] }}</td>
                    <td>{{ $attendance['late'] }}</td>
                    <td>{{ $attendance['excused'] }}</td>
                    <td>{{ $attendance['absent'] }}</td>
                </tr>
            </tbody>
        </table>

        @if($attendance['soft_skills_total'] > 0)
            <div style="margin-top:8px; font-size:9.5px; color:#1e293b;">
                <strong>Formación en Habilidades Blandas ({{ $attendance['period_label'] }}):</strong>
                {{ $attendance['soft_skills_attended'] }} de {{ $attendance['soft_skills_total'] }} sesiones asistidas
                ({{ number_format((float) $attendance['soft_skills_percent'], 1) }}%).
            </div>
        @endif
    </div>

    @if($attendance['by_subject']->isNotEmpty())
        <div class="section-title">Desglose de Asistencia por Curso / Materia en {{ $attendance['period_label'] }}</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:36%;">Curso / Materia</th>
                    <th style="width:10%; text-align:center;">Sesiones</th>
                    <th style="width:10%; text-align:center;">Pres.</th>
                    <th style="width:10%; text-align:center;">Tard.</th>
                    <th style="width:10%; text-align:center;">Just.</th>
                    <th style="width:10%; text-align:center;">Aus.</th>
                    <th style="width:14%; text-align:center;">% Mes</th>
                </tr>
            </thead>
            <tbody>
                @foreach($attendance['by_subject'] as $sub)
                    <tr>
                        <td>
                            <strong>{{ $sub['course_name'] }}</strong><br>
                            <span style="font-size:8.8px; color:#475569;">{{ $sub['subject_label'] }}</span>
                        </td>
                        <td style="text-align:center;">{{ $sub['total'] }}</td>
                        <td style="text-align:center;">{{ $sub['present'] }}</td>
                        <td style="text-align:center;">{{ $sub['late'] }}</td>
                        <td style="text-align:center;">{{ $sub['excused'] }}</td>
                        <td style="text-align:center;">{{ $sub['absent'] }}</td>
                        <td style="text-align:center;"><strong>{{ number_format((float) $sub['percent'], 1) }}%</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="obs-box">
            Durante el mes de <strong>{{ $attendance['period_label'] }}</strong> no se registraron sesiones con lista de asistencia cargada para la alumna en el período consultado.
        </div>
    @endif

    @if($absentDates->isNotEmpty())
        <div style="font-size:9.3px; color:#475569; margin-bottom:8px;">
            <strong>Fechas con ausencia injustificada en el período:</strong> {{ $absentDates->implode(', ') }}.
        </div>
    @endif

    @if(!empty($letter?->observations))
        <div class="obs-box">
            <strong>Observaciones institucionales:</strong> {{ $letter->observations }}
        </div>
    @endif

    <p style="margin-top:10px; text-align:justify;">
        Se extiende la presente constancia mensual para ser entregada a la estudiante y presentada ante el
        <strong>Instituto Mixto de Ayuda Social (IMAS)</strong> para los trámites administrativos y de seguimiento de beca correspondientes.
    </p>

    <table class="sig-table">
        <tr>
            <td>
                <div class="sig-line"></div>
                <strong>{{ $director['name'] }}</strong><br>
                <span style="font-size:9.5px; color:#475569;">{{ $director['title'] }}</span>
            </td>
            <td>
                <div class="sig-line"></div>
                <strong>{{ $academicCoordinator['name'] }}</strong><br>
                <span style="font-size:9.5px; color:#475569;">{{ $academicCoordinator['title'] }}</span>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Documento emitido por SIGECAP · {{ $settings->institution_name }} · {{ $settings->email }} · {{ $settings->phone }}
    </div>
</body>
</html>
