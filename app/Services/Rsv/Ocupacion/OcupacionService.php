<?php

namespace App\Services\Rsv\Ocupacion;

use App\Models\Rsv\CatalogoInmueble;
use App\Models\Rsv\Status;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Informe de ocupación de Rsv (cada rsv_catalogo_inmueble es UN apartamento; la propiedad los agrupa).
 *
 * Reglas:
 *  - Una noche es la fecha en que el apartamento está ocupado: [llegada, salida). El día de salida no cuenta.
 *  - Solo cuentan las noches dentro del rango: noches = MAX(0, DATEDIFF(LEAST(salida, fin), GREATEST(llegada, inicio))),
 *    por mes (las reservas que cruzan meses se reparten) y por semana (calendario de calor).
 *  - % ocupación = noches de los estados que ocupan el calendario (rsv_statuses.libera_fechas = 0)
 *    ÷ noches disponibles (días × apartamentos − noches bloqueadas en rsv_bloqueos_calendario).
 *    Cada estado se muestra por separado; los que liberan fechas (Cancelada, Incumplida, Re asignada)
 *    nunca entran al %.
 *  - Estancia promedio y huéspedes: reservas que LLEGAN en el rango, con su duración completa.
 *    Huéspedes = los que asistieron si el hospedador marcó asistencia; si no, los registrados (mínimo el titular).
 *  - Ingresos: pagos Aprobado (confirmados) y Pendiente/«0» (por verificar), repartidos entre los meses
 *    según las noches de la estadía. Anulados y rechazados no cuentan.
 *  - Fechas: la sesión MySQL se pone en UTC mientras corre el informe (las fechas de Rsv se guardan a las 00:00).
 */
class OcupacionService
{
    public const CLAVE_VERSION = 'rsv:ocupacion:version';
    public const TTL_SEGUNDOS = 600;
    public const MAX_DIAS = 1100;          // ~3 años
    public const MAX_DIAS_SEMANAL = 740;   // calendario semanal: hasta ~2 años

    /** Estados de pago (en minúsculas, sin espacios) */
    public const PAGO_CONFIRMADO = ['aprobado', 'completado', 'pagado', 'ok'];
    public const PAGO_PENDIENTE = ['pendiente', '0', ''];

    /** Invalida la caché del informe (cambió una reserva, un pago, un bloqueo…). */
    public static function invalidar(): void
    {
        try {
            Cache::forever(self::CLAVE_VERSION, uniqid('', true));
        } catch (\Throwable $e) {
            // sin caché disponible: nada que invalidar
        }
    }

    /** Engancha la invalidación a los modelos que alteran el informe (AppServiceProvider::boot). */
    public static function registrarInvalidacion(): void
    {
        foreach ([
            \App\Models\Rsv\Reserva::class, \App\Models\Rsv\TransaccionFinanciera::class, \App\Models\Rsv\BloqueoCalendario::class,
            \App\Models\Rsv\ReservaHuesped::class, \App\Models\Rsv\CatalogoInmueble::class, \App\Models\Rsv\Status::class,
            \App\Models\Rsv\Propiedad::class,
        ] as $modelo) {
            $modelo::saved(fn () => self::invalidar());
            $modelo::deleted(fn () => self::invalidar());
        }
    }

    /**
     * @param array{desde: string, hasta: string, propiedades?: string[], inmuebles?: int[], estados?: int[], inactivos?: bool} $filtros
     * @param int[] $alcance  inmuebles que el usuario puede ver
     * @param bool  $conIngresos false para hospedadores: el resultado no trae ningún valor en dinero
     */
    public function calcular(array $filtros, array $alcance, bool $conIngresos, bool $refrescar = false): array
    {
        $clave = 'rsv:ocupacion:' . md5(json_encode([
            $filtros, array_values($alcance), $conIngresos, Cache::get(self::CLAVE_VERSION, '0'), now()->toDateString(),
        ]));
        if ($refrescar) {
            Cache::forget($clave);
        }
        return Cache::remember($clave, self::TTL_SEGUNDOS, fn () => $this->construir($filtros, $alcance, $conIngresos));
    }

