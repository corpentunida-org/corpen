<?php

namespace Tests\Feature\Calidad;

use App\Events\Calidad\DocumentoRegistrado;
use App\Models\Calidad\AreaUsuario;
use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Documento;
use App\Models\Calidad\HistorialCambio;
use App\Models\Calidad\TipoDocumental;
use App\Services\Calidad\Permisos\Nivel;
use App\Services\Calidad\RadicadoService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/** Formulario de registro, carga, radicado, versionado, edición, vista previa y descarga. */
class DocumentosTest extends CalidadTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('documentos.disco'));
        Event::fake([DocumentoRegistrado::class]);
        // Los editores de SIS registran y eliminan en la carpeta de prueba (su rol los limita a Eliminar).
        $this->permitir($this->carpeta, $this->sis, Nivel::ADMINISTRAR);
    }

    private function editorSis()
    {
        return $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
    }

    private function datos(array $extra = []): array
    {
        return array_merge([
            'archivo'            => $this->pdf(),
            'area_id'            => $this->sis->id,
            'tipo_documental_id' => $this->tipoId,
            'carpeta_id'         => $this->carpeta->id,
            'estado_id'          => $this->estadoId,
            'titulo'             => 'Manual de Gestión',
            'asunto'             => 'Procedimiento de copias de seguridad',
            'etiquetas'          => ['Respaldo', 'servidores'],
            'fecha_documento'    => now()->subDay()->toDateString(),
            'emisor'             => 'Oficina de Sistemas',
        ], $extra);
    }

    private function registrar($user, array $extra = []): Documento
    {
        $this->actingAs($user)->post(route('calidad.documentos.store'), $this->datos($extra))->assertSessionHasNoErrors();

        return Documento::latest('id')->firstOrFail();
    }

    public function test_registra_documento_con_radicado_archivo_uuid_y_texto_de_busqueda(): void
    {
        $user = $this->editorSis();
        $resp = $this->actingAs($user)->post(route('calidad.documentos.store'), $this->datos([
            'archivo' => $this->pdf(nombre: 'Manual <Gestión>.pdf'),
        ]));

        $doc = Documento::latest('id')->firstOrFail();
        $resp->assertRedirect(route('calidad.documentos.show', $doc));

        $anio = now()->year;
        $this->assertSame("TSIS-TMAN-{$anio}-0001", $doc->radicado);
        $this->assertSame(1, $doc->version_actual);
        $this->assertSame(Documento::INDEX_PENDIENTE, $doc->estado_indexacion);
        $this->assertSame(['respaldo', 'servidores'], $doc->etiquetas->pluck('nombre')->all());
        $this->assertStringContainsString('manual de gestion', $doc->texto_busqueda);   // minúsculas y sin tildes
        $this->assertStringContainsString('tsis-tman', $doc->texto_busqueda);

        $v = $doc->versiones()->firstOrFail();
        $this->assertMatchesRegularExpression("#^calidad/documentos/TSIS/{$anio}/[0-9a-f-]{36}\.pdf$#", $v->ruta);
        Storage::disk(config('documentos.disco'))->assertExists($v->ruta);
        $this->assertSame('Manual Gestión.pdf', $v->nombre_original);
        $this->assertSame(64, strlen($v->hash_sha256));
        $this->assertSame(1, $v->paginas);

        $this->assertTrue(Auditoria::where(['accion' => 'documento.registrar', 'documento_id' => $doc->id])->exists());
        Event::assertDispatched(DocumentoRegistrado::class, fn ($e) => $e->documento->is($doc) && !$e->esNuevaVersion);
    }

    public function test_consecutivo_independiente_por_area_tipo_y_anio(): void
    {
        $user = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR], [$this->con, AreaUsuario::EDITOR]]);
        $otroTipo = TipoDocumental::create(['nombre' => 'Acta (prueba)', 'codigo' => 'TACT'])->id;
        $anio = now()->year;

        $this->assertSame("TSIS-TMAN-{$anio}-0001", $this->registrar($user, ['archivo' => $this->pdf('a')])->radicado);
        $this->assertSame("TSIS-TMAN-{$anio}-0002", $this->registrar($user, ['archivo' => $this->pdf('b')])->radicado);
        $this->assertSame("TCON-TMAN-{$anio}-0001", $this->registrar($user, ['archivo' => $this->pdf('c'), 'area_id' => $this->con->id])->radicado);
        $this->assertSame("TSIS-TACT-{$anio}-0001", $this->registrar($user, ['archivo' => $this->pdf('d'), 'tipo_documental_id' => $otroTipo])->radicado);

        $otroAnio = DB::transaction(fn () => app(RadicadoService::class)->siguiente($this->sis->id, $this->tipoId, 2020));
        $this->assertSame('TSIS-TMAN-2020-0001', $otroAnio);
    }

    public function test_rechaza_archivo_que_no_es_pdf(): void
    {
        $user = $this->editorSis();
        $falso = UploadedFile::fake()->createWithContent('virus.pdf', 'esto no es un pdf, es texto plano');

        $this->actingAs($user)->post(route('calidad.documentos.store'), $this->datos(['archivo' => $falso]))
            ->assertSessionHasErrors('archivo');
        $this->assertSame(0, Documento::count());
        $this->assertSame([], Storage::disk(config('documentos.disco'))->allFiles());
    }

    public function test_respeta_el_tamano_maximo_configurable(): void
    {
        config(['documentos.tamano_maximo_mb' => 1]);
        $grande = UploadedFile::fake()->create('grande.pdf', 2048, 'application/pdf');

        $this->actingAs($this->editorSis())->post(route('calidad.documentos.store'), $this->datos(['archivo' => $grande]))
            ->assertSessionHasErrors(['archivo' => 'El PDF supera el tamaño máximo de 1 MB.']);
    }

    public function test_solo_registra_a_nombre_de_areas_donde_es_editor(): void
    {
        $user = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR], [$this->con, AreaUsuario::CONSULTA]]);

        $this->actingAs($user)->post(route('calidad.documentos.store'), $this->datos(['area_id' => $this->con->id]))
            ->assertSessionHasErrors(['area_id' => 'Solo puedes registrar documentos a nombre de un área donde seas editor o responsable.']);

        $soloConsulta = $this->usuario(areas: [[$this->sis, AreaUsuario::CONSULTA]]);
        $this->actingAs($soloConsulta)->get(route('calidad.documentos.create'))->assertForbidden();
    }

    public function test_validaciones_del_formulario_en_espanol(): void
    {
        $user = $this->editorSis();
        $post = fn (array $extra) => $this->actingAs($user)->post(route('calidad.documentos.store'), $this->datos($extra));

        $post(['etiquetas' => ['solo-una']])->assertSessionHasErrors(['etiquetas' => 'Agrega al menos 2 palabras clave.']);
        $post(['titulo' => ''])->assertSessionHasErrors(['titulo' => 'Escribe el título del documento.']);
        $post(['carpeta_id' => ''])->assertSessionHasErrors(['carpeta_id' => 'Elige la carpeta: el documento heredará sus permisos.']);
        $ajena = $this->nuevaCarpeta('Ajena');
        $post(['carpeta_id' => $ajena->id])->assertSessionHasErrors(['carpeta_id' => 'No tienes permiso de edición en la carpeta «Ajena». Elige otra carpeta.']);
        $post(['fecha_documento' => now()->addDay()->toDateString()])->assertSessionHasErrors(['fecha_documento' => 'La fecha del documento no puede ser futura.']);
        $post(['fecha_vencimiento' => now()->subYear()->toDateString()])->assertSessionHasErrors('fecha_vencimiento');
        $this->assertSame(0, Documento::count());
    }

    public function test_el_documento_registrado_hereda_los_permisos_de_su_carpeta(): void
    {
        $this->permitir($this->carpeta, $this->con, Nivel::VER);
        $doc = $this->registrar($this->editorSis());

        $this->assertTrue($doc->hereda_permisos);
        $this->assertSame(0, $doc->permisos()->count());
        $this->assertTrue($doc->esVisiblePara($this->usuario(areas: [[$this->con, AreaUsuario::CONSULTA]])));
        $this->assertFalse($doc->esVisiblePara($this->usuario()));

        // El formulario muestra qué permisos heredará y solo ofrece carpetas donde puede registrar.
        $this->nuevaCarpeta('Carpeta ajena');
        $this->actingAs($this->editorSis())->get(route('calidad.documentos.create'))->assertOk()
            ->assertSee('TSIS (Administrar), TCON (Ver)')->assertDontSee('Carpeta ajena');
    }

    public function test_avisa_duplicado_visible_y_permite_confirmarlo(): void
    {
        $user = $this->editorSis();
        $primero = $this->registrar($user, ['archivo' => $this->pdf('mismo contenido')]);

        $this->actingAs($user)->post(route('calidad.documentos.store'), $this->datos(['archivo' => $this->pdf('mismo contenido')]))
            ->assertSessionHasErrors('archivo')->assertSessionHas('duplicados');
        $this->assertSame(1, Documento::count());

        $this->actingAs($user)->post(route('calidad.documentos.store'), $this->datos(['archivo' => $this->pdf('mismo contenido'), 'confirmar_duplicado' => 1]))
            ->assertSessionHasNoErrors();
        $this->assertSame(2, Documento::count());
        $this->assertNotSame($primero->radicado, Documento::latest('id')->first()->radicado);
    }

    public function test_no_revela_duplicados_que_el_usuario_no_puede_ver(): void
    {
        $this->registrar($this->editorSis(), ['archivo' => $this->pdf('secreto')]); // carpeta sin permisos para CON
        $deCon = $this->usuario(areas: [[$this->con, AreaUsuario::EDITOR]]);
        $deContabilidad = $this->nuevaCarpeta('Contabilidad');
        $this->permitir($deContabilidad, $this->con, Nivel::EDITAR);

        $this->actingAs($deCon)->post(route('calidad.documentos.analizar'), ['archivo' => $this->pdf('secreto')])
            ->assertOk()->assertJson(['duplicados' => []]);
        $this->actingAs($deCon)->post(route('calidad.documentos.store'), $this->datos([
            'archivo' => $this->pdf('secreto'), 'area_id' => $this->con->id, 'carpeta_id' => $deContabilidad->id,
        ]))->assertSessionHasNoErrors();
    }

    public function test_analizar_propone_titulo_autor_y_paginas(): void
    {
        $this->actingAs($this->editorSis())
            ->post(route('calidad.documentos.analizar'), ['archivo' => $this->pdf(titulo: 'Política de calidad', autor: 'Gerencia')])
            ->assertOk()->assertJson(['titulo' => 'Política de calidad', 'autor' => 'Gerencia', 'paginas' => 1, 'duplicados' => []]);

        $this->actingAs($this->editorSis())
            ->post(route('calidad.documentos.analizar'), ['archivo' => UploadedFile::fake()->createWithContent('x.pdf', 'texto')])
            ->assertStatus(422);
    }

    public function test_nueva_version_conserva_radicado_e_incrementa_version(): void
    {
        $user = $this->editorSis();
        $doc = $this->registrar($user);

        $this->actingAs($user)->post(route('calidad.documentos.nueva-version', $doc), ['archivo' => $this->pdf('v2'), 'nota' => 'firmas'])
            ->assertSessionHasNoErrors()->assertRedirect(route('calidad.documentos.show', $doc));

        $doc->refresh();
        $this->assertSame(2, $doc->version_actual);
        $this->assertSame([2, 1], $doc->versiones->pluck('version')->all());
        $this->assertSame(2, $doc->versionVigente->version);
        $this->assertSame(1, Documento::count(), 'mismo documento, mismo radicado');
        $this->assertTrue(HistorialCambio::where(['documento_id' => $doc->id, 'campo' => 'version', 'valor_nuevo' => '2 · firmas'])->exists());
        Event::assertDispatched(DocumentoRegistrado::class, fn ($e) => $e->esNuevaVersion && $e->version->version === 2);

        $consulta = $this->usuario(areas: [[$this->sis, AreaUsuario::CONSULTA]]);
        $this->actingAs($consulta)->post(route('calidad.documentos.nueva-version', $doc), ['archivo' => $this->pdf('v3')])->assertForbidden();
    }

    public function test_editar_metadatos_deja_historial_y_moverlo_de_carpeta_confirma_permisos(): void
    {
        $user = $this->editorSis();
        $doc = $this->registrar($user);
        $datos = collect($this->datos())->except(['archivo', 'area_id', 'tipo_documental_id'])->all();
        // Otra carpeta con permisos distintos (SIS editar + CON ver).
        $otra = $this->nuevaCarpeta('Otra');
        $this->permitir($otra, $this->sis, Nivel::EDITAR);
        $this->permitir($otra, $this->con, Nivel::VER);

        $this->actingAs($user)->put(route('calidad.documentos.update', $doc), array_merge($datos, [
            'titulo' => 'Manual de Gestión v2', 'carpeta_id' => $otra->id,
        ]))->assertSessionHasErrors('carpeta_id');
        $this->assertSame($this->carpeta->id, $doc->fresh()->carpeta_id, 'sin confirmar no se mueve ni se edita');
        $this->assertSame('Manual de Gestión', $doc->fresh()->titulo);

        $this->actingAs($user)->put(route('calidad.documentos.update', $doc), array_merge($datos, [
            'titulo' => 'Manual de Gestión v2', 'carpeta_id' => $otra->id, 'confirmar_permisos' => 1,
        ]))->assertSessionHasNoErrors();

        $campos = HistorialCambio::where('documento_id', $doc->id)->pluck('campo')->sort()->values()->all();
        $this->assertSame(['carpeta_id', 'titulo'], $campos);
        $this->assertSame('Manual de Gestión v2', $doc->fresh()->titulo);
        $mover = Auditoria::where(['accion' => 'documento.mover', 'documento_id' => $doc->id])->firstOrFail();
        $this->assertSame(['TCON · CONTABILIDAD (prueba) (Ver)'], $mover->detalle['permisos']['ganan']);
        $this->assertStringContainsString('manual de gestion v2', $doc->fresh()->texto_busqueda);
        $this->assertTrue($doc->fresh()->esVisiblePara($this->usuario(areas: [[$this->con, AreaUsuario::CONSULTA]])));

        $consulta = $this->usuario(areas: [[$this->sis, AreaUsuario::CONSULTA]]);
        $this->actingAs($consulta)->put(route('calidad.documentos.update', $doc), $datos)->assertForbidden();
    }

    public function test_vista_previa_y_descarga_con_url_firmada_y_policy(): void
    {
        $user = $this->editorSis();
        $doc = $this->registrar($user);
        $v = $doc->versiones()->first();
        $vista = URL::temporarySignedRoute('calidad.documentos.vista-previa', now()->addMinutes(5), [$doc, $v]);
        $descarga = URL::temporarySignedRoute('calidad.documentos.descargar', now()->addMinutes(5), [$doc, $v]);

        $r = $this->actingAs($user)->get($vista)->assertOk();
        $this->assertStringContainsString('inline', $r->headers->get('content-disposition'));
        $this->assertSame('application/pdf', $r->headers->get('content-type'));
        $r = $this->actingAs($user)->get($descarga)->assertOk();
        $this->assertStringContainsString('attachment', $r->headers->get('content-disposition'));
        $this->assertStringNotContainsString($v->ruta, $r->headers->get('content-disposition'));

        // Sin firma: 403
        $this->actingAs($user)->get(route('calidad.documentos.descargar', [$doc, $v]))->assertForbidden();
        // Firma válida pero otra área: 403 (la URL compartida no sirve)
        $deCon = $this->usuario(areas: [[$this->con, AreaUsuario::CONSULTA]]);
        $this->actingAs($deCon)->get($descarga)->assertForbidden();

        $this->assertSame(1, Auditoria::where(['accion' => 'documento.vista_previa', 'documento_id' => $doc->id])->count());
        $this->assertSame(1, Auditoria::where(['accion' => 'documento.descargar', 'documento_id' => $doc->id])->count());
    }

    public function test_version_de_otro_documento_responde_404(): void
    {
        $user = $this->editorSis();
        $a = $this->registrar($user, ['archivo' => $this->pdf('a')]);
        $b = $this->registrar($user, ['archivo' => $this->pdf('b')]);
        $url = URL::temporarySignedRoute('calidad.documentos.descargar', now()->addMinutes(5), [$a, $b->versiones()->first()]);

        $this->actingAs($user)->get($url)->assertNotFound();
    }

    public function test_ficha_respeta_visibilidad_y_permisos(): void
    {
        $autor = $this->editorSis();
        $doc = $this->registrar($autor);

        $this->actingAs($autor)->get(route('calidad.documentos.show', $doc))
            ->assertOk()->assertSee($doc->radicado)->assertSee('Editar')->assertSee('Nueva versión');

        $consulta = $this->usuario(areas: [[$this->sis, AreaUsuario::CONSULTA]]);
        $this->actingAs($consulta)->get(route('calidad.documentos.show', $doc))
            ->assertOk()->assertDontSee('Nueva versión');

        $deCon = $this->usuario(areas: [[$this->con, AreaUsuario::CONSULTA]]);
        $this->actingAs($deCon)->get(route('calidad.documentos.show', $doc))->assertForbidden();
        $this->assertTrue(Auditoria::where(['accion' => 'documento.ver', 'documento_id' => $doc->id, 'user_id' => $consulta->id])->exists());
    }

    public function test_eliminar_documento(): void
    {
        $user = $this->editorSis();
        $doc = $this->registrar($user);

        $this->actingAs($user)->delete(route('calidad.documentos.destroy', $doc))->assertRedirect();
        $this->assertSoftDeleted('cal_documentos', ['id' => $doc->id]);
        $this->actingAs($user)->get(route('calidad.documentos.show', $doc->id))->assertNotFound();
    }

    public function test_formulario_de_registro_carga(): void
    {
        $this->actingAs($this->editorSis())->get(route('calidad.documentos.create', ['carpeta' => $this->carpeta->id]))
            ->assertOk()->assertSee('Registrar documento')->assertSee('TSIS · SISTEMAS (prueba)')->assertDontSee('TCON · CONTABILIDAD (prueba)</option>', false);
    }
}
