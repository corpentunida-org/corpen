<?php

namespace Tests\Feature\Calidad;

use App\Models\Calidad\AreaUsuario;
use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Documento;
use App\Models\Calidad\Version;
use App\Models\User;
use App\Services\Calidad\CalidadAcceso;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * Paso 9: permisos por área de punta a punta (rutas HTTP, no solo la Policy). Cada acción de
 * escritura se intenta por la ruta real y debe responder 403 sin dejar rastro.
 */
class PermisosAreaTest extends CalidadTestCase
{
    private User $autor;
    private Documento $doc;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('documentos.disco'));
        Queue::fake();

        $this->autor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $this->doc = $this->documento($this->sis, $this->autor, ['titulo' => 'Manual original']);
        Storage::disk(config('documentos.disco'))->put('calidad/documentos/TSIS/v1.pdf', $this->pdf()->getContent());
        Version::create([
            'documento_id' => $this->doc->id, 'version' => 1, 'nombre_original' => 'manual.pdf', 'disco' => config('documentos.disco'),
            'ruta' => 'calidad/documentos/TSIS/v1.pdf', 'mime' => 'application/pdf', 'tamano' => 100, 'hash_sha256' => str_repeat('a', 64),
        ]);
        $this->doc->update(['version_actual' => 1]);
    }

    /** Intenta cada acción de escritura y devuelve el código HTTP de cada una. */
    private function intentarEscrituras(User $user): array
    {
        $d = $this->doc;

        return [
            'editar'        => $this->actingAs($user)->get(route('calidad.documentos.edit', $d))->status(),
            'actualizar'    => $this->actingAs($user)->put(route('calidad.documentos.update', $d), ['titulo' => 'Cambiado'])->status(),
            'actualizar_vacío' => $this->actingAs($user)->put(route('calidad.documentos.update', $d), [])->status(),
            'nueva_version' => $this->actingAs($user)->post(route('calidad.documentos.nueva-version', $d), ['archivo' => $this->pdf('v2')])->status(),
            'reindexar'     => $this->actingAs($user)->post(route('calidad.documentos.reindexar', $d))->status(),
            'eliminar'      => $this->actingAs($user)->delete(route('calidad.documentos.destroy', $d))->status(),
        ];
    }

    private function assertTodoProhibido(User $user): void
    {
        $codigos = $this->intentarEscrituras($user);
        $this->assertSame(array_fill_keys(array_keys($codigos), 403), $codigos);

        // Sin rastro: nada cambió, no se guardó ningún archivo nuevo ni se auditó una escritura.
        $d = $this->doc->fresh();
        $this->assertNotNull($d, 'el documento no debe eliminarse');
        $this->assertSame(['Manual original', 1], [$d->titulo, $d->version_actual]);
        $this->assertCount(1, Storage::disk(config('documentos.disco'))->allFiles());
        $this->assertFalse(Auditoria::where('user_id', $user->id)
            ->whereIn('accion', ['documento.editar', 'documento.nueva_version', 'documento.reindexar', 'documento.eliminar'])->exists());
        Queue::assertNothingPushed();
    }

    public function test_consulta_del_area_ve_y_descarga_pero_no_escribe(): void
    {
        $consulta = $this->usuario(areas: [[$this->sis, AreaUsuario::CONSULTA]]);

        $this->actingAs($consulta)->get(route('calidad.documentos.show', $this->doc))->assertOk()->assertDontSee('Reprocesar');
        $url = URL::temporarySignedRoute('calidad.documentos.descargar', now()->addMinutes(5), [$this->doc, $this->doc->versiones()->first()]);
        $this->actingAs($consulta)->get($url)->assertOk();

        $this->assertTodoProhibido($consulta);
    }

    public function test_editor_de_otra_area_no_ve_ni_escribe(): void
    {
        $editorCon = $this->usuario(areas: [[$this->con, AreaUsuario::EDITOR]]);

        $this->actingAs($editorCon)->get(route('calidad.documentos.show', $this->doc))->assertForbidden();
        $this->assertTodoProhibido($editorCon);
    }

    public function test_otra_area_con_descargar_en_la_carpeta_ve_pero_no_escribe(): void
    {
        $this->permitir($this->carpeta, $this->con, \App\Services\Calidad\Permisos\Nivel::DESCARGAR);
        $editorCon = $this->usuario(areas: [[$this->con, AreaUsuario::EDITOR]]);

        $this->actingAs($editorCon)->get(route('calidad.documentos.show', $this->doc))->assertOk()->assertDontSee('Nueva versión');
        $this->assertTodoProhibido($editorCon);
    }

    public function test_editor_y_responsable_del_area_si_editan(): void
    {
        foreach ([AreaUsuario::EDITOR, AreaUsuario::RESPONSABLE] as $rol) {
            $user = $this->usuario(areas: [[$this->sis, $rol]]);
            $this->actingAs($user)->get(route('calidad.documentos.edit', $this->doc))->assertOk();
            $this->actingAs($user)->post(route('calidad.documentos.reindexar', $this->doc))->assertRedirect();
        }
    }

    public function test_tener_area_sin_permiso_del_modulo_no_da_acceso(): void
    {
        $sinModulo = $this->usuario(permisos: [], areas: [[$this->sis, AreaUsuario::RESPONSABLE]]);

        $this->actingAs($sinModulo)->get(route('calidad.documentos.show', $this->doc))->assertForbidden();
        $this->assertTodoProhibido($sinModulo);
    }

    public function test_altas_cambios_y_bajas_de_area_surten_efecto_de_inmediato(): void
    {
        $gestor = $this->usuario([CalidadAcceso::ACCEDER, CalidadAcceso::AREAS]);
        $persona = $this->usuario();
        $ver = fn () => $this->actingAs($persona)->get(route('calidad.documentos.show', $this->doc))->status();
        $editar = fn () => $this->actingAs($persona)->get(route('calidad.documentos.edit', $this->doc))->status();

        $this->assertSame([403, 403], [$ver(), $editar()], 'sin área');

        $this->actingAs($gestor)->post(route('calidad.areas.miembros.store'), [
            'area_id' => $this->sis->id, 'user_id' => $persona->id, 'rol' => AreaUsuario::CONSULTA,
        ])->assertSessionHasNoErrors();
        $this->assertSame([200, 403], [$ver(), $editar()], 'consulta');

        $miembro = AreaUsuario::where(['area_id' => $this->sis->id, 'user_id' => $persona->id])->firstOrFail();
        $this->actingAs($gestor)->patch(route('calidad.areas.miembros.update', $miembro), ['rol' => AreaUsuario::EDITOR]);
        $this->assertSame([200, 200], [$ver(), $editar()], 'editor');

        $this->actingAs($gestor)->delete(route('calidad.areas.miembros.destroy', $miembro));
        $this->assertSame([403, 403], [$ver(), $editar()], 'dado de baja');
        $url = URL::temporarySignedRoute('calidad.documentos.descargar', now()->addMinutes(5), [$this->doc, $this->doc->versiones()->first()]);
        $this->actingAs($persona)->get($url)->assertForbidden();
    }
}
