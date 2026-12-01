<?php

namespace Tests\Feature\Calidad;

use App\Models\Calidad\Auditoria;
use App\Models\Calidad\AreaUsuario;
use App\Models\Calidad\Carpeta;
use App\Models\Calidad\Documento;
use App\Services\Calidad\CalidadAcceso;

/** Gestión de carpetas (CarpetaService + CarpetaController) y explorador. */
class CarpetasTest extends CalidadTestCase
{
    /** Crea raíces (calidad.carpetas.gestionar) a nombre de SIS, donde es responsable: las administra. */
    private function gestor()
    {
        return $this->usuario([CalidadAcceso::ACCEDER, CalidadAcceso::ESCRIBIR, CalidadAcceso::CARPETAS], areas: [[$this->sis, AreaUsuario::RESPONSABLE]]);
    }

    private function crear(string $nombre, ?Carpeta $padre = null, $user = null): Carpeta
    {
        $this->actingAs($user ?? $this->gestor())
            ->post(route('calidad.carpetas.store'), ['nombre' => $nombre, 'parent_id' => $padre?->id] + ($padre ? [] : ['area_id' => $this->sis->id]))
            ->assertSessionHasNoErrors();

        return Carpeta::where('nombre', trim(preg_replace('/\s+/', ' ', $nombre)))
            ->when($padre, fn ($q) => $q->where('parent_id', $padre->id), fn ($q) => $q->whereNull('parent_id'))->firstOrFail();
    }

    public function test_crea_raiz_y_subcarpeta_con_ruta_y_nivel(): void
    {
        $raiz = $this->crear('Procesos');
        $hija = $this->crear('Manuales', $raiz);

        $this->assertSame("/{$raiz->id}/", $raiz->path);
        $this->assertSame(0, $raiz->nivel);
        $this->assertSame("/{$raiz->id}/{$hija->id}/", $hija->path);
        $this->assertSame(1, $hija->nivel);
        $this->assertTrue(Auditoria::where('accion', 'carpeta.crear')->where('carpeta_id', $hija->id)->exists());
    }

    public function test_no_permite_nombres_duplicados_en_la_misma_carpeta_padre(): void
    {
        $gestor = $this->gestor();
        $raiz = $this->crear('Procesos', user: $gestor);
        $this->crear('Actas', $raiz, $gestor);

        $this->actingAs($gestor)->post(route('calidad.carpetas.store'), ['nombre' => '  ACTAS ', 'parent_id' => $raiz->id])
            ->assertSessionHasErrors(['nombre' => 'Ya existe una carpeta llamada «ACTAS» en esta ubicación.']);

        // En otra carpeta padre sí se permite el mismo nombre
        $otra = $this->crear('Contratos', user: $gestor);
        $this->crear('Actas', $otra, $gestor);
        $this->assertSame(2, Carpeta::where('nombre', 'Actas')->count());
    }

    public function test_sanea_el_nombre(): void
    {
        $gestor = $this->gestor();
        $this->actingAs($gestor)->post(route('calidad.carpetas.store'), ['nombre' => 'Informes/2026 <b>Q1</b>', 'area_id' => $this->sis->id])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Carpeta::where('nombre', 'Informes 2026 Q1')->exists());

