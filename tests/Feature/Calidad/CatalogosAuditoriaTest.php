<?php

namespace Tests\Feature\Calidad;

use App\Models\Calidad\AreaUsuario;
use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Documento;
use App\Models\Calidad\EstadoDocumento;
use App\Models\Calidad\Serie;
use App\Models\Calidad\TipoDocumental;
use App\Services\Calidad\CalidadAcceso;

/** Paso 8: administración de catálogos (tipos, series, estados) y consulta de la auditoría. */
class CatalogosAuditoriaTest extends CalidadTestCase
{
    private function gestor()
    {
        return $this->usuario([CalidadAcceso::ACCEDER, CalidadAcceso::CATALOGOS]);
    }

    private function datosTipo(array $extra = []): array
    {
        return array_merge(['nombre' => 'Instructivo (prueba)', 'codigo' => 'tins', 'activo' => 1], $extra);
    }

    public function test_solo_con_permiso_de_catalogos(): void
    {
        $sinPermiso = $this->usuario();
        $this->actingAs($sinPermiso)->get(route('calidad.catalogos.index'))->assertForbidden();
        $this->actingAs($sinPermiso)->post(route('calidad.catalogos.store', 'tipos'), $this->datosTipo())->assertForbidden();
        $this->actingAs($sinPermiso)->get(route('calidad.inicio'))->assertDontSee(route('calidad.catalogos.index'));

        $g = $this->gestor();
        foreach (['tipos', 'series', 'estados'] as $c) {
            $this->actingAs($g)->get(route('calidad.catalogos.index', $c))->assertOk()->assertSee('Catálogos documentales');
        }
        $this->actingAs($g)->get('/calidad/catalogos/otro')->assertNotFound();
    }

    public function test_crea_tipo_con_codigo_en_mayusculas_y_valida_en_espanol(): void
    {
        $g = $this->gestor();
        $this->actingAs($g)->post(route('calidad.catalogos.store', 'tipos'), $this->datosTipo())
            ->assertRedirect(route('calidad.catalogos.index', 'tipos'))->assertSessionHasNoErrors();

        $tipo = TipoDocumental::where('codigo', 'TINS')->firstOrFail();
        $this->assertTrue($tipo->activo);
        $this->assertTrue(Auditoria::where('accion', 'catalogo.crear')->where('detalle->id', $tipo->id)->exists());

        $this->actingAs($g)->post(route('calidad.catalogos.store', 'tipos'), $this->datosTipo(['codigo' => 'TI NS']))
            ->assertSessionHasErrors(['codigo' => 'El código del tipo debe tener de 2 a 10 letras o números, sin espacios (entra en el radicado).']);
        $this->actingAs($g)->post(route('calidad.catalogos.store', 'tipos'), $this->datosTipo(['codigo' => 'TINS2']))
            ->assertSessionHasErrors(['nombre' => 'Ya existe un elemento con ese nombre.']);
    }

    public function test_tipo_usado_no_cambia_codigo_ni_se_elimina_pero_se_desactiva(): void
    {
        $g = $this->gestor();
        $tipo = TipoDocumental::find($this->tipoId);
        $this->documento($this->sis, $g);

        $this->actingAs($g)->put(route('calidad.catalogos.update', ['tipos', $tipo->id]), $this->datosTipo(['nombre' => 'Manual v2', 'codigo' => 'OTRO']))
            ->assertSessionHasErrors(['codigo' => 'No se puede cambiar el código: ya hay 1 documento(s) con radicados que lo usan.']);
        $this->assertSame('TMAN', $tipo->fresh()->codigo);

        $this->actingAs($g)->delete(route('calidad.catalogos.destroy', ['tipos', $tipo->id]))->assertSessionHasErrors('eliminar');
        $this->assertNotNull($tipo->fresh());

        // Para desactivarlo debe quedar otro tipo activo.
        TipoDocumental::create(['nombre' => 'Otro (prueba)', 'codigo' => 'TOTR']);
        $this->actingAs($g)->put(route('calidad.catalogos.update', ['tipos', $tipo->id]), ['nombre' => 'Manual v2', 'codigo' => 'TMAN', 'activo' => 0])
            ->assertSessionHasNoErrors();
        $this->assertFalse($tipo->fresh()->activo);
        $this->assertSame('Manual v2', $tipo->fresh()->nombre);
        $this->assertTrue(Auditoria::where('accion', 'catalogo.editar')->where('detalle->id', $tipo->id)->exists());

        // Inactivo: ya no se ofrece al registrar.
        $editor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $this->actingAs($editor)->get(route('calidad.documentos.create'))->assertOk()->assertDontSee('Manual v2');
    }

