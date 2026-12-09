<?php

namespace Tests\Feature\Calidad;

use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Proceso;
use App\Services\Calidad\CalidadAcceso;

/** Mapa de procesos (tipo → proceso → subproceso) en Calidad → Usuarios por área. */
class MapaProcesosTest extends CalidadTestCase
{
    private function gestor()
    {
        return $this->usuario([CalidadAcceso::ACCEDER, CalidadAcceso::AREAS]);
    }

    public function test_la_migracion_precarga_el_esquema_y_se_ve_en_la_pantalla(): void
    {
        $this->assertSame(4, Proceso::whereNull('padre_id')->count());
        $humana = Proceso::where('nombre', 'GESTIÓN HUMANA')->firstOrFail();
        $this->assertSame(Proceso::PROCESO, $humana->nivel);
        $this->assertSame('PROCESOS DE APOYO', $humana->padre->nombre);
        $this->assertSame(4, $humana->hijos()->count());

        $this->actingAs($this->gestor())->get(route('calidad.areas.index'))
            ->assertOk()->assertSee('Mapa de procesos')->assertSee('PROCESOS MISIONALES')->assertSee('TESORERÍA');
    }

    public function test_solo_con_permiso_de_areas(): void
    {
        $sinPermiso = $this->usuario();
        $this->actingAs($sinPermiso)->post(route('calidad.areas.procesos.store'), ['nombre' => 'Nuevo'])->assertForbidden();
        $p = Proceso::firstOrFail();
        $this->actingAs($sinPermiso)->patch(route('calidad.areas.procesos.update', $p), ['nombre' => 'X'])->assertForbidden();
        $this->actingAs($sinPermiso)->delete(route('calidad.areas.procesos.destroy', $p))->assertForbidden();
    }

    public function test_agrega_en_cada_nivel_en_mayusculas_y_sin_duplicados(): void
    {
        $g = $this->gestor();
        $this->actingAs($g)->post(route('calidad.areas.procesos.store'), ['nombre' => '  procesos   de prueba '])
            ->assertSessionHasNoErrors();
        $tipo = Proceso::where('nombre', 'PROCESOS DE PRUEBA')->whereNull('padre_id')->firstOrFail();
        $this->assertSame(Proceso::TIPO, $tipo->nivel);
        $this->assertTrue(Auditoria::where('accion', 'proceso.crear')->where('detalle->id', $tipo->id)->exists());

        $this->actingAs($g)->post(route('calidad.areas.procesos.store'), ['padre_id' => $tipo->id, 'nombre' => 'Proceso uno']);
        $proc = Proceso::where('padre_id', $tipo->id)->firstOrFail();
        $this->assertSame(Proceso::PROCESO, $proc->nivel);

        $this->actingAs($g)->post(route('calidad.areas.procesos.store'), ['padre_id' => $proc->id, 'nombre' => 'Sub uno']);
        $sub = Proceso::where('padre_id', $proc->id)->firstOrFail();
        $this->assertSame(Proceso::SUBPROCESO, $sub->nivel);

        // Mismo nombre en el mismo nivel: rechazado (sin importar mayúsculas)
        $this->actingAs($g)->post(route('calidad.areas.procesos.store'), ['padre_id' => $tipo->id, 'nombre' => 'PROCESO UNO'])
            ->assertSessionHasErrors(['nombre' => 'Ya existe un elemento con ese nombre en el mismo nivel.']);

        // No hay cuarto nivel
        $this->actingAs($g)->post(route('calidad.areas.procesos.store'), ['padre_id' => $sub->id, 'nombre' => 'Nivel cuatro'])
            ->assertSessionHasErrors('padre_id');
    }

