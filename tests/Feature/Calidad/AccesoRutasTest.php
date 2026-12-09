<?php

namespace Tests\Feature\Calidad;

use App\Models\Calidad\AreaUsuario;
use App\Models\Calidad\Auditoria;
use App\Services\Calidad\CalidadAcceso;

/** Middleware calidad.autorizacion y pantalla de usuarios por área. */
class AccesoRutasTest extends CalidadTestCase
{
    public function test_sin_sesion_redirige_al_login(): void
    {
        $this->get(route('calidad.inicio'))->assertRedirect();
    }

    public function test_sin_permiso_del_modulo_responde_403(): void
    {
        $this->actingAs($this->usuario(permisos: []))
            ->get(route('calidad.inicio'))->assertForbidden();
    }

    public function test_con_acceso_entra_al_inicio_pero_no_a_areas(): void
    {
        $user = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);

        $this->actingAs($user)->get(route('calidad.inicio'))
            ->assertOk()->assertSee('Información Documentada')->assertSee($this->sis->nombre);
        $this->actingAs($user)->get(route('calidad.areas.index'))->assertForbidden();
        $this->actingAs($user)->getJson(route('calidad.areas.buscar-usuarios', ['q' => 'ab']))->assertForbidden();
        $this->actingAs($user)->post(route('calidad.areas.miembros.store'), [])->assertForbidden();
    }

    public function test_gestor_de_areas_asigna_cambia_y_quita_con_auditoria(): void
    {
        $admin = $this->usuario([CalidadAcceso::ACCEDER, CalidadAcceso::AREAS]);
        $persona = $this->usuario();

        $this->actingAs($admin)->get(route('calidad.areas.index', ['area' => $this->sis->id]))
            ->assertOk()->assertSee('Usuarios por área')->assertSee('TSIS');

        $this->actingAs($admin)->post(route('calidad.areas.miembros.store'), [
            'area_id' => $this->sis->id, 'user_id' => $persona->id, 'rol' => AreaUsuario::EDITOR,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $miembro = AreaUsuario::where(['area_id' => $this->sis->id, 'user_id' => $persona->id])->firstOrFail();
        $this->assertSame(AreaUsuario::EDITOR, $miembro->rol);
        $this->assertTrue(CalidadAcceso::editaEnArea($persona, $this->sis->id));

        $this->actingAs($admin)->patch(route('calidad.areas.miembros.update', $miembro), ['rol' => AreaUsuario::CONSULTA])
            ->assertRedirect();
        $this->assertSame(AreaUsuario::CONSULTA, $miembro->fresh()->rol);

        $this->actingAs($admin)->delete(route('calidad.areas.miembros.destroy', $miembro))->assertRedirect();
        $this->assertNull($miembro->fresh());

        $acciones = Auditoria::where('user_id', $admin->id)->orderBy('id')->pluck('accion')->all();
        $this->assertSame(['area.asignar', 'area.cambiar_rol', 'area.quitar'], $acciones);
    }

    public function test_validacion_en_espanol_al_asignar(): void
    {
        $admin = $this->usuario([CalidadAcceso::ACCEDER, CalidadAcceso::AREAS]);

        $this->actingAs($admin)->post(route('calidad.areas.miembros.store'), ['area_id' => $this->sis->id, 'rol' => 'jefe'])
            ->assertSessionHasErrors(['user_id' => 'Selecciona el usuario.', 'rol' => 'El rol debe ser consulta, editor o responsable.']);
    }

    public function test_codigo_de_area_unico_y_en_mayusculas(): void
    {
        $admin = $this->usuario([CalidadAcceso::ACCEDER, CalidadAcceso::AREAS]);

        $this->actingAs($admin)->patch(route('calidad.areas.codigo', $this->sis), ['codigo' => 'tcon'])
            ->assertSessionHasErrors(['codigo' => 'Ese código ya lo usa otra área.']);

        $this->actingAs($admin)->patch(route('calidad.areas.codigo', $this->sis), ['codigo' => 'sist'])
            ->assertSessionHasNoErrors();
        $this->assertSame('SIST', $this->sis->fresh()->codigo);
    }

    public function test_buscar_usuarios_devuelve_json(): void
    {
        $admin = $this->usuario([CalidadAcceso::ACCEDER, CalidadAcceso::AREAS]);
        $persona = $this->usuario();

        $this->actingAs($admin)->getJson(route('calidad.areas.buscar-usuarios', ['q' => $persona->email]))
            ->assertOk()->assertJsonFragment(['id' => $persona->id]);
    }
}
