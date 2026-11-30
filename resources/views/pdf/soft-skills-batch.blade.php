<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Cartas de Habilidades Blandas — {{ $edition->code }}</title>
<style>
    @page { size: letter portrait; margin: 26px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; margin: 0; line-height: 1.45; }
    .letter-page { page-break-after: always; }
    .letter-page:last-child { page-break-after: auto; }
    .header { text-align: center; border-bottom: 3px solid #107050; padding-bottom: 10px; margin-bottom: 14px; }
    .title { font-size: 15.5px; font-weight: bold; color: #107050; }
    .doc-title { font-size: 13px; font-weight: bold; margin-top: 6px; text-transform: uppercase; color: #68A040; }
    .date-line { text-align: right; font-size: 10px; color: #475569; margin-bottom: 10px; }
    .summary-box { background: #f0fdf4; border: 1px solid #86efac; border-radius: 6px; padding: 8px 10px; margin: 10px 0; font-size: 10px; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; margin-bottom: 12px; }
    th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; font-size: 9.5px; }
    th { background: #107050; color: #fff; }
    .section-title { font-size: 11px; font-weight: bold; color: #107050; margin-top: 12px; margin-bottom: 4px; text-transform: uppercase; }
    .sig-table { width: 100%; border: none; margin-top: 32px; page-break-inside: avoid; }
    .sig-table td { border: none; text-align: center; width: 50%; vertical-align: top; padding-top: 26px; }
    .sig-line { border-top: 1px solid #334155; width: 82%; margin: 0 auto 5px auto; }
</style>
</head>
<body>
@foreach($letters as $item)
    @php
        $student = $item['student'];
        $eval = $item['softSkillsEval'];
        $director = $directorSignatory ?? $settings->resolveDirectorSignatory();
        $academicCoordinator = $academicCoordinatorSignatory ?? $settings->resolveAcademicCoordinatorSignatory();
    @endphp
    <div class="letter-page">
        <div class="header">
            @if(!empty($logoDataUri))
                <img src="{{ $logoDataUri }}" alt="SURÍ" style="height:64px; margin-bottom:6px;"><br>
            @endif
            <div class="title">{{ $settings->institution_name }}</div>
            <div style="font-size:10px; color:#475569;">{{ $settings->address }} · {{ $settings->country }} · Tel: {{ $settings->phone }}</div>
            <div class="doc-title">Carta Oficial de Habilidades Blandas Cursadas</div>
        </div>

        <div class="date-line">
            {{ $settings->country }}, {{ now()->format('d/m/Y') }}
        </div>

        <p><strong>A quien corresponda:</strong></p>

        <p>
            Por medio de la presente, <strong>{{ $settings->institution_name }}</strong> hace constar que
            <strong>{{ $student->full_name }}</strong>, portadora del documento de identificación
            <strong>{{ $student->identification_number }}</strong> (código institucional <strong>{{ $student->student_code }}</strong>)@if(!empty($course)), estudiante del programa <strong>{{ $course->name }}</strong>@if(!empty($edition?->name)) ({{ $edition->name }})@endif @endif,
            cumplió satisfactoriamente con el requisito institucional de asistencia en nuestro programa formativo de
            <strong>Habilidades Blandas</strong>, habiendo cursado los siguientes talleres, sesiones y competencias transversales:
        </p>

        <div class="summary-box">
            <strong>Verificación de Asistencia en Habilidades Blandas:</strong>
            @if($eval['total_sessions'] > 0)
                <strong>{{ number_format((float) $eval['attendance_percent'], 1) }}%</strong>
                ({{ $eval['attended_sessions'] }} de {{ $eval['total_sessions'] }} sesiones cursadas · Mínimo institucional requerido: {{ number_format((float) $eval['min_attendance'], 0) }}%).
            @else
                Historial permanente de competencias transversales verificado ({{ $eval['records']->count() }} evaluación(es) registradas).
            @endif
        </div>

        @if($eval['attended_workshops']->isNotEmpty())
            <div class="section-title">Talleres y Sesiones de Habilidades Blandas Cursadas ({{ $eval['attended_workshops']->count() }})</div>
            <table>
                <thead>
                    <tr>
                        <th style="width:18%;">Fecha / Semana</th>
                        <th style="width:44%;">Habilidad Blanda / Tema Cursado</th>
                        <th style="width:16%;">Estado</th>
                        <th style="width:22%;">Observaciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($eval['attended_workshops'] as $att)
                        <tr>
                            <td>{{ $att->attended_date?->format('d/m/Y') ?? $att->week?->week_start_date?->format('d/m/Y') ?? '—' }}</td>
                            <td><strong>{{ $att->week?->label ?: ('Sesión '.$att->week?->range_label) }}</strong></td>
                            <td>{{ $att->status_label }}</td>
                            <td>{{ $att->notes ?: ($att->schedule_notes ?: '—') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if($eval['records']->isNotEmpty())
            <div class="section-title">Evaluaciones de Competencias en Habilidades Blandas ({{ $eval['records']->count() }})</div>
            <table>
                <thead>
                    <tr>
                        <th style="width:14%;">Fecha</th>
                        <th style="width:28%;">Habilidad Blanda</th>
                        <th style="width:18%;">Nivel Alcanzado</th>
                        <th style="width:20%;">Curso Asociado</th>
                        <th style="width:20%;">Observaciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($eval['records'] as $skill)
                        <tr>
                            <td>{{ $skill->evaluated_on?->format('d/m/Y') }}</td>
                            <td><strong>{{ $skill->skill_name }}</strong></td>
                            <td>{{ ucfirst(str_replace('_', ' ', $skill->level)) }}{{ $skill->score ? ' ('.$skill->score.'/100)' : '' }}</td>
                            <td>{{ $skill->enrollment?->edition?->course?->name ?? 'Seguimiento transversal' }}</td>
                            <td>{{ $skill->observations ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <p style="margin-top:14px;">
            Se extiende la presente carta a solicitud de la interesada para los fines académicos y laborales que estime convenientes.
        </p>

        <table class="sig-table">
            <tr>
                <td>
                    <div class="sig-line"></div>
                    <strong>{{ $director['name'] }}</strong><br>
                    <span style="font-size:10px; color:#475569;">{{ $director['title'] }}</span>
                </td>
                <td>
                    <div class="sig-line"></div>
                    <strong>{{ $academicCoordinator['name'] }}</strong><br>
                    <span style="font-size:10px; color:#475569;">{{ $academicCoordinator['title'] }}</span>
                </td>
            </tr>
        </table>
    </div>
@endforeach
</body>
</html>
