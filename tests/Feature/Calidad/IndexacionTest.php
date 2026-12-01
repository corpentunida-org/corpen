<?php

namespace Tests\Feature\Calidad;

use App\Events\Calidad\DocumentoIndexado;
use App\Jobs\Calidad\ProcesarDocumentoJob;
use App\Models\Calidad\AreaUsuario;
use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Documento;
use App\Models\Calidad\Fragmento;
use App\Models\Calidad\Version;
use App\Services\Calidad\IndexadorDocumentos;
use App\Services\Calidad\OcrPdf;
use App\Services\Calidad\Permisos\Nivel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

/** Paso 6: indexación en segundo plano (texto por página → fragmentos), estados y reproceso. */
class IndexacionTest extends CalidadTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('documentos.disco'));
        $this->permitir($this->carpeta, $this->sis, Nivel::EDITAR);
    }

    private function editorSis()
    {
        return $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
    }

    /** Registra por el formulario real. Con la cola «sync» de las pruebas, la indexación corre en el acto. */
    private function registrar($user, UploadedFile $archivo): Documento
    {
        $this->actingAs($user)->post(route('calidad.documentos.store'), [
            'archivo' => $archivo, 'area_id' => $this->sis->id, 'tipo_documental_id' => $this->tipoId,
            'carpeta_id' => $this->carpeta->id, 'estado_id' => $this->estadoId, 'titulo' => 'Manual de respaldo',
            'asunto' => 'Copias', 'etiquetas' => ['respaldo', 'copias'], 'fecha_documento' => now()->subDay()->toDateString(),
        ])->assertSessionHasNoErrors();

        return Documento::latest('id')->firstOrFail();
    }

    private function fragmentos(Documento $doc)
    {
        return Fragmento::whereIn('version_id', $doc->versiones()->select('id'))->orderBy('pagina')->orderBy('orden')->get();
    }

    public function test_registrar_programa_la_indexacion_en_la_cola_configurada(): void
    {
        Queue::fake();
        config(['documentos.indexacion.cola' => 'calidad']);

        $doc = $this->registrar($this->editorSis(), $this->pdf());

        $this->assertSame(Documento::INDEX_PENDIENTE, $doc->estado_indexacion);
        Queue::assertPushedOn('calidad', ProcesarDocumentoJob::class, fn ($job) => $job->versionId === $doc->versionVigente->id);
    }

    public function test_indexa_texto_por_pagina_normalizado_y_marca_indexado(): void
    {
        Event::fake([DocumentoIndexado::class]);
        $doc = $this->registrar($this->editorSis(), $this->pdfPaginas([
            'Política de Gestión de Calidad',
            ['Procedimiento de copias', 'de seguridad semanales'],
            'Anexo: lista de responsables',
        ]));

        $doc->refresh();
        $this->assertSame(Documento::INDEX_INDEXADO, $doc->estado_indexacion);
        $this->assertNull($doc->error_indexacion);

        $frag = $this->fragmentos($doc);
        $this->assertSame([1, 2, 3], $frag->pluck('pagina')->all());
        $this->assertStringContainsString('Política de Gestión', $frag[0]->contenido, 'el contenido conserva tildes y mayúsculas');
        $this->assertStringContainsString('politica de gestion de calidad', $frag[0]->contenido_normalizado);
        $this->assertStringContainsString('copias', $frag[1]->contenido_normalizado);
        $this->assertStringContainsString('seguridad semanales', $frag[1]->contenido_normalizado);

        $idx = $doc->versionVigente->metadatos['indexacion'];
        $this->assertSame(3, $idx['paginas']);
        $this->assertSame(3, $idx['fragmentos']);
        $this->assertSame(0, $idx['paginas_sin_texto']);
        $this->assertNull($idx['aviso']);
        $this->assertSame('1.4', $doc->versionVigente->metadatos['pdf_version']);

        Event::assertDispatched(DocumentoIndexado::class, fn ($e) => $e->documento->is($doc) && $e->fragmentos === 3);
    }

    public function test_pagina_larga_se_divide_en_varios_fragmentos_sin_cortar_palabras(): void
    {
        config(['documentos.indexacion.caracteres_por_fragmento' => 200]);
        $lineas = array_map(fn ($i) => "Linea numero {$i} del procedimiento documentado", range(1, 20));
        $doc = $this->registrar($this->editorSis(), $this->pdfPaginas([$lineas]));

        $frag = $this->fragmentos($doc);
        $this->assertGreaterThan(1, $frag->count());
        $this->assertSame(range(0, $frag->count() - 1), $frag->pluck('orden')->all());
        foreach ($frag as $f) {
            $this->assertSame(1, $f->pagina);
            $this->assertLessThanOrEqual(200, mb_strlen($f->contenido));
        }
        // Ninguna palabra quedó partida entre dos fragmentos.
        $palabras = preg_split('/\s+/', $frag->pluck('contenido')->implode(' '));
        $this->assertContains('procedimiento', $palabras);
        $this->assertNotContains('procedi', $palabras);
    }

    public function test_fragmentar_respeta_el_maximo_y_corta_palabras_gigantes(): void
    {
        config(['documentos.indexacion.caracteres_por_fragmento' => 200]);
        $ix = app(IndexadorDocumentos::class);

        $this->assertSame([], $ix->fragmentar('   '));
        $this->assertSame(['corto'], $ix->fragmentar(' corto '));
        $gigante = str_repeat('x', 450);
        $this->assertSame([200, 200, 50], array_map('mb_strlen', $ix->fragmentar($gigante)));
        $this->assertSame('ñandú ', mb_substr(implode(' ', $ix->fragmentar(str_repeat('ñandú ', 80))), 0, 6), 'multibyte seguro');
    }

    public function test_pagina_escaneada_sin_ocr_queda_indexada_con_aviso(): void
    {
        config(['documentos.indexacion.ocr' => false]);
        $doc = $this->registrar($this->editorSis(), $this->pdfPaginas(['Portada con texto suficiente', '']));

        $doc->refresh();
        $this->assertSame(Documento::INDEX_INDEXADO, $doc->estado_indexacion);
        $idx = $doc->versionVigente->metadatos['indexacion'];
        $this->assertSame(1, $idx['paginas_sin_texto']);
        $this->assertStringContainsString('OCR está desactivado', $idx['aviso']);
        $this->assertSame([1], $this->fragmentos($doc)->pluck('pagina')->all());

        $this->actingAs($this->editorSis())->get(route('calidad.documentos.show', $doc))->assertOk()->assertSee('OCR está desactivado');
    }

    public function test_ocr_activo_reconoce_las_paginas_escaneadas(): void
    {
        config(['documentos.indexacion.ocr' => true]);
        $this->mock(OcrPdf::class, function ($m) {
            $m->shouldReceive('activo')->andReturn(true);
            $m->shouldReceive('disponible')->andReturn(true);
            $m->shouldReceive('textoDePagina')->once()->withArgs(fn ($ruta, $pagina) => $pagina === 2)->andReturn("Acta firmada\nen papel");
        });

        $doc = $this->registrar($this->editorSis(), $this->pdfPaginas(['Portada con texto suficiente', '']));

        $frag = $this->fragmentos($doc);
        $this->assertSame([1, 2], $frag->pluck('pagina')->all());
        $this->assertStringContainsString('acta firmada', $frag[1]->contenido_normalizado);
        $idx = $doc->fresh()->versionVigente->metadatos['indexacion'];
        $this->assertSame(1, $idx['paginas_ocr']);
        $this->assertSame(0, $idx['paginas_sin_texto']);
    }

    public function test_ocr_activo_sin_programas_instalados_avisa(): void
    {
        $this->mock(OcrPdf::class, function ($m) {
            $m->shouldReceive('activo')->andReturn(true);
            $m->shouldReceive('disponible')->andReturn(false);
            $m->shouldNotReceive('textoDePagina');
        });

        $doc = $this->registrar($this->editorSis(), $this->pdfPaginas(['']));

        $this->assertSame(Documento::INDEX_INDEXADO, $doc->fresh()->estado_indexacion);
        $this->assertStringContainsString('no están instalados', $doc->fresh()->versionVigente->metadatos['indexacion']['aviso']);
    }

    public function test_nueva_version_reemplaza_los_fragmentos_y_la_version_vieja_no_se_reindexa(): void
    {
        $user = $this->editorSis();
        $doc = $this->registrar($user, $this->pdf('Texto de la primera version'));
        $v1 = $doc->versionVigente;

        $this->actingAs($user)->post(route('calidad.documentos.nueva-version', $doc), ['archivo' => $this->pdf('Texto corregido de la segunda version')])
            ->assertSessionHasNoErrors();

        $frag = $this->fragmentos($doc);
        $this->assertCount(1, $frag);
        $this->assertSame($doc->fresh()->versionVigente->id, $frag[0]->version_id);
        $this->assertStringContainsString('segunda version', $frag[0]->contenido_normalizado);

        // Un job atrasado de la versión 1 no pisa el índice de la versión 2.
        $this->assertNull(app(IndexadorDocumentos::class)->indexar($v1));
        $this->assertStringContainsString('segunda version', $this->fragmentos($doc)->first()->contenido_normalizado);
    }

    public function test_archivo_inexistente_deja_error_y_auditoria(): void
    {
        $doc = $this->registrar($this->editorSis(), $this->pdf());
        $v = $doc->versionVigente;
        Storage::disk(config('documentos.disco'))->delete($v->ruta);

        ProcesarDocumentoJob::dispatchSync($v->id);

        $doc->refresh();
        $this->assertSame(Documento::INDEX_ERROR, $doc->estado_indexacion);
        $this->assertStringContainsString('no se encuentra', $doc->error_indexacion);
        $this->assertStringNotContainsString($v->ruta, $doc->error_indexacion, 'no revela la ruta interna');
        $this->assertTrue(Auditoria::where(['accion' => 'documento.indexacion_error', 'documento_id' => $doc->id])->exists());
    }

    public function test_pdf_danado_deja_error_permanente(): void
    {
        $doc = $this->registrar($this->editorSis(), $this->pdf());
        $v = $doc->versionVigente;
        Storage::disk(config('documentos.disco'))->put($v->ruta, "%PDF-1.4\nbasura sin estructura");

        ProcesarDocumentoJob::dispatchSync($v->id);

        $this->assertSame(Documento::INDEX_ERROR, $doc->fresh()->estado_indexacion);
        $this->assertStringContainsString('No se pudo leer el PDF', $doc->fresh()->error_indexacion);
        $this->assertSame(1, $this->fragmentos($doc)->count(), 'un reproceso fallido conserva el índice anterior');
    }

    public function test_reprocesar_desde_la_ficha(): void
    {
        $user = $this->editorSis();
        Queue::fake();
        $doc = $this->registrar($user, $this->pdf());
        Documento::whereKey($doc->id)->update(['estado_indexacion' => Documento::INDEX_ERROR, 'error_indexacion' => 'falló']);

        $this->actingAs($user)->get(route('calidad.documentos.show', $doc))->assertSee('falló')->assertSee('Reprocesar');

        $this->actingAs($user)->post(route('calidad.documentos.reindexar', $doc))->assertRedirect(route('calidad.documentos.show', $doc));
        $this->assertSame(Documento::INDEX_PENDIENTE, $doc->fresh()->estado_indexacion);
        $this->assertNull($doc->fresh()->error_indexacion);
        Queue::assertPushed(ProcesarDocumentoJob::class, 2);   // registro + reproceso
        $this->assertTrue(Auditoria::where(['accion' => 'documento.reindexar', 'documento_id' => $doc->id])->exists());

        $consulta = $this->usuario(areas: [[$this->sis, AreaUsuario::CONSULTA]]);
        $this->actingAs($consulta)->get(route('calidad.documentos.show', $doc))->assertDontSee('Reprocesar');
        $this->actingAs($consulta)->post(route('calidad.documentos.reindexar', $doc))->assertForbidden();
    }

    public function test_version_eliminada_termina_sin_error(): void
    {
        ProcesarDocumentoJob::dispatchSync(Version::max('id') + 1000);
        $this->assertTrue(true);
    }
}
