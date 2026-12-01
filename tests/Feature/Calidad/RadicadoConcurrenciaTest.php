<?php

namespace Tests\Feature\Calidad;

use App\Events\Calidad\DocumentoRegistrado;
use App\Models\Calidad\AreaUsuario;
use App\Models\Calidad\Documento;
use App\Models\Calidad\Etiqueta;
use App\Services\Calidad\DocumentoService;
use App\Services\Calidad\RadicadoService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

/**
 * Paso 9: el radicado no se duplica con cargas simultáneas. Necesita datos CONFIRMADOS: los
 * procesos y conexiones concurrentes no ven lo que hay en una transacción sin confirmar.
 */
class RadicadoConcurrenciaTest extends CalidadDatosConfirmadosTestCase
{
    private const CONEXION_B = 'calidad_concurrente';

    private function siguiente(): string
    {
        return DB::transaction(fn () => app(RadicadoService::class)->siguiente($this->sis->id, $this->tipoId));
    }

    private function esperado(int $numero): string
    {
        return sprintf('TSIS-TMAN-%d-%04d', now()->year, $numero);
    }

    private function ultimo(): int
    {
        return (int) DB::table('cal_radicado_consecutivos')
            ->where(['area_id' => $this->sis->id, 'tipo_documental_id' => $this->tipoId, 'anio' => now()->year])
            ->value('ultimo');
    }

    public function test_una_carga_espera_a_la_otra_en_vez_de_leer_un_consecutivo_viejo(): void
    {
        $this->assertSame($this->esperado(1), $this->siguiente());

        // Otra conexión (otra «carga») toma la fila del consecutivo y no confirma todavía.
        config(['database.connections.' . self::CONEXION_B => config('database.connections.' . config('database.default'))]);
        $b = DB::connection(self::CONEXION_B);
        $b->beginTransaction();
        try {
            $b->table('cal_radicado_consecutivos')
                ->where(['area_id' => $this->sis->id, 'tipo_documental_id' => $this->tipoId, 'anio' => now()->year])
                ->lockForUpdate()->first();

            DB::statement('SET SESSION innodb_lock_wait_timeout = 1');
            try {
                $this->siguiente();
                $this->fail('La segunda carga debió esperar el bloqueo, no obtener un número.');
            } catch (QueryException $e) {
                $this->assertSame(1205, $e->errorInfo[1] ?? null, 'se esperaba «Lock wait timeout»: ' . $e->getMessage());
            }
        } finally {
            DB::statement('SET SESSION innodb_lock_wait_timeout = DEFAULT');
            $b->rollBack();
            DB::purge(self::CONEXION_B);
        }

        // Liberado el bloqueo, sigue la numeración sin saltos ni repeticiones.
        $this->assertSame($this->esperado(2), $this->siguiente());
        $this->assertSame(2, $this->ultimo());
    }

    /**
     * Lanza procesos PHP independientes que arrancan en el mismo instante y devuelve los radicados
     * que imprimió cada uno. Falla la prueba si algún proceso terminó con error.
     *
     * @param  array<int, string>  $argumentos  modo y argumentos tras {inicio} {cantidad}
     */
    private function enParalelo(int $procesos, int $porProceso, string $modo, array $argumentos, array $entorno = []): array
    {
        $inicio = sprintf('%.3f', microtime(true) + 3);   // margen para que todos terminen de cargar la app
        $hijos = [];
        for ($i = 0; $i < $procesos; $i++) {
            $p = new Process(
                [PHP_BINARY, __DIR__ . '/Concurrencia/pedir_radicados.php', $modo, $inicio, (string) $porProceso, ...$argumentos],
                base_path(),
                $entorno + ['APP_ENV' => 'testing', 'DB_DATABASE' => 'testing', 'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync',
                    'SESSION_DRIVER' => 'array', 'MAIL_MAILER' => 'array', 'TELESCOPE_ENABLED' => 'false', 'PULSE_ENABLED' => 'false'],
            );
            $p->setTimeout(120);
            $p->start();
            $hijos[] = $p;
        }

        $radicados = [];
        foreach ($hijos as $p) {
            $p->wait();
            $this->assertTrue($p->isSuccessful(), 'Un proceso simultáneo falló: ' . trim($p->getErrorOutput() . ' ' . $p->getOutput()));
            array_push($radicados, ...array_filter(explode("\n", trim($p->getOutput()))));
        }

        return $radicados;
    }

