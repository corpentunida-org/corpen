<?php

namespace App\Services\Rsv\Legado;

use App\Models\Rsv\Status;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Rsv · trae las reservas del módulo anterior (res_*) al módulo nuevo (rsv_*).
 *
 * Mientras Rsv no esté abierto a los asociados, el módulo anterior es la fuente de verdad: este
 * proceso se corre cuantas veces haga falta (hoy de prueba, y de nuevo el día del cambio) y cada
 * corrida deja Rsv al día sin duplicar nada. Reglas:
 *
 * - Nunca escribe en res_*. En rsv_* solo INSERT y UPDATE (el usuario de BD de producción no tiene
 *   DELETE). Todo va en UNA transacción: o queda completo o no queda nada. Sin «aplicar» se hace el
 *   mismo trabajo y al final se deshace (simulación exacta).
 * - rsv_legado_vinculos guarda qué reserva anterior corresponde a cuál nueva (y qué evidencias y
 *   notas ya se pasaron). Las 275 copiadas a mano en noviembre se enlazan por su número.
 * - Una reserva ya enlazada solo se actualiza si cambió en el sistema anterior (huella). Si además la
 *   editaron en Rsv después de la última sincronización, no se pisa: queda como conflicto. Las
 *   diferencias heredadas de la copia de noviembre solo se corrigen con «realinear».
 * - La sesión trabaja en UTC (como producción en RDS), para que las fechas queden iguales en
 *   desarrollo, cuyo MySQL está en hora de Colombia.
 */
class SincronizadorLegado
{
    public const ORIGEN_COPIA = 'copia_previa';
    public const ORIGEN_SYNC = 'sincronizacion';
    public const ROL = 'sistema anterior';

    /** Estado del sistema anterior → clave del estado en Rsv (ver estadoDeseado()). */
    public const CLAVES = ['pendiente', 'confirmada', 'completada', 'cancelada'];

    /**
     * Casos revisados uno por uno con el usuario (id de res_reservas → estado en Rsv).
     * 2026-12-17: estadías ya pasadas, con comprobante, nunca confirmadas y eliminadas a mano después
     * de la estadía → tomadas.
     */
    public const DECISIONES = [
        204 => 'completada', 150 => 'completada', 129 => 'completada', 436 => 'completada', 502 => 'completada',
    ];

    /**
     * Reservas canceladas (ids de res_reservas) cuyo pago, aunque tenga comprobante y esté Aprobado, queda
     * Anulado. 2026-12-17: confirmadas y luego canceladas o eliminadas, con la estadía ya vencida.
     */
    public const PAGOS_ANULAR = [276, 439, 456, 479, 498];

    private array $mapInmueble = [];
    private array $estadoId = [];       // clave → id rsv_statuses
    private array $nombreEstado = [];   // id rsv_statuses → nombre
    private array $resEstado = [];      // id res_statuses → nombre normalizado
    private ?int $origenId = null;
    private int $pasarelaId = 0;
    private array $usuarios = [];
    private Carbon $hoy;
    private array $r = [];

