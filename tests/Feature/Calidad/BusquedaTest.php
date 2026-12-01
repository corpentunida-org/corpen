<?php

namespace Tests\Feature\Calidad;

use App\Exports\Calidad\ResultadosBusquedaExport;
use App\Models\Calidad\AreaUsuario;
use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Carpeta;
use App\Models\Calidad\Documento;
use App\Models\Calidad\Etiqueta;
use App\Models\Calidad\Fragmento;
use App\Models\Calidad\Version;
use App\Models\Sgrh\Area;
use App\Models\User;
use App\Services\Calidad\Busqueda\BuscadorDocumentos;
use App\Services\Calidad\Busqueda\CriteriosBusqueda;
use App\Services\Calidad\DocumentoService;
use App\Services\Calidad\Permisos\Nivel;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Paso 7: búsqueda rápida y avanzada. Usa datos CONFIRMADOS (FULLTEXT no ve transacciones
 * abiertas); la clase base borra todo lo creado al terminar cada prueba.
 */
class BusquedaTest extends CalidadDatosConfirmadosTestCase
{
    private User $deSis;
    private User $deCon;

    protected function setUp(): void
    {
        parent::setUp();
        $this->deSis = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $this->deCon = $this->usuario(areas: [[$this->con, AreaUsuario::EDITOR]]);
    }

    /**
     * Documento con texto de búsqueda, etiquetas y (opcional) contenido por página: [pagina => texto].
     * $publico: permisos propios con «todos: ver». Sin él hereda de la carpeta de prueba (sin
     * permisos): solo lo ven su área y el administrador.
     */
    private function doc(Area $area, array $datos = [], array $etiquetas = ['general', 'prueba'], array $paginas = [], bool $publico = false, ?User $autor = null): Documento
    {
        $d = $this->documento($area, $autor ?? ($area->is($this->sis) ? $this->deSis : $this->deCon), $datos + ($publico ? ['hereda_permisos' => false] : []));
        if ($publico) {
            $this->permitir($d, null, Nivel::VER);
        }
        $d->etiquetas()->sync(collect($etiquetas)->map(fn ($e) => Etiqueta::firstOrCreate(['nombre' => Etiqueta::normalizar($e)])->id));
        app(DocumentoService::class)->actualizarTextoBusqueda($d->fresh());

        if ($paginas) {
            $v = Version::create([
                'documento_id' => $d->id, 'version' => 1, 'nombre_original' => 'x.pdf', 'disco' => 'local',
                'ruta' => 'calidad/prueba/' . $d->id . '.pdf', 'mime' => 'application/pdf', 'tamano' => 10,
                'hash_sha256' => hash('sha256', (string) $d->id), 'paginas' => max(array_keys($paginas)),
            ]);
            foreach ($paginas as $n => $texto) {
                Fragmento::create(['version_id' => $v->id, 'pagina' => $n, 'orden' => 0, 'contenido' => $texto,
                    'contenido_normalizado' => DocumentoService::normalizar($texto)]);
            }
        }

        return $d->fresh();
    }

    private function buscar(User $user, array $params = [])
    {
        return app(BuscadorDocumentos::class)->buscar(CriteriosBusqueda::desde($params), $user);
    }

    private function radicados($paginado): array
    {
        return $paginado->getCollection()->pluck('radicado')->all();
    }

    public function test_encuentra_por_contenido_con_pagina_y_fragmento_resaltado(): void
    {
        $doc = $this->doc($this->sis, ['titulo' => 'Manual de respaldo'], paginas: [
            1 => 'Introducción al documento',
            3 => 'El procedimiento de copias de seguridad se ejecuta los viernes.',
        ]);

        $r = $this->buscar($this->deSis, ['q' => 'viernes']);
        $this->assertSame([$doc->radicado], $this->radicados($r));
        $item = $r->first();
        $this->assertSame(3, $item->fragmento_pagina);
        $this->assertStringContainsString('<mark>viernes</mark>', $item->fragmento_html);

        $this->actingAs($this->deSis)->get(route('calidad.busqueda.index', ['q' => 'viernes']))
            ->assertOk()->assertSee('Pág. 3')
            ->assertSee(route('calidad.documentos.show', $doc) . '?pagina=3', false);
    }

