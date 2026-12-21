<?php

namespace App\Services\Sgrh;

use App\Models\Sgrh\Area;
use App\Models\Sgrh\Cargo;
use App\Models\Sgrh\Contrato;
use App\Models\Sgrh\VacacionSolicitud;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Consultas del tablero de vacaciones. Todo se agrega en SQL; PHP solo completa los meses sin
 * datos de la tendencia.
 *
 * Reglas de conteo:
 * - El periodo se mide por fecha_inicio (unas vacaciones que cruzan de mes cuentan enteras en el
 *   mes en que empiezan).
 * - Días: solo solicitudes APROBADAS (dias_habiles).
 * - «Pendientes»: lo pendiente HOY, sin importar el rango de fechas.
 * - El área es la guardada en la solicitud al crearla (area_id); null = «Sin área».
 * - Alcance, igual que la bandeja de vacaciones (VacacionAprobadorResolver::solicitudesVisiblesPara):
 *   con sgrh.vacacion.saldo.index ve todo; si no, lo suyo + su equipo directo y extendido (+ los
 *   cargos sin jefe si tiene sgrh.vacacion.solicitud.rrhh).
 */
class VacacionTableroService
{
    public const CACHE_SEGUNDOS = 300;

    public const ESTADOS = ['pendiente' => 'Pendiente', 'aprobada' => 'Aprobada', 'rechazada' => 'Rechazada', 'cancelada' => 'Cancelada'];
    public const TIPOS = ['individual' => 'Individual', 'colectiva_obligatoria' => 'Colectiva'];

    public function __construct(private VacacionAprobadorResolver $resolver)
    {
    }

    /** null = ve todo; si no, ids de colaboradores que puede ver. */
    public function alcance(User $user): ?array
    {
        if ($user->can('sgrh.vacacion.saldo.index')) {
            return null;
        }
        $yo = $this->resolver->empleadoDeUsuario($user);
        if (!$yo) {
            return [];
        }
        $ids = collect([$yo->id])
            ->merge($this->resolver->equipoDirectoDe($yo)->pluck('id'))
            ->merge($this->resolver->equipoExtendidoDe($yo)->pluck('id'));
        if ($user->can('sgrh.vacacion.solicitud.rrhh')) {
            $cargosSinJefe = Cargo::whereNull('jefe_inmediato_id')->pluck('id');
            $ids = $ids->merge(Contrato::where('estado', 'Activo')->whereIn('cargo_id', $cargosSinJefe)->pluck('empleado_id'));
        }

        return $ids->unique()->sort()->values()->all();
    }

    /** Normaliza los filtros. Por defecto: año en curso (las vacaciones se miran por año). */
    public function filtros(array $in): array
    {
        $desde = !empty($in['desde']) ? Carbon::parse($in['desde'])->startOfDay() : today()->startOfYear();
        $hasta = !empty($in['hasta']) ? Carbon::parse($in['hasta'])->startOfDay() : today()->endOfYear()->startOfDay();
        if ($hasta->lt($desde)) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        return [
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'area' => !empty($in['area']) ? (int) $in['area'] : null,
            'tipo' => isset(self::TIPOS[$in['tipo'] ?? '']) ? $in['tipo'] : null,
            'estado' => isset(self::ESTADOS[$in['estado'] ?? '']) ? $in['estado'] : null,
        ];
    }

    public function filtrosTexto(array $f): array
    {
        return [
            'Periodo' => Carbon::parse($f['desde'])->format('d/m/Y') . ' a ' . Carbon::parse($f['hasta'])->format('d/m/Y'),
            'Área' => $f['area'] ? (Area::whereKey($f['area'])->value('nombre') ?? '—') : 'Todas',
            'Tipo' => $f['tipo'] ? self::TIPOS[$f['tipo']] : 'Todos',
            'Estado' => $f['estado'] ? self::ESTADOS[$f['estado']] : 'Todos',
        ];
    }

    public function resumen(?array $alcance, array $f, bool $refrescar = false): array
    {
        // Con la "versión" de las solicitudes en la clave, un cambio (aprobar, rechazar…) se ve de inmediato.
        $version = VacacionSolicitud::query()->selectRaw('COUNT(*) AS n, MAX(updated_at) AS u')->first();
        $clave = 'sgrh:vacaciones:tablero:' . md5(json_encode([$alcance, $f, today()->toDateString(), $version?->n, $version?->u]));
        if ($refrescar) {
            Cache::forget($clave);
        }

        return Cache::remember($clave, self::CACHE_SEGUNDOS, fn () => [
            'kpis' => $this->kpis($alcance, $f),
            'tendencia' => $this->tendencia($alcance, $f),
            'tipos' => $this->porTipo($alcance, $f),
            'areas' => $this->rankingAreas($alcance, $f),
            'generado' => now()->format('d/m/Y H:i'),
        ]);
    }