    private function assertNumeracionContinua(array $radicados, int $total): void
    {
        $this->assertCount($total, $radicados);
        $this->assertCount($total, array_unique($radicados), 'hubo radicados repetidos');
        sort($radicados);
        $this->assertSame(array_map(fn ($n) => $this->esperado($n), range(1, $total)), $radicados, 'la numeración debe ser continua');
        $this->assertSame($total, $this->ultimo());
    }

    public function test_varios_procesos_simultaneos_nunca_obtienen_el_mismo_radicado(): void
    {
        $radicados = $this->enParalelo(6, 10, 'radicado', [(string) $this->sis->id, (string) $this->tipoId]);

        $this->assertNumeracionContinua($radicados, 60);
    }

    public function test_registros_completos_simultaneos_con_la_misma_etiqueta_nueva(): void
    {
        $autor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $carpetaArchivos = 'calidad/pruebas-concurrencia-' . uniqid();
        $datos = json_encode([
            'area_id' => $this->sis->id, 'tipo_documental_id' => $this->tipoId, 'carpeta_id' => $this->carpeta->id,
            'estado_id' => $this->estadoId, 'titulo' => 'Carga simultánea', 'asunto' => 'Concurrencia',
            'fecha_documento' => now()->toDateString(),
            'etiquetas' => ['Etiqueta Concurrente Nueva', 'prueba'],
        ]);

        $pdf = $this->pdf('simultáneo');   // en variable: el archivo temporal vive mientras exista el objeto

        try {
            $radicados = $this->enParalelo(4, 3, 'registrar', [$datos, (string) $autor->id, $pdf->getRealPath()],
                ['CALIDAD_DOC_DISCO' => 'local', 'CALIDAD_DOC_CARPETA' => $carpetaArchivos]);

            $this->assertNumeracionContinua($radicados, 12);
            $docs = Documento::whereIn('radicado', $radicados)->with('etiquetas', 'versiones')->get();
            $this->assertCount(12, $docs);
            $this->assertSame(1, Etiqueta::where('nombre', Etiqueta::normalizar('Etiqueta Concurrente Nueva'))->count(), 'la etiqueta nueva se creó una sola vez');
            $this->assertTrue($docs->every(fn ($d) => $d->etiquetas->count() === 2 && $d->versiones->count() === 1));
            $this->assertCount(12, Storage::disk('local')->allFiles($carpetaArchivos), 'un PDF por documento, ninguno huérfano');
        } finally {
            Storage::disk('local')->deleteDirectory($carpetaArchivos);
        }
    }

    public function test_si_el_consecutivo_se_desfasa_el_unique_impide_el_duplicado_y_no_deja_archivo(): void
    {
        Storage::fake(config('documentos.disco'));
        Event::fake([DocumentoRegistrado::class]);
        $autor = $this->usuario(areas: [[$this->sis, AreaUsuario::EDITOR]]);
        $datos = [
            'area_id' => $this->sis->id, 'tipo_documental_id' => $this->tipoId, 'carpeta_id' => $this->carpeta->id,
            'estado_id' => $this->estadoId, 'titulo' => 'Manual', 'asunto' => 'Prueba de unicidad',
            'fecha_documento' => now()->toDateString(), 'etiquetas' => ['prueba'],
        ];
        $servicio = app(DocumentoService::class);
        $primero = $servicio->registrar($datos, $this->pdf('uno'), $autor);
        $this->assertSame($this->esperado(1), $primero->radicado);

        // Alguien reinicia el consecutivo a mano: el siguiente número ya existe.
        DB::table('cal_radicado_consecutivos')->where('area_id', $this->sis->id)->update(['ultimo' => 0]);

        try {
            $servicio->registrar($datos, $this->pdf('dos'), $autor);
            $this->fail('Debió rechazar el radicado repetido.');
        } catch (QueryException $e) {
            $this->assertSame(1062, $e->errorInfo[1] ?? null);
        }

        $this->assertSame(1, Documento::withTrashed()->where('area_id', $this->sis->id)->count());
        $this->assertSame(0, $this->ultimo(), 'la transacción fallida no avanza el consecutivo');
        $this->assertCount(1, Storage::disk(config('documentos.disco'))->allFiles(), 'el PDF del intento fallido se borra');
    }
}
