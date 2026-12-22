<?php

namespace App\Services\Sgrh;

use App\Models\Sgrh\Area;
use App\Models\Sgrh\Empleado;
use App\Models\Sgrh\PermisoSolicitud;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Consultas del tablero de permisos laborales. Todo se agrega en SQL; PHP solo completa los
 * meses sin datos de la tendencia.
 *
 * Reglas de conteo:
 * - El periodo se mide por fecha_inicio del permiso (un permiso que cruza de mes cuenta entero en
 *   el mes en que empieza).
 * - Días y horas de ausencia: solo permisos APROBADOS. Por días suma dias_habiles; por horas suma
 *   las horas (o horas por día × días hábiles si abarca varios días).
 * - «Pendientes del jefe / de Talento Humano»: lo pendiente HOY, sin importar el rango de fechas.
 * - Solo permisos laborales (las vacaciones tienen su propio tablero).
 * - El área es la guardada en la solicitud al crearla (area_id); null = «Sin área».
 * - Alcance: Talento Humano ve todo; el jefe, su equipo (directo y extendido) y lo suyo; el
 *   colaborador, solo lo suyo. Mismo criterio que la bandeja (PermisoLaboralService).
 */
class PermisoTableroService
{
    public const CACHE_SEGUNDOS = 300;