    public function test_edita_desactiva_y_solo_elimina_sin_elementos_debajo(): void
    {
        $g = $this->gestor();
        $tipo = Proceso::create(['nivel' => Proceso::TIPO, 'nombre' => 'TIPO PRUEBA']);
        $proc = Proceso::create(['padre_id' => $tipo->id, 'nivel' => Proceso::PROCESO, 'nombre' => 'PROC PRUEBA']);

        $this->actingAs($g)->patch(route('calidad.areas.procesos.update', $tipo), ['nombre' => 'Tipo renombrado'])
            ->assertSessionHasNoErrors();
        $this->assertSame('TIPO RENOMBRADO', $tipo->fresh()->nombre);
        $this->assertFalse($tipo->fresh()->activo); // sin la casilla «Activo» queda inactivo

        $this->actingAs($g)->delete(route('calidad.areas.procesos.destroy', $tipo))->assertSessionHasErrors('proceso');
        $this->assertNotNull($tipo->fresh());

        $this->actingAs($g)->delete(route('calidad.areas.procesos.destroy', $proc))->assertSessionHasNoErrors();
        $this->assertNull($proc->fresh());
        $this->actingAs($g)->delete(route('calidad.areas.procesos.destroy', $tipo))->assertSessionHasNoErrors();
        $this->assertNull($tipo->fresh());
        $this->assertTrue(Auditoria::where('accion', 'proceso.eliminar')->where('detalle->id', $proc->id)->exists());
    }

    public function test_asigna_proceso_y_subproceso_al_area(): void
    {
        $g = $this->gestor();
        $financiera = Proceso::where('nombre', 'GESTIÓN FINANCIERA')->firstOrFail();
        $tesoreria = Proceso::where('nombre', 'TESORERÍA')->firstOrFail();
        $credito = Proceso::where('nombre', 'CRÉDITO')->firstOrFail();

        // Solo proceso
        $this->actingAs($g)->patch(route('calidad.areas.proceso', $this->sis), ['proceso_id' => $credito->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($credito->id, $this->sis->fresh()->cal_proceso_id);
        $this->assertSame('PROCESOS MISIONALES › CRÉDITO', $this->sis->fresh()->calidadProceso->ruta);

        // Proceso + subproceso: se guarda el subproceso
        $this->actingAs($g)->patch(route('calidad.areas.proceso', $this->sis), ['proceso_id' => $financiera->id, 'subproceso_id' => $tesoreria->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($tesoreria->id, $this->sis->fresh()->cal_proceso_id);
        $this->assertTrue(Auditoria::where('accion', 'area.proceso')->where('detalle->area_id', $this->sis->id)->exists());
        $this->actingAs($g)->get(route('calidad.areas.index', ['area' => $this->sis->id]))
            ->assertOk()->assertSee('PROCESOS DE APOYO › GESTIÓN FINANCIERA › TESORERÍA');

        // Subproceso de otro proceso, o un tipo como proceso: rechazados
        $this->actingAs($g)->patch(route('calidad.areas.proceso', $this->sis), ['proceso_id' => $credito->id, 'subproceso_id' => $tesoreria->id])
            ->assertSessionHasErrors('subproceso_id');
        $this->actingAs($g)->patch(route('calidad.areas.proceso', $this->sis), ['proceso_id' => $financiera->padre_id])
            ->assertSessionHasErrors('proceso_id');
        $this->assertSame($tesoreria->id, $this->sis->fresh()->cal_proceso_id);

        // Con áreas asignadas no se elimina
        $this->actingAs($g)->delete(route('calidad.areas.procesos.destroy', $tesoreria))->assertSessionHasErrors('proceso');

        // Inactivo: no se asigna a un área nueva
        $credito->update(['activo' => false]);
        $this->actingAs($g)->patch(route('calidad.areas.proceso', $this->sis), ['proceso_id' => $credito->id])
            ->assertSessionHasErrors('proceso_id');

        // Vacío: el área queda sin proceso
        $this->actingAs($g)->patch(route('calidad.areas.proceso', $this->sis), [])->assertSessionHasNoErrors();
        $this->assertNull($this->sis->fresh()->cal_proceso_id);

        // Sin permiso de áreas: prohibido
        $this->actingAs($this->usuario())->patch(route('calidad.areas.proceso', $this->sis), ['proceso_id' => $credito->id])->assertForbidden();
    }
}
