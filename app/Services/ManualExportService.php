<?php

namespace App\Services;

use App\Models\InstitutionSetting;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class ManualExportService
{
    /**
     * Catálogo oficial de los 10 manuales de EMGB Campus v3.0.
     *
     * @return array<int, array<string, mixed>>
     */
    public function catalog(): array
    {
        return [
            [
                'slug' => 'manual-tecnico',
                'code' => 'MAN-TEC-01',
                'title' => 'Manual Técnico de EMGB Campus v3.0',
                'group' => 'sistema',
                'group_label' => 'Manuales del Sistema',
                'description' => 'Arquitectura Laravel 13 + Livewire 4 + PostgreSQL 16, triggers de integridad, matriz RBAC (8 roles × 42 permisos), MFA parametrizable, servicios de dominio, correo @proyectosuri.org, recuperación dual, IMAS y pruebas.',
                'roles_hint' => 'Exclusivo Super Admin (Soluciones EMGB)',
                'relative_path' => 'docs/01_MANUAL_TECNICO.md',
                'filename_base' => '01_EMGB_Campus_Manual_Tecnico_v3',
                'student_visible' => false,
                'super_admin_only' => true,
            ],
            [
                'slug' => 'manual-despliegue-produccion',
                'code' => 'MAN-DES-02',
                'title' => 'Guía de Despliegue a Producción y Mantenimiento',
                'group' => 'sistema',
                'group_label' => 'Manuales del Sistema',
                'description' => 'Instalación en servidor VPS Ubuntu + Nginx + HTTPS, configuración de correo @proyectosuri.org y SMTP, puesta en marcha Día 1 en SURÍ, backups PostgreSQL y actualizaciones seguras.',
                'roles_hint' => 'Exclusivo Super Admin (Soluciones EMGB)',
                'relative_path' => 'docs/02_GUIA_DESPLIEGUE_Y_MANTENIMIENTO.md',
                'filename_base' => '02_EMGB_Campus_Manual_Despliegue_Produccion_v3',
                'student_visible' => false,
                'super_admin_only' => true,
            ],
            [
                'slug' => 'manual-pruebas-sistema',
                'code' => 'MAN-PRU-03',
                'title' => 'Manual y Plan de Pruebas del Sistema',
                'group' => 'sistema',
                'group_label' => 'Manuales del Sistema',
                'description' => 'Estrategia de pruebas automatizadas (17 suites Pest aisladas en cecap_testing), checklist UAT módulo por módulo, seguridad, MFA, IMAS, finanzas, solvencia en oficina y graduación.',
                'roles_hint' => 'Exclusivo Super Admin (Soluciones EMGB)',
                'relative_path' => 'docs/03_PLAN_DE_PRUEBAS_SISTEMA.md',
                'filename_base' => '03_EMGB_Campus_Manual_Pruebas_Sistema_v3',
                'student_visible' => false,
                'super_admin_only' => true,
            ],
            [
                'slug' => 'manual-general-usuario-modulos',
                'code' => 'MAN-USR-04',
                'title' => 'Manual General de Usuario (Módulo por Módulo)',
                'group' => 'sistema',
                'group_label' => 'Manuales del Sistema',
                'description' => 'Guía operativa paso a paso de los 14 módulos de EMGB Campus: acceso, MFA, inscripción, admisiones, oferta académica, seguimiento, finanzas, IMAS, graduación, personal, documentos y gobierno.',
                'roles_hint' => 'Todos los colaboradores y administración',
                'relative_path' => 'docs/04_MANUAL_GENERAL_DE_USUARIO_POR_MODULO.md',
                'filename_base' => '04_EMGB_Campus_Manual_General_Usuario_Por_Modulo_v3',
                'student_visible' => false,
                'super_admin_only' => false,
            ],
            [
                'slug' => 'manual-superadmin-direccion',
                'code' => 'MAN-ROL-01',
                'title' => 'Manual de Rol: Super Admin y Dirección',
                'group' => 'roles',
                'group_label' => 'Manuales por Rol',
                'description' => 'Gobierno institucional, gestión de usuarios (@proyectosuri.org), MFA parametrizable por rol/usuario, reseteo a clave temporal CeCap1234*, firmante de cartas IMAS, auditoría, Xero y reportería ejecutiva.',
                'roles_hint' => 'Super Admin · Dirección',
                'relative_path' => 'docs/manuales_usuario/01_MANUAL_SUPERADMIN_Y_DIRECCION.md',
                'filename_base' => '05_EMGB_Campus_Manual_Rol_SuperAdmin_y_Direccion_v3',
                'student_visible' => false,
                'super_admin_only' => false,
            ],
            [
                'slug' => 'manual-secretaria-admisiones',
                'code' => 'MAN-ROL-02',
                'title' => 'Manual de Rol: Secretaría y Admisiones (Asistente Administrativo)',
                'group' => 'roles',
                'group_label' => 'Manuales por Rol',
                'description' => 'Registro y aprobación de matrículas, planillas PDF, lista de espera, solvencia en oficina, reseteo de clave a CeCap1234*, cartas IMAS firmadas como Asistente Administrativo y repositorio documental.',
                'roles_hint' => 'Secretaría · Asistente Administrativo',
                'relative_path' => 'docs/manuales_usuario/02_MANUAL_SECRETARIA_Y_ADMISIONES.md',
                'filename_base' => '06_EMGB_Campus_Manual_Rol_Secretaria_y_Admisiones_v3',
                'student_visible' => false,
                'super_admin_only' => false,
            ],
            [
                'slug' => 'manual-administracion-caja',
                'code' => 'MAN-ROL-03',
                'title' => 'Manual de Rol: Administración y Caja',
                'group' => 'roles',
                'group_label' => 'Manuales por Rol',
                'description' => 'Cobros en caja, recibos PDF, pagadores y saldos, Control IMAS (9 rubros, Excel 3 hojas y cartas mensuales), planilla/facturas electrónicas CR, Xero y apoyo de reseteo de contraseña.',
                'roles_hint' => 'Administración y Caja',
                'relative_path' => 'docs/manuales_usuario/03_MANUAL_ADMINISTRACION_Y_CAJA.md',
                'filename_base' => '07_EMGB_Campus_Manual_Rol_Administracion_y_Caja_v3',
                'student_visible' => false,
                'super_admin_only' => false,
            ],
            [
                'slug' => 'manual-coordinacion-academica',
                'code' => 'MAN-ROL-04',
                'title' => 'Manual de Rol: Coordinación Académica y de Categoría',
                'group' => 'roles',
                'group_label' => 'Manuales por Rol',
                'description' => 'Categorías, cursos, ediciones, control anti-choque de horarios, seguimiento de asistencia, graduación al culminar cursos y diplomas QR, gestión completa de Control IMAS (9 rubros, Excel y cartas) y reseteo de clave CeCap1234*.',
                'roles_hint' => 'Coordinación Académica · Coord. Categoría',
                'relative_path' => 'docs/manuales_usuario/04_MANUAL_COORDINACION_ACADEMICA_Y_CATEGORIA.md',
                'filename_base' => '08_EMGB_Campus_Manual_Rol_Coordinacion_Academica_v3',
                'student_visible' => false,
                'super_admin_only' => false,
            ],
            [
                'slug' => 'manual-profesoras-personal',
                'code' => 'MAN-ROL-05',
                'title' => 'Manual de Rol: Profesoras y Personal Docente',
                'group' => 'roles',
                'group_label' => 'Manuales por Rol',
                'description' => 'Primer ingreso con @proyectosuri.org, MFA y correo de recuperación, toma de asistencia desde cualquier dispositivo, asistencia docente, notas, habilidades blandas y Factura Electrónica CR.',
                'roles_hint' => 'Profesoras · Personal Docente',
                'relative_path' => 'docs/manuales_usuario/05_MANUAL_PROFESORAS_Y_PERSONAL.md',
                'filename_base' => '09_EMGB_Campus_Manual_Rol_Profesoras_y_Personal_v3',
                'student_visible' => false,
                'super_admin_only' => false,
            ],
            [
                'slug' => 'manual-alumnas',
                'code' => 'MAN-ROL-06',
                'title' => 'Manual de Rol: Alumnas e Inscripción en Línea',
                'group' => 'roles',
                'group_label' => 'Manuales por Rol',
                'description' => 'Inscripción en línea sin registro, creación de cuenta con correo personal y de recuperación, descarga de planilla, recibos, diplomas con QR y recuperación dual de contraseña.',
                'roles_hint' => 'Alumnas · Postulantes',
                'relative_path' => 'docs/manuales_usuario/06_MANUAL_ALUMNAS_E_INSCRIPCION_EN_LINEA.md',
                'filename_base' => '10_EMGB_Campus_Manual_Rol_Alumnas_y_Portal_v3',
                'student_visible' => true,
                'super_admin_only' => false,
            ],
        ];
    }

    public function isStudentOnly(User $user): bool
    {
        return $user->hasRole('alumna') && ! $user->hasAnyRole([
            'super_admin',
            'direccion',
            'secretaria',
            'administracion_caja',
            'coordinacion_academica',
            'coordinador_categoria',
            'profesora',
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function visibleForUser(User $user): array
    {
        if ($this->isStudentOnly($user)) {
            return array_values(array_filter($this->catalog(), fn (array $m) => (bool) ($m['student_visible'] ?? false)));
        }

        if ($user->isSuperAdmin()) {
            return $this->catalog();
        }

        return array_values(array_filter($this->catalog(), fn (array $m) => ! (bool) ($m['super_admin_only'] ?? false)));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        foreach ($this->catalog() as $item) {
            if ($item['slug'] === $slug) {
                return $item;
            }
        }

        return null;
    }

    public function canUserAccess(User $user, array $manual): bool
    {
        if (! $user->hasEffectivePermission('documentos.view')) {
            return false;
        }

        if ($this->isStudentOnly($user)) {
            return (bool) ($manual['student_visible'] ?? false);
        }

        if ((bool) ($manual['super_admin_only'] ?? false) && ! $user->isSuperAdmin()) {
            return false;
        }

        return true;
    }

    public function readCleanMarkdown(array $manual): string
    {
        $fullPath = base_path($manual['relative_path']);
        if (! is_file($fullPath)) {
            throw new RuntimeException("No se encontró el archivo de manual: {$manual['relative_path']}");
        }

        $raw = (string) file_get_contents($fullPath);
        $raw = str_replace(["\r\n", "\r"], "\n", $raw);

        // Retirar bloque HTML inicial de logotipos (PDF y Word renderizan su propio encabezado oficial)
        $clean = preg_replace('/^\s*<p\b[^>]*align="center"[^>]*>.*?<\/p>\s*/is', '', $raw, 1) ?? $raw;

        return trim($clean);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildPdfViewData(array $manual): array
    {
        $markdown = $this->readCleanMarkdown($manual);
        $bodyHtml = Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        // Limpiar enlaces relativos a archivos .md para que se muestren legibles en PDF
        $bodyHtml = preg_replace('/<a\b[^>]*href="(?:\.\.\/|\.\/)[^"]*"[^>]*>(.*?)<\/a>/i', '<strong>$1</strong>', $bodyHtml) ?? $bodyHtml;

        $settings = InstitutionSetting::current();

        return [
            'manual' => $manual,
            'bodyHtml' => $bodyHtml,
            'settings' => $settings,
            'logoSuriUri' => $settings->logoDataUri(),
            'logoEmgbCampusUri' => $this->imageToDataUri(public_path('images/logo-emgb-campus.png')),
            'generatedAt' => now('America/Costa_Rica')->format('d/m/Y H:i'),
        ];
    }

    public function renderPdfBinary(array $manual): string
    {
        $data = array_merge($this->buildPdfViewData($manual), ['isHtmlPreview' => false]);

        return Pdf::loadView('pdf.manual', $data)
            ->setPaper('letter', 'portrait')
            ->output();
    }

    /**
     * Genera un archivo Microsoft Word (.docx) nativo y 100% editable (Office Open XML)
     * sin dependencias externas, compatible con Word, Google Docs y LibreOffice Writer.
     */
    public function buildDocxBinary(array $manual): string
    {
        $markdown = $this->readCleanMarkdown($manual);
        $settings = InstitutionSetting::current();
        $generatedAt = now('America/Costa_Rica')->format('d/m/Y H:i');

        $tmpPath = tempnam(sys_get_temp_dir(), 'emgb_campus_docx_');
        if ($tmpPath === false) {
            throw new RuntimeException('No se pudo crear archivo temporal para generar Word (.docx).');
        }

        $zip = new ZipArchive;
        if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpPath);
            throw new RuntimeException('No se pudo inicializar el paquete OOXML (.docx).');
        }

        $zip->addFromString('[Content_Types].xml', $this->docxContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->docxRootRelsXml());
        $zip->addFromString('word/_rels/document.xml.rels', $this->docxDocumentRelsXml());
        $zip->addFromString('word/styles.xml', $this->docxStylesXml());
        $zip->addFromString('word/header1.xml', $this->docxHeaderXml($manual));
        $zip->addFromString('word/footer1.xml', $this->docxFooterXml());
        $zip->addFromString('word/document.xml', $this->docxDocumentXml($manual, $markdown, $settings, $generatedAt));
        $zip->close();

        $binary = (string) file_get_contents($tmpPath);
        @unlink($tmpPath);

        return $binary;
    }

    /**
     * Genera un archivo .zip con todos los manuales visibles al usuario
     * en formato PDF y formato Word Editable (.docx).
     */
    public function buildAllZipBinary(User $user): string
    {
        $manuals = $this->visibleForUser($user);
        $tmpPath = tempnam(sys_get_temp_dir(), 'emgb_campus_manuals_zip_');
        if ($tmpPath === false) {
            throw new RuntimeException('No se pudo crear archivo temporal para el paquete ZIP.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpPath);
            throw new RuntimeException('No se pudo crear el paquete ZIP de manuales.');
        }

        $indexLines = [
            'EMGB Campus v3.0 — Paquete Oficial de Manuales (PDF + Word Editable .docx)',
            'Excelencia, Método, Gestión y Bienestar · Edición CeCap SURÍ (Costa Rica)',
            '© 2026 Soluciones EMGB, Ltda. Todos los derechos reservados.',
            'Generado: '.now('America/Costa_Rica')->format('d/m/Y H:i').' (CR)',
            str_repeat('=', 78),
            '',
            'Contenido incluido:',
        ];

        foreach ($manuals as $manual) {
            $base = $manual['filename_base'];
            $zip->addFromString("pdf/{$base}.pdf", $this->renderPdfBinary($manual));
            $zip->addFromString("word_editable/{$base}.docx", $this->buildDocxBinary($manual));
            $indexLines[] = sprintf('- [%s] %s', $manual['code'], $manual['title']);
            $indexLines[] = sprintf('    PDF:           pdf/%s.pdf', $base);
            $indexLines[] = sprintf('    Word Editable: word_editable/%s.docx', $base);
        }

        $zip->addFromString('LEEME_MANUALES_EMGB_CAMPUS.txt', implode("\r\n", $indexLines)."\r\n");
        $zip->close();

        $binary = (string) file_get_contents($tmpPath);
        @unlink($tmpPath);

        return $binary;
    }

    protected function imageToDataUri(string $path): ?string
    {
        if (! is_file($path)) {
            return null;
        }
        $mime = mime_content_type($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
    }

    protected function xmlEscape(string $text): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text) ?? $text;

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    protected function docxContentTypesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
  <Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>
  <Override PartName="/word/header1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.header+xml"/>
  <Override PartName="/word/footer1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/>
</Types>
XML;
    }

    protected function docxRootRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>
XML;
    }

    protected function docxDocumentRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/header" Target="header1.xml"/>
  <Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer1.xml"/>
</Relationships>
XML;
    }

    protected function docxStylesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:docDefaults>
    <w:rPrDefault>
      <w:rPr>
        <w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:cs="Calibri"/>
        <w:color w:val="1E293B"/>
        <w:sz w:val="21"/>
        <w:szCs w:val="21"/>
      </w:rPr>
    </w:rPrDefault>
    <w:pPrDefault>
      <w:pPr>
        <w:spacing w:after="110" w:line="260" w:lineRule="auto"/>
      </w:pPr>
    </w:pPrDefault>
  </w:docDefaults>
  <w:style w:type="paragraph" w:default="1" w:styleId="Normal">
    <w:name w:val="Normal"/>
  </w:style>
  <w:style w:type="paragraph" w:styleId="Heading1">
    <w:name w:val="heading 1"/>
    <w:basedOn w:val="Normal"/>
    <w:pPr>
      <w:keepNext/>
      <w:spacing w:before="260" w:after="120"/>
      <w:pBdr><w:bottom w:val="single" w:sz="12" w:space="4" w:color="107050"/></w:pBdr>
    </w:pPr>
    <w:rPr>
      <w:b/>
      <w:color w:val="0F4C4C"/>
      <w:sz w:val="32"/>
      <w:szCs w:val="32"/>
    </w:rPr>
  </w:style>
  <w:style w:type="paragraph" w:styleId="Heading2">
    <w:name w:val="heading 2"/>
    <w:basedOn w:val="Normal"/>
    <w:pPr>
      <w:keepNext/>
      <w:spacing w:before="220" w:after="90"/>
    </w:pPr>
    <w:rPr>
      <w:b/>
      <w:color w:val="107050"/>
      <w:sz w:val="26"/>
      <w:szCs w:val="26"/>
    </w:rPr>
  </w:style>
  <w:style w:type="paragraph" w:styleId="Heading3">
    <w:name w:val="heading 3"/>
    <w:basedOn w:val="Normal"/>
    <w:pPr>
      <w:keepNext/>
      <w:spacing w:before="160" w:after="60"/>
    </w:pPr>
    <w:rPr>
      <w:b/>
      <w:color w:val="0F4C4C"/>
      <w:sz w:val="23"/>
      <w:szCs w:val="23"/>
    </w:rPr>
  </w:style>
  <w:style w:type="paragraph" w:styleId="Heading4">
    <w:name w:val="heading 4"/>
    <w:basedOn w:val="Normal"/>
    <w:pPr>
      <w:keepNext/>
      <w:spacing w:before="120" w:after="40"/>
    </w:pPr>
    <w:rPr>
      <w:b/>
      <w:color w:val="334155"/>
      <w:sz w:val="21"/>
      <w:szCs w:val="21"/>
    </w:rPr>
  </w:style>
</w:styles>
XML;
    }

    protected function docxHeaderXml(array $manual): string
    {
        $text = $this->xmlEscape(sprintf('EMGB Campus v3.0 · Edición CeCap SURÍ (Costa Rica)   |   %s — %s', $manual['code'], $manual['title']));

        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:hdr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:p>
    <w:pPr>
      <w:pBdr><w:bottom w:val="single" w:sz="6" w:space="4" w:color="CBD5E1"/></w:pBdr>
      <w:spacing w:after="60"/>
    </w:pPr>
    <w:r>
      <w:rPr><w:color w:val="475569"/><w:sz w:val="16"/><w:szCs w:val="16"/><w:b/></w:rPr>
      <w:t xml:space="preserve">{$text}</w:t>
    </w:r>
  </w:p>
</w:hdr>
XML;
    }

    protected function docxFooterXml(): string
    {
        $left = $this->xmlEscape('© 2026 Soluciones EMGB, Ltda. — Todos los derechos reservados · Documento oficial editable EMGB Campus v3.0 · Página ');

        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:ftr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:p>
    <w:pPr>
      <w:pBdr><w:top w:val="single" w:sz="6" w:space="4" w:color="CBD5E1"/></w:pBdr>
      <w:jc w:val="center"/>
    </w:pPr>
    <w:r>
      <w:rPr><w:color w:val="64748B"/><w:sz w:val="16"/><w:szCs w:val="16"/></w:rPr>
      <w:t xml:space="preserve">{$left}</w:t>
    </w:r>
    <w:r>
      <w:rPr><w:color w:val="475569"/><w:sz w:val="16"/><w:szCs w:val="16"/><w:b/></w:rPr>
      <w:fldChar w:fldCharType="begin"/>
    </w:r>
    <w:r>
      <w:rPr><w:color w:val="475569"/><w:sz w:val="16"/><w:szCs w:val="16"/><w:b/></w:rPr>
      <w:instrText xml:space="preserve"> PAGE </w:instrText>
    </w:r>
    <w:r>
      <w:rPr><w:color w:val="475569"/><w:sz w:val="16"/><w:szCs w:val="16"/><w:b/></w:rPr>
      <w:fldChar w:fldCharType="separate"/>
    </w:r>
    <w:r>
      <w:rPr><w:color w:val="475569"/><w:sz w:val="16"/><w:szCs w:val="16"/><w:b/></w:rPr>
      <w:t>1</w:t>
    </w:r>
    <w:r>
      <w:rPr><w:color w:val="475569"/><w:sz w:val="16"/><w:szCs w:val="16"/><w:b/></w:rPr>
      <w:fldChar w:fldCharType="end"/>
    </w:r>
  </w:p>
</w:ftr>
XML;
    }

    protected function docxDocumentXml(array $manual, string $markdown, InstitutionSetting $settings, string $generatedAt): string
    {
        $cover = $this->docxCoverBannerXml($manual, $settings, $generatedAt);
        $body = $this->markdownToWordBodyXml($markdown);

        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"
            xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <w:body>
    {$cover}
    {$body}
    <w:sectPr>
      <w:headerReference w:type="default" r:id="rId2"/>
      <w:footerReference w:type="default" r:id="rId3"/>
      <w:pgSz w:w="12240" w:h="15840"/>
      <w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134" w:header="567" w:footer="567" w:gutter="0"/>
    </w:sectPr>
  </w:body>
</w:document>
XML;
    }

    protected function docxCoverBannerXml(array $manual, InstitutionSetting $settings, string $generatedAt): string
    {
        $code = $this->xmlEscape($manual['code']);
        $title = $this->xmlEscape($manual['title']);
        $inst = $this->xmlEscape($settings->institution_name);
        $roles = $this->xmlEscape($manual['roles_hint']);
        $gen = $this->xmlEscape($generatedAt.' (Costa Rica)');

        return <<<XML
<w:tbl>
  <w:tblPr>
    <w:tblW w:w="9972" w:type="dxa"/>
    <w:tblBorders>
      <w:top w:val="single" w:sz="12" w:space="0" w:color="107050"/>
      <w:left w:val="single" w:sz="12" w:space="0" w:color="107050"/>
      <w:bottom w:val="single" w:sz="12" w:space="0" w:color="107050"/>
      <w:right w:val="single" w:sz="12" w:space="0" w:color="107050"/>
    </w:tblBorders>
    <w:tblCellMar>
      <w:top w:w="140" w:type="dxa"/>
      <w:left w:w="180" w:type="dxa"/>
      <w:bottom w:w="140" w:type="dxa"/>
      <w:right w:w="180" w:type="dxa"/>
    </w:tblCellMar>
  </w:tblPr>
  <w:tr>
    <w:tc>
      <w:tcPr><w:tcW w:w="9972" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="0F4C4C"/></w:tcPr>
      <w:p>
        <w:pPr><w:spacing w:after="40"/></w:pPr>
        <w:r><w:rPr><w:b/><w:color w:val="A7F3D0"/><w:sz w:val="18"/><w:szCs w:val="18"/></w:rPr><w:t>EMGB CAMPUS v3.0 — DOCUMENTO OFICIAL EDITABLE · {$code}</w:t></w:r>
      </w:p>
      <w:p>
        <w:pPr><w:spacing w:after="40"/></w:pPr>
        <w:r><w:rPr><w:b/><w:color w:val="FFFFFF"/><w:sz w:val="32"/><w:szCs w:val="32"/></w:rPr><w:t>{$title}</w:t></w:r>
      </w:p>
      <w:p>
        <w:pPr><w:spacing w:after="0"/></w:pPr>
        <w:r><w:rPr><w:color w:val="E2E8F0"/><w:sz w:val="18"/><w:szCs w:val="18"/></w:rPr><w:t>{$inst} · Dirigido a: {$roles} · Exportado: {$gen}</w:t></w:r>
      </w:p>
    </w:tc>
  </w:tr>
  <w:tr>
    <w:tc>
      <w:tcPr><w:tcW w:w="9972" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="F0F8E4"/></w:tcPr>
      <w:p>
        <w:pPr><w:spacing w:after="0"/></w:pPr>
        <w:r><w:rPr><w:b/><w:color w:val="0F4C4C"/><w:sz w:val="17"/><w:szCs w:val="17"/></w:rPr><w:t>Propiedad Intelectual: </w:t></w:r>
        <w:r><w:rPr><w:color w:val="334155"/><w:sz w:val="17"/><w:szCs w:val="17"/></w:rPr><w:t>© 2026 Soluciones EMGB, Ltda. Todos los derechos reservados. EMGB Campus — Excelencia, Método, Gestión y Bienestar.</w:t></w:r>
      </w:p>
    </w:tc>
  </w:tr>
</w:tbl>
<w:p><w:pPr><w:spacing w:after="80"/></w:pPr></w:p>
XML;
    }

    /**
     * Convierte Markdown estructurado (encabezados, tablas pipe, listas, citas, código y negritas)
     * en párrafos y tablas OOXML válidos.
     */
    protected function markdownToWordBodyXml(string $markdown): string
    {
        $lines = explode("\n", $markdown);
        $count = count($lines);
        $xml = [];
        $i = 0;

        while ($i < $count) {
            $line = $lines[$i];
            $trimmed = trim($line);

            if ($trimmed === '') {
                $i++;
                continue;
            }

            // Bloque de código delimitado ```
            if (str_starts_with($trimmed, '```')) {
                $i++;
                $codeLines = [];
                while ($i < $count && ! str_starts_with(trim($lines[$i]), '```')) {
                    $codeLines[] = $lines[$i];
                    $i++;
                }
                if ($i < $count) {
                    $i++;
                }
                $xml[] = $this->docxCodeBlockXml($codeLines);
                continue;
            }

            // Separador horizontal ---
            if (preg_match('/^-{3,}$/', $trimmed)) {
                $xml[] = '<w:p><w:pPr><w:pBdr><w:bottom w:val="single" w:sz="6" w:space="1" w:color="CBD5E1"/></w:pBdr><w:spacing w:before="80" w:after="100"/></w:pPr></w:p>';
                $i++;
                continue;
            }

            // Encabezados # a ####
            if (preg_match('/^(#{1,4})\s+(.+)$/', $trimmed, $m)) {
                $level = strlen($m[1]);
                $style = 'Heading'.$level;
                $runs = $this->docxInlineRunsXml(trim($m[2]), true);
                $xml[] = "<w:p><w:pPr><w:pStyle w:val=\"{$style}\"/></w:pPr>{$runs}</w:p>";
                $i++;
                continue;
            }

            // Tabla Markdown | col1 | col2 |
            if (str_starts_with($trimmed, '|') && ($i + 1) < $count && $this->isMarkdownTableSeparator($lines[$i + 1])) {
                $headerCells = $this->parseMarkdownTableRow($trimmed);
                $i += 2;
                $rows = [];
                while ($i < $count && str_starts_with(trim($lines[$i]), '|')) {
                    $rows[] = $this->parseMarkdownTableRow(trim($lines[$i]));
                    $i++;
                }
                $xml[] = $this->docxTableXml($headerCells, $rows);
                continue;
            }

            // Citas > ...
            if (str_starts_with($trimmed, '>')) {
                $quoteLines = [];
                while ($i < $count && str_starts_with(trim($lines[$i]), '>')) {
                    $quoteLines[] = ltrim(substr(trim($lines[$i]), 1));
                    $i++;
                }
                $runs = $this->docxInlineRunsXml(implode(' ', $quoteLines));
                $xml[] = '<w:p><w:pPr><w:ind w:left="360" w:right="180"/><w:shd w:val="clear" w:color="auto" w:fill="F0F8E4"/><w:pBdr><w:left w:val="single" w:sz="18" w:space="8" w:color="107050"/></w:pBdr><w:spacing w:before="80" w:after="100"/></w:pPr>'.$runs.'</w:p>';
                continue;
            }

            // Lista no ordenada (- / * / checkboxes - [ ])
            if (preg_match('/^(\s*)[-*]\s+(.+)$/', $line, $m)) {
                $indent = 360 + min(strlen($m[1]) * 120, 720);
                $content = preg_replace('/^\[([ xX])\]\s*/', '☐ ', $m[2]) ?? $m[2];
                $runs = $this->docxInlineRunsXml($content);
                $xml[] = "<w:p><w:pPr><w:ind w:left=\"{$indent}\" w:hanging=\"220\"/><w:spacing w:after=\"60\"/></w:pPr><w:r><w:rPr><w:b/><w:color w:val=\"107050\"/></w:rPr><w:t xml:space=\"preserve\">•  </w:t></w:r>{$runs}</w:p>";
                $i++;
                continue;
            }

            // Lista ordenada (1. )
            if (preg_match('/^(\s*)(\d+)\.\s+(.+)$/', $line, $m)) {
                $indent = 400 + min(strlen($m[1]) * 120, 720);
                $num = $this->xmlEscape($m[2].'. ');
                $runs = $this->docxInlineRunsXml($m[3]);
                $xml[] = "<w:p><w:pPr><w:ind w:left=\"{$indent}\" w:hanging=\"260\"/><w:spacing w:after=\"60\"/></w:pPr><w:r><w:rPr><w:b/><w:color w:val=\"0F4C4C\"/></w:rPr><w:t xml:space=\"preserve\">{$num}</w:t></w:r>{$runs}</w:p>";
                $i++;
                continue;
            }

            // Párrafo normal (agrupa líneas contiguas de texto plano)
            $paraLines = [$trimmed];
            $i++;
            while ($i < $count) {
                $next = trim($lines[$i]);
                if (
                    $next === '' ||
                    str_starts_with($next, '#') ||
                    str_starts_with($next, '|') ||
                    str_starts_with($next, '>') ||
                    str_starts_with($next, '```') ||
                    preg_match('/^-{3,}$/', $next) ||
                    preg_match('/^[-*]\s+/', $next) ||
                    preg_match('/^\d+\.\s+/', $next)
                ) {
                    break;
                }
                $paraLines[] = $next;
                $i++;
            }

            $runs = $this->docxInlineRunsXml(implode(' ', $paraLines));
            $xml[] = "<w:p>{$runs}</w:p>";
        }

        return implode("\n", $xml);
    }

    protected function isMarkdownTableSeparator(string $line): bool
    {
        $trimmed = trim($line);

        return str_starts_with($trimmed, '|') && (bool) preg_match('/^\|[\s:\-\|]+\|?$/', $trimmed);
    }

    /**
     * @return array<int, string>
     */
    protected function parseMarkdownTableRow(string $line): array
    {
        $trimmed = trim($line);
        $trimmed = trim($trimmed, '|');

        return array_map('trim', explode('|', $trimmed));
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, string>>  $rows
     */
    protected function docxTableXml(array $headers, array $rows): string
    {
        $colCount = max(1, count($headers));
        $colWidth = (int) floor(9972 / $colCount);

        $out = [];
        $out[] = '<w:tbl>';
        $out[] = '<w:tblPr>'
            .'<w:tblW w:w="9972" w:type="dxa"/>'
            .'<w:tblBorders>'
            .'<w:top w:val="single" w:sz="6" w:space="0" w:color="CBD5E1"/>'
            .'<w:left w:val="single" w:sz="6" w:space="0" w:color="CBD5E1"/>'
            .'<w:bottom w:val="single" w:sz="6" w:space="0" w:color="CBD5E1"/>'
            .'<w:right w:val="single" w:sz="6" w:space="0" w:color="CBD5E1"/>'
            .'<w:insideH w:val="single" w:sz="4" w:space="0" w:color="E2E8F0"/>'
            .'<w:insideV w:val="single" w:sz="4" w:space="0" w:color="E2E8F0"/>'
            .'</w:tblBorders>'
            .'<w:tblCellMar>'
            .'<w:top w:w="80" w:type="dxa"/><w:left w:w="110" w:type="dxa"/>'
            .'<w:bottom w:w="80" w:type="dxa"/><w:right w:w="110" w:type="dxa"/>'
            .'</w:tblCellMar>'
            .'</w:tblPr>';

        // Encabezado
        $out[] = '<w:tr><w:trPr><w:tblHeader/></w:trPr>';
        foreach ($headers as $cell) {
            $runs = $this->docxInlineRunsXml($cell, true, 'FFFFFF', 18);
            $out[] = "<w:tc><w:tcPr><w:tcW w:w=\"{$colWidth}\" w:type=\"dxa\"/><w:shd w:val=\"clear\" w:color=\"auto\" w:fill=\"0F4C4C\"/></w:tcPr>"
                ."<w:p><w:pPr><w:spacing w:after=\"0\"/></w:pPr>{$runs}</w:p></w:tc>";
        }
        $out[] = '</w:tr>';

        // Filas
        foreach ($rows as $idx => $row) {
            $fill = $idx % 2 === 1 ? 'F8FAFC' : 'FFFFFF';
            $out[] = '<w:tr>';
            for ($c = 0; $c < $colCount; $c++) {
                $cell = $row[$c] ?? '';
                $runs = $this->docxInlineRunsXml($cell, false, null, 18);
                $out[] = "<w:tc><w:tcPr><w:tcW w:w=\"{$colWidth}\" w:type=\"dxa\"/><w:shd w:val=\"clear\" w:color=\"auto\" w:fill=\"{$fill}\"/></w:tcPr>"
                    ."<w:p><w:pPr><w:spacing w:after=\"0\"/></w:pPr>{$runs}</w:p></w:tc>";
            }
            $out[] = '</w:tr>';
        }

        $out[] = '</w:tbl><w:p><w:pPr><w:spacing w:after="80"/></w:pPr></w:p>';

        return implode('', $out);
    }

    /**
     * @param  array<int, string>  $codeLines
     */
    protected function docxCodeBlockXml(array $codeLines): string
    {
        if ($codeLines === []) {
            return '';
        }

        $parts = [];
        foreach ($codeLines as $idx => $codeLine) {
            $escaped = $this->xmlEscape($codeLine === '' ? ' ' : $codeLine);
            $after = $idx === count($codeLines) - 1 ? 100 : 0;
            $parts[] = "<w:p><w:pPr><w:ind w:left=\"220\" w:right=\"160\"/>"
                ."<w:shd w:val=\"clear\" w:color=\"auto\" w:fill=\"F1F5F9\"/>"
                ."<w:pBdr><w:left w:val=\"single\" w:sz=\"12\" w:space=\"8\" w:color=\"0F4C4C\"/></w:pBdr>"
                ."<w:spacing w:before=\"0\" w:after=\"{$after}\" w:line=\"220\" w:lineRule=\"auto\"/></w:pPr>"
                ."<w:r><w:rPr><w:rFonts w:ascii=\"Courier New\" w:hAnsi=\"Courier New\" w:cs=\"Courier New\"/><w:sz w:val=\"17\"/><w:szCs w:val=\"17\"/><w:color w:val=\"0F172A\"/></w:rPr>"
                ."<w:t xml:space=\"preserve\">{$escaped}</w:t></w:r></w:p>";
        }

        return implode("\n", $parts);
    }

    /**
     * Parsea formato en línea (**negrita**, *cursiva*, `código`, [texto](url)) a nodos <w:r>.
     */
    protected function docxInlineRunsXml(
        string $text,
        bool $defaultBold = false,
        ?string $defaultColor = null,
        ?int $fontSizeHalfPt = null
    ): string {
        // Convertir enlaces Markdown [label](href) a texto legible
        $normalized = preg_replace_callback('/\[([^\]]+)\]\(([^)]+)\)/', function (array $m) {
            $label = $m[1];
            $href = $m[2];
            if (str_starts_with($href, 'http://') || str_starts_with($href, 'https://')) {
                return "{$label} ({$href})";
            }

            return $label;
        }, $text) ?? $text;

        $pattern = '/(\*\*[^*]+\*\*|`[^`]+`|\*[^*]+\*)/u';
        $tokens = preg_split($pattern, $normalized, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if (! is_array($tokens) || $tokens === []) {
            $tokens = [$normalized];
        }

        $runs = [];
        foreach ($tokens as $token) {
            $bold = $defaultBold;
            $italic = false;
            $code = false;
            $content = $token;

            if (str_starts_with($token, '**') && str_ends_with($token, '**') && strlen($token) > 4) {
                $bold = true;
                $content = substr($token, 2, -2);
            } elseif (str_starts_with($token, '`') && str_ends_with($token, '`') && strlen($token) > 2) {
                $code = true;
                $content = substr($token, 1, -1);
            } elseif (str_starts_with($token, '*') && str_ends_with($token, '*') && strlen($token) > 2) {
                $italic = true;
                $content = substr($token, 1, -1);
            }

            $rPr = [];
            if ($code) {
                $rPr[] = '<w:rFonts w:ascii="Courier New" w:hAnsi="Courier New" w:cs="Courier New"/>';
                if (! $defaultColor) {
                    $rPr[] = '<w:color w:val="0F4C4C"/>';
                }
            }
            if ($bold) {
                $rPr[] = '<w:b/>';
            }
            if ($italic) {
                $rPr[] = '<w:i/>';
            }
            if ($defaultColor) {
                $rPr[] = '<w:color w:val="'.$defaultColor.'"/>';
            }
            if ($fontSizeHalfPt !== null) {
                $rPr[] = '<w:sz w:val="'.$fontSizeHalfPt.'"/><w:szCs w:val="'.$fontSizeHalfPt.'"/>';
            }

            $rPrXml = $rPr !== [] ? '<w:rPr>'.implode('', $rPr).'</w:rPr>' : '';
            $runs[] = '<w:r>'.$rPrXml.'<w:t xml:space="preserve">'.$this->xmlEscape($content).'</w:t></w:r>';
        }

        return implode('', $runs);
    }
}