    private const DIAS_SQL = "SUM(CASE WHEN s.estado = 'aprobada' AND s.por_horas = 0 THEN s.dias_habiles ELSE 0 END)";
    private const HORAS_SQL = "SUM(CASE WHEN s.estado = 'aprobada' AND s.por_horas = 1 THEN COALESCE(s.horas,
        GREATEST(0, TIME_TO_SEC(s.hora_fin) - TIME_TO_SEC(s.hora_inicio)) / 3600 * COALESCE(s.dias_habiles, 1)) ELSE 0 END)";

    public function __construct(
        private VacacionAprobadorResolver $resolver,
        private PermisoLaboralService $permisos,
    ) {
    }

    /** null = ve todo (Talento Humano o administrador de consulta); si no, ids de colaboradores que puede ver. */
    public function alcance(User $user): ?array
    {
        if ($this->permisos->verTodos($user)) {
            return null;
        }
        $yo = $this->resolver->empleadoDeUsuario($user);
        if (!$yo) {
            return [];
        }
        $ids = collect([$yo->id]);
        if ($user->can(PermisoLaboralService::PERM_JEFE)) {
            $ids = $ids->merge($this->resolver->equipoDirectoDe($yo)->pluck('id'))
                ->merge($this->resolver->equipoExtendidoDe($yo)->pluck('id'));
        }

        return $ids->unique()->sort()->values()->all();
    }

    /**
     * Normaliza los filtros de la petición. Por defecto: mes en curso. «mes» (AAAA-MM) manda sobre
     * desde/hasta: es el atajo para imprimir el resumen de un mes.
     */
    public function filtros(array $in): array
    {
        $mes = !empty($in['mes']) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $in['mes']) ? $in['mes'] : null;
        if ($mes) {
            $desde = Carbon::createFromFormat('Y-m-d', "{$mes}-01")->startOfDay();
            $hasta = $desde->copy()->endOfMonth()->startOfDay();
        } else {
            $desde = !empty($in['desde']) ? Carbon::parse($in['desde'])->startOfDay() : today()->startOfMonth();
            $hasta = !empty($in['hasta']) ? Carbon::parse($in['hasta'])->startOfDay() : today()->endOfMonth()->startOfDay();
        }
        if ($hasta->lt($desde)) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        return [
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'mes' => $mes,
            'area' => !empty($in['area']) ? (int) $in['area'] : null,
            'empleado' => !empty($in['empleado']) ? (int) $in['empleado'] : null,
            'tipo' => !empty($in['tipo']) ? (int) $in['tipo'] : null,
            'estado' => isset(PermisoSolicitud::ESTADOS[$in['estado'] ?? '']) ? $in['estado'] : null,
        ];
    }

    /** Colaboradores con permisos dentro del alcance, para el filtro (id => «Apellidos Nombres»). */
    public function colaboradores(?array $alcance): array
    {
        $ids = DB::table('sgrh_permiso_solicitudes')->when($alcance !== null, fn ($q) => $q->whereIn('empleado_id', $alcance))
            ->distinct()->pluck('empleado_id');

        return Empleado::with('tercero')->whereIn('id', $ids)->get()
            ->mapWithKeys(fn (Empleado $e) => [$e->id => $e->nombre_apellidos])
            ->sort(fn ($a, $b) => strcoll(mb_strtoupper($a), mb_strtoupper($b)))->all();
    }

    /**
     * KPIs, tendencia, distribución por tipo y ranking de áreas, cacheados unos minutos. La clave
     * lleva la "versión" de las solicitudes (cuántas hay y su última modificación): al crear, aprobar,
     * rechazar o cancelar una, el tablero se recalcula de inmediato en vez de esperar la caché.
     */
    public function resumen(?array $alcance, array $f, bool $refrescar = false): array
    {
        $version = PermisoSolicitud::query()->selectRaw('COUNT(*) AS n, MAX(updated_at) AS u')->first();
        $clave = 'sgrh:permisos:tablero:' . md5(json_encode([$alcance, $f, today()->toDateString(), $version?->n, $version?->u]));
        if ($refrescar) {
            Cache::forget($clave);
        }

        return Cache::remember($clave, self::CACHE_SEGUNDOS, fn () => [
            'kpis' => $this->kpis($alcance, $f),
            'tendencia' => $this->tendencia($alcance, $f),
            'tipos' => $this->porTipo($alcance, $f),
            'areas' => $this->rankingAreas($alcance, $f),
            'personas' => $this->porPersona($alcance, $f),
            'generado' => now()->format('d/m/Y H:i'),
        ]);
    }

    private function permisos(?array $alcance, array $f): Builder
    {
        return DB::table('sgrh_permiso_solicitudes as s')
            ->when($alcance !== null, fn ($q) => $q->whereIn('s.empleado_id', $alcance))
            ->when($f['area'], fn ($q, $a) => $q->where('s.area_id', $a))
            ->when($f['empleado'] ?? null, fn ($q, $e) => $q->where('s.empleado_id', $e))
            ->when($f['tipo'], fn ($q, $t) => $q->where('s.permiso_tipo_id', $t));
    }

    /**
     * Resumen por persona en el periodo: solicitudes por estado y ausencia aprobada (días/horas),
     * con el desglose por mes cuando el periodo abarca entre 2 y 12 meses. Ordenado por área y nombre.
     */
    public function porPersona(?array $alcance, array $f): array
    {
        $filas = $this->enRango($this->permisos($alcance, $f), $f)
            ->selectRaw("s.empleado_id, s.area_id, DATE_FORMAT(s.fecha_inicio, '%Y-%m') AS mes, COUNT(*) AS solicitudes,
                SUM(s.estado = 'aprobada') AS aprobadas,
                SUM(s.estado IN ('pendiente_jefe', 'pendiente_director', 'pendiente_th')) AS pendientes,
                SUM(s.estado = 'rechazada') AS rechazadas,
                SUM(s.estado = 'cancelada') AS canceladas,
                SUM(s.estado = 'aprobada' AND s.remunerado = 0) AS no_remunerados,
                " . self::DIAS_SQL . ' AS dias, ' . self::HORAS_SQL . ' AS horas')
            ->groupBy('s.empleado_id', 's.area_id', 'mes')->get();

        $meses = [];
        $desde = Carbon::parse($f['desde'])->startOfMonth();
        $hasta = Carbon::parse($f['hasta'])->startOfMonth();
        if ($desde->lt($hasta) && $desde->diffInMonths($hasta) < 12) {
            for ($m = $desde->copy(); $m->lte($hasta); $m->addMonth()) {
                $meses[$m->format('Y-m')] = ucfirst($m->locale('es')->isoFormat('MMM YY'));
            }
        }

        $nombres = Empleado::with('tercero')->whereIn('id', $filas->pluck('empleado_id')->unique())->get()->keyBy('id');
        $areas = Area::whereIn('id', $filas->pluck('area_id')->filter()->unique())->pluck('nombre', 'id');

        $personas = $filas->groupBy(fn ($r) => $r->empleado_id . '|' . $r->area_id)->map(function ($grupo) use ($nombres, $areas, $meses) {
            $r0 = $grupo->first();
            $porMes = array_fill_keys(array_keys($meses), ['dias' => 0.0, 'horas' => 0.0]);
            foreach ($grupo as $r) {
                if (isset($porMes[$r->mes])) {
                    $porMes[$r->mes] = ['dias' => round((float) $r->dias, 2), 'horas' => round((float) $r->horas, 2)];
                }
            }

            return [
                'empleado_id' => (int) $r0->empleado_id,
                'nombre' => $nombres[$r0->empleado_id]?->nombre_apellidos ?? "Colaborador #{$r0->empleado_id}",
                'area' => $r0->area_id ? ($areas[$r0->area_id] ?? "Área #{$r0->area_id}") : 'Sin área',
                'solicitudes' => (int) $grupo->sum('solicitudes'),
                'aprobadas' => (int) $grupo->sum('aprobadas'),
                'pendientes' => (int) $grupo->sum('pendientes'),
                'rechazadas' => (int) $grupo->sum('rechazadas'),
                'canceladas' => (int) $grupo->sum('canceladas'),
                'no_remunerados' => (int) $grupo->sum('no_remunerados'),
                'dias' => round((float) $grupo->sum('dias'), 2),
                'horas' => round((float) $grupo->sum('horas'), 2),
                'meses' => $porMes,
            ];
        })->sort(fn ($a, $b) => [$a['area'], $a['nombre']] <=> [$b['area'], $b['nombre']])->values()->all();

        return ['meses' => $meses, 'filas' => $personas];
    }

    private function enRango(Builder $q, array $f): Builder
    {
        return $q->whereBetween('s.fecha_inicio', [$f['desde'], $f['hasta']])
            ->when($f['estado'], fn ($q, $e) => $q->where('s.estado', $e));
    }

    public function kpis(?array $alcance, array $f): array
    {
        $p = $this->enRango($this->permisos($alcance, $f), $f)->selectRaw("
            COUNT(*) AS total,
            SUM(s.estado = 'aprobada') AS aprobadas,
            SUM(s.estado = 'rechazada') AS rechazadas,
            SUM(s.estado = 'cancelada') AS canceladas,
            SUM(s.estado = 'cancelada' AND s.th_user_id IS NOT NULL) AS canceladas_aprobadas,
            SUM(s.estado = 'aprobada' AND s.remunerado = 1) AS remunerados,
            SUM(s.estado = 'aprobada' AND s.remunerado = 0) AS no_remunerados,
            " . self::DIAS_SQL . ' AS dias,
            ' . self::HORAS_SQL . ' AS horas,
            COUNT(DISTINCT CASE WHEN s.estado = \'aprobada\' THEN s.empleado_id END) AS personas
        ')->first();

        // Pendientes: lo que está por resolver HOY (no depende del rango ni del filtro de estado).
        $pend = $this->permisos($alcance, $f)->whereIn('s.estado', PermisoSolicitud::PENDIENTES)
            ->selectRaw("SUM(s.estado = 'pendiente_jefe') AS jefe, SUM(s.estado = 'pendiente_director') AS director, SUM(s.estado = 'pendiente_th') AS th")->first();

        return [
            'total' => (int) $p->total,
            'pendiente_jefe' => (int) $pend->jefe,
            'pendiente_director' => (int) $pend->director,
            'pendiente_th' => (int) $pend->th,
            'aprobadas' => (int) $p->aprobadas,
            'rechazadas' => (int) $p->rechazadas,
            'canceladas' => (int) $p->canceladas,
            'canceladas_aprobadas' => (int) $p->canceladas_aprobadas,
            'remunerados' => (int) $p->remunerados,
            'no_remunerados' => (int) $p->no_remunerados,
            'dias' => round((float) $p->dias, 2),
            'horas' => round((float) $p->horas, 2),
            'personas' => (int) $p->personas,
        ];
    }

    /** Solicitudes por mes (fecha de inicio) y estado, últimos 12 meses hasta el mes en curso. */
    public function tendencia(?array $alcance, array $f): array
    {
        $fin = today()->endOfMonth();
        $inicio = today()->startOfMonth()->subMonths(11);
        $filas = $this->permisos($alcance, $f)
            ->whereBetween('s.fecha_inicio', [$inicio->toDateString(), $fin->toDateString()])
            ->when($f['estado'], fn ($q, $e) => $q->where('s.estado', $e))
            ->selectRaw("DATE_FORMAT(s.fecha_inicio, '%Y-%m') AS mes, s.estado, COUNT(*) AS n")
            ->groupBy('mes', 's.estado')->get();

        $meses = [];
        for ($m = $inicio->copy(); $m->lte($fin); $m->addMonth()) {
            $meses[$m->format('Y-m')] = ucfirst($m->locale('es')->isoFormat('MMM YY'));
        }
        $series = [];
        foreach (array_keys(PermisoSolicitud::ESTADOS) as $estado) {
            $series[$estado] = array_fill_keys(array_keys($meses), 0);
        }
        foreach ($filas as $r) {
            if (isset($series[$r->estado][$r->mes])) {
                $series[$r->estado][$r->mes] = (int) $r->n;
            }
        }

        return ['meses' => array_values($meses), 'series' => array_map('array_values', $series)];
    }

    /** Cantidad, días y horas aprobados por tipo de permiso en el rango. */
    public function porTipo(?array $alcance, array $f): array
    {
        return $this->enRango($this->permisos($alcance, $f), $f)
            ->join('sgrh_permiso_tipos as t', 't.id', '=', 's.permiso_tipo_id')
            ->selectRaw('t.nombre, COUNT(*) AS solicitudes, ' . self::DIAS_SQL . ' AS dias, ' . self::HORAS_SQL . ' AS horas')
            ->groupBy('t.id', 't.nombre')
            ->orderByDesc('solicitudes')->orderBy('t.nombre')
            ->get()
            ->map(fn ($r) => ['nombre' => $r->nombre, 'solicitudes' => (int) $r->solicitudes, 'dias' => round((float) $r->dias, 2), 'horas' => round((float) $r->horas, 2)])
            ->all();
    }

    /** Días y horas de ausencia aprobados por área en el rango (área guardada en la solicitud). */
    public function rankingAreas(?array $alcance, array $f): array
    {
        $filas = $this->permisos($alcance, $f)
            ->whereBetween('s.fecha_inicio', [$f['desde'], $f['hasta']])->where('s.estado', 'aprobada')
            ->when($f['estado'] && $f['estado'] !== 'aprobada', fn ($q) => $q->whereRaw('1 = 0'))
            ->selectRaw('s.area_id, ' . self::DIAS_SQL . ' AS dias, ' . self::HORAS_SQL . ' AS horas, COUNT(DISTINCT s.empleado_id) AS personas')
            ->groupBy('s.area_id')->get();
        $nombres = Area::whereIn('id', $filas->pluck('area_id')->filter())->pluck('nombre', 'id');

        return $filas->map(fn ($r) => [
            'area' => $r->area_id ? ($nombres[$r->area_id] ?? "Área #{$r->area_id}") : 'Sin área',
            'dias' => round((float) $r->dias, 2),
            'horas' => round((float) $r->horas, 2),
            'personas' => (int) $r->personas,
        ])->sortByDesc(fn ($r) => [$r['dias'], $r['horas']])->values()->all();
    }

    /**
     * Quién tiene permiso entre $desde y $hasta (por defecto, esta semana de lunes a domingo):
     * aprobados o pendientes que se cruzan con el rango. Sin caché: debe ser exacto.
     */
    public function ausentes(?array $alcance, ?int $area, ?Carbon $desde = null, ?Carbon $hasta = null, ?int $empleado = null): array
    {
        $desde ??= today()->startOfWeek(Carbon::MONDAY);
        $hasta ??= today()->endOfWeek(Carbon::SUNDAY)->startOfDay();
        $hoy = today();

        $filas = PermisoSolicitud::with(['empleado.tercero', 'tipo', 'area'])
            ->whereIn('estado', [...PermisoSolicitud::PENDIENTES, 'aprobada'])
            ->where('fecha_inicio', '<=', $hasta)->where('fecha_fin', '>=', $desde)
            ->when($alcance !== null, fn ($q) => $q->whereIn('empleado_id', $alcance))
            ->when($area, fn ($q, $a) => $q->where('area_id', $a))
            ->when($empleado, fn ($q, $e) => $q->where('empleado_id', $e))
            ->get()
            ->map(fn (PermisoSolicitud $s) => [
                'nombre' => $s->empleado->nombre_apellidos, 'area' => $s->area?->nombre ?? 'Sin área',
                'detalle' => $s->tipo->nombre, 'fechas' => $s->fechas_texto,
                'horario' => $s->por_horas ? $s->horario_texto : 'Día completo',
                'aprobada' => $s->estado === 'aprobada', 'estado' => $s->estado_texto,
                'hoy' => $s->fecha_inicio->lte($hoy) && $s->fecha_fin->gte($hoy),
                'inicio' => $s->fecha_inicio->toDateString(), 'url' => route('sgrh.permiso.solicitud.show', $s),
            ]);

        return [
            'desde' => $desde, 'hasta' => $hasta,
            'filas' => $filas->sortBy([['hoy', 'desc'], ['inicio', 'asc'], ['nombre', 'asc']])->values()->all(),
        ];
    }

    /**
     * Una fila por solicitud del periodo (para exportar). Mismos filtros y alcance que el
     * tablero. La cédula solo se incluye para Talento Humano (alcance null).
     *
     * @return \Illuminate\Support\Collection<int, PermisoSolicitud>
     */
    public function detalle(?array $alcance, array $f)
    {
        return PermisoSolicitud::with(['empleado.tercero', 'tipo', 'area', 'jefe', 'talentoHumano'])
            ->when($alcance !== null, fn ($q) => $q->whereIn('empleado_id', $alcance))
            ->when($f['area'], fn ($q, $a) => $q->where('area_id', $a))
            ->when($f['empleado'] ?? null, fn ($q, $e) => $q->where('empleado_id', $e))
            ->when($f['tipo'], fn ($q, $t) => $q->where('permiso_tipo_id', $t))
            ->when($f['estado'], fn ($q, $e) => $q->where('estado', $e))
            ->whereBetween('fecha_inicio', [$f['desde'], $f['hasta']])
            ->orderBy('fecha_inicio')->orderBy('id')
            ->get();
    }

    /** Texto legible de los filtros aplicados, para encabezados de PDF y Excel. */
    public function filtrosTexto(array $f): array
    {
        return [
            'Periodo' => Carbon::parse($f['desde'])->format('d/m/Y') . ' a ' . Carbon::parse($f['hasta'])->format('d/m/Y'),
            'Área' => $f['area'] ? (Area::whereKey($f['area'])->value('nombre') ?? '—') : 'Todas',
            'Colaborador' => !empty($f['empleado']) ? (Empleado::with('tercero')->find($f['empleado'])?->nombre_apellidos ?? '—') : 'Todos',
            'Tipo' => $f['tipo'] ? (\App\Models\Sgrh\PermisoTipo::whereKey($f['tipo'])->value('nombre') ?? '—') : 'Todos',
            'Estado' => $f['estado'] ? PermisoSolicitud::ESTADOS[$f['estado']] : 'Todos',
        ];
    }
}