    public function construir(array $filtros, array $alcance, bool $conIngresos): array
    {
        $desde = CarbonImmutable::parse($filtros['desde'])->startOfDay();
        $hasta = CarbonImmutable::parse($filtros['hasta'])->startOfDay();
        if ($desde->gt($hasta)) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        $estados = Status::orderBy('id')->get(['id', 'name', 'libera_fechas'])
            ->map(fn ($s) => ['id' => (int) $s->id, 'nombre' => $s->name, 'ocupa' => !$s->libera_fechas])->values();
        $inmuebles = $this->inmuebles($filtros, $alcance);

        $actual = $this->periodo($desde, $hasta, $inmuebles, $estados, $filtros, true);
        $anterior = $this->periodo($desde->subYearNoOverflow(), $hasta->subYearNoOverflow(), $inmuebles, $estados, $filtros, false);

        $res = [
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'texto' => $desde->format('d/m/Y') . ' – ' . $hasta->format('d/m/Y'),
            'texto_anterior' => $desde->subYearNoOverflow()->format('d/m/Y') . ' – ' . $hasta->subYearNoOverflow()->format('d/m/Y'),
            'con_ingresos' => $conIngresos,
            'estados' => $estados->all(),
            'inmuebles' => $inmuebles->values()->all(),
            'actual' => $actual,
            'anterior' => $anterior,
            'variacion' => $this->variacion($actual['totales'], $anterior['totales']),
            'generado' => now()->format('d/m/Y h:i a'),
        ];

        return $conIngresos ? $res : self::sinDinero($res);
    }

    /**
     * Detalle reserva por reserva (hoja «Reservas» del Excel): las que tienen noches dentro del rango,
     * de cualquier estado, con las noches totales y las del rango.
     */
    public function detalle(array $filtros, array $alcance, bool $conIngresos): array
    {
        $desde = CarbonImmutable::parse($filtros['desde'])->startOfDay();
        $fin = CarbonImmutable::parse($filtros['hasta'])->startOfDay()->addDay();
        $inmuebles = $this->inmuebles($filtros, $alcance)->keyBy('id');
        if ($inmuebles->isEmpty()) {
            return [];
        }
        $conf = "'" . implode("','", self::PAGO_CONFIRMADO) . "'";
        $pend = "'" . implode("','", self::PAGO_PENDIENTE) . "'";
        $huesDel = Schema::hasColumn('rsv_reserva_huespedes', 'deleted_at') ? 'AND hh.deleted_at IS NULL' : '';

        $filas = $this->conSesionUtc(fn () => DB::table('rsv_reservas as r')
            ->join('rsv_statuses as s', 's.id', '=', 'r.id_rsv_statuses')
            ->whereNull('r.deleted_at')
            ->whereIn('r.id_rsv_catalogo_inmueble', $inmuebles->keys()->all())
            ->where('r.fecha_inicio', '<', $fin->toDateString())->where('r.fecha_fin', '>', $desde->toDateString())
            ->when(!empty($filtros['estados']), fn ($q) => $q->whereIn('r.id_rsv_statuses', $filtros['estados']))
            ->orderBy('r.fecha_inicio')
            ->selectRaw("r.id, r.codigo_reserva, r.id_rsv_catalogo_inmueble AS inm, s.name AS estado, s.libera_fechas,
                DATE(r.fecha_inicio) AS llegada, DATE(r.fecha_fin) AS salida,
                DATEDIFF(DATE(r.fecha_fin), DATE(r.fecha_inicio)) AS noches_total,
                GREATEST(0, DATEDIFF(LEAST(DATE(r.fecha_fin), ?), GREATEST(DATE(r.fecha_inicio), ?))) AS noches_rango,
                (SELECT CASE WHEN SUM(hh.asistio IS NOT NULL) > 0 THEN SUM(hh.asistio = 1) ELSE GREATEST(COUNT(*), 1) END
                   FROM rsv_reserva_huespedes hh WHERE hh.id_rsv_reservas = r.id $huesDel) AS huespedes,
                r.monto_total,
                (SELECT COALESCE(SUM(t.monto), 0) FROM rsv_transacciones_financieras t
                   WHERE t.id_rsv_reservas = r.id AND t.deleted_at IS NULL AND LOWER(TRIM(t.estado_pago)) IN ($conf)) AS pago_confirmado,
                (SELECT COALESCE(SUM(t.monto), 0) FROM rsv_transacciones_financieras t
                   WHERE t.id_rsv_reservas = r.id AND t.deleted_at IS NULL AND (t.estado_pago IS NULL OR LOWER(TRIM(t.estado_pago)) IN ($pend))) AS pago_pendiente",
                [$fin->toDateString(), $desde->toDateString()])
            ->get());

        return $filas->map(function ($r) use ($inmuebles, $conIngresos) {
            $inm = $inmuebles[(int) $r->inm];
            $fila = [
                'codigo' => $r->codigo_reserva,
                'propiedad' => $inm['grupo_nombre'],
                'inmueble' => $inm['nombre'],
                'estado' => $r->estado,
                'ocupa' => !$r->libera_fechas,
                'llegada' => $r->llegada,
                'salida' => $r->salida,
                'noches_total' => (int) $r->noches_total,
                'noches_rango' => (int) $r->noches_rango,
                'huespedes' => (int) ($r->huespedes ?? 1),
            ];
            if ($conIngresos) {
                $fila += ['valor_reserva' => (float) $r->monto_total, 'pago_confirmado' => (float) $r->pago_confirmado,
                    'pago_pendiente' => (float) $r->pago_pendiente];
            }
            return $fila;
        })->all();
    }