    /**
     * @param bool $borrarPruebas  Reservas que solo existen en Rsv (no vienen del sistema anterior) = pruebas
     *                             del equipo: se eliminan (soft delete). Solo tiene sentido mientras Rsv no esté
     *                             abierto a los asociados; después de abrirlo, nunca usar esta opción.
     */
    public function correr(bool $aplicar, bool $realinear = false, ?int $soloRes = null, bool $borrarPruebas = false): array
    {
        $this->hoy = Carbon::today();
        $this->r = [
            'base' => DB::connection()->getDatabaseName(), 'aplicado' => $aplicar, 'realinear' => $realinear,
            'fecha' => now()->format('Y-m-d H:i:s'), 'legado' => 0, 'enlazadas_copia' => 0,
            'creadas' => [], 'actualizadas' => [], 'sin_cambios' => 0, 'heredadas' => [], 'conflictos' => [],
            'choques' => [], 'sin_enlazar' => [], 'notas' => 0, 'titulares' => 0, 'pagos' => 0,
            'solo_rsv' => [], 'cambios' => [],
        ];

        $tzAnterior = $this->sesionUtc();
        DB::beginTransaction();
        try {
            $this->cargarCatalogos();
            $this->enlazarCopiaPrevia();

            $res = DB::table('res_reservas')->orderBy('id')->when($soloRes, fn ($q) => $q->where('id', $soloRes))->get();
            $evid = DB::table('res_reserva_evidencias')->orderBy('id')->get()->groupBy('res_reserva_id');
            $this->r['legado'] = $res->count();
            foreach ($res as $fila) {
                $this->sincronizar($fila, $evid->get($fila->id, collect()), $realinear);
            }

            $enlazadas = DB::table('rsv_legado_vinculos')->where('tipo', 'reserva')->pluck('rsv_id');
            $this->r['solo_rsv'] = DB::table('rsv_reservas')->whereNull('deleted_at')->whereNotIn('id', $enlazadas)
                ->orderBy('id')->get(['id', 'codigo_reserva', 'id_user', 'id_rsv_statuses', 'fecha_inicio', 'created_at'])
                ->map(fn ($v) => (array) $v)->all();
            $this->r['pruebas_borradas'] = [];
            if ($borrarPruebas && $soloRes === null) {
                foreach ($this->r['solo_rsv'] as $p) {
                    $this->borrarPrueba((int) $p['id']);
                    $this->r['pruebas_borradas'][] = $p['codigo_reserva'];
                }
            }

            $aplicar ? DB::commit() : DB::rollBack();
            if ($aplicar) {
                \App\Services\Rsv\Ocupacion\OcupacionService::invalidar();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        } finally {
            $this->restaurarSesion($tzAnterior);
        }

        return $this->r;
    }

    /** Deshace una corrida aplicada a partir de su reporte (soft delete de lo creado y valores anteriores). */
    public function revertir(array $reporte): array
    {
        $hechos = ['reservas' => 0, 'actualizaciones' => 0, 'pagos' => 0, 'titulares' => 0];
        $tzAnterior = $this->sesionUtc();
        $ahora = now()->format('Y-m-d H:i:s');
        DB::beginTransaction();
        try {
            foreach (array_reverse($reporte['cambios'] ?? []) as $c) {
                switch ($c['tipo']) {
                    case 'crear':
                        DB::table('rsv_reservas')->where('id', $c['rsv'])->whereNull('deleted_at')->update(['deleted_at' => $ahora]);
                        DB::table('rsv_reserva_huespedes')->where('id_rsv_reservas', $c['rsv'])->whereNull('deleted_at')->update(['deleted_at' => $ahora]);
                        DB::table('rsv_transacciones_financieras')->where('id_rsv_reservas', $c['rsv'])->whereNull('deleted_at')->update(['deleted_at' => $ahora]);
                        DB::table('rsv_legado_vinculos')->where('tipo', 'reserva')->where('rsv_id', $c['rsv'])->update(['revertido_at' => $ahora, 'huella' => null]);
                        $hechos['reservas']++;
                        break;
                    case 'actualizar':
                        DB::table('rsv_reservas')->where('id', $c['rsv'])->update($c['antes'] + ['updated_at' => $ahora]);
                        if (isset($c['antes']['id_rsv_statuses'])) {
                            DB::table('rsv_historial_estados')->insert([
                                'id_rsv_reservas' => $c['rsv'], 'id_rsv_statuses_anterior' => $c['despues']['id_rsv_statuses'] ?? null,
                                'id_rsv_statuses_nuevo' => $c['antes']['id_rsv_statuses'], 'rol' => 'migracion',
                                'comentario' => 'Se revirtió la sincronización con el sistema anterior.', 'created_at' => $ahora, 'updated_at' => $ahora,
                            ]);
                        }
                        DB::table('rsv_legado_vinculos')->where('tipo', 'reserva')->where('rsv_id', $c['rsv'])->update(['huella' => $c['huella_antes'] ?? null]);
                        $hechos['actualizaciones']++;
                        break;
                    case 'pago':
                        DB::table('rsv_transacciones_financieras')->where('id', $c['tx'])->update(['estado_pago' => $c['antes']]);
                        $hechos['pagos']++;
                        break;
                    case 'pago_nuevo':
                        DB::table('rsv_transacciones_financieras')->where('id', $c['tx'])->whereNull('deleted_at')->update(['deleted_at' => $ahora]);
                        $hechos['pagos']++;
                        break;
                    case 'prueba':
                        DB::table('rsv_reservas')->where('id', $c['rsv'])->update(['deleted_at' => null]);
                        foreach (['rsv_reserva_huespedes', 'rsv_transacciones_financieras', 'rsv_historial_estados'] as $tabla) {
                            DB::table($tabla)->where('id_rsv_reservas', $c['rsv'])->where('deleted_at', $c['borrado'])->update(['deleted_at' => null]);
                        }
                        DB::table('rsv_encuestas')->whereIn('id', $c['encuestas'])->update(['estado' => 'pendiente']);
                        $hechos['reservas']++;
                        break;
                    case 'encuesta':
                        DB::table('rsv_encuestas')->whereIn('id', $c['ids'])->update(['estado' => 'pendiente']);
                        break;
                    case 'titular':
                        DB::table('rsv_reserva_huespedes')->where('id', $c['huesped'])->update($c['antes']);
                        $hechos['titulares']++;
                        break;
                }
            }
            DB::commit();
            \App\Services\Rsv\Ocupacion\OcupacionService::invalidar();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        } finally {
            $this->restaurarSesion($tzAnterior);
        }

        return $hechos;
    }

    /** Soft delete de una reserva de prueba y de lo que cuelga de ella; su encuesta pendiente queda vencida. */
    private function borrarPrueba(int $rsvId): void
    {
        $ahora = now()->format('Y-m-d H:i:s');
        foreach (['rsv_reserva_huespedes', 'rsv_transacciones_financieras', 'rsv_historial_estados'] as $tabla) {
            DB::table($tabla)->where('id_rsv_reservas', $rsvId)->whereNull('deleted_at')->update(['deleted_at' => $ahora]);
        }
        $encuestas = DB::table('rsv_encuestas')->where('id_rsv_reservas', $rsvId)->where('estado', 'pendiente')->pluck('id')->all();
        DB::table('rsv_encuestas')->whereIn('id', $encuestas)->update(['estado' => 'vencida', 'updated_at' => $ahora]);
        DB::table('rsv_reservas')->where('id', $rsvId)->update(['deleted_at' => $ahora]);
        $this->r['cambios'][] = ['tipo' => 'prueba', 'rsv' => $rsvId, 'borrado' => $ahora, 'encuestas' => $encuestas];
    }

    // ───────────────────────────── preparación ─────────────────────────────

    private function sesionUtc(): ?string
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return null;
        }
        $tz = DB::selectOne('SELECT @@session.time_zone AS tz')->tz;
        DB::statement("SET time_zone = '+00:00'");
        return $tz;
    }

    private function restaurarSesion(?string $tz): void
    {
        if ($tz !== null) {
            DB::statement('SET time_zone = ?', [$tz]);
        }
    }

    private static function norm(?string $s): string
    {
        return Str::of((string) $s)->ascii()->lower()->squish()->toString();
    }

    private function cargarCatalogos(): void
    {
        $catalogo = DB::table('rsv_catalogo_inmueble')->get(['id', 'name']);
        foreach (DB::table('res_inmuebles')->get(['id', 'name']) as $ri) {
            $n = self::norm($ri->name);
            $match = $catalogo->filter(fn ($c) => self::norm($c->name) !== '' && str_contains($n, self::norm($c->name)));
            if ($match->count() === 1) {
                $this->mapInmueble[(int) $ri->id] = (int) $match->first()->id;
            }
        }

        $estados = DB::table('rsv_statuses')->whereNull('deleted_at')->get(['id', 'name']);
        foreach ($estados as $e) {
            $this->nombreEstado[(int) $e->id] = $e->name;
        }
        foreach (self::CLAVES as $clave) {
            $id = $estados->first(fn ($e) => self::norm($e->name) === $clave)?->id;
            if (!$id) {
                throw new RuntimeException("Falta el estado «{$clave}» en rsv_statuses.");
            }
            $this->estadoId[$clave] = (int) $id;
        }

        $this->resEstado = DB::table('res_statuses')->pluck('name', 'id')->map(fn ($n) => self::norm($n))->all();
        $this->origenId = DB::table('rsv_origen_reservas')->whereNull('deleted_at')->get(['id', 'nombre'])
            ->first(fn ($o) => self::norm($o->nombre) === 'sitio web propio')?->id;
        $this->pasarelaId = (int) DB::table('rsv_pasarelas')->min('id');
        if (!$this->pasarelaId) {
            throw new RuntimeException('No hay pasarelas en rsv_pasarelas.');
        }
    }

    /**
     * Las reservas copiadas en noviembre tienen código = posición de la reserva en res_reservas (orden
     * por id). Se enlazan si coincide el inmueble y además el asociado o la fecha de llegada.
     */
    private function enlazarCopiaPrevia(): void
    {
        if (DB::table('rsv_legado_vinculos')->where('origen', self::ORIGEN_COPIA)->exists()) {
            return;
        }
        $copias = DB::table('rsv_reservas')->whereRaw("codigo_reserva REGEXP '^[0-9]+$'")->orderBy('id')->get();
        if ($copias->isEmpty()) {
            return;
        }
        $res = DB::table('res_reservas')->orderBy('id')->get()->values();
        $ahora = now()->format('Y-m-d H:i:s');
        foreach ($copias as $v) {
            $fila = $res[(int) $v->codigo_reserva - 1] ?? null;
            $ok = $fila
                && ($this->mapInmueble[(int) $fila->res_inmueble_id] ?? null) === (int) $v->id_rsv_catalogo_inmueble
                && ((int) $fila->user_id === (int) $v->id_user || substr((string) $v->fecha_inicio, 0, 10) === $fila->fecha_inicio)
                && !DB::table('rsv_legado_vinculos')->where('tipo', 'reserva')->where('legacy_id', $fila->id)->exists();
            if (!$ok) {
                $this->r['sin_enlazar'][] = ['rsv' => $v->id, 'codigo' => $v->codigo_reserva, 'motivo' => 'copia de noviembre sin pareja segura en el sistema anterior'];
                continue;
            }
            DB::table('rsv_legado_vinculos')->insert([
                'tipo' => 'reserva', 'legacy_id' => $fila->id, 'rsv_id' => $v->id, 'origen' => self::ORIGEN_COPIA,
                'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
            $this->r['enlazadas_copia']++;
        }
    }

    // ───────────────────────────── por reserva ─────────────────────────────

    /** Estado que debe tener en Rsv según el sistema anterior. */
    public function claveEstado(object $f): string
    {
        $nom = $this->resEstado[(int) $f->res_status_id] ?? '';
        $paso = Carbon::parse($f->fecha_fin)->lt($this->hoy);
        $soporte = trim((string) $f->soporte_pago) !== '';

        // Decisiones puntuales del usuario (ids de res_reservas), por encima de la regla general.
        if (isset(self::DECISIONES[(int) $f->id])) {
            return self::DECISIONES[(int) $f->id];
        }
        if ($f->deleted_at !== null || $nom === 'cancelada') {
            return 'cancelada';
        }
        if ($nom === 'cerrada') {
            return 'completada';
        }
        if ($nom === 'confirmada') {
            return $paso ? 'completada' : 'confirmada';
        }
        // Reservada / Revisión de pago: pendiente mientras no pase; vencida, se usó si había soporte.
        if (!$paso) {
            return 'pendiente';
        }
        return $soporte ? 'completada' : 'cancelada';
    }

    private function deseado(object $f, int $inmueble): array
    {
        $com = trim((string) $f->comentario_reserva);
        return [
            'id_rsv_catalogo_inmueble' => $inmueble,
            'id_user' => (int) $f->user_id,
            'id_rsv_statuses' => $this->estadoId[$this->claveEstado($f)],
            'fecha_inicio' => $f->fecha_inicio . ' 00:00:00',
            'fecha_fin' => $f->fecha_fin . ' 00:00:00',
            'comentario_reserva' => $com === '' ? null : $com,
        ];
    }

    private function huella(object $f, array $des): string
    {
        return sha1(json_encode([$des, trim((string) $f->soporte_pago), $f->deleted_at !== null]));
    }

    private function sincronizar(object $f, Collection $evidencias, bool $realinear): void
    {
        $inm = $this->mapInmueble[(int) $f->res_inmueble_id] ?? null;
        if (!$inm) {
            $this->r['sin_enlazar'][] = ['res' => $f->id, 'motivo' => 'el inmueble no tiene equivalente en Rsv'];
            return;
        }
        $des = $this->deseado($f, $inm);
        $huella = $this->huella($f, $des);
        $v = DB::table('rsv_legado_vinculos')->where('tipo', 'reserva')->where('legacy_id', $f->id)->first();

        if (!$v) {
            $rsvId = $this->crear($f, $des, $huella);
        } else {
            $rsvId = (int) $v->rsv_id;
            $actual = DB::table('rsv_reservas')->where('id', $rsvId)->first();
            if (!$actual) {
                $this->r['conflictos'][] = ['res' => $f->id, 'rsv' => $rsvId, 'motivo' => 'la reserva enlazada ya no existe en Rsv'];
                return;
            }
            if ($actual->deleted_at !== null) {
                if (!$v->revertido_at) {
                    $this->r['conflictos'][] = ['res' => $f->id, 'rsv' => $rsvId, 'motivo' => 'la eliminaron en Rsv'];
                    return;
                }
                $this->restaurar($rsvId, (string) $actual->deleted_at, (int) $v->id);
                $actual = DB::table('rsv_reservas')->where('id', $rsvId)->first();
                $v = DB::table('rsv_legado_vinculos')->where('id', $v->id)->first();
            }
            if ($v->huella !== $huella) {
                $this->actualizar($f, $v, $actual, $des, $huella, $realinear);
            } else {
                $this->r['sin_cambios']++;
            }
            $this->completarTitular($rsvId, $f);
            $this->pagoSiFalta($rsvId, $f, $des, (float) $actual->monto_total);
        }

        $this->notas($rsvId, $f, $evidencias);

        if ($this->claveEstado($f) === 'cancelada'
            && (int) DB::table('rsv_reservas')->where('id', $rsvId)->value('id_rsv_statuses') === $this->estadoId['cancelada']) {
            // Reserva cancelada: los registros de pago sin comprobante (la copia de noviembre creó uno por
            // reserva aunque no hubiera pago) quedan Anulados. Los que tienen comprobante no se tocan,
            // salvo las reservas de PAGOS_ANULAR, donde se anula todo pago que no lo esté ya.
            $q = DB::table('rsv_transacciones_financieras')->where('id_rsv_reservas', $rsvId)->whereNull('deleted_at');
            if (in_array((int) $f->id, self::PAGOS_ANULAR, true)) {
                $q->where('estado_pago', '!=', 'Anulado');
            } else {
                $q->whereIn('estado_pago', ['0', 'Pendiente'])
                    ->where(fn ($w) => $w->whereNull('soporte_pago')->orWhereIn('soporte_pago', ['', '0']));
            }
            $sinSoporte = $q->get(['id', 'estado_pago']);
            foreach ($sinSoporte as $tx) {
                DB::table('rsv_transacciones_financieras')->where('id', $tx->id)->update(['estado_pago' => 'Anulado']);
                $this->r['cambios'][] = ['tipo' => 'pago', 'tx' => $tx->id, 'antes' => $tx->estado_pago];
                $this->r['pagos_anulados'] = ($this->r['pagos_anulados'] ?? 0) + 1;
            }

            // Una estadía cancelada no se encuesta: la encuesta pendiente deja de enviar recordatorios.
            $ids = DB::table('rsv_encuestas')->where('id_rsv_reservas', $rsvId)->where('estado', 'pendiente')->pluck('id')->all();
            if ($ids) {
                DB::table('rsv_encuestas')->whereIn('id', $ids)->update(['estado' => 'vencida', 'updated_at' => now()->format('Y-m-d H:i:s')]);
                $this->r['cambios'][] = ['tipo' => 'encuesta', 'ids' => $ids];
                $this->r['encuestas_vencidas'] = ($this->r['encuestas_vencidas'] ?? 0) + count($ids);
            }
        }
    }

    private function crear(object $f, array $des, string $huella): int
    {
        $creado = $f->created_at ?? ($f->fecha_solicitud . ' 00:00:00');
        $ahora = now()->format('Y-m-d H:i:s');
        $codigo = 'LEG-' . $f->id;
        if (DB::table('rsv_reservas')->where('codigo_reserva', $codigo)->exists()) {
            $codigo .= '-' . Str::upper(Str::random(4));
        }
        $monto = $this->monto($des['id_rsv_catalogo_inmueble'], $f->fecha_inicio);
        $clave = $this->claveEstado($f);

        $id = DB::table('rsv_reservas')->insertGetId($des + [
            'codigo_reserva' => $codigo, 'monto_total' => $monto, 'id_rsv_origen_reservas' => $this->origenId,
            'created_at' => $creado, 'updated_at' => $ahora,
        ]);

        [$nombre, $apellidos] = $this->titular($f);
        DB::table('rsv_reserva_huespedes')->insert([
            'id_rsv_reservas' => $id, 'id_user_registrador' => $f->user_id, 'nombre' => $nombre, 'apellidos' => $apellidos,
            'tipo_documento' => 'CC', 'numero_documento' => (string) $f->nid, 'es_titular' => 1, 'agregado_en_ingreso' => 0,
            'created_at' => $creado, 'updated_at' => $ahora,
        ]);

        if (trim((string) $f->soporte_pago) !== '') {
            DB::table('rsv_transacciones_financieras')->insert($this->filaPago($id, $f, $clave, $monto, $creado));
            $this->r['pagos']++;
        }

        DB::table('rsv_historial_estados')->insert([
            'id_rsv_reservas' => $id, 'id_rsv_statuses_anterior' => null, 'id_rsv_statuses_nuevo' => $des['id_rsv_statuses'],
            'id_user' => $f->user_id, 'rol' => 'migracion',
            'comentario' => "Migrada desde el módulo Reservas (sistema anterior), reserva #{$f->id}; allá estaba «"
                . ($this->resEstado[(int) $f->res_status_id] ?? '?') . '»' . ($f->deleted_at ? ' y eliminada' : '') . '.',
            'created_at' => $creado, 'updated_at' => $ahora,
        ]);

        DB::table('rsv_legado_vinculos')->insert([
            'tipo' => 'reserva', 'legacy_id' => $f->id, 'rsv_id' => $id, 'origen' => self::ORIGEN_SYNC,
            'huella' => $huella, 'sincronizado_at' => $ahora, 'created_at' => $ahora, 'updated_at' => $ahora,
        ]);

        if (!in_array($des['id_rsv_statuses'], Status::idsQueLiberanFechas(), true)) {
            $choques = DB::table('rsv_reservas')->where('id_rsv_catalogo_inmueble', $des['id_rsv_catalogo_inmueble'])
                ->where('id', '!=', $id)->whereNull('deleted_at')
                ->whereNotIn('id_rsv_statuses', Status::idsQueLiberanFechas())
                ->where('fecha_inicio', '<', $des['fecha_fin'])->where('fecha_fin', '>', $des['fecha_inicio'])
                ->pluck('codigo_reserva')->all();
            if ($choques) {
                $this->r['choques'][] = ['res' => $f->id, 'codigo' => $codigo, 'con' => $choques];
            }
        }

        $this->r['creadas'][] = ['res' => $f->id, 'rsv' => $id, 'codigo' => $codigo, 'estado' => $this->nombreEstado[$des['id_rsv_statuses']] ?? $clave];
        $this->r['cambios'][] = ['tipo' => 'crear', 'rsv' => $id, 'res' => $f->id];
        return $id;
    }

    private function actualizar(object $f, object $v, object $actual, array $des, string $huella, bool $realinear): void
    {
        $diff = [];
        foreach ($des as $campo => $valor) {
            $antes = $actual->{$campo};
            if (trim((string) $antes) !== trim((string) $valor)) {
                $diff[$campo] = [$antes, $valor];
            }
        }
        $ahora = now()->format('Y-m-d H:i:s');
        if (!$diff) {
            DB::table('rsv_legado_vinculos')->where('id', $v->id)->update(['huella' => $huella, 'sincronizado_at' => $ahora, 'updated_at' => $ahora]);
            $this->r['sin_cambios']++;
            return;
        }

        $legible = $this->legible($diff);
        $heredada = $v->huella === null;
        $editadaEnRsv = $v->sincronizado_at !== null
            && Carbon::parse($actual->updated_at)->gt(Carbon::parse($v->sincronizado_at)->addSeconds(5));
        if (!$realinear && ($heredada || $editadaEnRsv)) {
            $this->r[$heredada ? 'heredadas' : 'conflictos'][] = ['res' => $f->id, 'rsv' => $actual->id, 'codigo' => $actual->codigo_reserva]
                + ($heredada ? [] : ['motivo' => 'cambió en los dos sistemas']) + ['diferencias' => $legible];
            return;
        }

        $cambios = array_map(fn ($d) => $d[1], $diff);
        DB::table('rsv_reservas')->where('id', $actual->id)->update($cambios + ['updated_at' => $ahora]);
        DB::table('rsv_historial_estados')->insert([
            'id_rsv_reservas' => $actual->id, 'id_rsv_statuses_anterior' => $actual->id_rsv_statuses,
            'id_rsv_statuses_nuevo' => $des['id_rsv_statuses'], 'rol' => 'migracion',
            'comentario' => "Sincronizada con el módulo Reservas (sistema anterior), reserva #{$f->id}: " . implode('; ', $legible) . '.',
            'created_at' => $ahora, 'updated_at' => $ahora,
        ]);
        DB::table('rsv_legado_vinculos')->where('id', $v->id)->update(['huella' => $huella, 'sincronizado_at' => $ahora, 'updated_at' => $ahora]);

        $this->r['cambios'][] = ['tipo' => 'actualizar', 'rsv' => $actual->id, 'res' => $f->id,
            'antes' => array_map(fn ($d) => $d[0], $diff), 'despues' => $cambios, 'huella_antes' => $v->huella];
        $this->r['actualizadas'][] = ['res' => $f->id, 'rsv' => $actual->id, 'codigo' => $actual->codigo_reserva, 'diferencias' => $legible];

        if (isset($diff['id_rsv_statuses'])) {
            $this->ajustarPagos((int) $actual->id, $this->claveEstado($f));
        }
    }

    private function legible(array $diff): array
    {
        $nombres = ['id_rsv_catalogo_inmueble' => 'inmueble', 'id_user' => 'asociado', 'id_rsv_statuses' => 'estado',
            'fecha_inicio' => 'llegada', 'fecha_fin' => 'salida', 'comentario_reserva' => 'comentario'];
        $out = [];
        foreach ($diff as $campo => [$a, $b]) {
            if ($campo === 'id_rsv_statuses') {
                [$a, $b] = [$this->nombreEstado[(int) $a] ?? $a, $this->nombreEstado[(int) $b] ?? $b];
            } elseif (str_starts_with($campo, 'fecha')) {
                [$a, $b] = [substr((string) $a, 0, 10), substr((string) $b, 0, 10)];
            } elseif ($campo === 'comentario_reserva') {
                [$a, $b] = [Str::limit((string) $a, 30), Str::limit((string) $b, 30)];
            }
            $out[] = ($nombres[$campo] ?? $campo) . ': ' . ($a ?? '—') . ' → ' . ($b ?? '—');
        }
        return $out;
    }

    /**
     * Al cambiar el estado a confirmada/completada se aprueban los pagos sin revisar. Al cancelar, los
     * pagos sin comprobante se anulan en sincronizar(); los que tienen comprobante quedan para revisión.
     */
    private function ajustarPagos(int $rsvId, string $clave): void
    {
        $nuevo = match ($clave) {
            'confirmada', 'completada' => 'Aprobado',
            default => null,
        };
        if (!$nuevo) {
            return;
        }
        $txs = DB::table('rsv_transacciones_financieras')->where('id_rsv_reservas', $rsvId)->whereNull('deleted_at')
            ->whereIn('estado_pago', ['0', 'Pendiente'])->get(['id', 'estado_pago']);
        foreach ($txs as $tx) {
            DB::table('rsv_transacciones_financieras')->where('id', $tx->id)->update(['estado_pago' => $nuevo]);
            $this->r['cambios'][] = ['tipo' => 'pago', 'tx' => $tx->id, 'antes' => $tx->estado_pago];
        }
    }

    /** Reserva enlazada que nunca tuvo pago en Rsv y que en el sistema anterior sí tiene soporte. */
    private function pagoSiFalta(int $rsvId, object $f, array $des, float $monto): void
    {
        if (trim((string) $f->soporte_pago) === '' || DB::table('rsv_transacciones_financieras')->where('id_rsv_reservas', $rsvId)->exists()) {
            return;
        }
        $clave = array_search($des['id_rsv_statuses'], $this->estadoId, true) ?: 'pendiente';
        $tx = DB::table('rsv_transacciones_financieras')->insertGetId($this->filaPago($rsvId, $f, $clave, $monto, now()->format('Y-m-d H:i:s')));
        $this->r['pagos']++;
        $this->r['cambios'][] = ['tipo' => 'pago_nuevo', 'tx' => $tx];
    }

    private function filaPago(int $rsvId, object $f, string $clave, float $monto, string $creado): array
    {
        return [
            'id_rsv_reservas' => $rsvId, 'monto' => $monto, 'moneda' => 'COP',
            'estado_pago' => match ($clave) { 'confirmada', 'completada' => 'Aprobado', 'cancelada' => 'Anulado', default => 'Pendiente' },
            'id_rsv_pasarela' => $this->pasarelaId, 'metodo_pago' => 'Sistema anterior', 'referencia_externa' => null,
            'soporte_pago' => trim((string) $f->soporte_pago), 'created_at' => $creado, 'updated_at' => now()->format('Y-m-d H:i:s'),
        ];
    }

    private function restaurar(int $rsvId, string $borrado, int $vinculoId): void
    {
        DB::table('rsv_reservas')->where('id', $rsvId)->update(['deleted_at' => null]);
        DB::table('rsv_reserva_huespedes')->where('id_rsv_reservas', $rsvId)->where('deleted_at', $borrado)->update(['deleted_at' => null]);
        DB::table('rsv_transacciones_financieras')->where('id_rsv_reservas', $rsvId)->where('deleted_at', $borrado)->update(['deleted_at' => null]);
        DB::table('rsv_legado_vinculos')->where('id', $vinculoId)->update(['revertido_at' => null, 'huella' => null, 'sincronizado_at' => now()->format('Y-m-d H:i:s')]);
    }

    /** La copia de noviembre dejó titulares con nombre «-»: se completan con el nombre real. */
    private function completarTitular(int $rsvId, object $f): void
    {
        $h = DB::table('rsv_reserva_huespedes')->where('id_rsv_reservas', $rsvId)->where('es_titular', 1)
            ->whereNull('deleted_at')->where('nombre', '-')->first();
        if (!$h) {
            return;
        }
        [$nombre, $apellidos] = $this->titular($f);
        if ($nombre === '-') {
            return;
        }
        DB::table('rsv_reserva_huespedes')->where('id', $h->id)->update(['nombre' => $nombre, 'apellidos' => $apellidos]);
        $this->r['titulares']++;
        $this->r['cambios'][] = ['tipo' => 'titular', 'huesped' => $h->id, 'antes' => ['nombre' => $h->nombre, 'apellidos' => $h->apellidos]];
    }

    /** [nombres, apellidos] del titular: Maestras por cédula, luego el nombre escrito en la reserva. */
    private function titular(object $f): array
    {
        $t = DB::table('MaeTerceros')->where('cod_ter', (string) $f->nid)->first(['nom1', 'nom2', 'apl1', 'apl2']);
        if ($t && trim($t->nom1 . $t->apl1) !== '') {
            return [Str::limit(trim($t->nom1 . ' ' . $t->nom2), 150, ''), Str::limit(trim($t->apl1 . ' ' . $t->apl2), 150, '') ?: '-'];
        }
        $partes = preg_split('/\s+/', trim((string) ($f->name_reserva ?: DB::table('users')->where('id', $f->user_id)->value('name'))));
        $partes = array_values(array_filter($partes));
        if (!$partes) {
            return ['-', '-'];
        }
        $corte = count($partes) >= 4 ? 2 : 1;
        return [implode(' ', array_slice($partes, 0, $corte)), implode(' ', array_slice($partes, $corte)) ?: '-'];
    }

    private function monto(int $inmueble, string $fecha): float
    {
        $tarifas = DB::table('rsv_tarifas_temporadas')->where('id_rsv_catalogo_inmueble', $inmueble)->whereNull('deleted_at');
        $t = (clone $tarifas)->where('fecha_inicio', '<=', $fecha)->where('fecha_fin', '>=', $fecha)->orderByDesc('active')->orderByDesc('id')->first()
            ?? (clone $tarifas)->orderByDesc('fecha_fin')->first();
        return (float) ($t->precio_minimo_reserva ?? 0);
    }

    /** Evidencias y datos que Rsv no tiene como campo (celular, revisión, calificaciones, endoso) → notas internas. */
    private function notas(int $rsvId, object $f, Collection $evidencias): void
    {
        foreach ($evidencias as $e) {
            $this->nota('evidencia', (int) $e->id, $rsvId, $this->usuario($e->user_id), 'Seguimiento en el sistema anterior: ' . trim((string) $e->description), $e->created_at);
        }

        $contacto = array_filter([
            $f->name_reserva ? 'Nombre en la reserva: ' . $f->name_reserva : null,
            $f->celular ? 'Celular: ' . $f->celular : null,
            $f->celular_respaldo ? 'Celular de respaldo: ' . $f->celular_respaldo : null,
        ]);
        if ($contacto) {
            $this->nota('nota_contacto', (int) $f->id, $rsvId, null, 'Datos del sistema anterior · ' . implode(' · ', $contacto), $f->created_at);
        }
        if (trim((string) $f->revision_comentario) !== '') {
            $this->nota('nota_revision', (int) $f->id, $rsvId, $this->usuario($f->revision_user_id),
                'Revisión del pago en el sistema anterior' . ($f->revision_fecha ? ' (' . $f->revision_fecha . ')' : '') . ': ' . trim($f->revision_comentario),
                $f->revision_fecha ? $f->revision_fecha . ' 00:00:00' : $f->updated_at);
        }
        $cal = array_filter([
            ((int) $f->puntuacion_admin > 0 || trim((string) $f->observacion_recibido) !== '')
                ? 'Recibido por administración' . ((int) $f->puntuacion_admin > 0 ? ' (' . $f->puntuacion_admin . '/5)' : '') . ($f->observacion_recibido ? ': ' . trim($f->observacion_recibido) : '') : null,
            ($f->puntuacion_asociado !== null || trim((string) $f->retroalimentacion) !== '')
                ? 'Calificación del asociado' . ($f->puntuacion_asociado !== null ? ' (' . $f->puntuacion_asociado . '/5)' : '') . ($f->retroalimentacion ? ': ' . trim($f->retroalimentacion) : '') : null,
        ]);
        if ($cal) {
            $this->nota('nota_calificacion', (int) $f->id, $rsvId, $this->usuario($f->user_id_recibido), 'Sistema anterior · ' . implode(' · ', $cal), $f->fecha_recibido ? $f->fecha_recibido . ' 00:00:00' : $f->updated_at);
        }
        if ((int) $f->endosada === 1) {
            $this->nota('nota_endoso', (int) $f->id, $rsvId, null, 'En el sistema anterior estaba marcada como endosada (sin detalle de a quién).', $f->updated_at);
        }
    }

    private function nota(string $tipo, int $legacyId, int $rsvId, ?int $user, string $texto, ?string $fecha): void
    {
        if (DB::table('rsv_legado_vinculos')->where('tipo', $tipo)->where('legacy_id', $legacyId)->exists()) {
            return;
        }
        $ahora = now()->format('Y-m-d H:i:s');
        $id = DB::table('rsv_reserva_notas')->insertGetId([
            'id_rsv_reservas' => $rsvId, 'id_user' => $user, 'rol' => self::ROL, 'nota' => $texto,
            'created_at' => $fecha ?? $ahora, 'updated_at' => $ahora,
        ]);
        DB::table('rsv_legado_vinculos')->insert([
            'tipo' => $tipo, 'legacy_id' => $legacyId, 'rsv_id' => $id, 'origen' => self::ORIGEN_SYNC,
            'sincronizado_at' => $ahora, 'created_at' => $ahora, 'updated_at' => $ahora,
        ]);
        $this->r['notas']++;
    }

    private function usuario($id): ?int
    {
        $id = (int) $id;
        if ($id <= 0) {
            return null;
        }
        if (!array_key_exists($id, $this->usuarios)) {
            $this->usuarios[$id] = DB::table('users')->where('id', $id)->exists();
        }
        return $this->usuarios[$id] ? $id : null;
    }
}