    public function test_nunca_muestra_documentos_no_visibles_ni_en_conteos_sugerencias_o_excel(): void
    {
        $this->doc($this->sis, ['titulo' => 'Nómina confidencial'], ['secreto sis', 'nomina'], [1 => 'salarios confidenciales del área']);
        $publico = $this->doc($this->sis, ['titulo' => 'Política pública confidencial'], ['publico'], publico: true);

        // Por metadatos y por contenido: Contabilidad solo ve el público.
        $this->assertSame([$publico->radicado], $this->radicados($this->buscar($this->deCon, ['q' => 'confidencial'])));
        $this->assertSame(0, $this->buscar($this->deCon, ['q' => 'salarios'])->total());
        $this->assertSame(2, $this->buscar($this->deSis, ['q' => 'confidencial'])->total());
        $this->assertSame(2, $this->buscar($this->administrador(), ['q' => 'confidencial'])->total());

        $resp = $this->actingAs($this->deCon)->get(route('calidad.busqueda.index', ['q' => 'confidencial']))->assertOk();
        $resp->assertDontSee('Nómina confidencial')->assertSee('1 documento');

        // Sugerencias: ni el título ni la palabra clave exclusiva del documento privado.
        $sug = $this->actingAs($this->deCon)->getJson(route('calidad.busqueda.sugerencias', ['q' => 'n']))->json();
        $this->assertSame([], $sug, 'menos de 2 caracteres no sugiere');
        $textos = collect($this->actingAs($this->deCon)->getJson(route('calidad.busqueda.sugerencias', ['q' => 'confi']))->json())->pluck('texto');
        $this->assertSame(['Política pública confidencial'], $textos->all());
        $this->assertSame([], $this->actingAs($this->deCon)->getJson(route('calidad.busqueda.sugerencias', ['q' => 'secreto']))->json());
        $this->assertSame(['secreto sis'], collect($this->actingAs($this->deSis)->getJson(route('calidad.busqueda.sugerencias', ['q' => 'secreto']))->json())->pluck('texto')->all());

        // Excel: solo metadatos de lo visible.
        Excel::fake();
        $this->freezeTime();
        $this->actingAs($this->deCon)->get(route('calidad.busqueda.exportar', ['q' => 'confidencial']))->assertOk();
        Excel::assertDownloaded('documentos_' . now()->format('Y_m_d_His') . '.xlsx', function (ResultadosBusquedaExport $e) use ($publico) {
            return $e->collection()->pluck(0)->all() === [$publico->radicado];
        });
    }

    public function test_respeta_compartido_restringido_eliminados_y_bajas_de_area(): void
    {
        $aud = Area::create(['nombre' => 'AUDITORÍA (prueba)', 'codigo' => 'TAUD', 'activo' => true]);
        $deAud = $this->usuario(areas: [[$aud, AreaUsuario::EDITOR]]);
        $consultaSis = $this->usuario(areas: [[$this->sis, AreaUsuario::CONSULTA]]);
        $responsableSis = $this->usuario(areas: [[$this->sis, AreaUsuario::RESPONSABLE]]);
        $contenido = [1 => 'cláusula zafiro de confidencialidad'];

        // «Compartido»: documento de SIS con permisos propios que incluyen al área CON.
        $compartido = $this->doc($this->sis, ['titulo' => 'Zafiro compartido', 'hereda_permisos' => false], paginas: $contenido);
        $this->permitir($compartido, $this->con, Nivel::VER);
        // «Restringido»: documento de AUD con permisos propios solo para un usuario de CON.
        $restringido = $this->doc($aud, ['titulo' => 'Zafiro restringido', 'radicado' => 'TAUD-TMAN-2026-0099', 'hereda_permisos' => false],
            ['zafiro secreto'], $contenido, autor: $deAud);
        $this->permitir($restringido, $this->deCon, Nivel::VER);
        $eliminado = $this->doc($this->sis, ['titulo' => 'Zafiro eliminado'], paginas: $contenido, publico: true);
        $eliminado->delete();

        $ve = fn (User $u, string $q = 'zafiro') => $this->radicados($this->buscar($u, ['q' => $q, 'orden' => 'titulo']));

        // Por metadatos y por contenido, cada uno ve exactamente lo suyo.
        foreach (['zafiro', 'confidencialidad'] as $q) {
            $this->assertSame([$compartido->radicado, $restringido->radicado], $ve($this->deCon, $q), "por su área + permiso directo ({$q})");
            $this->assertSame([$restringido->radicado], $ve($deAud, $q), "solo lo de su área ({$q})");
            $this->assertSame([$compartido->radicado], $ve($consultaSis, $q), "su área, no el de AUD ({$q})");
            $this->assertSame([$compartido->radicado], $ve($responsableSis, $q), "responsable de SIS no ve lo de AUD ({$q})");
            $this->assertSame([$compartido->radicado, $restringido->radicado], $ve($this->administrador(), $q), "el eliminado no aparece ni al administrador ({$q})");
        }

        // El radicado del restringido no lleva a la ficha ni se sugiere a quien no lo ve.
        $this->actingAs($consultaSis)->get(route('calidad.busqueda.index', ['q' => 'TAUD-TMAN-2026-0099']))
            ->assertOk()->assertDontSee('Zafiro restringido');
        $this->actingAs($this->deCon)->get(route('calidad.busqueda.index', ['q' => 'TAUD-TMAN-2026-0099']))
            ->assertRedirect(route('calidad.documentos.show', $restringido));
        $this->assertSame([], $this->actingAs($consultaSis)->getJson(route('calidad.busqueda.sugerencias', ['q' => 'TAUD-TMAN-2026-00']))->json());
        $this->assertSame([], $this->actingAs($consultaSis)->getJson(route('calidad.busqueda.sugerencias', ['q' => 'zafiro sec']))->json());
        $this->assertNotSame([], $this->actingAs($this->deCon)->getJson(route('calidad.busqueda.sugerencias', ['q' => 'TAUD-TMAN-2026-00']))->json());

        // Al darlo de baja del área, deja de encontrar lo del área (sigue viendo lo que le compartieron a él).
        AreaUsuario::where(['user_id' => $this->deCon->id, 'area_id' => $this->con->id])->get()->each->delete();
        $this->assertSame([$restringido->radicado], $ve($this->deCon));
    }

