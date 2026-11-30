<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Diplomas del Curso {{ $graduation->act_number }}</title>
<style>
    @page { size: letter landscape; margin: 16px; }
    body { font-family: DejaVu Sans, sans-serif; color: #0f172a; margin: 0; }
    .diploma-page { position: relative; page-break-after: always; page-break-inside: avoid; }
    .diploma-page:last-child { page-break-after: auto; }
    .bg-img { position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; }
    .outer { padding: 12px; }
    .inner { padding: 18px 28px; text-align: center; }
    .inst { font-size: 15px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; }
    .sub { font-size: 10px; color: #475569; margin-top: 2px; }
    .ribbon { display: inline-block; color: #ffffff; font-size: 10px; font-weight: bold; letter-spacing: 1.5px; padding: 4px 16px; border-radius: 999px; margin-top: 8px; text-transform: uppercase; }
    .heading { font-size: 24px; font-weight: bold; margin: 8px 0 5px 0; }
    .recipient { font-size: 22px; font-weight: bold; color: #0f172a; margin: 6px 0; display: inline-block; padding-bottom: 3px; }
    .body-text { font-size: 11.5px; line-height: 1.5; max-width: 780px; margin: 8px auto; color: #334155; }
    .score-pill { display: inline-block; background: #f4faf2; font-size: 10.5px; font-weight: bold; padding: 4px 14px; border-radius: 8px; margin-top: 4px; }
    .footer-table { width: 100%; border-collapse: collapse; margin-top: 16px; page-break-inside: avoid; }
    .footer-table td { vertical-align: bottom; text-align: center; }
    .sig-line { border-top: 1px solid #334155; width: 200px; margin: 0 auto 4px auto; }
    .qr-box { text-align: right; font-size: 8.5px; color: #475569; }
</style>
</head>
<body>
@foreach($pages as $page)
    @php
        $isExc = $page['kind'] === 'excelencia';
        $grad = $page['graduation'];
        $template = $page['template'];
        $bgUri = $page['templateBackgroundDataUri'];
        $course = $grad->enrollment?->edition?->course;
        $edition = $grad->enrollment?->edition;

        $primary = ($template && (! $isExc || $template->template_type === 'excelencia') && $template->primary_color)
            ? $template->primary_color
            : '#107050';
        $accent = ($template && (! $isExc || $template->template_type === 'excelencia') && $template->accent_color)
            ? $template->accent_color
            : '#68A040';
        $lime = '#9ECA3B';

        if ($isExc) {
            $headerTitle = ($template && $template->template_type === 'excelencia' && $template->header_title)
                ? $template->header_title
                : 'Diploma de Excelencia Académica';
            $rawBody = ($template && $template->template_type === 'excelencia' && filled($template->body_template))
                ? $template->body_template
                : 'CeCap — SURÍ Proyecto Educativo otorga la presente distinción honorífica a {{student_name}} ({{student_id}}) por haber alcanzado el Mejor Promedio del curso "{{course_name}}" con una calificación sobresaliente de {{final_grade}} / 100.';
        } else {
            $headerTitle = $template?->header_title ?: 'Certificado Oficial de Aprovechamiento';
            $rawBody = $template?->body_template ?: 'Hace constar que {{student_name}} ({{student_id}}) aprobó satisfactoriamente "{{course_name}}".';
        }

        $renderedBody = strtr($rawBody, [
            '{{student_name}}' => $grad->student?->full_name ?? '',
            '{{student_id}}' => $grad->student?->identification_number ?? '',
            '{{course_name}}' => $course?->name ?? '',
            '{{program_type}}' => $course?->program_type_label ?? '',
            '{{duration_hours}}' => (string) ($course?->duration_hours ?? 0),
            '{{final_grade}}' => number_format((float) $grad->final_grade, 2),
        ]);

        $director = $page['directorSignatory'];
        $coordinator = $page['coordinatorSignatory'];
        $genericDir = ['', 'Dirección General CeCap', 'Dirección General'];
        $genericCoord = ['', 'Coordinación Académica'];
        $sig1Name = ($template?->signatory_one_name && ! in_array(trim($template->signatory_one_name), $genericDir, true))
            ? $template->signatory_one_name
            : $director['name'];
        $sig1Title = ($template?->signatory_one_name && ! in_array(trim($template->signatory_one_name), $genericDir, true))
            ? ($template->signatory_one_title ?: $director['title'])
            : $director['title'];
        $sig2Name = ($template?->signatory_two_name && ! in_array(trim($template->signatory_two_name), $genericCoord, true))
            ? $template->signatory_two_name
            : $coordinator['name'];
        $sig2Title = ($template?->signatory_two_name && ! in_array(trim($template->signatory_two_name), $genericCoord, true))
            ? ($template->signatory_two_title ?: $coordinator['title'])
            : $coordinator['title'];
    @endphp

    <div class="diploma-page">
        @if(!empty($bgUri))
            <img src="{{ $bgUri }}" alt="" class="bg-img">
        @endif
        <div class="outer" style="border: 8px double {{ $primary }}; background: {{ !empty($bgUri) ? 'rgba(255,255,255,0.82)' : ($isExc ? '#f4faf2' : 'transparent') }};">
            <div class="inner" style="border: {{ $isExc ? '3px' : '2px' }} solid {{ $accent }}; background: {{ !empty($bgUri) ? 'rgba(255,255,255,0.88)' : '#ffffff' }};">
                @if(!empty($logoDataUri))
                    <img src="{{ $logoDataUri }}" alt="SURÍ Proyecto Educativo" style="height:{{ $isExc ? '66px' : '74px' }}; margin-bottom:4px;"><br>
                @endif
                <div class="inst" style="color: {{ $primary }};">{{ $settings->institution_name }}</div>
                <div class="sub">{{ $settings->country }} · Cédula Jurídica {{ $settings->legal_id }}</div>

                @if($isExc)
                    <div class="ribbon" style="background: {{ $primary }}; border-bottom: 3px solid {{ $lime }};">★ Mención Honorífica — Mejor Promedio del Curso ★</div>
                @endif

                <div class="heading" style="color: {{ $accent }};">{{ $headerTitle }}</div>

                <div style="font-size:11.5px; color:#64748b;">{{ $isExc ? 'OTORGADO CON HONORES A' : 'OTORGADO A' }}</div>
                <div class="recipient" style="border-bottom: 2.5px solid {{ $isExc ? $lime : $accent }};">{{ $grad->student?->full_name }}</div>

                <p class="body-text">{{ $renderedBody }}</p>

                @if($isExc)
                    <div class="score-pill" style="border: 1.5px solid {{ $accent }}; color: {{ $primary }};">
                        Promedio Sobresaliente: {{ number_format((float) $grad->final_grade, 2) }} / 100
                        @if($edition?->name) · Cohorte {{ $edition->name }} @endif
                    </div>
                @endif

                <div style="font-size:10px; color:#475569; margin-top:8px;">
                    Acta N.° <strong>{{ $grad->act_number }}</strong> ·
                    Tomo <strong>{{ $grad->tomo }}</strong> ·
                    Folio <strong>{{ $grad->folio }}</strong> ·
                    Asiento <strong>{{ $grad->asiento }}</strong> ·
                    Fecha: <strong>{{ $grad->graduation_date?->format('d/m/Y') }}</strong>
                </div>

                <table class="footer-table">
                    <tr>
                        <td style="width:36%;">
                            <div class="sig-line"></div>
                            <strong>{{ $sig1Name }}</strong><br>
                            <span style="font-size:10px; color:#475569;">{{ $sig1Title }}</span>
                        </td>
                        <td style="width:36%;">
                            <div class="sig-line"></div>
                            <strong>{{ $sig2Name }}</strong><br>
                            <span style="font-size:10px; color:#475569;">{{ $sig2Title }}</span>
                        </td>
                        <td class="qr-box" style="width:28%;">
                            <img src="{{ $page['qrDataUri'] }}" alt="QR Verificación" style="width:88px; height:88px;"><br>
                            <strong>Verificación Oficial QR</strong><br>
                            {{ $page['verifyUrl'] }}
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
@endforeach
</body>
</html>