    /** Inmuebles del informe, con su grupo (propiedad o, si no tiene, la ciudad). */
    private function inmuebles(array $f, array $alcance): Collection
    {
        $tienePropiedad = Schema::hasColumn('rsv_catalogo_inmueble', 'id_rsv_propiedad');

        return CatalogoInmueble::query()
            ->when($tienePropiedad, fn ($q) => $q->with('propiedad:id,nombre,ciudad'))
            ->whereIn('id', $alcance ?: [0])
            ->when(empty($f['inactivos']), fn ($q) => $q->where('active', true))
            ->when(!empty($f['inmuebles']), fn ($q) => $q->whereIn('id', $f['inmuebles']))
            ->orderBy('city')->orderBy('name')
            ->get()
            ->map(function ($i) use ($tienePropiedad) {
                $prop = $tienePropiedad ? $i->propiedad : null;
                $ciudad = trim((string) $i->city) ?: 'Sin ciudad';
                return [
                    'id' => (int) $i->id,
                    'nombre' => $i->name,
                    'ciudad' => $ciudad,
                    'activo' => (bool) $i->active,
                    'grupo' => $prop ? 'p:' . $prop->id : 'c:' . $ciudad,
                    'grupo_nombre' => $prop ? $prop->nombre . ' · ' . $prop->ciudad : $ciudad . ' (sin propiedad)',
                ];
            })
            ->filter(fn ($i) => empty($f['propiedades']) || in_array($i['grupo'], $f['propiedades'], true))
            ->values();
    }

