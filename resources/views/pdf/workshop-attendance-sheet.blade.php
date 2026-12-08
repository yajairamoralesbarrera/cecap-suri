<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Lista de Asistencia — {{ $workshop->code }}</title>
<style>
    @page { size: letter portrait; margin: 22px 26px; }
    body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 10.5px; margin: 0; }
    .header { width: 100%; border-collapse: collapse; border-bottom: 2px solid #0F4C4C; padding-bottom: 8px; margin-bottom: 12px; }
    .header td { vertical-align: middle; }
    .inst { font-size: 14px; font-weight: bold; color: #0F4C4C; }
    .sub { font-size: 9px; color: #475569; }
    .title { font-size: 13px; font-weight: bold; text-transform: uppercase; color: #107050; margin: 8px 0 6px 0; }
    .meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; background: #f8fafc; border: 1px solid #cbd5e1; }
    .meta td { padding: 5px 8px; font-size: 9.5px; border: 1px solid #e2e8f0; }
    .kpi { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    .kpi td { border: 1px solid #cbd5e1; padding: 6px; text-align: center; background: #ffffff; }
    .kpi-num { font-size: 13px; font-weight: bold; color: #0F4C4C; }
    .kpi-lbl { font-size: 8.5px; color: #475569; text-transform: uppercase; }
    table.list { width: 100%; border-collapse: collapse; }
    table.list th { background: #0F4C4C; color: #ffffff; padding: 6px 6px; text-align: left; font-size: 9px; text-transform: uppercase; }
    table.list td { border: 1px solid #cbd5e1; padding: 6px 6px; font-size: 9.5px; vertical-align: middle; }
    .badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 8.5px; font-weight: bold; }
    .b-asistio { background: #d1fae5; color: #065f46; }
    .b-ausente { background: #ffe4e6; color: #9f1239; }
    .b-inscrita { background: #f1f5f9; color: #334155; }
    .note { margin-top: 10px; font-size: 8.8px; color: #475569; border-left: 3px solid #107050; padding-left: 8px; }
    .sigs { width: 100%; border-collapse: collapse; margin-top: 32px; }
    .sigs td { text-align: center; width: 50%; vertical-align: bottom; }
    .sig-line { border-top: 1px solid #334155; width: 210px; margin: 0 auto 4px auto; }
</style>
</head>
<body>
<table class="header">
    <tr>
        <td style="width: 72px;">
            @if(!empty($logoDataUri))
                <img src="{{ $logoDataUri }}" alt="Logo" style="height: 56px;">
            @endif
        </td>
        <td>
            <div class="inst">{{ $settings->institution_name }}</div>
            <div class="sub">{{ $settings->country }} · Cédula Jurídica {{ $settings->legal_id }}</div>
            <div class="title">Lista Oficial de Asistencia — {{ $workshopTypeLabel }}</div>
        </td>
        <td style="text-align: right; font-size: 9px; color: #475569;">
            <strong>Código:</strong> {{ $workshop->code }}<br>
            <strong>Emitido:</strong> {{ now()->format('d/m/Y H:i') }}
        </td>
    </tr>
</table>

<table class="meta">
    <tr>
        <td colspan="2"><strong>Actividad / Taller:</strong> {{ $workshop->title }}</td>
        <td><strong>Fecha:</strong> {{ $workshop->event_date?->format('d/m/Y') }}</td>
    </tr>
    <tr>
        <td><strong>Facilitadora:</strong> {{ $workshop->facilitator_name }}</td>
        <td><strong>Horario:</strong> {{ $workshop->start_time }} – {{ $workshop->end_time }}@if($durationHours > 0) ({{ number_format($durationHours, 1) }} h)@endif</td>
        <td><strong>Lugar:</strong> {{ $workshop->location ?: 'Sede CeCap' }}</td>
    </tr>
</table>

<table class="kpi">
    <tr>
        <td>
            <div class="kpi-num">{{ $totals['registered'] }}</div>
            <div class="kpi-lbl">Inscritas Totales</div>
        </td>
        <td>
            <div class="kpi-num" style="color: #065f46;">{{ $totals['attended'] }}</div>
            <div class="kpi-lbl">Asistentes Confirmadas (Elegibles Certificado)</div>
        </td>
        <td>
            <div class="kpi-num" style="color: #9f1239;">{{ $totals['absent'] }}</div>
            <div class="kpi-lbl">Ausentes</div>
        </td>
        <td>
            <div class="kpi-num" style="color: #475569;">{{ $totals['pending'] }}</div>
            <div class="kpi-lbl">Pendientes de Marcar</div>
        </td>
    </tr>
</table>

<table class="list">
    <thead>
        <tr>
            <th style="width: 26px;">#</th>
            <th>Nombre Completo</th>
            <th style="width: 105px;">Identificación</th>
            <th style="width: 90px;">Asistencia</th>
            <th style="width: 110px;">Certificado</th>
            <th style="width: 130px;">Firma Presencial</th>
        </tr>
    </thead>
    <tbody>
        @forelse($participants as $idx => $p)
            <tr>
                <td>{{ $idx + 1 }}</td>
                <td><strong>{{ $p->participant_name }}</strong></td>
                <td>{{ $p->identification_number ?: '—' }}</td>
                <td>
                    @if($p->attendance_status === 'asistio')
                        <span class="badge b-asistio">Asistió</span>
                    @elseif($p->attendance_status === 'ausente')
                        <span class="badge b-ausente">Ausente</span>
                    @else
                        <span class="badge b-inscrita">Inscrita</span>
                    @endif
                </td>
                <td style="font-size: 8.5px;">
                    @if($p->isAttended())
                        {{ $p->certificate_code ?: 'Elegible' }}
                    @else
                        No aplica
                    @endif
                </td>
                <td style="height: 20px;"></td>
            </tr>
        @empty
            <tr>
                <td colspan="6" style="text-align: center; color: #64748b; padding: 14px;">Sin personas inscritas en este taller.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="note">
    <strong>Política institucional de certificación:</strong> Los certificados de participación se emiten única y exclusivamente a las personas cuya asistencia efectiva quede confirmada en estado <strong>Asistió</strong>. Las personas únicamente inscritas o marcadas como ausentes no reciben certificado.
</div>

<table class="sigs">
    <tr>
        <td>
            <div class="sig-line"></div>
            <strong>{{ $workshop->facilitator_name }}</strong><br>
            <span style="font-size: 9px; color: #475569;">Facilitadora del Taller</span>
        </td>
        <td>
            <div class="sig-line"></div>
            <strong>{{ $directorSignatory['name'] }}</strong><br>
            <span style="font-size: 9px; color: #475569;">{{ $directorSignatory['title'] }}</span>
        </td>
    </tr>
</table>
</body>
</html>
