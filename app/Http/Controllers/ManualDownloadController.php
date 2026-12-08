<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Services\ManualExportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ManualDownloadController extends Controller
{
    public function downloadPdf(Request $request, string $slug, ManualExportService $service): Response
    {
        $manual = $service->findBySlug($slug);
        abort_if($manual === null, 404, 'Manual no encontrado.');
        abort_unless($service->canUserAccess($request->user(), $manual), 403);

        $filename = $manual['filename_base'].'.pdf';
        $pdfBinary = $service->renderPdfBinary($manual);

        AuditService::log('documents.manual_downloaded', 'documentos', null, null, [
            'manual_code' => $manual['code'],
            'slug' => $manual['slug'],
            'format' => $request->query('vista') === 'html' ? 'pdf_preview' : 'pdf',
        ]);

        if ($request->query('vista') === 'html') {
            $viewData = array_merge($service->buildPdfViewData($manual), ['isHtmlPreview' => true]);
            $html = view('pdf.manual', $viewData)->render();
            $pdfDataUri = 'data:application/pdf;base64,'.base64_encode($pdfBinary);
            $docxBinary = $service->buildDocxBinary($manual);
            $docxDataUri = 'data:application/vnd.openxmlformats-officedocument.wordprocessingml.document;base64,'.base64_encode($docxBinary);
            $safeFilename = e($filename);
            $safeDocxFilename = e($manual['filename_base'].'.docx');

            $toolbar = <<<HTML
<style>
    @media print { .cecap-doc-toolbar { display: none !important; } }
    body { max-width: 920px; margin: 18px auto !important; padding: 0 18px 36px 18px; }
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
    .cecap-doc-btn-word { background: #1d4ed8; color: #ffffff; border-color: #93c5fd; }
    .cecap-doc-btn-secondary { background: #ffffff; color: #0F4C4C; border-color: #ffffff; }
</style>
<div class="cecap-doc-toolbar">
    <div><strong>Manual Oficial EMGB Campus v3.0</strong> · {$safeFilename}</div>
    <div class="cecap-doc-toolbar-actions">
        <button type="button" id="cecap-doc-print-btn" class="cecap-doc-btn cecap-doc-btn-secondary">Imprimir</button>
        <a href="{$pdfDataUri}" download="{$safeFilename}" class="cecap-doc-btn cecap-doc-btn-primary">Descargar PDF</a>
        <a href="{$docxDataUri}" download="{$safeDocxFilename}" class="cecap-doc-btn cecap-doc-btn-word">Word Editable (.docx)</a>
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

        $disposition = $request->boolean('descargar') ? 'attachment' : 'inline';

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('%s; filename="%s"', $disposition, $filename),
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function downloadDocx(Request $request, string $slug, ManualExportService $service): Response
    {
        $manual = $service->findBySlug($slug);
        abort_if($manual === null, 404, 'Manual no encontrado.');
        abort_unless($service->canUserAccess($request->user(), $manual), 403);

        $filename = $manual['filename_base'].'.docx';
        $docxBinary = $service->buildDocxBinary($manual);

        AuditService::log('documents.manual_downloaded', 'documentos', null, null, [
            'manual_code' => $manual['code'],
            'slug' => $manual['slug'],
            'format' => 'docx',
        ]);

        return response($docxBinary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function downloadZip(Request $request, ManualExportService $service): Response
    {
        $user = $request->user();
        abort_unless($user->hasEffectivePermission('documentos.view'), 403);
        @set_time_limit(180);

        $isStudent = $service->isStudentOnly($user);
        $filename = $isStudent
            ? 'EMGB_Campus_Manual_Alumnas_PDF_y_Word_v3.zip'
            : 'EMGB_Campus_Manuales_Oficiales_PDF_y_Word_v3.zip';

        $zipBinary = $service->buildAllZipBinary($user);

        AuditService::log('documents.manual_zip_downloaded', 'documentos', null, null, [
            'scope' => $isStudent ? 'student' : 'all_10_manuals',
            'filename' => $filename,
        ]);

        return response($zipBinary, 200, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
