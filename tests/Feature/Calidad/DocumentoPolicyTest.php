<?php

namespace Tests\Feature\Calidad;

use App\Models\Calidad\AreaUsuario;
use App\Models\Calidad\Carpeta;
use App\Models\Calidad\Documento;
use App\Services\Calidad\CalidadAcceso;
use App\Services\Calidad\Permisos\Nivel;
use Illuminate\Support\Facades\Gate;

/** DocumentoPolicy y CarpetaPolicy sobre el nivel efectivo (herencia, áreas, piso y techos). */
class DocumentoPolicyTest extends CalidadTestCase
{
    public function test_cada_accion_exige_su_nivel(): void
    {
        $this->permitir($this->carpeta, $this->sis, Nivel::ADMINISTRAR);
        $autor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $editor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $responsable = $this->usuario(areas: [[$this->sis, AreaUsuario::RESPONSABLE]]);
        $doc = $this->documento($this->sis, $autor);

        // Editor: la carpeta le da Administrar, pero su rol lo limita a Eliminar.
        foreach (['view' => true, 'download' => true, 'update' => true, 'newVersion' => true, 'delete' => true, 'permisos' => false] as $accion => $esperado) {
            $this->assertSame($esperado, Gate::forUser($editor)->allows($accion, $doc), "editor: $accion");
        }
        $this->assertTrue(Gate::forUser($responsable)->allows('permisos', $doc), 'responsable: administrar');
    }

    public function test_el_piso_del_area_propietaria_no_incluye_eliminar(): void
    {
        $editor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $doc = $this->documento($this->sis, $editor);   // carpeta sin permisos: solo cuenta el piso

        $this->assertTrue(Gate::forUser($editor)->allows('update', $doc));
        $this->assertFalse(Gate::forUser($editor)->allows('delete', $doc));
    }