    public function test_tipo_sin_uso_se_elimina(): void
    {
        $g = $this->gestor();
        $libre = TipoDocumental::create(['nombre' => 'Libre (prueba)', 'codigo' => 'TLIB']);

        $this->actingAs($g)->delete(route('calidad.catalogos.destroy', ['tipos', $libre->id]))->assertSessionHasNoErrors();
        $this->assertNull(TipoDocumental::find($libre->id));
        $this->assertTrue(Auditoria::where('accion', 'catalogo.eliminar')->where('detalle->id', $libre->id)->exists());
    }

    public function test_siempre_queda_un_estado_activo_y_su_codigo_no_cambia(): void
    {
        $g = $this->gestor();
        EstadoDocumento::where('id', '!=', $this->estadoId)->update(['activo' => false]);
        $estado = EstadoDocumento::find($this->estadoId);
        $datos = ['nombre' => 'Vigente (prueba)', 'codigo' => 'cambiado', 'color' => 'success', 'es_vigente' => 1, 'orden' => 1];

        $this->actingAs($g)->put(route('calidad.catalogos.update', ['estados', $estado->id]), $datos + ['activo' => 0])
            ->assertSessionHasErrors(['activo' => 'Debe quedar al menos un estado activo.']);

        $this->actingAs($g)->put(route('calidad.catalogos.update', ['estados', $estado->id]), array_merge($datos, ['activo' => 1, 'color' => 'danger']))
            ->assertSessionHasNoErrors();
        $this->assertSame('tvigente', $estado->fresh()->codigo, 'el código del estado no cambia');
        $this->assertSame('danger', $estado->fresh()->color);

        $this->actingAs($g)->post(route('calidad.catalogos.store', 'estados'), ['nombre' => 'Borrador (prueba)', 'codigo' => 'Borrador X', 'color' => 'secondary'])
            ->assertSessionHasErrors('codigo');
        $this->actingAs($g)->post(route('calidad.catalogos.store', 'estados'), ['nombre' => 'Borrador (prueba)', 'codigo' => 'tborrador', 'color' => 'morado'])
            ->assertSessionHasErrors(['color' => 'Selecciona un color válido.']);
    }

    public function test_series_dos_niveles_y_eliminacion_protegida(): void
    {
        $g = $this->gestor();
        $post = fn (array $d) => $this->actingAs($g)->post(route('calidad.catalogos.store', 'series'), $d + ['activo' => 1]);

        $post(['nombre' => 'Actas', 'codigo' => 't100'])->assertSessionHasNoErrors();
        $serie = Serie::where('codigo', 'T100')->firstOrFail();
        $post(['nombre' => 'Actas de comité', 'codigo' => 't100.1', 'parent_id' => $serie->id, 'retencion_anios' => 5])->assertSessionHasNoErrors();
        $sub = Serie::where('codigo', 'T100.1')->firstOrFail();
        $this->assertSame($serie->id, $sub->parent_id);
        $this->assertSame(5, $sub->retencion_anios);

        // Tres niveles no: la padre debe ser una serie principal.
        $post(['nombre' => 'Nivel 3', 'codigo' => 't100.1.1', 'parent_id' => $sub->id])
            ->assertSessionHasErrors(['parent_id' => 'La serie padre debe ser una serie principal (no una subserie).']);
        // Una serie con subseries no puede volverse subserie.
        $otra = Serie::create(['nombre' => 'Contratos', 'codigo' => 'T200']);
        $this->actingAs($g)->put(route('calidad.catalogos.update', ['series', $serie->id]), ['nombre' => 'Actas', 'codigo' => 'T100', 'parent_id' => $otra->id, 'activo' => 1])
            ->assertSessionHasErrors('parent_id');
        // No se elimina con subseries, ni si un documento la usa (evita dejarlo sin serie en silencio).
        $this->actingAs($g)->delete(route('calidad.catalogos.destroy', ['series', $serie->id]))->assertSessionHasErrors('eliminar');
        $this->documento($this->sis, $g, ['serie_id' => $sub->id]);
        $this->actingAs($g)->delete(route('calidad.catalogos.destroy', ['series', $sub->id]))->assertSessionHasErrors('eliminar');
        $this->assertNotNull(Serie::find($sub->id));
    }

