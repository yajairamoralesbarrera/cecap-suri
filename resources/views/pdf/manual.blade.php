<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>{{ $manual['code'] }} — {{ $manual['title'] }}</title>
<style>
    @page {
        size: letter portrait;
        margin: 18mm 15mm 18mm 15mm;
    }
    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 9.5px;
        line-height: 1.48;
        color: #1e293b;
        margin: 0;
    }
    .pdf-footer {
        position: fixed;
        bottom: -12mm;
        left: 0;
        right: 0;
        height: 10mm;
        border-top: 1px solid #cbd5e1;
        padding-top: 4px;
        font-size: 7.5px;
        color: #64748b;
    }
    .pdf-footer-left { float: left; }
    .pdf-footer-right { float: right; font-weight: bold; color: #0F4C4C; }
    .pdf-footer-right .page-num:after { content: counter(page); }
    .cover-header {
        border: 1.5px solid #107050;
        border-radius: 6px;
        overflow: hidden;
        margin-bottom: 14px;
    }
    .cover-top {
        background: #0F4C4C;
        color: #ffffff;
        padding: 12px 14px;
    }
    .cover-logos-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 8px;
    }
    .cover-logos-table td {
        border: none;
        padding: 0;
        vertical-align: middle;
    }
    .cover-badge {
        display: inline-block;
        background: #107050;
        color: #d1fae5;
        font-size: 8px;
        font-weight: bold;
        padding: 2px 7px;
        border-radius: 3px;
        letter-spacing: 0.4px;
    }
    .cover-title {
        font-size: 15px;
        font-weight: bold;
        color: #ffffff;
        margin: 5px 0 3px 0;
    }
    .cover-meta {
        font-size: 8.5px;
        color: #cbd5e1;
    }
    .cover-copyright {
        background: #F0F8E4;
        border-top: 1px solid #bbf7d0;
        padding: 6px 14px;
        font-size: 8px;
        color: #1e293b;
    }
    .manual-body h1 {
        font-size: 14px;
        color: #0F4C4C;
        border-bottom: 2px solid #107050;
        padding-bottom: 4px;
        margin: 14px 0 8px 0;
        page-break-after: avoid;
    }
    .manual-body h2 {
        font-size: 11.5px;
        color: #107050;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 3px;
        margin: 13px 0 6px 0;
        page-break-after: avoid;
    }
    .manual-body h3 {
        font-size: 10px;
        color: #0F4C4C;
        margin: 10px 0 4px 0;
        page-break-after: avoid;
    }
    .manual-body h4 {
        font-size: 9.5px;
        color: #334155;
        margin: 8px 0 3px 0;
        page-break-after: avoid;
    }
    .manual-body p {
        margin: 0 0 6px 0;
    }
    .manual-body ul, .manual-body ol {
        margin: 3px 0 8px 0;
        padding-left: 18px;
    }
    .manual-body li {
        margin-bottom: 3px;
    }
    .manual-body blockquote {
        margin: 8px 0;
        padding: 7px 10px;
        background: #F0F8E4;
        border-left: 3.5px solid #107050;
        color: #1e293b;
        font-size: 8.8px;
    }
    .manual-body hr {
        border: none;
        border-top: 1px solid #cbd5e1;
        margin: 10px 0;
    }
    .manual-body table {
        width: 100%;
        border-collapse: collapse;
        margin: 8px 0 10px 0;
        font-size: 8.5px;
    }
    .manual-body thead {
        display: table-header-group;
    }
    .manual-body tr {
        page-break-inside: avoid;
    }
    .manual-body th {
        background: #0F4C4C;
        color: #ffffff;
        font-weight: bold;
        text-align: left;
        padding: 5px 6px;
        border: 1px solid #0F4C4C;
    }
    .manual-body td {
        padding: 4.5px 6px;
        border: 1px solid #cbd5e1;
        vertical-align: top;
    }
    .manual-body tbody tr:nth-child(even) td {
        background: #f8fafc;
    }
    .manual-body code {
        font-family: DejaVu Sans Mono, monospace;
        font-size: 8.3px;
        background: #f1f5f9;
        color: #0F4C4C;
        padding: 1px 3px;
        border-radius: 2px;
    }
    .manual-body pre {
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        border-left: 3px solid #0F4C4C;
        padding: 7px 9px;
        margin: 7px 0 9px 0;
        font-family: DejaVu Sans Mono, monospace;
        font-size: 8px;
        line-height: 1.38;
        white-space: pre-wrap;
        word-wrap: break-word;
        page-break-inside: avoid;
    }
    .manual-body pre code {
        background: transparent;
        padding: 0;
        color: #0f172a;
    }
</style>
</head>
<body>
    @if(empty($isHtmlPreview))
        <div class="pdf-footer">
            <span class="pdf-footer-left">EMGB Campus v3.0 · {{ $manual['code'] }} · © 2026 Soluciones EMGB, Ltda. — Todos los derechos reservados.</span>
            <span class="pdf-footer-right">Página <span class="page-num"></span></span>
        </div>
    @endif

    <div class="cover-header">
        <div class="cover-top">
            <table class="cover-logos-table">
                <tr>
                    <td style="width: 30%; text-align: left;">
                        @if(!empty($logoSuriUri))
                            <img src="{{ $logoSuriUri }}" alt="SURÍ" style="height: 36px; background: #ffffff; padding: 3px 6px; border-radius: 4px;">
                        @endif
                    </td>
                    <td style="width: 40%; text-align: center;">
                        @if(!empty($logoEmgbCampusUri))
                            <img src="{{ $logoEmgbCampusUri }}" alt="EMGB Campus" style="height: 34px; background: #ffffff; padding: 4px 10px; border-radius: 4px;">
                        @endif
                    </td>
                    <td style="width: 30%; text-align: right;">
                        @if(!empty($logoEmgbUri))
                            <img src="{{ $logoEmgbUri }}" alt="Soluciones EMGB, Ltda." style="height: 28px; background: #ffffff; padding: 3px 6px; border-radius: 4px;">
                        @endif
                    </td>
                </tr>
            </table>
            <div><span class="cover-badge">{{ $manual['code'] }} · {{ strtoupper($manual['group_label']) }} · VERSIÓN 3.0</span></div>
            <div class="cover-title">{{ $manual['title'] }}</div>
            <div class="cover-meta">{{ $settings->institution_name }} · Dirigido a: {{ $manual['roles_hint'] }} · Generado: {{ $generatedAt }} (CR)</div>
        </div>
        <div class="cover-copyright">
            <strong>Propiedad Intelectual:</strong> © 2026 <strong>Soluciones EMGB, Ltda.</strong> Todos los derechos reservados. <strong>EMGB Campus</strong> — <em>Excelencia, Método, Gestión y Bienestar</em> (Edición CeCap SURÍ, Costa Rica).
        </div>
    </div>

    <div class="manual-body">
        {!! $bodyHtml !!}
    </div>
</body>
</html>
