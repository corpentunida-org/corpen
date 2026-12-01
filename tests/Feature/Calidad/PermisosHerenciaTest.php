<?php

namespace Tests\Feature\Calidad;

use App\Models\Calidad\AreaUsuario;
use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Carpeta;
use App\Models\Calidad\Permiso;
use App\Models\User;
use App\Services\Calidad\CalidadAcceso;
use App\Services\Calidad\CarpetaService;
use App\Services\Calidad\Permisos\Nivel;
use App\Services\Calidad\Permisos\PermisosService;
use App\Services\Calidad\Permisos\ResolvedorPermisos;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Permisos por herencia de carpetas (modelo tipo SharePoint): herencia en 3 niveles, ruptura y
 * restauración, mover carpetas, conflicto área vs usuario, techos, piso, caché, panel y auditoría.
 */
class PermisosHerenciaTest extends CalidadTestCase
{
    private Carpeta $n1;
    private Carpeta $n2;
    private Carpeta $n3;
    private User $admin;
    private User $deCon;

    protected function setUp(): void
    {
        parent::setUp();
        // /Raíz de prueba (propios) → N1 → N2 → N3, todas heredando.
        $this->n1 = $this->nuevaCarpeta('Contratos', $this->carpeta);
        $this->n2 = $this->nuevaCarpeta('2026', $this->n1);
        $this->n3 = $this->nuevaCarpeta('Proveedores', $this->n2);
        $this->admin = $this->administrador();
        $this->deCon = $this->usuario(areas: [[$this->con, AreaUsuario::EDITOR]]);
    }

    private function servicio(): PermisosService
    {
        return app(PermisosService::class);
    }

    public function test_herencia_en_tres_niveles(): void
    {
        $doc = $this->documento($this->sis, $this->admin, ['carpeta_id' => $this->n3->id]);
        $this->assertSame(Nivel::NINGUNO, $this->nivel($this->deCon, $doc));

        $this->permitir($this->carpeta, $this->con, Nivel::DESCARGAR);

        foreach ([$this->carpeta, $this->n1, $this->n2, $this->n3] as $c) {
            $this->assertSame(Nivel::DESCARGAR, $this->nivel($this->deCon, $c), $c->nombre);
            $this->assertSame($this->carpeta->id, app(ResolvedorPermisos::class)->fuente($c->fresh())->id);
        }
        $this->assertSame(Nivel::DESCARGAR, $this->nivel($this->deCon, $doc));
        $this->assertSame([$doc->radicado], $this->visibles($this->deCon, $doc));
    }

    public function test_romper_copia_los_heredados_y_desde_ahi_son_independientes(): void
    {
        $this->permitir($this->carpeta, $this->con, Nivel::DESCARGAR);
        $doc = $this->documento($this->sis, $this->admin, ['carpeta_id' => $this->n3->id]);

        $this->servicio()->romperHerencia($this->n2, $this->admin);

        $n2 = $this->n2->fresh();
        $this->assertFalse($n2->hereda_permisos);
        $this->assertSame([[Permiso::AREA, $this->con->id, Nivel::DESCARGAR]],
            $n2->permisos()->get()->map(fn ($p) => [$p->sujeto_type, $p->sujeto_id, $p->nivel])->all(), 'copia los heredados');
        $this->assertSame($n2->id, $this->n3->fresh()->fuente_permisos_id, 'la subcarpeta pasa a depender de N2');
        $this->assertSame($this->carpeta->id, $this->n1->fresh()->fuente_permisos_id, 'N1 sigue heredando de la raíz');

        // Cambios independientes: quitar CON en N2 no afecta a N1; subir CON en la raíz no afecta a N2/N3.
        $this->servicio()->quitar($n2, $n2->permisos()->first(), $this->admin);
        Permiso::de($this->carpeta)->update(['nivel' => Nivel::ELIMINAR]);
        ResolvedorPermisos::invalidar();

        $this->assertSame(Nivel::ELIMINAR, $this->nivel($this->deCon, $this->n1));
        $this->assertSame(Nivel::NINGUNO, $this->nivel($this->deCon, $this->n3));
        $this->assertSame([], $this->visibles($this->deCon, $doc));
        $this->assertTrue(Auditoria::where(['accion' => 'herencia.romper', 'carpeta_id' => $n2->id])->exists());
        $this->assertTrue(Auditoria::where(['accion' => 'permiso.quitar', 'carpeta_id' => $n2->id])->exists());
    }