    public function test_tolerante_a_tildes_y_mayusculas_con_titulo_resaltado(): void
    {
        $doc = $this->doc($this->sis, ['titulo' => 'Política de Gestión <b>Integral</b>']);

        $r = $this->buscar($this->deSis, ['q' => 'POLITICA gestion']);
        $this->assertSame([$doc->radicado], $this->radicados($r));
        $this->assertSame('<mark>Política</mark> de <mark>Gestión</mark> &lt;b&gt;Integral&lt;/b&gt;', $r->first()->titulo_resaltado, 'resalta sobre el original y escapa HTML');
    }

    public function test_frase_exacta_obligatoria_y_exclusion(): void
    {
        $a = $this->doc($this->sis, ['titulo' => 'Manual de calidad'], paginas: [1 => 'copias de seguridad diarias']);
        $b = $this->doc($this->sis, ['titulo' => 'Manual de sistemas'], paginas: [1 => 'seguridad de las copias']);

        $this->assertSame([$a->radicado], $this->radicados($this->buscar($this->deSis, ['q' => '"copias de seguridad"'])));
        $this->assertSame([$b->radicado], $this->radicados($this->buscar($this->deSis, ['q' => '+manual -calidad'])));
        $this->assertSame([$a->radicado], $this->radicados($this->buscar($this->deSis, ['q' => '+manual +diarias'])));
        // "+de" (palabra vacía) no anula la búsqueda.
        $this->assertSame(2, $this->buscar($this->deSis, ['q' => '+de manual'])->total());
        // La exclusión aplica también al contenido del PDF.
        $this->assertSame([$b->radicado], $this->radicados($this->buscar($this->deSis, ['q' => 'manual -diarias'])));
    }

    public function test_ranking_titulo_etiqueta_asunto_contenido(): void
    {
        $hoy = now()->toDateString();
        $contenido = $this->doc($this->sis, ['titulo' => 'D', 'asunto' => 'x', 'fecha_documento' => $hoy], paginas: [1 => 'auditoria anual']);
        $asunto = $this->doc($this->sis, ['titulo' => 'C', 'asunto' => 'Auditoría anual', 'fecha_documento' => $hoy]);
        $etiqueta = $this->doc($this->sis, ['titulo' => 'B', 'asunto' => 'x', 'fecha_documento' => $hoy], ['auditoria', 'otra']);
        $titulo = $this->doc($this->sis, ['titulo' => 'Zeta: auditoría interna', 'asunto' => 'x', 'fecha_documento' => $hoy]);

        $this->assertSame(
            [$titulo->radicado, $etiqueta->radicado, $asunto->radicado, $contenido->radicado],
            $this->radicados($this->buscar($this->deSis, ['q' => 'auditoria']))
        );
        $this->assertSame(
            [$etiqueta->radicado, $asunto->radicado, $contenido->radicado, $titulo->radicado],   // B, C, D, Zeta
            $this->radicados($this->buscar($this->deSis, ['q' => 'auditoria', 'orden' => 'titulo']))
        );
    }

