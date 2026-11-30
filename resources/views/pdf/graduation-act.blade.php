<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Acta de Graduación {{ $graduation->act_number }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 28px; line-height: 1.45; }
    .header { text-align: center; border-bottom: 3px solid #107050; padding-bottom: 12px; margin-bottom: 16px; }
    .title { font-size: 16px; font-weight: bold; color: #107050; }
    .meta-table, .roster-table { width: 100%; border-collapse: collapse; margin-top: 12px; }
    .meta-table th, .meta-table td, .roster-table th, .roster-table td { border: 1px solid #cbd5e1; padding: 6px 7px; }
    .meta-table th { background: #f1f5f9; width: 26%; text-align: left; }
    .roster-table th { background: #107050; color: #ffffff; text-align: left; font-size: 10px; }
    .roster-table td { font-size: 10px; vertical-align: top; }
    .muted { color: #64748b; font-size: 9px; }
</style>
</head>
<body>
    @php
        $items = isset($actGraduations) && $actGraduations->isNotEmpty() ? $actGraduations : collect([$graduation]);
        $first = $items->first();
        $course = $first->enrollment?->edition?->course;
        $edition = $first->enrollment?->edition;
        $tomos = $items->pluck('tomo')->unique()->implode(', ');
        $folios = $items->pluck('folio')->unique()->implode(', ');
        $asientos = $items->pluck('asiento')->unique()->values();
        $asientosLabel = $asientos->count() > 1 ? ($asientos->first().' al '.$asientos->last()) : ($asientos->first() ?? $graduation->asiento);
    @endphp

    <div class="header">
        @if(!empty($logoDataUri))
            <img src="{{ $logoDataUri }}" alt="SURÍ" style="height:64px; margin-bottom:6px;"><br>
        @endif
        <div class="title">{{ $settings->institution_name }}</div>
        <div style="font-weight:bold; margin-top:2px;">ACTA OFICIAL DE GRADUACIÓN POR CURSO N.° {{ $graduation->act_number }}</div>
        <div style="font-size:10px; color:#475569; margin-top:2px;">
            Libro Oficial: Tomo {{ $tomos }} · Folio {{ $folios }} · Asiento(s) {{ $asientosLabel }}
        </div>
    </div>

    <p>
        En {{ $settings->country }}, al ser el día <strong>{{ $first->graduation_date?->format('d/m/Y') }}</strong>,
        reunida la Dirección General y la Coordinación Académica de <strong>{{ $settings->institution_name }}</strong>,
        se levanta la presente <strong>Acta Oficial de Graduación del Curso</strong> dejando constancia formal de la aprobación
        y otorgamiento de título a {{ $items->count() === 1 ? 'la siguiente graduada' : 'las siguientes '.$items->count().' graduadas' }}:
    </p>

    <table class="meta-table">
        <tr>
            <th>Programa / Curso</th>
            <td><strong>{{ $course?->name ?? '—' }}</strong> @if($course?->program_type_label) ({{ $course->program_type_label }}) @endif</td>
        </tr>
        <tr>
            <th>Cohorte / Edición</th>
            <td>{{ $edition?->name ?? '—' }} @if($edition?->code) [{{ $edition->code }}] @endif</td>
        </tr>
        <tr>
            <th>Total de Graduadas en esta Acta</th>
            <td><strong>{{ $items->count() }}</strong></td>
        </tr>
        <tr>
            <th>Registro en Libro Oficial</th>
            <td>Tomo {{ $tomos }} · Folio {{ $folios }} · Asiento(s) {{ $asientosLabel }}</td>
        </tr>
    </table>

    <table class="roster-table">
        <thead>
            <tr>
                <th style="width:12%;">Tomo / Folio / Asiento</th>
                <th style="width:24%;">Graduada</th>
                <th style="width:14%;">Identificación</th>
                <th style="width:10%;">Nota / 100</th>
                <th style="width:9%;">Asist.</th>
                <th style="width:17%;">Solvencia</th>
                <th style="width:14%;">Código QR</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $g)
                <tr>
                    <td><strong>T:{{ $g->tomo }}</strong> · F:{{ $g->folio }}<br>A: <strong>{{ $g->asiento }}</strong></td>
                    <td>
                        <strong>{{ $g->student?->full_name }}</strong>
                        @if($g->is_academic_excellence)
                            <br><span style="color:#b45309; font-weight:bold; font-size:9px;">★ Excelencia Académica (Mejor Promedio)</span>
                        @endif
                        <br><span class="muted">{{ $g->enrollment?->enrollment_code }}</span>
                    </td>
                    <td>{{ $g->student?->identification_number }}</td>
                    <td><strong>{{ number_format((float) $g->final_grade, 1) }}</strong> / 100</td>
                    <td>{{ number_format((float) $g->attendance_percent, 0) }}%</td>
                    <td>
                        @if($g->is_financially_solvent)
                            Solvente
                        @elseif($g->solvency_exception_authorized)
                            Excepción ({{ $g->solvencyExceptionAuthorizer?->name ?? 'Dirección' }})
                            @if($g->solvency_exception_reason)
                                <br><span class="muted">{{ $g->solvency_exception_reason }}</span>
                            @endif
                        @else
                            No requerida
                        @endif
                    </td>
                    <td class="muted" style="word-break:break-all;">{{ $g->verification_token }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @php
        $director = $directorSignatory ?? $settings->resolveDirectorSignatory();
        $coordinator = $coordinatorSignatory ?? $settings->resolveCoordinatorSignatory($course ?? null);
    @endphp
    <table style="margin-top:38px; border:none; width:100%;">
        <tr>
            <td style="border:none; text-align:center; width:50%; padding-top:26px;">
                <div style="border-top:1px solid #334155; width:80%; margin:0 auto 4px auto;"></div>
                <strong>{{ $director['name'] }}</strong><br>{{ $director['title'] }}
            </td>
            <td style="border:none; text-align:center; width:50%; padding-top:26px;">
                <div style="border-top:1px solid #334155; width:80%; margin:0 auto 4px auto;"></div>
                <strong>{{ $coordinator['name'] }}</strong><br>{{ $coordinator['title'] }}
            </td>
        </tr>
    </table>
</body>
</html>