        $this->actingAs($gestor)->post(route('calidad.carpetas.store'), ['nombre' => ' / ', 'area_id' => $this->sis->id])
            ->assertSessionHasErrors(['nombre' => 'Escribe un nombre válido para la carpeta.']);
    }

    public function test_renombrar_respeta_duplicados(): void
    {
        $gestor = $this->gestor();
        $a = $this->crear('A', user: $gestor);
        $this->crear('B', user: $gestor);

        $this->actingAs($gestor)->patch(route('calidad.carpetas.update', $a), ['nombre' => 'b'])
            ->assertSessionHasErrors('nombre');
        $this->actingAs($gestor)->patch(route('calidad.carpetas.update', $a), ['nombre' => 'A renombrada'])
            ->assertSessionHasNoErrors();
        $this->assertSame('A renombrada', $a->fresh()->nombre);
    }

    public function test_mover_actualiza_ruta_y_nivel_de_todo_el_subarbol(): void
    {
        $gestor = $this->gestor();
        $a = $this->crear('A', user: $gestor);
        $a1 = $this->crear('A1', $a, $gestor);
        $a11 = $this->crear('A11', $a1, $gestor);
        $b = $this->crear('B', user: $gestor);

        $this->actingAs($gestor)->patch(route('calidad.carpetas.mover', $a1), ['destino_id' => $b->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($b->id, $a1->fresh()->parent_id);
        $this->assertSame("/{$b->id}/{$a1->id}/", $a1->fresh()->path);
        $this->assertSame("/{$b->id}/{$a1->id}/{$a11->id}/", $a11->fresh()->path);
        $this->assertSame(2, $a11->fresh()->nivel);

        // A la raíz
        $this->actingAs($gestor)->patch(route('calidad.carpetas.mover', $a1), ['destino_id' => null])->assertSessionHasNoErrors();
        $this->assertSame("/{$a1->id}/{$a11->id}/", $a11->fresh()->path);
        $this->assertSame(1, $a11->fresh()->nivel);
    }

    public function test_no_se_puede_mover_dentro_de_si_misma_ni_de_una_subcarpeta(): void
    {
        $gestor = $this->gestor();
        $a = $this->crear('A', user: $gestor);
        $a1 = $this->crear('A1', $a, $gestor);

        $this->actingAs($gestor)->patch(route('calidad.carpetas.mover', $a), ['destino_id' => $a1->id])
            ->assertSessionHasErrors('destino');
        $this->actingAs($gestor)->patch(route('calidad.carpetas.mover', $a), ['destino_id' => $a->id])
            ->assertSessionHasErrors('destino');
        $this->assertNull($a->fresh()->parent_id);
    }

    public function test_mover_respeta_nombres_duplicados_en_el_destino(): void
    {
        $gestor = $this->gestor();
        $a = $this->crear('A', user: $gestor);
        $b = $this->crear('B', user: $gestor);
        $this->crear('Actas', $b, $gestor);
        $actasA = $this->crear('Actas', $a, $gestor);

        $this->actingAs($gestor)->patch(route('calidad.carpetas.mover', $actasA), ['destino_id' => $b->id])
            ->assertSessionHasErrors('nombre');
    }

    public function test_eliminar_vacia_y_con_contenido_exige_confirmacion(): void
    {
        $gestor = $this->gestor();
        $vacia = $this->crear('Vacía', user: $gestor);
        $this->actingAs($gestor)->delete(route('calidad.carpetas.destroy', $vacia))->assertSessionHasNoErrors();
        $this->assertSoftDeleted('cal_carpetas', ['id' => $vacia->id]);

        $a = $this->crear('A', user: $gestor);
        $a1 = $this->crear('A1', $a, $gestor);
        $autor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $doc = $this->documento($this->sis, $autor, ['carpeta_id' => $a1->id]);

        $this->actingAs($gestor)->getJson(route('calidad.carpetas.contenido', $a))
            ->assertOk()->assertExactJson(['subcarpetas' => 1, 'documentos' => 1]);

        $this->actingAs($gestor)->delete(route('calidad.carpetas.destroy', $a))->assertSessionHasErrors('confirmar');
        $this->assertNotSoftDeleted('cal_carpetas', ['id' => $a->id]);

        $this->actingAs($gestor)->delete(route('calidad.carpetas.destroy', $a), ['confirmar' => 1])->assertSessionHasNoErrors();
        $this->assertSoftDeleted('cal_carpetas', ['id' => $a->id]);
        $this->assertSoftDeleted('cal_carpetas', ['id' => $a1->id]);
        $this->assertSoftDeleted('cal_documentos', ['id' => $doc->id]);
    }

    public function test_no_elimina_si_hay_documentos_que_no_puede_eliminar(): void
    {
        $gestor = $this->gestor();   // administra A, pero no un documento de CON con permisos propios
        $a = $this->crear('A', user: $gestor);
        $autor = $this->usuario(areas: [[$this->con, AreaUsuario::EDITOR]]);
        $this->documento($this->con, $autor, ['carpeta_id' => $a->id, 'hereda_permisos' => false]);

        $this->actingAs($gestor)->delete(route('calidad.carpetas.destroy', $a), ['confirmar' => 1])
            ->assertSessionHasErrors('confirmar');
        $this->assertNotSoftDeleted('cal_carpetas', ['id' => $a->id]);
    }

    public function test_sin_permiso_de_gestion_no_crea_renombra_mueve_ni_elimina(): void
    {
        $user = $this->usuario();
        $c = $this->crear('A');

        $this->actingAs($user)->post(route('calidad.carpetas.store'), ['nombre' => 'X'])->assertForbidden();
        $this->actingAs($user)->patch(route('calidad.carpetas.update', $c), ['nombre' => 'X'])->assertForbidden();
        $this->actingAs($user)->patch(route('calidad.carpetas.mover', $c), ['destino_id' => null])->assertForbidden();
        $this->actingAs($user)->delete(route('calidad.carpetas.destroy', $c))->assertForbidden();
    }

    public function test_explorador_muestra_solo_documentos_visibles_y_breadcrumbs(): void
    {
        $a = $this->crear('Procesos');
        $a1 = $this->crear('Manuales', $a);
        $autor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $this->documento($this->sis, $autor, ['carpeta_id' => $a1->id, 'titulo' => 'Manual secreto de Sistemas']);
        $publico = $this->documento($this->sis, $autor, ['carpeta_id' => $a1->id, 'titulo' => 'Manual público', 'hereda_permisos' => false]);
        $this->permitir($publico, null, \App\Services\Calidad\Permisos\Nivel::VER);

        $deContabilidad = $this->usuario(areas: [[$this->con, AreaUsuario::CONSULTA]]);
        $this->actingAs($deContabilidad)->get(route('calidad.carpetas.explorar', $a1))
            ->assertOk()
            ->assertSee('Procesos')->assertSee('Manuales')          // breadcrumbs y árbol
            ->assertSee('Manual público')
            ->assertDontSee('Manual secreto de Sistemas')
            ->assertDontSee('Nueva carpeta');                       // no gestiona carpetas

        $this->actingAs($autor)->get(route('calidad.carpetas.explorar', ['carpeta' => $a1, 'vista' => 'cuadricula']))
            ->assertOk()->assertSee('Manual secreto de Sistemas');
    }

    public function test_ocultar_carpetas_vacias_configurable(): void
    {
        $con = $this->crear('Con documentos');
        $vacia = $this->crear('Sin documentos');
        $autor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $this->documento($this->sis, $autor, ['carpeta_id' => $con->id]);
        $this->permitir($con, null, \App\Services\Calidad\Permisos\Nivel::VER);
        $this->permitir($vacia, null, \App\Services\Calidad\Permisos\Nivel::VER);
        $lector = $this->usuario();

        config(['documentos.ocultar_carpetas_vacias' => true]);
        $this->flushSession(); // el mensaje flash "Carpeta «Sin documentos» creada" no debe contar
        $this->actingAs($lector)->get(route('calidad.carpetas.explorar'))
            ->assertOk()->assertSee('Con documentos')->assertDontSee('Sin documentos');
        $this->actingAs($lector)->get(route('calidad.carpetas.explorar', $vacia))->assertForbidden();

        config(['documentos.ocultar_carpetas_vacias' => false]);
        $this->actingAs($lector)->get(route('calidad.carpetas.explorar'))->assertSee('Sin documentos');
    }
}
