@php
    $primary = ($template && $template->template_type === 'excelencia' && $template->primary_color) ? $template->primary_color : '#107050';
    $accent = ($template && $template->template_type === 'excelencia' && $template->accent_color) ? $template->accent_color : '#68A040';
    $lime = '#9ECA3B';
    $course = $graduation->enrollment?->edition?->course;
    $edition = $graduation->enrollment?->edition;
    $headerTitle = ($template && $template->template_type === 'excelencia' && $template->header_title)
        ? $template->header_title
        : 'Diploma de Excelencia Académica';
    $defaultBody = 'CeCap — SURÍ Proyecto Educativo otorga la presente distinción honorífica a {{student_name}} ({{student_id}}) por haber alcanzado el Mejor Promedio del curso "{{course_name}}" con una calificación sobresaliente de {{final_grade}} / 100.';
    $body = ($template && $template->template_type === 'excelencia' && filled($template->body_template))
        ? $template->body_template
        : $defaultBody;
    $renderedBody = strtr($body, [
        '{{student_name}}' => $graduation->student?->full_name ?? '',
        '{{student_id}}' => $graduation->student?->identification_number ?? '',
        '{{course_name}}' => $course?->name ?? '',
        '{{program_type}}' => $course?->program_type_label ?? '',
        '{{duration_hours}}' => (string) ($course?->duration_hours ?? 0),
        '{{final_grade}}' => number_format((float) $graduation->final_grade, 2),
    ]);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Diploma de Excelencia Académica {{ $graduation->act_number }}</title>
<style>
    @page { size: letter landscape; margin: 18px; }
    body { font-family: DejaVu Sans, sans-serif; color: #0f172a; margin: 0; position: relative; }
    .bg-img { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; }
    .outer { border: 8px double {{ $primary }}; padding: 14px; background: {{ !empty($templateBackgroundDataUri) ? 'rgba(255,255,255,0.82)' : '#f4faf2' }}; }
    .inner { border: 3px solid {{ $accent }}; padding: 20px 32px; text-align: center; background: {{ !empty($templateBackgroundDataUri) ? 'rgba(255,255,255,0.88)' : '#ffffff' }}; }
    .inst { font-size: 15px; font-weight: bold; color: {{ $primary }}; letter-spacing: 1px; text-transform: uppercase; }
    .sub { font-size: 10px; color: #475569; margin-top: 2px; }
    .ribbon { display: inline-block; background: {{ $primary }}; border-bottom: 3px solid {{ $lime }}; color: #ffffff; font-size: 10.5px; font-weight: bold; letter-spacing: 1.5px; padding: 5px 18px; border-radius: 999px; margin-top: 10px; text-transform: uppercase; }
    .heading { font-size: 26px; font-weight: bold; color: {{ $accent }}; margin: 10px 0 6px 0; }
    .recipient { font-size: 24px; font-weight: bold; color: #0f172a; margin: 8px 0; border-bottom: 2.5px solid {{ $lime }}; display: inline-block; padding-bottom: 4px; }
    .body-text { font-size: 12.5px; line-height: 1.6; max-width: 780px; margin: 10px auto; color: #334155; }
    .score-pill { display: inline-block; background: #f4faf2; border: 1.5px solid {{ $accent }}; color: {{ $primary }}; font-size: 11px; font-weight: bold; padding: 4px 14px; border-radius: 8px; margin-top: 4px; }
    .footer-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
    .footer-table td { vertical-align: bottom; text-align: center; }
    .sig-line { border-top: 1px solid #334155; width: 200px; margin: 0 auto 4px auto; }
    .qr-box { text-align: right; font-size: 8.5px; color: #475569; }
</style>
</head>
<body>
@if(!empty($templateBackgroundDataUri))
    <img src="{{ $templateBackgroundDataUri }}" alt="" class="bg-img">
@endif
<div class="outer">
    <div class="inner">
        @if(!empty($logoDataUri))
            <img src="{{ $logoDataUri }}" alt="SURÍ Proyecto Educativo" style="height:68px; margin-bottom:4px;"><br>
        @endif
        <div class="inst">{{ $settings->institution_name }}</div>
        <div class="sub">{{ $settings->country }} · Cédula Jurídica {{ $settings->legal_id }}</div>

        <div class="ribbon">★ Mención Honorífica — Mejor Promedio del Curso ★</div>
        <div class="heading">{{ $headerTitle }}</div>

        <div style="font-size:11.5px; color:#64748b;">OTORGADO CON HONORES A</div>
        <div class="recipient">{{ $graduation->student?->full_name }}</div>

        <p class="body-text">{{ $renderedBody }}</p>

        <div class="score-pill">
            Promedio Sobresaliente: {{ number_format((float) $graduation->final_grade, 2) }} / 100
            @if($edition?->name) · Cohorte {{ $edition->name }} @endif
        </div>

        <div style="font-size:10px; color:#475569; margin-top:8px;">
            Acta del Curso N.° <strong>{{ $graduation->act_number }}</strong> ·
            Tomo <strong>{{ $graduation->tomo }}</strong> ·
            Folio <strong>{{ $graduation->folio }}</strong> ·
            Asiento <strong>{{ $graduation->asiento }}</strong> ·
            Fecha: <strong>{{ $graduation->graduation_date?->format('d/m/Y') }}</strong>
        </div>

        @php
            $director = $directorSignatory ?? $settings->resolveDirectorSignatory();
            $coordinator = $coordinatorSignatory ?? $settings->resolveCoordinatorSignatory($course ?? null);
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
                    <img src="{{ $qrDataUri }}" alt="QR Verificación" style="width:88px; height:88px;"><br>
                    <strong>Verificación Oficial QR</strong><br>
                    {{ $verifyUrl }}
                </td>
            </tr>
        </table>
    </div>
</div>
</body>
</html>