    public function test_restaurar_herencia_vuelve_a_tomar_los_del_padre(): void
    {
        $this->permitir($this->carpeta, $this->con, Nivel::VER);
        $this->servicio()->romperHerencia($this->n2, $this->admin);
        $this->servicio()->asignar($this->n2->fresh(), Permiso::AREA, $this->con->id, Nivel::ELIMINAR, $this->admin);
        $this->assertSame(Nivel::ELIMINAR, $this->nivel($this->deCon, $this->n3));

        $this->servicio()->restaurarHerencia($this->n2->fresh(), $this->admin);

        $this->assertTrue($this->n2->fresh()->hereda_permisos);
        $this->assertSame(0, $this->n2->fresh()->permisos()->count());
        $this->assertSame($this->carpeta->id, $this->n3->fresh()->fuente_permisos_id);
        $this->assertSame(Nivel::VER, $this->nivel($this->deCon, $this->n3));
        $this->assertTrue(Auditoria::where(['accion' => 'herencia.restaurar', 'carpeta_id' => $this->n2->id])->exists());

        // Una raíz no puede restaurar herencia; un elemento que hereda no se edita sin romper.
        $this->expectException(ValidationException::class);
        $this->servicio()->restaurarHerencia($this->carpeta, $this->admin);
    }

    public function test_un_elemento_que_hereda_no_se_modifica_sin_dejar_de_heredar(): void
    {
        $this->expectException(ValidationException::class);
        $this->servicio()->asignar($this->n1, Permiso::AREA, $this->con->id, Nivel::VER, $this->admin);
    }

    public function test_documento_rompe_y_restaura_herencia(): void
    {
        $this->permitir($this->carpeta, $this->con, Nivel::DESCARGAR);
        $doc = $this->documento($this->sis, $this->admin, ['carpeta_id' => $this->n2->id]);

        $this->servicio()->romperHerencia($doc, $this->admin);
        $this->assertSame(Nivel::DESCARGAR, $this->nivel($this->deCon, $doc), 'conserva lo heredado como punto de partida');
        $this->servicio()->quitar($doc->fresh(), $doc->permisos()->first(), $this->admin);
        $this->assertSame([], $this->visibles($this->deCon, $doc));

        $this->servicio()->restaurarHerencia($doc->fresh(), $this->admin);
        $this->assertSame([$doc->radicado], $this->visibles($this->deCon, $doc));
    }

