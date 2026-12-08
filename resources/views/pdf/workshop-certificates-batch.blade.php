@php
    $primary = '#107050';
    $accent = '#68A040';
    $director = $directorSignatory ?? $settings->resolveDirectorSignatory();
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Certificados de Participación — {{ $workshop->code }}</title>
<style>
    @page { size: letter landscape; margin: 18px; }
    body { font-family: DejaVu Sans, sans-serif; color: #0f172a; margin: 0; }
    .cert-page { page-break-after: always; }
    .cert-page:last-child { page-break-after: auto; }
    .outer { border: 8px double {{ $primary }}; padding: 14px; }
    .inner { border: 2px solid {{ $accent }}; padding: 24px 36px; text-align: center; background: #ffffff; }
    .inst { font-size: 16px; font-weight: bold; color: {{ $primary }}; letter-spacing: 1px; text-transform: uppercase; }
    .sub { font-size: 10px; color: #475569; margin-top: 2px; }
    .heading { font-size: 26px; font-weight: bold; color: {{ $accent }}; margin: 16px 0 8px 0; }
    .recipient { font-size: 24px; font-weight: bold; color: #0f172a; margin: 10px 0 6px 0; border-bottom: 2px solid {{ $accent }}; display: inline-block; padding: 0 12px 4px 12px; }
    .body-text { font-size: 13px; line-height: 1.65; max-width: 780px; margin: 12px auto; color: #334155; }
    .meta-strip { font-size: 10.5px; color: #475569; margin-top: 8px; }
    .footer-table { width: 100%; border-collapse: collapse; margin-top: 34px; }
    .footer-table td { vertical-align: bottom; text-align: center; }
    .sig-line { border-top: 1px solid #334155; width: 220px; margin: 0 auto 4px auto; }
    .code-box { font-size: 9px; color: #475569; margin-top: 18px; border-top: 1px dashed #cbd5e1; padding-top: 8px; }
</style>
</head>
<body>
@foreach($attendees as $participant)
    <div class="cert-page">
        <div class="outer">
            <div class="inner">
                @if(!empty($logoDataUri))
                    <img src="{{ $logoDataUri }}" alt="SURÍ Proyecto Educativo" style="height: 76px; margin-bottom: 6px;"><br>
                @endif
                <div class="inst">{{ $settings->institution_name }}</div>
                <div class="sub">{{ $settings->country }} · Cédula Jurídica {{ $settings->legal_id }}</div>

                <div class="heading">Certificado de Participación</div>

                <div style="font-size: 12px; color: #64748b; letter-spacing: 1px;">OTORGADO A</div>
                <div class="recipient">{{ $participant->participant_name }}</div>
                @if($participant->identification_number)
                    <div style="font-size: 11px; color: #475569;">Identificación: <strong>{{ $participant->identification_number }}</strong></div>
                @endif

                <p class="body-text">
                    Por su asistencia y participación efectiva en {{ mb_strtolower($workshopTypeLabel) }}
                    <strong>«{{ $workshop->title }}»</strong>,
                    impartido el <strong>{{ $workshop->event_date?->translatedFormat('d \d\e F \d\e Y') }}</strong>
                    @if($durationHours > 0)
                        con una duración de <strong>{{ number_format($durationHours, $durationHours == floor($durationHours) ? 0 : 1) }} {{ $durationHours == 1 ? 'hora' : 'horas' }}</strong>
                    @endif
                    en <strong>{{ $workshop->location ?: 'las instalaciones de CeCap SURÍ' }}</strong>.
                </p>

                <div class="meta-strip">
                    Código Actividad: <strong>{{ $workshop->code }}</strong> ·
                    Certificado N.° <strong>{{ $participant->certificate_code }}</strong> ·
                    Asistencia Verificada: <strong>Confirmada</strong>
                </div>

                <table class="footer-table">
                    <tr>
                        <td style="width: 50%;">
                            <div class="sig-line"></div>
                            <strong>{{ $director['name'] }}</strong><br>
                            <span style="font-size: 10px; color: #475569;">{{ $director['title'] }}</span>
                        </td>
                        <td style="width: 50%;">
                            <div class="sig-line"></div>
                            <strong>{{ $workshop->facilitator_name }}</strong><br>
                            <span style="font-size: 10px; color: #475569;">Facilitadora</span>
                        </td>
                    </tr>
                </table>

                <div class="code-box">
                    Documento emitido exclusivamente a asistentes confirmadas en la lista oficial de asistencia · {{ $settings->institution_name }} · Emitido el {{ ($participant->certificate_issued_at ?? now())->format('d/m/Y') }}
                </div>
            </div>
        </div>
    </div>
@endforeach
</body>
</html>
