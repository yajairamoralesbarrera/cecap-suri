<?php

use App\Models\User;
use App\Services\ManualExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    $this->director = User::factory()->create([
        'email' => 'direccion.manuales@proyectosuri.org',
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $this->director->assignRole('direccion');
});

it('displays all 10 official EMGB Campus v3.0 manuals on /documentos for staff and restricts alumna to student manual', function () {
    $director = $this->director;

    $this->actingAs($director)
        ->get('/documentos')
        ->assertOk()
        ->assertSee('Manuales Oficiales del Sistema (PDF y Word Editable .docx)')
        ->assertSee('MAN-TEC-01')
        ->assertSee('MAN-DES-02')
        ->assertSee('MAN-PRU-03')
        ->assertSee('MAN-USR-04')
        ->assertSee('MAN-ROL-01')
        ->assertSee('MAN-ROL-06')
        ->assertSee('Descargar Todos los Manuales');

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
        ->assertDontSee('MAN-DES-02');

    // Alumna cannot download internal technical/admin manuals directly
    $this->actingAs($studentUser)
        ->get('/documentos/manuales/manual-tecnico/pdf')
        ->assertForbidden();

    $this->actingAs($studentUser)
        ->get('/documentos/manuales/manual-tecnico/docx')
        ->assertForbidden();

    // Alumna CAN download her own manual in both PDF and editable Word (.docx)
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

it('generates valid branded PDF and valid well-formed editable Word (.docx) for all 10 manuals', function () {
    $director = $this->director;
    $catalog = app(ManualExportService::class)->catalog();

    expect($catalog)->toHaveCount(10);

    // Verify PDF HTML preview toolbar includes both PDF and editable Word buttons
    $this->actingAs($director)
        ->get('/documentos/manuales/manual-despliegue-produccion/pdf?vista=html')
        ->assertOk()
        ->assertSee('Descargar PDF')
        ->assertSee('Word Editable (.docx)')
        ->assertSee('MAN-DES-02');

    // Verify valid PDF for key manuals (Technical, Deployment, Test Plan, General User)
    foreach (['manual-tecnico', 'manual-despliegue-produccion', 'manual-pruebas-sistema', 'manual-general-usuario-modulos'] as $slug) {
        $resp = $this->actingAs($director)
            ->get("/documentos/manuales/{$slug}/pdf?descargar=1")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $bytes = $resp->getContent();
        expect(str_starts_with($bytes, '%PDF-'))->toBeTrue();
        expect(strlen($bytes))->toBeGreaterThan(5000);
    }

    // Verify ALL 10 manuals produce valid OOXML .docx with well-formed XML parts
    foreach ($catalog as $manual) {
        $resp = $this->actingAs($director)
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

it('builds a complete ZIP package containing all 10 PDF manuals and all 10 editable Word (.docx) manuals', function () {
    $director = $this->director;

    $resp = $this->actingAs($director)
        ->get('/documentos/manuales/paquete/zip')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/zip');

    $tmp = tempnam(sys_get_temp_dir(), 'test_manuals_zip_');
    file_put_contents($tmp, $resp->getContent());

    $zip = new ZipArchive;
    expect($zip->open($tmp))->toBeTrue();

    // 10 PDF + 10 DOCX + 1 LEEME_MANUALES_EMGB_CAMPUS.txt = 21 entries
    expect($zip->numFiles)->toBe(21);
    expect($zip->getFromName('LEEME_MANUALES_EMGB_CAMPUS.txt'))->toContain('EMGB Campus v3.0');

    $pdfCount = 0;
    $docxCount = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        if (str_starts_with($name, 'pdf/') && str_ends_with($name, '.pdf')) {
            $pdfCount++;
            expect(str_starts_with((string) $zip->getFromIndex($i), '%PDF-'))->toBeTrue();
        }
        if (str_starts_with($name, 'word_editable/') && str_ends_with($name, '.docx')) {
            $docxCount++;
            expect(str_starts_with((string) $zip->getFromIndex($i), 'PK'))->toBeTrue();
        }
    }

    expect($pdfCount)->toBe(10);
    expect($docxCount)->toBe(10);

    $zip->close();
    @unlink($tmp);
});