    public function test_mover_una_carpeta_que_hereda_cambia_sus_permisos_y_pide_confirmar(): void
    {
        // Destino con permisos propios distintos: /Otra (CON ver + usuario X editar).
        $otra = $this->nuevaCarpeta('Otra');
        $x = $this->usuario();
        $this->permitir($otra, $this->con, Nivel::VER);
        $this->permitir($this->carpeta, $this->con, Nivel::ELIMINAR);
        $this->permitir($this->carpeta, $x, Nivel::EDITAR);
        $doc = $this->documento($this->sis, $this->admin, ['carpeta_id' => $this->n3->id]);
        $carpetas = app(CarpetaService::class);

        $impacto = $this->servicio()->impactoMovimiento($this->n2, $otra);
        $this->assertTrue($impacto['cambia']);
        $this->assertSame([2, 1], [$impacto['subcarpetas'], $impacto['documentos']], 'N2 y N3, y el documento de N3');
        $this->assertSame(['TCON · CONTABILIDAD (prueba): Eliminar → Ver'], $impacto['cambian']);
        $this->assertCount(1, $impacto['pierden']);
        $this->assertStringContainsString('Pierden acceso', $impacto['texto']);

        try {
            $carpetas->mover($this->n2, $otra, $this->admin);
            $this->fail('Debió exigir confirmación del cambio de permisos.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('confirmar_permisos', $e->errors());
        }
        $this->assertSame($this->n1->id, $this->n2->fresh()->parent_id, 'sin confirmar no se mueve');

        $carpetas->mover($this->n2->fresh(), $otra, $this->admin, confirmarPermisos: true);

        $this->assertSame([$otra->id, $otra->id], [$this->n2->fresh()->fuente_permisos_id, $this->n3->fresh()->fuente_permisos_id]);
        $this->assertSame(Nivel::VER, $this->nivel($this->deCon, $doc));
        $this->assertSame(Nivel::NINGUNO, $this->nivel($x, $this->n3));
        $this->assertSame(Nivel::ELIMINAR, $this->nivel($this->deCon, $this->n1), 'lo que no se movió no cambia');
        $aud = Auditoria::where(['accion' => 'carpeta.mover', 'carpeta_id' => $this->n2->id])->latest('id')->first();
        $this->assertSame(['TCON · CONTABILIDAD (prueba): Eliminar → Ver'], $aud->detalle['permisos']['cambian']);
    }

    public function test_mover_conserva_los_permisos_propios_y_a_la_raiz_los_vuelve_propios(): void
    {
        $this->permitir($this->carpeta, $this->con, Nivel::VER);
        $this->servicio()->romperHerencia($this->n2, $this->admin);
        $otra = $this->nuevaCarpeta('Otra');
        $carpetas = app(CarpetaService::class);

        $this->assertFalse($this->servicio()->impactoMovimiento($this->n2->fresh(), $otra)['cambia']);
        $carpetas->mover($this->n2->fresh(), $otra, $this->admin);
        $this->assertSame($this->n2->id, $this->n3->fresh()->fuente_permisos_id);

        // N1 (hereda) a la raíz: se lleva como propios los que tenía.
        $carpetas->mover($this->n1->fresh(), null, $this->admin);
        $n1 = $this->n1->fresh();
        $this->assertFalse($n1->hereda_permisos);
        $this->assertSame(Nivel::VER, $this->nivel($this->deCon, $n1));
    }

    public function test_conflicto_area_vs_usuario_gana_el_mas_alto(): void
    {
        $this->permitir($this->carpeta, $this->con, Nivel::VER);
        $this->permitir($this->carpeta, $this->deCon, Nivel::ELIMINAR);
        $this->assertSame(Nivel::ELIMINAR, $this->nivel($this->deCon, $this->n3), 'directo más alto que el área');

        Permiso::de($this->carpeta)->where('sujeto_type', Permiso::AREA)->update(['nivel' => Nivel::ADMINISTRAR]);
        Permiso::de($this->carpeta)->where('sujeto_type', Permiso::USUARIO)->update(['nivel' => Nivel::VER]);
        ResolvedorPermisos::invalidar();
        $this->assertSame(Nivel::ELIMINAR, $this->nivel($this->deCon, $this->n3), 'el área da Administrar, pero su rol editor la limita a Eliminar');

        $explicacion = app(ResolvedorPermisos::class)->explicar($this->deCon, $this->n3->fresh());
        $textos = collect($explicacion['pasos'])->pluck('texto')->implode(' | ');
        $this->assertStringContainsString('Hereda los permisos de la carpeta «/Raíz de prueba»', $textos);
        $this->assertStringContainsString('Permiso directo al usuario: Ver', $textos);
        $this->assertStringContainsString('limitado a Eliminar por su rol «editor»', $textos);
    }

    public function test_techos_por_rol_y_por_permiso_de_escritura_y_piso_del_area_propietaria(): void
    {
        $this->permitir($this->carpeta, $this->con, Nivel::ADMINISTRAR);
        $consultaCon = $this->usuario(areas: [[$this->con, AreaUsuario::CONSULTA]]);
        $responsableCon = $this->usuario(areas: [[$this->con, AreaUsuario::RESPONSABLE]]);
        $sinEscritura = $this->usuario([CalidadAcceso::ACCEDER], areas: [[$this->con, AreaUsuario::RESPONSABLE]]);
        $doc = $this->documento($this->sis, $this->admin, ['carpeta_id' => $this->n1->id]);

        $this->assertSame(Nivel::DESCARGAR, $this->nivel($consultaCon, $doc));
        $this->assertSame(Nivel::ADMINISTRAR, $this->nivel($responsableCon, $doc));
        $this->assertSame(Nivel::DESCARGAR, $this->nivel($sinEscritura, $doc), 'sin calidad.documentos.escribir: máximo Descargar');

        // Piso: el área propietaria conserva al menos editar aunque los permisos la excluyan.
        $editorSis = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $this->servicio()->romperHerencia($doc, $this->admin);
        Permiso::de($doc)->delete();
        ResolvedorPermisos::invalidar();
        $this->assertSame(Nivel::EDITAR, $this->nivel($editorSis, $doc));
        $this->assertSame(Nivel::NINGUNO, $this->nivel($responsableCon, $doc));
    }

    public function test_la_cache_se_invalida_al_cambiar_permisos_areas_o_carpetas(): void
    {
        $resolvedor = app(ResolvedorPermisos::class);
        $doc = $this->documento($this->sis, $this->admin, ['carpeta_id' => $this->n2->id]);
        $persona = $this->usuario();
        $this->assertSame(Nivel::NINGUNO, $resolvedor->nivelDocumento($persona, $doc));   // queda en caché

        // 1) Nuevo permiso.
        $this->permitir($this->carpeta, $this->con, Nivel::DESCARGAR);
        $this->assertSame(Nivel::NINGUNO, $resolvedor->nivelDocumento($persona, $doc));
        // 2) Alta en un área (por el modelo, como lo hace la pantalla «Usuarios por área»).
        AreaUsuario::create(['area_id' => $this->con->id, 'user_id' => $persona->id, 'rol' => AreaUsuario::CONSULTA]);
        $this->assertSame(Nivel::DESCARGAR, $resolvedor->nivelDocumento($persona, $doc));
        // 3) Carpeta nueva bajo una fuente: se ve sin esperar a que expire la caché.
        $nueva = $this->nuevaCarpeta('Nueva', $this->n3);
        $this->assertContains($nueva->id, $resolvedor->idsCarpetasCon($persona, Nivel::VER));
        // 4) Baja del área.
        AreaUsuario::where('user_id', $persona->id)->get()->each->delete();
        $this->assertSame([], $this->visibles($persona, $doc));
    }

    public function test_carpeta_raiz_nace_con_el_area_duena_como_administradora(): void
    {
        $gestor = $this->usuario([CalidadAcceso::ACCEDER, CalidadAcceso::ESCRIBIR, CalidadAcceso::CARPETAS]);
        $responsableSis = $this->usuario(areas: [[$this->sis, AreaUsuario::RESPONSABLE]]);

        $this->actingAs($gestor)->post(route('calidad.carpetas.store'), ['nombre' => 'Sin área'])
            ->assertSessionHasErrors(['area_id' => 'Elige el área dueña de la carpeta raíz: recibirá el permiso «Administrar».']);
        $this->actingAs($gestor)->post(route('calidad.carpetas.store'), ['nombre' => 'Calidad SIS', 'area_id' => $this->sis->id])
            ->assertSessionHasNoErrors();

        $raiz = Carpeta::where('nombre', 'Calidad SIS')->firstOrFail();
        $this->assertFalse($raiz->hereda_permisos);
        $this->assertSame($raiz->id, $raiz->fuente_permisos_id);
        $this->assertSame(Nivel::ADMINISTRAR, $this->nivel($responsableSis, $raiz));

        // El responsable (administrar) crea subcarpetas; la subcarpeta hereda.
        $this->actingAs($responsableSis)->post(route('calidad.carpetas.store'), ['nombre' => 'Actas', 'parent_id' => $raiz->id])
            ->assertSessionHasNoErrors();
        $sub = Carpeta::where('nombre', 'Actas')->firstOrFail();
        $this->assertTrue($sub->hereda_permisos);
        $this->assertSame($raiz->id, $sub->fuente_permisos_id);

        // Sin «administrar» no crea subcarpetas, y sin calidad.carpetas.gestionar no crea raíces.
        $this->actingAs($this->deCon)->post(route('calidad.carpetas.store'), ['nombre' => 'X', 'parent_id' => $raiz->id])->assertForbidden();
        $this->actingAs($responsableSis)->post(route('calidad.carpetas.store'), ['nombre' => 'Y', 'area_id' => $this->sis->id])->assertForbidden();
    }

    public function test_panel_de_permisos_y_acceso_efectivo(): void
    {
        $responsableSis = $this->usuario(areas: [[$this->sis, AreaUsuario::RESPONSABLE]]);
        $this->permitir($this->carpeta, $this->sis, Nivel::ADMINISTRAR);
        $this->permitir($this->carpeta, $this->con, Nivel::VER);

        // Hereda: muestra el origen y no deja editar.
        $this->actingAs($responsableSis)->get(route('calidad.permisos.index', ['carpeta', $this->n2->id]))
            ->assertOk()->assertSee('Hereda de:')->assertSee('/Raíz de prueba')->assertSee('Dejar de heredar')
            ->assertSee('TCON · CONTABILIDAD (prueba)')->assertDontSee('Agregar acceso');

        // Dejar de heredar, agregar usuario, cambiar nivel, quitar, restaurar.
        $this->actingAs($responsableSis)->post(route('calidad.permisos.romper', ['carpeta', $this->n2->id]))->assertRedirect();
        $this->actingAs($responsableSis)->post(route('calidad.permisos.store', ['carpeta', $this->n2->id]), [
            'sujeto_type' => 'usuario', 'sujeto_id' => $this->deCon->id, 'nivel' => Nivel::EDITAR,
        ])->assertSessionHasNoErrors();
        $this->assertSame(Nivel::EDITAR, $this->nivel($this->deCon, $this->n3));
        $this->actingAs($responsableSis)->post(route('calidad.permisos.store', ['carpeta', $this->n2->id]), [
            'sujeto_type' => 'usuario', 'sujeto_id' => $this->deCon->id, 'nivel' => Nivel::DESCARGAR,
        ]);
        $this->assertSame(Nivel::DESCARGAR, $this->nivel($this->deCon, $this->n3));
        $this->actingAs($responsableSis)->post(route('calidad.permisos.store', ['carpeta', $this->n2->id]), ['sujeto_type' => 'todos', 'nivel' => Nivel::VER])
            ->assertSessionHasNoErrors();
        $this->actingAs($responsableSis)->post(route('calidad.permisos.store', ['carpeta', $this->n2->id]), ['sujeto_type' => 'usuario', 'nivel' => 9])
            ->assertSessionHasErrors(['sujeto_id', 'nivel']);

        $this->actingAs($responsableSis)->get(route('calidad.permisos.index', ['carpeta', $this->n2->id, 'usuario_id' => $this->deCon->id]))
            ->assertOk()->assertSee('Permisos propios')->assertSee('Agregar acceso')
            ->assertSee('Permiso directo al usuario: Descargar')->assertSee('Todos los usuarios del módulo');

        $permiso = Permiso::de($this->n2)->where('sujeto_type', Permiso::USUARIO)->firstOrFail();
        $this->actingAs($responsableSis)->delete(route('calidad.permisos.destroy', ['carpeta', $this->n2->id, $permiso->id]))->assertRedirect();
        $this->assertNull($permiso->fresh());
        $this->actingAs($responsableSis)->post(route('calidad.permisos.restaurar', ['carpeta', $this->n2->id]))->assertRedirect();
        $this->assertTrue($this->n2->fresh()->hereda_permisos);

        $acciones = Auditoria::where('carpeta_id', $this->n2->id)->orderBy('id')->pluck('accion')->all();
        $this->assertSame(['herencia.romper', 'permiso.asignar', 'permiso.cambiar', 'permiso.asignar', 'permiso.quitar', 'herencia.restaurar'], $acciones);

        // Sin «administrar» no entra al panel ni cambia nada.
        $this->actingAs($this->deCon)->get(route('calidad.permisos.index', ['carpeta', $this->n2->id]))->assertForbidden();
        $this->actingAs($this->deCon)->post(route('calidad.permisos.romper', ['carpeta', $this->n2->id]))->assertForbidden();
    }

    public function test_el_acceso_del_administrador_queda_auditado_como_tal(): void
    {
        $doc = $this->documento($this->sis, $this->admin);
        $this->actingAs($this->admin)->get(route('calidad.documentos.show', $doc))->assertOk();
        $editorSis = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $this->actingAs($editorSis)->get(route('calidad.documentos.show', $doc))->assertOk();

        $ver = Auditoria::where(['accion' => 'documento.ver', 'documento_id' => $doc->id])->orderBy('id')->get();
        $this->assertTrue($ver[0]->detalle['como_administrador'] ?? false);
        $this->assertArrayNotHasKey('como_administrador', $ver[1]->detalle ?? []);
    }

    public function test_nivel_ver_no_abre_el_pdf(): void
    {
        $this->permitir($this->carpeta, $this->con, Nivel::VER);
        $doc = $this->documento($this->sis, $this->admin);
        DB::table('cal_versiones')->insert([
            'documento_id' => $doc->id, 'version' => 1, 'nombre_original' => 'a.pdf', 'disco' => 'local', 'ruta' => 'x/a.pdf',
            'mime' => 'application/pdf', 'tamano' => 1, 'hash_sha256' => str_repeat('b', 64), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $consultaCon = $this->usuario(areas: [[$this->con, AreaUsuario::CONSULTA]]);

        $this->actingAs($consultaCon)->get(route('calidad.documentos.show', $doc))->assertOk()
            ->assertSee('Tu permiso sobre este documento es «Ver»')->assertDontSee('Descargar</a>', false);
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute('calidad.documentos.vista-previa', now()->addMinutes(5), [$doc, $doc->versiones()->first()]);
        $this->actingAs($consultaCon)->get($url)->assertForbidden();
    }
}