    public function test_si_el_autor_sale_del_area_el_documento_queda_al_area_y_al_administrador(): void
    {
        $autor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR], [$this->con, AreaUsuario::EDITOR]]);
        $editorSis = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $doc = $this->documento($this->sis, $autor);
        $this->assertSame([$doc->radicado], $this->visibles($autor, $doc));

        // Sale de Sistemas (sigue en Contabilidad): haber subido el documento no le da derechos.
        AreaUsuario::where(['user_id' => $autor->id, 'area_id' => $this->sis->id])->get()->each->delete();

        $this->assertSame([], $this->visibles($autor, $doc), 'deja de verlo');
        foreach (['update', 'newVersion'] as $accion) {
            $this->assertFalse(Gate::forUser($autor)->allows($accion, $doc), "autor fuera del área: $accion");
            $this->assertTrue(Gate::forUser($editorSis)->allows($accion, $doc), "el área sigue editando: $accion");
        }
        $this->assertTrue(Gate::forUser($this->administrador())->allows('delete', $doc), 'administrador');

        // Si vuelve como consulta, lo ve pero ya no lo edita.
        AreaUsuario::create(['area_id' => $this->sis->id, 'user_id' => $autor->id, 'rol' => AreaUsuario::CONSULTA]);
        $this->assertSame([$doc->radicado], $this->visibles($autor, $doc));
        $this->assertFalse(Gate::forUser($autor)->allows('update', $doc));
    }

    public function test_sin_permiso_de_escritura_solo_lee_aunque_sea_responsable(): void
    {
        $this->permitir($this->carpeta, $this->sis, Nivel::ADMINISTRAR);
        $lector = $this->usuario([CalidadAcceso::ACCEDER], areas: [[$this->sis, AreaUsuario::RESPONSABLE]]);
        $doc = $this->documento($this->sis, $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]));

        $this->assertTrue(Gate::forUser($lector)->allows('download', $doc));
        $this->assertFalse(Gate::forUser($lector)->allows('create', Documento::class));
        $this->assertFalse(Gate::forUser($lector)->allows('createEnArea', [Documento::class, $this->sis->id]));
        $this->assertFalse(Gate::forUser($lector)->allows('registrarEn', $this->carpeta));
        foreach (['update', 'delete', 'permisos', 'newVersion'] as $accion) {
            $this->assertFalse(Gate::forUser($lector)->allows($accion, $doc), $accion);
        }
        $this->assertSame([], CalidadAcceso::areasDondeEscribe($lector));

        // Por HTTP: no entra al formulario de registro ni al de edición.
        $this->actingAs($lector)->get(route('calidad.documentos.create'))->assertForbidden();
        $this->actingAs($lector)->get(route('calidad.documentos.edit', $doc))->assertForbidden();

        // En «Usuarios por área» el administrador ve por qué.
        $this->actingAs($this->administrador())->get(route('calidad.areas.index', ['area' => $this->sis->id]))
            ->assertOk()->assertSee('Solo lectura: su perfil no tiene permiso de escritura');
    }

    public function test_perfiles_del_modulo_y_permiso_de_escritura_en_la_matriz(): void
    {
        $permisos = fn (string $rol) => \Spatie\Permission\Models\Role::findByName($rol, 'web')->permissions->pluck('name');

        $this->assertTrue(\Spatie\Permission\Models\Permission::where('name', CalidadAcceso::ESCRIBIR)->exists());
        $this->assertNotContains(CalidadAcceso::ESCRIBIR, $permisos('calidad.usuario'));
        foreach (['calidad.editor', 'calidad.gestor', 'calidad.admin'] as $rol) {
            $this->assertContains(CalidadAcceso::ESCRIBIR, $permisos($rol), $rol);
        }

        // La Matriz de Permisos lo lista en el grupo «calidad» (agrupa por prefijo).
        $grupo = \Spatie\Permission\Models\Permission::orderBy('name')->get()
            ->groupBy(fn ($p) => explode('.', $p->name)[0])->get('calidad')->pluck('name');
        $this->assertContains(CalidadAcceso::ESCRIBIR, $grupo);
    }

    public function test_usuario_de_otra_area_no_ve_ni_descarga(): void
    {
        $doc = $this->documento($this->sis, $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]));
        $otro = $this->usuario(areas: [[$this->con, AreaUsuario::RESPONSABLE]]);

        foreach (['view', 'download', 'update', 'delete', 'permisos'] as $accion) {
            $this->assertFalse(Gate::forUser($otro)->allows($accion, $doc), $accion);
        }
    }

    public function test_otra_area_con_ver_en_la_carpeta_no_descarga_ni_edita(): void
    {
        $this->permitir($this->carpeta, $this->con, Nivel::VER);
        $editorCon = $this->usuario(areas: [[$this->con, AreaUsuario::EDITOR]]);
        $doc = $this->documento($this->sis, $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]));

        $this->assertTrue(Gate::forUser($editorCon)->allows('view', $doc));
        $this->assertFalse(Gate::forUser($editorCon)->allows('download', $doc));
        $this->assertFalse(Gate::forUser($editorCon)->allows('update', $doc));
    }

    public function test_solo_registra_a_nombre_de_areas_donde_es_editor(): void
    {
        $user = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR], [$this->con, AreaUsuario::CONSULTA]]);
        $soloConsulta = $this->usuario(areas: [[$this->con, AreaUsuario::CONSULTA]]);

        $this->assertTrue(Gate::forUser($user)->allows('create', Documento::class));
        $this->assertTrue(Gate::forUser($user)->allows('createEnArea', [Documento::class, $this->sis->id]));
        $this->assertFalse(Gate::forUser($user)->allows('createEnArea', [Documento::class, $this->con->id]));
        $this->assertFalse(Gate::forUser($soloConsulta)->allows('create', Documento::class));
    }

    public function test_sin_permiso_de_acceso_al_modulo_no_puede_nada(): void
    {
        $this->permitir($this->carpeta, null, Nivel::ADMINISTRAR);
        $sinAcceso = $this->usuario(permisos: [], areas: [[$this->sis, AreaUsuario::RESPONSABLE]]);
        $doc = $this->documento($this->sis, $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]));

        $this->assertFalse(Gate::forUser($sinAcceso)->allows('view', $doc));
        $this->assertFalse(Gate::forUser($sinAcceso)->allows('view', $this->carpeta));
    }

    public function test_administrador_documental_puede_todo(): void
    {
        $admin = $this->administrador();
        $doc = $this->documento($this->sis, $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]), ['hereda_permisos' => false]);

        foreach (['view', 'download', 'update', 'delete', 'permisos', 'newVersion'] as $accion) {
            $this->assertTrue(Gate::forUser($admin)->allows($accion, $doc), $accion);
        }
        $this->assertTrue(Gate::forUser($admin)->allows('crearRaiz', Carpeta::class));
    }

    public function test_carpetas_segun_nivel_y_raices_segun_permiso_de_gestion(): void
    {
        $usuario = $this->usuario();
        $gestor = $this->usuario([CalidadAcceso::ACCEDER, CalidadAcceso::ESCRIBIR, CalidadAcceso::CARPETAS]);
        $responsableSis = $this->usuario(areas: [[$this->sis, AreaUsuario::RESPONSABLE]]);
        $this->permitir($this->carpeta, $this->sis, Nivel::ADMINISTRAR);
        $sub = $this->nuevaCarpeta('Sub', $this->carpeta);

        $this->assertFalse(Gate::forUser($usuario)->allows('view', $this->carpeta));
        $this->assertFalse(Gate::forUser($usuario)->allows('crearRaiz', Carpeta::class));
        $this->assertTrue(Gate::forUser($gestor)->allows('crearRaiz', Carpeta::class));
        $this->assertFalse(Gate::forUser($gestor)->allows('update', $sub), 'crear raíces no da administrar en las demás');

        foreach (['view', 'crearEn', 'registrarEn', 'update', 'delete', 'permisos'] as $accion) {
            $this->assertTrue(Gate::forUser($responsableSis)->allows($accion, $sub), $accion);
        }
        $this->assertFalse(Gate::forUser($responsableSis)->allows('move', [$sub, null]), 'mover a la raíz exige crear raíces');
        $this->assertTrue(Gate::forUser($responsableSis)->allows('move', [$sub, $this->nuevaCarpeta('Hermana', $this->carpeta)]));
    }
}