    /** Todo el cálculo de un rango. $completo = false para el año anterior (solo lo que se compara). */
    private function periodo(CarbonImmutable $desde, CarbonImmutable $hasta, Collection $inmuebles, Collection $estados, array $f, bool $completo): array
    {
        $fin = $hasta->addDay(); // exclusivo
        $ids = $inmuebles->pluck('id')->all();
        $meses = $this->meses($desde, $fin);
        $ocupaIds = $estados->where('ocupa', true)->pluck('id')->all();
        $filtroEstados = array_map('intval', $f['estados'] ?? []);

        [$filas, $bloq, $semanas] = $this->conSesionUtc(function () use ($ids, $meses, $desde, $fin, $filtroEstados, $completo) {
            $filas = $ids ? $this->agregadoMensual($ids, $meses, $desde, $fin, $filtroEstados) : [];
            $bloq = $ids ? $this->nochesBloqueadas($ids, $desde, $fin) : [];
            $semanas = ($completo && $ids && $desde->diffInDays($fin) <= self::MAX_DIAS_SEMANAL)
                ? $this->agregadoSemanal($ids, $desde, $fin, $filtroEstados) : null;
            return [$filas, $bloq, $semanas];
        });

        // Disponibles por inmueble y mes
        $disp = [];
        foreach ($ids as $id) {
            foreach ($meses as $m) {
                $dias = $m['ini']->diffInDays($m['fin']);
                $bloqueadas = 0;
                foreach ($bloq[$id] ?? [] as $dia => $_) {
                    if ($dia >= $m['ini']->toDateString() && $dia < $m['fin']->toDateString()) {
                        $bloqueadas++;
                    }
                }
                $disp[$id][$m['clave']] = ['dias' => $dias, 'bloqueadas' => $bloqueadas];
            }
        }

        $vacio = fn () => ['reservas' => 0, 'noches' => 0, 'noches_huesped' => 0, 'llegadas' => 0, 'noches_llegadas' => 0,
            'huespedes' => 0, 'ingreso_confirmado' => 0.0, 'ingreso_pendiente' => 0.0];
        $sumar = function (array &$a, array $b) {
            foreach ($b as $k => $v) {
                $a[$k] = ($a[$k] ?? 0) + $v;
            }
        };

        $porInmMes = []; // ocupan
        $porEstado = [];
        $porEstadoMes = [];
        foreach ($filas as $r) {
            $v = [
                'reservas' => (int) $r->reservas, 'noches' => (int) $r->noches, 'noches_huesped' => (int) $r->noches_huesped,
                'llegadas' => (int) $r->llegadas, 'noches_llegadas' => (int) $r->noches_llegadas, 'huespedes' => (int) $r->huespedes,
                'ingreso_confirmado' => (float) $r->ingreso_confirmado, 'ingreso_pendiente' => (float) $r->ingreso_pendiente,
            ];
            $est = (int) $r->est;
            $porEstado[$est] ??= $vacio();
            $sumar($porEstado[$est], $v);
            $porEstadoMes[$est][$r->periodo] = ($porEstadoMes[$est][$r->periodo] ?? 0) + $v['noches'];
            if (in_array($est, $ocupaIds, true)) {
                $porInmMes[(int) $r->inm][$r->periodo] ??= $vacio();
                $sumar($porInmMes[(int) $r->inm][$r->periodo], $v);
            }
        }

        // Por inmueble × mes (ocupan) y totales
        $cerrar = function (array $a, int $dias, int $bloqueadas) {
            $disponibles = max($dias - $bloqueadas, 0);
            $disponibles = max($disponibles, $a['noches']); // un bloqueo encima de una reserva no pasa del 100 %
            $a['dias'] = $dias;
            $a['bloqueadas'] = $bloqueadas;
            $a['disponibles'] = $disponibles;
            $a['pct'] = $disponibles ? round($a['noches'] * 100 / $disponibles, 1) : null;
            $a['estancia'] = $a['llegadas'] ? round($a['noches_llegadas'] / $a['llegadas'], 1) : null;
            $a['adr'] = $a['noches'] ? round($a['ingreso_confirmado'] / $a['noches']) : null;       // ingreso por noche vendida
            $a['revpar'] = $disponibles ? round($a['ingreso_confirmado'] / $disponibles) : null;  // ingreso por noche disponible
            return $a;
        };

        $porInmueble = [];
        $porMes = [];
        $matriz = [];
        $porInmuebleMes = []; // id → filas por mes (mismas métricas que «por mes»)
        $tot = $vacio();
        $totDias = $totBloq = 0;
        foreach ($inmuebles as $inm) {
            $acum = $vacio();
            $dI = $bI = 0;
            foreach ($meses as $m) {
                $c = $porInmMes[$inm['id']][$m['clave']] ?? $vacio();
                $d = $disp[$inm['id']][$m['clave']];
                $fila = $cerrar($c, $d['dias'], $d['bloqueadas']);
                $matriz[$inm['id']][$m['clave']] = $fila['pct'];
                $porInmuebleMes[$inm['id']][] = ['clave' => $m['clave'], 'etiqueta' => $m['etiqueta']] + $fila;
                $sumar($acum, $c);
                $porMes[$m['clave']] ??= ['v' => $vacio(), 'dias' => 0, 'bloq' => 0];
                $sumar($porMes[$m['clave']]['v'], $c);
                $porMes[$m['clave']]['dias'] += $d['dias'];
                $porMes[$m['clave']]['bloq'] += $d['bloqueadas'];
                $dI += $d['dias'];
                $bI += $d['bloqueadas'];
            }
            $porInmueble[] = ['id' => $inm['id'], 'nombre' => $inm['nombre'], 'grupo' => $inm['grupo'], 'grupo_nombre' => $inm['grupo_nombre'],
                'activo' => $inm['activo']] + $cerrar($acum, $dI, $bI);
            $sumar($tot, $acum);
            $totDias += $dI;
            $totBloq += $bI;
        }

        // Por propiedad (grupo)
        $porGrupo = [];
        foreach (collect($porInmueble)->groupBy('grupo') as $g => $items) {
            $a = $vacio();
            foreach ($items as $it) {
                $sumar($a, array_intersect_key($it, $a));
            }
            $porGrupo[] = ['grupo' => $g, 'nombre' => $items->first()['grupo_nombre'], 'inmuebles' => $items->count()]
                + $cerrar($a, (int) $items->sum('dias'), (int) $items->sum('bloqueadas'));
        }

        $res = [
            'meses' => array_map(fn ($m) => ['clave' => $m['clave'], 'etiqueta' => $m['etiqueta']], $meses),
            'totales' => $cerrar($tot, $totDias, $totBloq),
            'por_mes' => array_map(fn ($m) => ['clave' => $m['clave'], 'etiqueta' => $m['etiqueta']]
                + $cerrar($porMes[$m['clave']]['v'] ?? $vacio(), $porMes[$m['clave']]['dias'] ?? 0, $porMes[$m['clave']]['bloq'] ?? 0), $meses),
            'por_inmueble' => $porInmueble,
            'por_inmueble_mes' => $porInmuebleMes,
            'por_grupo' => $porGrupo,
        ];
        if (!$completo) {
            return $res;
        }

        $liberan = $vacio();
        $res['por_estado'] = $estados->map(function ($e) use ($porEstado, $vacio, $sumar, &$liberan) {
            $v = $porEstado[$e['id']] ?? $vacio();
            if (!$e['ocupa']) {
                $sumar($liberan, $v);
            }
            return $e + $v;
        })->values()->all();
        $res['liberadas'] = $liberan;
        $res['noches_estado_mes'] = $estados->mapWithKeys(fn ($e) => [$e['id'] => array_map(fn ($m) => (int) ($porEstadoMes[$e['id']][$m['clave']] ?? 0), $meses)])->all();
        $res['matriz_mensual'] = $matriz;
        $res['semanal'] = $semanas === null ? null : $this->matrizSemanal($semanas, $bloq, $ids, $desde, $fin);

        return $res;
    }

