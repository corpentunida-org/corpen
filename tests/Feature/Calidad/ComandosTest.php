<?php

namespace Tests\Feature\Calidad;

use App\Events\Calidad\DocumentoPorVencer;
use App\Jobs\Calidad\ProcesarDocumentoJob;
use App\Mail\Calidad\DocumentosPorVencerMail;
use App\Models\Calidad\AlertaVencimiento;
use App\Models\Calidad\AreaUsuario;
use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Documento;
use App\Models\Calidad\Etiqueta;
use App\Models\Calidad\EstadoDocumento;
use App\Models\Calidad\Permiso;
use App\Models\Calidad\Version;
use App\Models\User;
use App\Services\Calidad\CalidadAcceso;
use App\Services\Calidad\Permisos\Nivel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

/** Paso 10: comandos calidad:alertas-vencimiento, calidad:reindexar y calidad:limpiar-huerfanos. */
class ComandosTest extends CalidadTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['documentos.alerta_vencimiento_hitos' => [30, 7, 0]]);
    }

    // ── Alertas de vencimiento ──────────────────────────────────────────────────

    /** Documento de SIS que vence en $dias días (contados desde hoy). */
    private function porVencer(int $dias, array $extra = []): Documento
    {
        return $this->documento($this->sis, $this->usuario(), $extra + [
            'fecha_vencimiento' => now()->addDays($dias)->toDateString(),
        ]);
    }

    private function alertar(?string $fecha = null, array $opciones = [])
    {
        return $this->artisan('calidad:alertas-vencimiento', $opciones + ($fecha ? ['--fecha' => $fecha] : []));
    }

    /** Correos de avisos enviados a $user (lista de colecciones de avisos). */
    private function correosPara(User $user): array
    {
        return Mail::sent(DocumentosPorVencerMail::class, fn ($m) => $m->hasTo($user->email))->map->avisos->values()->all();
    }

    public function test_avisa_cada_hito_una_sola_vez_a_responsables_y_editores_del_area(): void
    {
        Mail::fake();
        $responsable = $this->usuario(areas: [[$this->sis, AreaUsuario::RESPONSABLE]]);
        $editor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $consulta = $this->usuario(areas: [[$this->sis, AreaUsuario::CONSULTA]]);
        $editorSinEscribir = $this->usuario([CalidadAcceso::ACCEDER], areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $deOtraArea = $this->usuario(areas: [[$this->con, AreaUsuario::RESPONSABLE]]);
        $doc = $this->porVencer(30);

        $this->alertar()->assertSuccessful();
        $this->assertCount(1, $this->correosPara($responsable));
        $this->assertCount(1, $this->correosPara($editor));
        foreach ([$consulta, $editorSinEscribir, $deOtraArea] as $u) {
            $this->assertCount(0, $this->correosPara($u), "no recibe: {$u->email}");
        }
        $this->assertSame(30, $this->correosPara($editor)[0]->first()['hito']);

        // Mismo día otra vez: no repite.
        $this->alertar()->assertSuccessful();
        $this->assertCount(1, $this->correosPara($editor));

        // Días sin hito: nada. Hito 7, hito 0 y después del vencimiento: nada más.
        $this->alertar(now()->addDays(10)->toDateString());
        $this->assertCount(1, $this->correosPara($editor));
        $this->alertar(now()->addDays(23)->toDateString());
        $this->assertSame(7, $this->correosPara($editor)[1]->first()['hito']);
        $this->alertar(now()->addDays(30)->toDateString());
        $this->assertSame(0, $this->correosPara($editor)[2]->first()['hito']);
        $this->alertar(now()->addDays(35)->toDateString());
        $this->assertCount(3, $this->correosPara($editor));

        $this->assertEqualsCanonicalizing([0, 7, 30], AlertaVencimiento::where('documento_id', $doc->id)->pluck('hito')->all());
        $this->assertSame(3, Auditoria::where('documento_id', $doc->id)->where('accion', 'documento.alerta_vencimiento')->count());
    }

    public function test_si_no_corrio_a_tiempo_avisa_solo_el_hito_mas_urgente(): void
    {
        Mail::fake();
        $editor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $doc = $this->porVencer(3);   // ya pasó el hito de 30: solo se avisa el de 7

        $this->alertar()->assertSuccessful();

        $this->assertSame([7], AlertaVencimiento::where('documento_id', $doc->id)->pluck('hito')->all());
        $avisos = $this->correosPara($editor);
        $this->assertCount(1, $avisos);
        $this->assertSame(3, $avisos[0]->first()['dias']);
    }

    public function test_un_solo_correo_por_persona_con_todos_sus_documentos(): void
    {
        Mail::fake();
        $editor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR], [$this->con, AreaUsuario::EDITOR]]);
        $this->porVencer(30);
        $this->porVencer(5);
        $this->documento($this->con, $editor, ['fecha_vencimiento' => now()->subDays(2)->toDateString()]);

        $this->alertar()->assertSuccessful();

        $correos = $this->correosPara($editor);
        $this->assertCount(1, $correos);
        $this->assertSame([-2, 5, 30], $correos[0]->pluck('dias')->sort()->values()->all());
    }

    public function test_no_avisa_documentos_eliminados_ni_en_estados_no_vigentes(): void
    {
        Mail::fake();
        $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $obsoleto = EstadoDocumento::create(['nombre' => 'Obsoleto (prueba)', 'codigo' => 'tobsoleto', 'es_vigente' => false]);
        $this->porVencer(7, ['estado_id' => $obsoleto->id]);
        $this->porVencer(7)->delete();
        $this->porVencer(31);   // aún no llega al primer hito
        $this->documento($this->sis, $this->usuario());   // sin fecha de vencimiento

        $this->alertar()->assertSuccessful()->expectsOutputToContain('No hay documentos que avisar');
        Mail::assertNothingSent();
    }

    public function test_cambiar_la_fecha_de_vencimiento_vuelve_a_avisar(): void
    {
        Mail::fake();
        $editor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $doc = $this->porVencer(7);
        $this->alertar();

        $doc->update(['fecha_vencimiento' => now()->addDays(6)->toDateString()]);   // se corrió: otro plazo
        $this->alertar();

        $this->assertCount(2, $this->correosPara($editor));
    }

    public function test_sin_responsables_ni_editores_avisa_al_administrador_documental(): void
    {
        Mail::fake();
        $admin = $this->administrador();
        $this->usuario(areas: [[$this->con, AreaUsuario::CONSULTA]]);
        $doc = $this->documento($this->con, $this->usuario(), ['fecha_vencimiento' => now()->toDateString()]);

        $this->alertar()->assertSuccessful();

        $this->assertCount(1, $this->correosPara($admin));
        $this->assertContains($admin->id, AlertaVencimiento::where('documento_id', $doc->id)->value('destinatarios'));
    }

    public function test_dry_run_no_envia_ni_registra(): void
    {
        Mail::fake();
        Event::fake([DocumentoPorVencer::class]);
        $editor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $doc = $this->porVencer(7);

        $this->alertar(opciones: ['--dry-run' => true])->assertSuccessful()
            ->expectsOutputToContain($doc->radicado)
            ->expectsOutputToContain($editor->email);

        Mail::assertNothingSent();
        Event::assertNotDispatched(DocumentoPorVencer::class);
        $this->assertSame(0, AlertaVencimiento::where('documento_id', $doc->id)->count());
    }

    public function test_dispara_el_evento_documento_por_vencer(): void
    {
        Mail::fake();
        Event::fake([DocumentoPorVencer::class]);
        $editor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $doc = $this->porVencer(0);

        $this->alertar()->assertSuccessful();

        Event::assertDispatched(DocumentoPorVencer::class, fn ($e) => $e->documento->is($doc)
            && $e->hito === 0 && $e->diasRestantes === 0 && $e->destinatarios === [$editor->id]);
    }

    public function test_el_correo_se_renderiza_con_los_documentos_y_su_plazo(): void
    {
        $editor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $vencido = $this->porVencer(-3, ['titulo' => 'Política de respaldo']);
        $pronto = $this->porVencer(7, ['titulo' => 'Manual de copias']);
        $avisos = collect([
            ['documento' => $vencido, 'hito' => 0, 'dias' => -3],
            ['documento' => $pronto, 'hito' => 7, 'dias' => 7],
        ]);

        $correo = new DocumentosPorVencerMail($editor, $avisos);
        $correo->assertHasSubject('Calidad: 1 documento(s) vencido(s) o que vencen hoy y 1 por vencer');
        $correo->assertSeeInHtml($vencido->radicado);
        $correo->assertSeeInHtml('Política de respaldo');
        $correo->assertSeeInHtml('Venció hace 3 días');
        $correo->assertSeeInHtml('Vence en 7 días');
        $correo->assertSeeInHtml(route('calidad.documentos.show', $pronto), false);
    }

    public function test_fecha_invalida(): void
    {
        $this->alertar('31/12/2026')->assertExitCode(2);
    }

    // ── Reindexar ───────────────────────────────────────────────────────────────

    /** Documento con una versión (registro en BD; el archivo no hace falta con la cola falsa). */
    private function conVersion(array $extra = []): Documento
    {
        $doc = $this->documento($this->sis, $this->usuario(), $extra);
        Version::create([
            'documento_id' => $doc->id, 'version' => 1, 'nombre_original' => 'a.pdf', 'disco' => 'local',
            'ruta' => 'calidad/documentos/prueba/' . $doc->id . '.pdf', 'mime' => 'application/pdf', 'tamano' => 10,
            'hash_sha256' => str_repeat('a', 64),
        ]);

        return $doc;
    }

    private function encolados(): array
    {
        return Queue::pushed(ProcesarDocumentoJob::class)->map(fn ($j) => Version::find($j->versionId)->documento_id)->sort()->values()->all();
    }

    public function test_reindexar_exige_indicar_que(): void
    {
        $this->artisan('calidad:reindexar')->assertExitCode(2)->expectsOutputToContain('--pendientes');
    }

    public function test_reindexar_por_radicado(): void
    {
        Queue::fake();
        $doc = $this->conVersion(['estado_indexacion' => Documento::INDEX_INDEXADO]);
        $otro = $this->conVersion();

        $this->artisan('calidad:reindexar', ['radicados' => [$doc->radicado, 'NO-EXISTE-1']])
            ->assertSuccessful()->expectsOutputToContain('NO-EXISTE-1');

        $this->assertSame([$doc->id], $this->encolados());
        $this->assertSame(Documento::INDEX_PENDIENTE, $doc->fresh()->estado_indexacion);
        $this->assertTrue(Auditoria::where('documento_id', $doc->id)->where('accion', 'documento.reindexar')->exists());
        $this->assertNotContains($otro->id, $this->encolados());
    }

    public function test_reindexar_pendientes_incluye_errores_y_atascados(): void
    {
        Queue::fake();
        $pendiente = $this->conVersion(['estado_indexacion' => Documento::INDEX_PENDIENTE]);
        $error = $this->conVersion(['estado_indexacion' => Documento::INDEX_ERROR]);
        $atascado = $this->conVersion(['estado_indexacion' => Documento::INDEX_PROCESANDO]);
        DB::table('cal_documentos')->where('id', $atascado->id)->update(['updated_at' => now()->subHours(2)]);
        $procesando = $this->conVersion(['estado_indexacion' => Documento::INDEX_PROCESANDO]);
        $indexado = $this->conVersion(['estado_indexacion' => Documento::INDEX_INDEXADO]);

        $this->artisan('calidad:reindexar', ['--pendientes' => true])->assertSuccessful();

        $encolados = $this->encolados();
        foreach ([$pendiente, $error, $atascado] as $d) {
            $this->assertContains($d->id, $encolados);
        }
        $this->assertNotContains($procesando->id, $encolados);
        $this->assertNotContains($indexado->id, $encolados);
    }

    public function test_reindexar_todos_de_un_area_y_dry_run(): void
    {
        Queue::fake();
        $sis = $this->conVersion();
        $con = $this->documento($this->con, $this->usuario());

        $this->artisan('calidad:reindexar', ['--todos' => true, '--area' => 'tsis', '--dry-run' => true])
            ->assertSuccessful()->expectsOutputToContain($sis->radicado);
        Queue::assertNothingPushed();

        $this->artisan('calidad:reindexar', ['--todos' => true, '--area' => 'TSIS'])->assertSuccessful();
        $this->assertContains($sis->id, $this->encolados());
        $this->assertNotContains($con->id, $this->encolados());

        $this->artisan('calidad:reindexar', ['--todos' => true, '--area' => 'NOEXISTE'])->assertExitCode(2);
    }

    public function test_reindexar_sync_procesa_en_el_acto(): void
    {
        Storage::fake(config('documentos.disco'));
        $this->permitir($this->carpeta, $this->sis, Nivel::EDITAR);
        $editor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $this->actingAs($editor)->post(route('calidad.documentos.store'), [
            'archivo' => $this->pdf('Texto para reindexar'), 'area_id' => $this->sis->id, 'tipo_documental_id' => $this->tipoId,
            'carpeta_id' => $this->carpeta->id, 'estado_id' => $this->estadoId, 'titulo' => 'Manual',
            'asunto' => 'Prueba', 'etiquetas' => ['uno', 'dos'], 'fecha_documento' => now()->toDateString(),
        ])->assertSessionHasNoErrors();
        $doc = Documento::latest('id')->firstOrFail();
        DB::table('cal_documentos')->where('id', $doc->id)->update(['estado_indexacion' => Documento::INDEX_ERROR, 'error_indexacion' => 'x']);

        $this->artisan('calidad:reindexar', ['radicados' => [$doc->radicado], '--sync' => true])->assertSuccessful();

        $this->assertSame(Documento::INDEX_INDEXADO, $doc->fresh()->estado_indexacion);
        $this->assertNull($doc->fresh()->error_indexacion);
    }

    // ── Limpiar huérfanos ───────────────────────────────────────────────────────

    /** Archivo en el disco del módulo con fecha de modificación $horas atrás. */
    private function archivo(string $nombre, int $horas = 48): string
    {
        $ruta = trim(config('documentos.carpeta_base'), '/') . "/TSIS/2026/{$nombre}";
        Storage::disk(config('documentos.disco'))->put($ruta, '%PDF-1.4');
        touch(Storage::disk(config('documentos.disco'))->path($ruta), now()->subHours($horas)->getTimestamp());

        return $ruta;
    }

    public function test_limpia_archivos_sin_version_y_conserva_los_referenciados_y_recientes(): void
    {
        $disco = Storage::fake(config('documentos.disco'));
        $huerfano = $this->archivo('huerfano.pdf');
        $reciente = $this->archivo('reciente.pdf', horas: 1);
        $usado = $this->archivo('usado.pdf');
        $eliminado = $this->archivo('de-eliminado.pdf');
        $doc = $this->documento($this->sis, $this->usuario());
        $docEliminado = $this->documento($this->sis, $this->usuario());
        foreach ([[$doc, $usado], [$docEliminado, $eliminado]] as [$d, $ruta]) {
            Version::create(['documento_id' => $d->id, 'version' => 1, 'nombre_original' => 'a.pdf', 'disco' => config('documentos.disco'),
                'ruta' => $ruta, 'mime' => 'application/pdf', 'tamano' => 8, 'hash_sha256' => str_repeat('b', 64)]);
        }
        $docEliminado->delete();   // en la papelera: su archivo se conserva

        $this->artisan('calidad:limpiar-huerfanos', ['--dry-run' => true])->assertSuccessful()->expectsOutputToContain($huerfano);
        $disco->assertExists($huerfano);

        $this->artisan('calidad:limpiar-huerfanos')->assertSuccessful();
        $disco->assertMissing($huerfano);
        $disco->assertExists([$reciente, $usado, $eliminado]);
        $this->assertTrue(Auditoria::where('accion', 'mantenimiento.limpieza')->exists());
    }

    public function test_se_detiene_si_fuera_a_borrar_la_mayoria_de_los_archivos(): void
    {
        $disco = Storage::fake(config('documentos.disco'));
        $rutas = array_map(fn ($i) => $this->archivo("suelto-{$i}.pdf"), range(1, 10));

        $this->artisan('calidad:limpiar-huerfanos')->assertExitCode(1)->expectsOutputToContain('demasiado');
        $disco->assertExists($rutas);

        $this->artisan('calidad:limpiar-huerfanos', ['--forzar' => true])->assertSuccessful();
        $disco->assertMissing($rutas);
    }

    public function test_reporta_versiones_sin_archivo(): void
    {
        Storage::fake(config('documentos.disco'));
        $doc = $this->conVersion();
        $this->artisan('calidad:limpiar-huerfanos')->assertExitCode(1)->expectsOutputToContain($doc->radicado);
        $this->assertSame(1, $doc->versiones()->count());   // no se borra
    }

    public function test_limpia_permisos_huerfanos_y_etiquetas_sin_uso(): void
    {
        Storage::fake(config('documentos.disco'));
        $propio = $this->documento($this->sis, $this->usuario(), ['hereda_permisos' => false]);
        $valido = $this->permitir($propio, $this->con, Nivel::VER);
        $deExUsuario = Permiso::create(['permisible_type' => Permiso::DOCUMENTO, 'permisible_id' => $propio->id,
            'sujeto_type' => Permiso::USUARIO, 'sujeto_id' => User::max('id') + 100000, 'nivel' => Nivel::VER]);
        $deDocBorrado = Permiso::create(['permisible_type' => Permiso::DOCUMENTO, 'permisible_id' => $propio->id + 100000,
            'sujeto_type' => Permiso::TODOS, 'sujeto_id' => 0, 'nivel' => Nivel::VER]);
        $papelera = $this->documento($this->sis, $this->usuario(), ['hereda_permisos' => false]);
        $dePapelera = $this->permitir($papelera, $this->con, Nivel::VER);
        $papelera->delete();

        $vieja = Etiqueta::create(['nombre' => 'zz-sin-uso-vieja']);
        $nueva = Etiqueta::create(['nombre' => 'zz-sin-uso-nueva']);
        $usada = Etiqueta::create(['nombre' => 'zz-usada-por-eliminado']);
        $papelera->etiquetas()->attach($usada->id);
        DB::table('cal_etiquetas')->whereIn('id', [$vieja->id, $usada->id])->update(['created_at' => now()->subDays(3)]);

        $this->artisan('calidad:limpiar-huerfanos')->assertSuccessful();

        $this->assertEqualsCanonicalizing([$valido->id, $dePapelera->id],
            Permiso::whereIn('id', [$valido->id, $deExUsuario->id, $deDocBorrado->id, $dePapelera->id])->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$nueva->id, $usada->id],
            Etiqueta::whereIn('id', [$vieja->id, $nueva->id, $usada->id])->pluck('id')->all());
    }
}
