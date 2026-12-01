<?php

namespace Tests\Feature\Calidad;

use App\Models\Calidad\AreaUsuario;
use App\Services\Calidad\Permisos\Nivel;

/**
 * Documento::visiblesPara($user) con el modelo de herencia: el scope eficiente y el resolvedor
 * (nivel por elemento) deben coincidir siempre.
 */
class VisibilidadDocumentosTest extends CalidadTestCase
{
    public function test_usuario_de_otra_area_no_ve_documento_sin_permisos(): void
    {
        $doc = $this->documento($this->sis, $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]));
        $deCon = $this->usuario(areas: [[$this->con, AreaUsuario::EDITOR]]);

        $this->assertSame([], $this->visibles($deCon, $doc));
        $this->assertSame(Nivel::NINGUNO, $this->nivel($deCon, $doc));
    }

    public function test_area_propietaria_siempre_lo_ve_aunque_la_carpeta_no_le_de_permisos(): void
    {
        $doc = $this->documento($this->sis, $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]));
        $consulta = $this->usuario(areas: [[$this->sis, AreaUsuario::CONSULTA]]);
        $editor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);

        $this->assertSame([$doc->radicado], $this->visibles($consulta, $doc));
        $this->assertSame(Nivel::DESCARGAR, $this->nivel($consulta, $doc), 'piso de consulta');
        $this->assertSame(Nivel::EDITAR, $this->nivel($editor, $doc), 'piso de editor');
    }

    public function test_todos_da_acceso_a_cualquier_usuario_del_modulo(): void
    {
        $this->permitir($this->carpeta, null, Nivel::VER);
        $doc = $this->documento($this->sis, $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]));
        $sinArea = $this->usuario();

        $this->assertSame([$doc->radicado], $this->visibles($sinArea, $doc));
        $this->assertSame([], $this->visibles($this->usuario(permisos: []), $doc), 'sin calidad.acceder no ve nada');
    }

    public function test_permiso_de_area_en_la_carpeta_lo_ven_sus_miembros(): void
    {
        $this->permitir($this->carpeta, $this->con, Nivel::VER);
        $doc = $this->documento($this->sis, $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]));
        $deCon = $this->usuario(areas: [[$this->con, AreaUsuario::CONSULTA]]);
        $otra = \App\Models\Sgrh\Area::create(['nombre' => 'OTRA (prueba)', 'codigo' => 'TOTR', 'activo' => true]);

        $this->assertSame([$doc->radicado], $this->visibles($deCon, $doc));
        $this->assertSame([], $this->visibles($this->usuario(areas: [[$otra, AreaUsuario::RESPONSABLE]]), $doc));
    }

    public function test_documento_con_permisos_propios_no_toma_los_de_la_carpeta(): void
    {
        $this->permitir($this->carpeta, $this->con, Nivel::VER);
        $autor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $propio = $this->documento($this->sis, $autor, ['hereda_permisos' => false]);
        $heredado = $this->documento($this->sis, $autor);
        $invitado = $this->usuario();
        $this->permitir($propio, $invitado, Nivel::DESCARGAR);
        $deCon = $this->usuario(areas: [[$this->con, AreaUsuario::CONSULTA]]);

        $this->assertSame([$heredado->radicado], $this->visibles($deCon, $propio, $heredado));
        $this->assertSame([$propio->radicado], $this->visibles($invitado, $propio, $heredado));
    }

    public function test_administrador_documental_ve_todo(): void
    {
        $doc = $this->documento($this->sis, $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]), ['hereda_permisos' => false]);

        $this->assertSame([$doc->radicado], $this->visibles($this->administrador(), $doc));
        $this->assertSame(Nivel::ADMINISTRAR, $this->nivel($this->administrador(), $doc));
    }

    public function test_documento_eliminado_no_aparece(): void
    {
        $this->permitir($this->carpeta, null, Nivel::VER);
        $doc = $this->documento($this->sis, $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]));
        $doc->delete();

        $this->assertSame([], $this->visibles($this->administrador(), $doc));
    }

    public function test_el_scope_y_el_resolvedor_coinciden_en_todos_los_casos(): void
    {
        $sub = $this->nuevaCarpeta('Sub', $this->carpeta);
        $propia = $this->nuevaCarpeta('Propia', $this->carpeta);
        $propia->update(['hereda_permisos' => false]);
        \App\Models\Calidad\Carpeta::whereKey($propia->id)->update(['fuente_permisos_id' => $propia->id]);
        $this->permitir($this->carpeta, $this->con, Nivel::DESCARGAR);
        $this->permitir($propia->fresh(), null, Nivel::VER);

        $autor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $docs = [
            $this->documento($this->sis, $autor),
            $this->documento($this->con, $autor, ['carpeta_id' => $sub->id]),
            $this->documento($this->sis, $autor, ['carpeta_id' => $propia->id]),
            $this->documento($this->sis, $autor, ['carpeta_id' => $sub->id, 'hereda_permisos' => false]),
        ];
        $usuarios = [
            $this->usuario(), $this->usuario(areas: [[$this->sis, AreaUsuario::CONSULTA]]),
            $this->usuario(areas: [[$this->con, AreaUsuario::EDITOR]]), $this->usuario([\App\Services\Calidad\CalidadAcceso::ACCEDER]),
        ];

        foreach ($usuarios as $i => $u) {
            foreach ([Nivel::VER, Nivel::DESCARGAR, Nivel::EDITAR] as $minimo) {
                $porScope = \App\Models\Calidad\Documento::conNivel($u, $minimo)->whereIn('id', collect($docs)->pluck('id'))->orderBy('id')->pluck('id')->all();
                $porResolvedor = collect($docs)->filter(fn ($d) => $this->nivel($u, $d) >= $minimo)->pluck('id')->values()->all();
                $this->assertSame($porResolvedor, $porScope, "usuario #{$i}, mínimo " . Nivel::nombre($minimo));
            }
        }
    }
}