    public function test_editar_documento_conserva_serie_y_estado_inactivos(): void
    {
        $autor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $serie = Serie::create(['nombre' => 'Serie que se retira', 'codigo' => 'TRET']);
        $doc = $this->documento($this->sis, $autor, ['serie_id' => $serie->id]);
        $doc->etiquetas()->create(['nombre' => 'tuno']);
        $doc->etiquetas()->create(['nombre' => 'tdos']);
        $serie->update(['activo' => false]);
        $otraInactiva = Serie::create(['nombre' => 'Otra inactiva', 'codigo' => 'TINA', 'activo' => false]);

        $this->actingAs($autor)->get(route('calidad.documentos.edit', $doc))->assertOk()->assertSee('Serie que se retira');

        $datos = ['carpeta_id' => $this->carpeta->id, 'estado_id' => $this->estadoId, 'titulo' => 'Nuevo título', 'asunto' => 'Prueba',
            'etiquetas' => ['tuno', 'tdos'], 'fecha_documento' => now()->subDay()->toDateString()];
        $this->actingAs($autor)->put(route('calidad.documentos.update', $doc), $datos + ['serie_id' => $serie->id])->assertSessionHasNoErrors();
        $this->assertSame('Nuevo título', $doc->fresh()->titulo);
        $this->actingAs($autor)->put(route('calidad.documentos.update', $doc), $datos + ['serie_id' => $otraInactiva->id])
            ->assertSessionHasErrors('serie_id');
    }

    public function test_auditoria_con_filtros_y_permiso(): void
    {
        $sinPermiso = $this->usuario();
        $this->actingAs($sinPermiso)->get(route('calidad.auditoria.index'))->assertForbidden();

        $auditor = $this->usuario([CalidadAcceso::ACCEDER, CalidadAcceso::AUDITORIA]);
        $autor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $doc = $this->documento($this->sis, $autor, ['radicado' => 'TSIS-TMAN-2026-0099']);
        $otro = $this->documento($this->sis, $autor);
        Auditoria::registrar('documento.ver', documento: $doc, userId: $autor->id);
        Auditoria::registrar('documento.descargar', documento: $doc, detalle: ['version' => 1], userId: $autor->id);
        Auditoria::registrar('documento.ver', documento: $otro, userId: $auditor->id);
        Auditoria::registrar('carpeta.crear', carpeta: $this->carpeta, userId: $autor->id);

        $ver = fn (array $p) => $this->actingAs($auditor)->get(route('calidad.auditoria.index', $p))->assertOk();

        $ver(['radicado' => '2026-0099'])->assertSee('2 registros', false)->assertSee('Documento · descargar');
        $ver(['radicado' => '2026-0099', 'accion' => 'documento.descargar'])->assertSee('1 registro<', false)->assertSee('&quot;version&quot;: 1', false);
        $ver(['accion' => 'carpeta', 'usuario' => $autor->email])->assertSee('1 registro<', false)->assertSee($this->carpeta->nombre);
        $ver(['documento_id' => $otro->id])->assertSee($otro->radicado)->assertDontSee('TSIS-TMAN-2026-0099');

        // Documento eliminado: el registro se conserva y se marca.
        $doc->delete();
        $ver(['radicado' => '2026-0099'])->assertSee('eliminado');

        // La ficha ofrece el acceso a la auditoría solo a quien tiene el permiso.
        $this->actingAs($autor)->get(route('calidad.documentos.show', $otro))->assertDontSee(route('calidad.auditoria.index', ['documento_id' => $otro->id]));
    }
}
