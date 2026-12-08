<?php

use App\Models\User;
use App\Services\ManualExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    $this->superAdmin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $this->director = User::factory()->create([
        'email' => 'direccion.manuales@proyectosuri.org',
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $this->director->assignRole('direccion');
});

it('displays all 10 manuals for super_admin, restricts technical manuals (01-03) from non-super_admin staff, and limits alumna to student manual', function () {
    $superAdmin = $this->superAdmin;
    $director = $this->director;

    // 1. Super Admin ve los 10 manuales (3 técnicos + 7 operativos)
    $this->actingAs($superAdmin)
        ->get('/documentos')
        ->assertOk()
        ->assertSee('Manuales Oficiales del Sistema (PDF y Word Editable .docx)')
        ->assertSee('MAN-TEC-01')
        ->assertSee('MAN-DES-02')
        ->assertSee('MAN-PRU-03')
        ->assertSee('MAN-USR-04')
        ->assertSee('MAN-ROL-01')
        ->assertSee('MAN-ROL-06')
        ->assertSee('10 PDF + 10 Word');

    // 2. Dirección / personal interno ve únicamente los 7 manuales de usuario (NO los 3 técnicos)
    $this->actingAs($director)
        ->get('/documentos')
        ->assertOk()
        ->assertSee('MAN-USR-04')
        ->assertSee('MAN-ROL-01')
        ->assertSee('MAN-ROL-06')
        ->assertSee('7 PDF + 7 Word')
        ->assertDontSee('MAN-TEC-01')
        ->assertDontSee('MAN-DES-02')
        ->assertDontSee('MAN-PRU-03');

    // Dirección NO puede descargar directamente ninguno de los 3 manuales técnicos
    foreach (['manual-tecnico', 'manual-despliegue-produccion', 'manual-pruebas-sistema'] as $techSlug) {
        $this->actingAs($director)
            ->get("/documentos/manuales/{$techSlug}/pdf")
            ->assertForbidden();

        $this->actingAs($director)
            ->get("/documentos/manuales/{$techSlug}/docx")
            ->assertForbidden();
    }

    // Dirección SÍ puede descargar el Manual General de Usuario y Manuales de Rol
    $dirPdf = $this->actingAs($director)
        ->get('/documentos/manuales/manual-general-usuario-modulos/pdf?descargar=1')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
    expect(str_starts_with($dirPdf->getContent(), '%PDF-'))->toBeTrue();

    // 3. Alumna solo ve y descarga su manual estudiantil
    $studentUser = User::factory()->create([
        'email' => 'alumna.manuales@ejemplo.cr',
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $studentUser->assignRole('alumna');

    $this->actingAs($studentUser)
        ->get('/documentos')
        ->assertOk()
        ->assertSee('MAN-ROL-06')
        ->assertDontSee('MAN-TEC-01')
        ->assertDontSee('MAN-USR-04');

    $this->actingAs($studentUser)
        ->get('/documentos/manuales/manual-general-usuario-modulos/pdf')
        ->assertForbidden();

    $pdfRes = $this->actingAs($studentUser)
        ->get('/documentos/manuales/manual-alumnas/pdf?descargar=1')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
    expect(str_starts_with($pdfRes->getContent(), '%PDF-'))->toBeTrue();

    $docxRes = $this->actingAs($studentUser)
        ->get('/documentos/manuales/manual-alumnas/docx')
        ->assertOk();
    expect(str_starts_with($docxRes->getContent(), 'PK'))->toBeTrue();
});

it('generates valid branded PDF and valid well-formed editable Word (.docx) for all 10 manuals as super_admin', function () {
    $superAdmin = $this->superAdmin;
    $catalog = app(ManualExportService::class)->catalog();

    expect($catalog)->toHaveCount(10);

    // Verify PDF HTML preview toolbar includes both PDF and editable Word buttons
    $this->actingAs($superAdmin)
        ->get('/documentos/manuales/manual-despliegue-produccion/pdf?vista=html')
        ->assertOk()
        ->assertSee('Descargar PDF')
        ->assertSee('Word Editable (.docx)')
        ->assertSee('MAN-DES-02');

    // Verify valid PDF for key manuals (Technical, Deployment, Test Plan, General User)
    foreach (['manual-tecnico', 'manual-despliegue-produccion', 'manual-pruebas-sistema', 'manual-general-usuario-modulos'] as $slug) {
        $resp = $this->actingAs($superAdmin)
            ->get("/documentos/manuales/{$slug}/pdf?descargar=1")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $bytes = $resp->getContent();
        expect(str_starts_with($bytes, '%PDF-'))->toBeTrue();
        expect(strlen($bytes))->toBeGreaterThan(5000);
    }

    // Verify ALL 10 manuals produce valid OOXML .docx with well-formed XML parts
    foreach ($catalog as $manual) {
        $resp = $this->actingAs($superAdmin)
            ->get("/documentos/manuales/{$manual['slug']}/docx")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $tmp = tempnam(sys_get_temp_dir(), 'test_docx_');
        file_put_contents($tmp, $resp->getContent());

        $zip = new ZipArchive;
        expect($zip->open($tmp))->toBeTrue();

        foreach (['[Content_Types].xml', '_rels/.rels', 'word/_rels/document.xml.rels', 'word/styles.xml', 'word/header1.xml', 'word/footer1.xml', 'word/document.xml'] as $part) {
            $xml = $zip->getFromName($part);
            expect($xml)->not->toBeFalse("Falta {$part} en {$manual['slug']}.docx");
            libxml_use_internal_errors(true);
            $parsed = simplexml_load_string($xml);
            expect($parsed)->not->toBeFalse("XML inválido en {$part} de {$manual['slug']}.docx");
            libxml_clear_errors();
        }

        $docXml = $zip->getFromName('word/document.xml');
        expect($docXml)->toContain($manual['code']);
        expect($docXml)->toContain('Soluciones EMGB');

        $zip->close();
        @unlink($tmp);
    }
});

it('builds role-scoped ZIP packages (10 PDF+DOCX for super_admin, 7 user PDF+DOCX for staff)', function () {
    // Super Admin recibe los 10 PDF + 10 DOCX + 1 LEEME = 21 archivos
    $respSuper = $this->actingAs($this->superAdmin)
        ->get('/documentos/manuales/paquete/zip')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/zip');

    $tmpSuper = tempnam(sys_get_temp_dir(), 'test_manuals_zip_sa_');
    file_put_contents($tmpSuper, $respSuper->getContent());

    $zipSuper = new ZipArchive;
    expect($zipSuper->open($tmpSuper))->toBeTrue();
    expect($zipSuper->numFiles)->toBe(21);
    expect($zipSuper->getFromName('LEEME_MANUALES_EMGB_CAMPUS.txt'))->toContain('EMGB Campus v3.0');
    $zipSuper->close();
    @unlink($tmpSuper);

    // Dirección recibe únicamente los 7 manuales de usuario (7 PDF + 7 DOCX + 1 LEEME = 15 archivos)
    $respDir = $this->actingAs($this->director)
        ->get('/documentos/manuales/paquete/zip')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/zip');

    $tmpDir = tempnam(sys_get_temp_dir(), 'test_manuals_zip_dir_');
    file_put_contents($tmpDir, $respDir->getContent());

    $zipDir = new ZipArchive;
    expect($zipDir->open($tmpDir))->toBeTrue();
    expect($zipDir->numFiles)->toBe(15);

    $pdfCount = 0;
    $docxCount = 0;
    for ($i = 0; $i < $zipDir->numFiles; $i++) {
        $name = $zipDir->getNameIndex($i);
        expect($name)->not->toContain('01_EMGB_Campus_Manual_Tecnico');
        expect($name)->not->toContain('02_EMGB_Campus_Manual_Despliegue');
        expect($name)->not->toContain('03_EMGB_Campus_Manual_Pruebas');
        if (str_starts_with($name, 'pdf/') && str_ends_with($name, '.pdf')) {
            $pdfCount++;
            expect(str_starts_with((string) $zipDir->getFromIndex($i), '%PDF-'))->toBeTrue();
        }
        if (str_starts_with($name, 'word_editable/') && str_ends_with($name, '.docx')) {
            $docxCount++;
            expect(str_starts_with((string) $zipDir->getFromIndex($i), 'PK'))->toBeTrue();
        }
    }

    expect($pdfCount)->toBe(7);
    expect($docxCount)->toBe(7);

    $zipDir->close();
    @unlink($tmpDir);
});