    public function test_radicado_va_directo_a_la_ficha_si_es_visible(): void
    {
        $doc = $this->doc($this->sis, ['radicado' => 'TSIS-TMAN-2026-0007']);

        $this->actingAs($this->deSis)->get(route('calidad.busqueda.index', ['q' => 'tsis-tman-2026-7']))
            ->assertRedirect(route('calidad.documentos.show', $doc));
        $this->actingAs($this->deCon)->get(route('calidad.busqueda.index', ['q' => 'TSIS-TMAN-2026-0007']))
            ->assertOk()->assertSee('0 documentos')->assertDontSee($doc->titulo);
        $this->assertTrue(Auditoria::where('accion', 'busqueda')->where('user_id', $this->deSis->id)->exists());
    }

    public function test_filtros_avanzados(): void
    {
        $hija = Carpeta::create(['nombre' => 'Sub', 'parent_id' => $this->carpeta->id, 'path' => '/', 'nivel' => 1]);
        $hija->update(['path' => $this->carpeta->path . $hija->id . '/']);
        $otraRaiz = Carpeta::create(['nombre' => 'Otra', 'path' => '/', 'nivel' => 0]);
        $otraRaiz->update(['path' => "/{$otraRaiz->id}/"]);

        $admin = $this->administrador();
        $viejo = $this->doc($this->sis, ['fecha_documento' => '2024-03-01', 'emisor' => 'Revisoría Fiscal'], ['contrato', 'proveedor']);
        $enHija = $this->doc($this->sis, ['carpeta_id' => $hija->id, 'fecha_vencimiento' => now()->addDays(10)->toDateString()]);
        $enOtra = $this->doc($this->con, ['carpeta_id' => $otraRaiz->id, 'tercero' => 'Proveedor ACME']);

        $f = fn (array $p) => $this->radicados($this->buscar($admin, $p));
        $this->assertSame([$viejo->radicado], $f(['fecha_desde' => '2024-01-01', 'fecha_hasta' => '2024-12-31']));
        $this->assertSame([$viejo->radicado], $f(['emisor' => 'fiscal']));
        $this->assertSame([$viejo->radicado], $f(['etiquetas' => ['Contrato', 'proveedor']]));
        $this->assertSame([$enOtra->radicado], $f(['tercero' => 'acme']));
        $this->assertSame([$enOtra->radicado], $f(['area_id' => $this->con->id]));
        $this->assertSame([$enHija->radicado], $f(['por_vencer' => 1]));
        $this->assertEqualsCanonicalizing([$viejo->radicado, $enHija->radicado], $f(['carpeta_id' => $this->carpeta->id, 'subcarpetas' => 1]));
        $this->assertSame([$viejo->radicado], $f(['carpeta_id' => $this->carpeta->id]));

        // Desde el formulario: palabras clave separadas por coma.
        $this->actingAs($admin)->get(route('calidad.busqueda.index', ['etiquetas_txt' => 'contrato, proveedor']))
            ->assertOk()->assertSee($viejo->radicado)->assertDontSee($enOtra->radicado);
        // Validación en español.
        $this->actingAs($admin)->get(route('calidad.busqueda.index', ['fecha_desde' => '2025-01-01', 'fecha_hasta' => '2024-01-01']))
            ->assertSessionHasErrors(['fecha_hasta' => 'La fecha final del documento debe ser igual o posterior a la inicial.']);
    }

    public function test_sin_texto_ni_filtros_no_lista_nada_y_sin_permiso_no_entra(): void
    {
        $this->doc($this->sis);
        $this->actingAs($this->deSis)->get(route('calidad.busqueda.index'))->assertOk()->assertSee('frase exacta')->assertDontSee('documentos para');

        $sinModulo = $this->usuario(permisos: []);
        $this->actingAs($sinModulo)->get(route('calidad.busqueda.index', ['q' => 'x']))->assertForbidden();
        $this->actingAs($sinModulo)->getJson(route('calidad.busqueda.sugerencias', ['q' => 'xx']))->assertForbidden();
        $this->actingAs($sinModulo)->get(route('calidad.busqueda.exportar', ['q' => 'x']))->assertForbidden();
    }
}