    private function base(?array $alcance, array $f): Builder
    {
        return DB::table('sgrh_vacacion_solicitudes as v')
            ->when($alcance !== null, fn ($q) => $q->whereIn('v.empleado_id', $alcance))
            ->when($f['area'], fn ($q, $a) => $q->where('v.area_id', $a))
            ->when($f['tipo'], fn ($q, $t) => $q->where('v.tipo', $t));
    }

    private function enRango(Builder $q, array $f): Builder
    {
        return $q->whereBetween('v.fecha_inicio', [$f['desde'], $f['hasta']])
            ->when($f['estado'], fn ($q, $e) => $q->where('v.estado', $e));
    }

    public function kpis(?array $alcance, array $f): array
    {
        $r = $this->enRango($this->base($alcance, $f), $f)->selectRaw("
            COUNT(*) AS total,
            SUM(v.estado = 'aprobada') AS aprobadas,
            SUM(v.estado = 'rechazada') AS rechazadas,
            SUM(v.estado = 'cancelada') AS canceladas,
            SUM(CASE WHEN v.estado = 'aprobada' THEN v.dias_habiles ELSE 0 END) AS dias,
            SUM(CASE WHEN v.estado = 'aprobada' AND v.tipo = 'colectiva_obligatoria' THEN v.dias_habiles ELSE 0 END) AS dias_colectivas,
            SUM(v.estado = 'aprobada' AND v.es_adelantada = 1) AS adelantadas,
            COUNT(DISTINCT CASE WHEN v.estado = 'aprobada' THEN v.empleado_id END) AS personas
        ")->first();
        $pendientes = $this->base($alcance, $f)->where('v.estado', 'pendiente')->count();

        return [
            'total' => (int) $r->total,
            'pendientes' => $pendientes,
            'aprobadas' => (int) $r->aprobadas,
            'rechazadas' => (int) $r->rechazadas,
            'canceladas' => (int) $r->canceladas,
            'dias' => round((float) $r->dias, 2),
            'dias_colectivas' => round((float) $r->dias_colectivas, 2),
            'adelantadas' => (int) $r->adelantadas,
            'personas' => (int) $r->personas,
        ];
    }

    /** Solicitudes por mes (fecha de inicio) y estado, últimos 12 meses hasta el mes en curso. */
    public function tendencia(?array $alcance, array $f): array
    {
        $fin = today()->endOfMonth();
        $inicio = today()->startOfMonth()->subMonths(11);
        $filas = $this->base($alcance, $f)
            ->whereBetween('v.fecha_inicio', [$inicio->toDateString(), $fin->toDateString()])
            ->when($f['estado'], fn ($q, $e) => $q->where('v.estado', $e))
            ->selectRaw("DATE_FORMAT(v.fecha_inicio, '%Y-%m') AS mes, v.estado, COUNT(*) AS n")
            ->groupBy('mes', 'v.estado')->get();

        $meses = [];
        for ($m = $inicio->copy(); $m->lte($fin); $m->addMonth()) {
            $meses[$m->format('Y-m')] = ucfirst($m->locale('es')->isoFormat('MMM YY'));
        }
        $series = [];
        foreach (array_keys(self::ESTADOS) as $estado) {
            $series[$estado] = array_fill_keys(array_keys($meses), 0);
        }
        foreach ($filas as $r) {
            if (isset($series[$r->estado][$r->mes])) {
                $series[$r->estado][$r->mes] = (int) $r->n;
            }
        }

        return ['meses' => array_values($meses), 'series' => array_map('array_values', $series)];
    }

    /** Individual / individual adelantada / colectiva: solicitudes y días aprobados en el rango. */
    public function porTipo(?array $alcance, array $f): array
    {
        return $this->enRango($this->base($alcance, $f), $f)
            ->selectRaw("CASE WHEN v.tipo = 'colectiva_obligatoria' THEN 'Colectiva'
                              WHEN v.es_adelantada = 1 THEN 'Individual adelantada' ELSE 'Individual' END AS nombre,
                         COUNT(*) AS solicitudes,
                         SUM(CASE WHEN v.estado = 'aprobada' THEN v.dias_habiles ELSE 0 END) AS dias")
            ->groupBy('nombre')->orderByDesc('solicitudes')->get()
            ->map(fn ($r) => ['nombre' => $r->nombre, 'solicitudes' => (int) $r->solicitudes, 'dias' => round((float) $r->dias, 2)])
            ->all();
    }

    /** Días aprobados por área en el rango (área guardada en la solicitud). */
    public function rankingAreas(?array $alcance, array $f): array
    {
        $filas = $this->base($alcance, $f)
            ->whereBetween('v.fecha_inicio', [$f['desde'], $f['hasta']])->where('v.estado', 'aprobada')
            ->when($f['estado'] && $f['estado'] !== 'aprobada', fn ($q) => $q->whereRaw('1 = 0'))
            ->selectRaw('v.area_id, SUM(v.dias_habiles) AS dias, COUNT(DISTINCT v.empleado_id) AS personas, COUNT(*) AS solicitudes')
            ->groupBy('v.area_id')->orderByDesc('dias')->get();
        $nombres = Area::whereIn('id', $filas->pluck('area_id')->filter())->pluck('nombre', 'id');

        return $filas->map(fn ($r) => [
            'area' => $r->area_id ? ($nombres[$r->area_id] ?? "Área #{$r->area_id}") : 'Sin área',
            'dias' => round((float) $r->dias, 2),
            'personas' => (int) $r->personas,
            'solicitudes' => (int) $r->solicitudes,
        ])->all();
    }

    /** Quién está de vacaciones esta semana (aprobadas o pendientes). Sin caché. */
    public function ausentes(?array $alcance, ?int $area, ?Carbon $desde = null, ?Carbon $hasta = null): array
    {
        $desde ??= today()->startOfWeek(Carbon::MONDAY);
        $hasta ??= today()->endOfWeek(Carbon::SUNDAY)->startOfDay();
        $hoy = today();

        $filas = VacacionSolicitud::with(['empleado.tercero', 'area'])
            ->whereIn('estado', ['pendiente', 'aprobada'])
            ->where('fecha_inicio', '<=', $hasta)->where('fecha_fin', '>=', $desde)
            ->when($alcance !== null, fn ($q) => $q->whereIn('empleado_id', $alcance))
            ->when($area, fn ($q, $a) => $q->where('area_id', $a))
            ->get()
            ->map(fn (VacacionSolicitud $v) => [
                'nombre' => $v->empleado->nombre_apellidos, 'area' => $v->area?->nombre ?? 'Sin área',
                'detalle' => self::TIPOS[$v->tipo] ?? $v->tipo,
                'fechas' => $v->fecha_inicio->format('d/m/Y') . ' a ' . $v->fecha_fin->format('d/m/Y'),
                'dias' => (float) $v->dias_habiles,
                'aprobada' => $v->estado === 'aprobada', 'estado' => self::ESTADOS[$v->estado] ?? $v->estado,
                'hoy' => $v->fecha_inicio->lte($hoy) && $v->fecha_fin->gte($hoy),
                'regresa' => $v->fecha_fin->copy()->addDay()->format('d/m/Y'),
                'inicio' => $v->fecha_inicio->toDateString(), 'url' => route('sgrh.vacacion.solicitud.show', $v),
            ]);

        return [
            'desde' => $desde, 'hasta' => $hasta,
            'filas' => $filas->sortBy([['hoy', 'desc'], ['inicio', 'asc'], ['nombre', 'asc']])->values()->all(),
        ];
    }

    /** Una fila por solicitud del periodo (para exportar). */
    public function detalle(?array $alcance, array $f)
    {
        return VacacionSolicitud::with(['empleado.tercero', 'area', 'aprobador', 'autorizadaPorRrhh'])
            ->when($alcance !== null, fn ($q) => $q->whereIn('empleado_id', $alcance))
            ->when($f['area'], fn ($q, $a) => $q->where('area_id', $a))
            ->when($f['tipo'], fn ($q, $t) => $q->where('tipo', $t))
            ->when($f['estado'], fn ($q, $e) => $q->where('estado', $e))
            ->whereBetween('fecha_inicio', [$f['desde'], $f['hasta']])
            ->orderBy('fecha_inicio')->orderBy('id')
            ->get();
    }
}