    /** Meses del rango, recortados: [['clave' => '2026-07', 'ini' => d, 'fin' => d exclusivo, 'etiqueta' => 'jul 2026']]. */
    private function meses(CarbonImmutable $desde, CarbonImmutable $fin): array
    {
        $out = [];
        for ($m = $desde->startOfMonth(); $m->lt($fin); $m = $m->addMonthNoOverflow()) {
            $ini = $m->lt($desde) ? $desde : $m;
            $f = $m->addMonthNoOverflow()->startOfMonth();
            $out[] = ['clave' => $m->format('Y-m'), 'ini' => $ini, 'fin' => $f->gt($fin) ? $fin : $f,
                'etiqueta' => $m->locale('es')->translatedFormat('M Y')];
        }
        return $out;
    }

    /** Reservas × meses agrupadas en SQL: una fila por mes, inmueble y estado. */
    private function agregadoMensual(array $ids, array $meses, CarbonImmutable $desde, CarbonImmutable $fin, array $estados): array
    {
        $partes = [];
        $bind = [];
        foreach ($meses as $m) {
            $partes[] = 'SELECT ? AS clave, CAST(? AS DATE) AS ini, CAST(? AS DATE) AS fin';
            array_push($bind, $m['clave'], $m['ini']->toDateString(), $m['fin']->toDateString());
        }
        $periodos = implode(' UNION ALL ', $partes);

        $n = 'GREATEST(0, DATEDIFF(LEAST(DATE(r.fecha_fin), p.fin), GREATEST(DATE(r.fecha_inicio), p.ini)))';
        $total = 'NULLIF(DATEDIFF(DATE(r.fecha_fin), DATE(r.fecha_inicio)), 0)';
        $llega = '(DATE(r.fecha_inicio) >= p.ini AND DATE(r.fecha_inicio) < p.fin)';
        $hues = 'COALESCE(h.huespedes, 1)';
        $conf = "'" . implode("','", self::PAGO_CONFIRMADO) . "'";
        $pend = "'" . implode("','", self::PAGO_PENDIENTE) . "'";
        $huesDel = Schema::hasColumn('rsv_reserva_huespedes', 'deleted_at') ? 'WHERE deleted_at IS NULL' : '';

        // Cada reserva se cuenta una vez: en el mes donde empieza su parte dentro del rango
        $primera = "GREATEST(DATE(r.fecha_inicio), CAST('" . $desde->toDateString() . "' AS DATE))";
        $sql = "SELECT p.clave AS periodo, r.id_rsv_catalogo_inmueble AS inm, r.id_rsv_statuses AS est,
                SUM(CASE WHEN $primera >= p.ini AND $primera < p.fin THEN 1 ELSE 0 END) AS reservas,
                SUM($n) AS noches,
                SUM($n * $hues) AS noches_huesped,
                SUM(CASE WHEN $llega THEN 1 ELSE 0 END) AS llegadas,
                SUM(CASE WHEN $llega THEN DATEDIFF(DATE(r.fecha_fin), DATE(r.fecha_inicio)) ELSE 0 END) AS noches_llegadas,
                SUM(CASE WHEN $llega THEN $hues ELSE 0 END) AS huespedes,
                COALESCE(SUM(COALESCE(t.confirmado, 0) * $n / $total), 0) AS ingreso_confirmado,
                COALESCE(SUM(COALESCE(t.pendiente, 0) * $n / $total), 0) AS ingreso_pendiente
            FROM rsv_reservas r
            JOIN ($periodos) p ON DATE(r.fecha_inicio) < p.fin AND DATE(r.fecha_fin) > p.ini
            LEFT JOIN (
                SELECT id_rsv_reservas,
                       CASE WHEN SUM(asistio IS NOT NULL) > 0 THEN SUM(asistio = 1) ELSE GREATEST(COUNT(*), 1) END AS huespedes
                FROM rsv_reserva_huespedes $huesDel GROUP BY id_rsv_reservas
            ) h ON h.id_rsv_reservas = r.id
            LEFT JOIN (
                SELECT id_rsv_reservas,
                       SUM(CASE WHEN LOWER(TRIM(estado_pago)) IN ($conf) THEN monto ELSE 0 END) AS confirmado,
                       SUM(CASE WHEN estado_pago IS NULL OR LOWER(TRIM(estado_pago)) IN ($pend) THEN monto ELSE 0 END) AS pendiente
                FROM rsv_transacciones_financieras WHERE deleted_at IS NULL GROUP BY id_rsv_reservas
            ) t ON t.id_rsv_reservas = r.id
            WHERE r.deleted_at IS NULL
              AND r.fecha_inicio IS NOT NULL AND r.fecha_fin IS NOT NULL
              AND r.id_rsv_catalogo_inmueble IN (" . implode(',', array_fill(0, count($ids), '?')) . ")
              AND r.fecha_inicio < ? AND r.fecha_fin > ?"
            . ($estados ? ' AND r.id_rsv_statuses IN (' . implode(',', array_fill(0, count($estados), '?')) . ')' : '') . "
            GROUP BY p.clave, r.id_rsv_catalogo_inmueble, r.id_rsv_statuses";

        $bind = array_merge($bind, $ids, [$fin->toDateString(), $desde->toDateString()], $estados);
        return DB::select($sql, $bind);
    }

    /**
     * Noches ocupadas por inmueble y semana (lunes), solo estados que ocupan. Días con un CTE recursivo;
     * se cuenta cada día una vez aunque se crucen dos reservas.
     */
    private function agregadoSemanal(array $ids, CarbonImmutable $desde, CarbonImmutable $fin, array $estados): array
    {
        $ocupa = Status::where('libera_fechas', false)->pluck('id')->map(fn ($v) => (int) $v)->all();
        $est = $estados ? array_values(array_intersect($ocupa, $estados)) : $ocupa;
        if (!$est) {
            return [];
        }
        DB::statement('SET SESSION cte_max_recursion_depth = ' . (self::MAX_DIAS_SEMANAL + 10));
        $sql = "WITH RECURSIVE d AS (
                    SELECT CAST(? AS DATE) AS dia
                    UNION ALL SELECT dia + INTERVAL 1 DAY FROM d WHERE dia + INTERVAL 1 DAY < ?
                )
                SELECT x.inm, DATE_SUB(x.dia, INTERVAL WEEKDAY(x.dia) DAY) AS semana, COUNT(*) AS noches
                FROM (
                    SELECT DISTINCT d.dia, r.id_rsv_catalogo_inmueble AS inm
                    FROM d JOIN rsv_reservas r ON DATE(r.fecha_inicio) <= d.dia AND DATE(r.fecha_fin) > d.dia
                    WHERE r.deleted_at IS NULL
                      AND r.id_rsv_catalogo_inmueble IN (" . implode(',', array_fill(0, count($ids), '?')) . ")
                      AND r.id_rsv_statuses IN (" . implode(',', array_fill(0, count($est), '?')) . ")
                      AND r.fecha_inicio < ? AND r.fecha_fin > ?
                ) x
                GROUP BY x.inm, semana";
        $bind = array_merge([$desde->toDateString(), $fin->toDateString()], $ids, $est, [$fin->toDateString(), $desde->toDateString()]);
        $out = [];
        foreach (DB::select($sql, $bind) as $r) {
            $out[(int) $r->inm][substr((string) $r->semana, 0, 10)] = (int) $r->noches;
        }
        return $out;
    }

    /** Días bloqueados por inmueble ([id => ['Y-m-d' => true]]); un bloqueo cubre [inicio, fin), como la disponibilidad. */
    private function nochesBloqueadas(array $ids, CarbonImmutable $desde, CarbonImmutable $fin): array
    {
        $q = DB::table('rsv_bloqueos_calendario')
            ->whereIn('id_rsv_catalogo_inmueble', $ids)
            ->whereNotNull('fecha_inicio')->whereNotNull('fecha_fin')
            ->where('fecha_inicio', '<', $fin->toDateString())->where('fecha_fin', '>', $desde->toDateString());
        if (Schema::hasColumn('rsv_bloqueos_calendario', 'deleted_at')) {
            $q->whereNull('deleted_at');
        }
        $out = [];
        foreach ($q->get(['id_rsv_catalogo_inmueble', 'fecha_inicio', 'fecha_fin']) as $b) {
            $d = CarbonImmutable::parse($b->fecha_inicio)->startOfDay();
            $d = $d->lt($desde) ? $desde : $d;
            $h = CarbonImmutable::parse($b->fecha_fin)->startOfDay();
            $h = $h->gt($fin) ? $fin : $h;
            for (; $d->lt($h); $d = $d->addDay()) {
                $out[(int) $b->id_rsv_catalogo_inmueble][$d->toDateString()] = true;
            }
        }
        return $out;
    }

    private function matrizSemanal(array $semanas, array $bloq, array $ids, CarbonImmutable $desde, CarbonImmutable $fin): array
    {
        $cols = [];
        for ($s = $desde->startOfWeek(Carbon::MONDAY); $s->lt($fin); $s = $s->addWeek()) {
            $ini = $s->lt($desde) ? $desde : $s;
            $f = $s->addWeek()->gt($fin) ? $fin : $s->addWeek();
            $cols[] = ['clave' => $s->toDateString(), 'ini' => $ini, 'fin' => $f,
                'etiqueta' => $s->format('d/m'), 'mes' => $ini->locale('es')->translatedFormat('M')];
        }
        $celdas = [];
        foreach ($ids as $id) {
            foreach ($cols as $c) {
                $dias = $c['ini']->diffInDays($c['fin']);
                $b = 0;
                foreach ($bloq[$id] ?? [] as $dia => $_) {
                    if ($dia >= $c['ini']->toDateString() && $dia < $c['fin']->toDateString()) {
                        $b++;
                    }
                }
                $noches = $semanas[$id][$c['clave']] ?? 0;
                $disp = max($dias - $b, $noches);
                $celdas[$id][] = ['noches' => $noches, 'disponibles' => $disp, 'bloqueadas' => $b,
                    'pct' => $disp ? round($noches * 100 / $disp) : null];
            }
        }
        return [
            'semanas' => array_map(fn ($c) => ['clave' => $c['clave'], 'etiqueta' => $c['etiqueta'], 'mes' => $c['mes'],
                'texto' => $c['ini']->format('d/m') . ' – ' . $c['fin']->subDay()->format('d/m/Y')], $cols),
            'celdas' => $celdas,
        ];
    }

    private function variacion(array $a, array $b): array
    {
        $rel = fn ($x, $y) => ($y ?? 0) > 0 ? round((($x ?? 0) - $y) * 100 / $y, 1) : null;
        return [
            // Con los valores exactos (no con los % ya redondeados)
            'pct_puntos' => ($a['disponibles'] && $b['disponibles'])
                ? round(($a['noches'] / $a['disponibles'] - $b['noches'] / $b['disponibles']) * 100, 1) : null,
            'noches' => $rel($a['noches'], $b['noches']),
            'llegadas' => $rel($a['llegadas'], $b['llegadas']),
            'estancia' => $rel($a['estancia'], $b['estancia']),
            'huespedes' => $rel($a['huespedes'], $b['huespedes']),
            'ingreso_confirmado' => $rel($a['ingreso_confirmado'], $b['ingreso_confirmado']),
        ];
    }

    /** Quita todo valor en dinero (perfil hospedador). */
    public static function sinDinero(array $datos): array
    {
        $quitar = ['ingreso_confirmado', 'ingreso_pendiente', 'adr', 'revpar'];
        $limpiar = function ($v) use (&$limpiar, $quitar) {
            if (!is_array($v)) {
                return $v;
            }
            foreach ($quitar as $k) {
                unset($v[$k]);
            }
            return array_map($limpiar, $v);
        };
        return $limpiar($datos);
    }

    /** Ejecuta con la sesión MySQL en UTC y la restaura. */
    private function conSesionUtc(callable $fn)
    {
        $previa = DB::selectOne('SELECT @@session.time_zone AS tz')->tz ?? null;
        DB::statement("SET time_zone = '+00:00'");
        try {
            return $fn();
        } finally {
            if ($previa) {
                DB::statement('SET time_zone = ?', [$previa]);
            }
        }
    }
}
