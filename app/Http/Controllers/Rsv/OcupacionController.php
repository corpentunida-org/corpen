<?php

namespace App\Http\Controllers\Rsv;

use App\Exports\Rsv\OcupacionExport;
use App\Http\Controllers\Controller;
use App\Models\Rsv\CatalogoInmueble;
use App\Models\Rsv\Status;
use App\Services\Rsv\Ocupacion\OcupacionService;
use App\Services\Rsv\RsvAcceso as A;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Informe de ocupación de Rsv (pantalla, Excel y PDF con los mismos filtros).
 * Alcance: con rsv.ocupacion.ver se ven todos los inmuebles y los ingresos; el hospedador
 * (rsv.hospedaje.operar) solo ve sus inmuebles asignados y nunca ve dinero.
 */
class OcupacionController extends Controller
{
    public function __construct(private OcupacionService $servicio)
    {
    }

    public function index(Request $request)
    {
        [$f, $alc] = $this->filtros($request);
        $datos = $this->servicio->calcular($f, $alc['ids'], $alc['ingresos'], $request->boolean('refrescar'));

        return view('rsv.ocupacion.index', $datos + [
            'f' => $f,
            'alcance' => $alc,
            'opciones' => $this->opciones($alc['ids']),
            'consulta' => $this->consulta($f),
        ]);
    }

    public function excel(Request $request)
    {
        [$f, $alc] = $this->filtros($request);
        $datos = $this->servicio->construir($f, $alc['ids'], $alc['ingresos']);
        $detalle = $this->servicio->detalle($f, $alc['ids'], $alc['ingresos']);

        return Excel::download(new OcupacionExport($datos, $detalle, $this->filtrosTexto($f, $alc)),
            'ocupacion-rsv-' . $f['desde'] . '_' . $f['hasta'] . '.xlsx');
    }

    public function pdf(Request $request)
    {
        [$f, $alc] = $this->filtros($request);
        $datos = $this->servicio->construir($f, $alc['ids'], $alc['ingresos']);

        return Pdf::loadView('rsv.ocupacion.pdf', $datos + [
            'f' => $f,
            'alcanceTexto' => $alc['texto'],
            'filtrosTexto' => $this->filtrosTexto($f, $alc),
        ])->setPaper('letter', 'portrait')
            ->download('ocupacion-rsv-' . $f['desde'] . '_' . $f['hasta'] . '.pdf');
    }

    /** Qué ve el usuario: todos con ingresos, o sus inmuebles de hospedador sin ingresos. */
    public static function alcance(): array
    {
        if (A::puede(A::OCUPACION_VER)) {
            return ['global' => true, 'ingresos' => true, 'texto' => 'Todos los inmuebles',
                'ids' => CatalogoInmueble::query()->pluck('id')->map(fn ($v) => (int) $v)->all()];
        }
        $ids = A::inmueblesHospedaje();
        return ['global' => A::hospedajeGlobal(), 'ingresos' => false,
            'texto' => A::hospedajeGlobal() ? 'Todos los inmuebles (hospedaje)' : 'Mis inmuebles asignados', 'ids' => $ids];
    }

    /** @return array{0: array, 1: array} filtros normalizados y alcance */
    private function filtros(Request $request): array
    {
        $v = $request->validate([
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date',
            'propiedades' => 'nullable|array',
            'propiedades.*' => 'string|max:200',
            'inmuebles' => 'nullable|array',
            'inmuebles.*' => 'integer',
            'estados' => 'nullable|array',
            'estados.*' => 'integer',
            'inactivos' => 'nullable|boolean',
        ]);
        $hoy = CarbonImmutable::today();
        $desde = isset($v['desde']) ? CarbonImmutable::parse($v['desde']) : $hoy->startOfMonth()->subMonthsNoOverflow(11);
        $hasta = isset($v['hasta']) ? CarbonImmutable::parse($v['hasta']) : $hoy->endOfMonth()->startOfDay();
        if ($desde->gt($hasta)) {
            [$desde, $hasta] = [$hasta, $desde];
        }
        if ($desde->diffInDays($hasta) > OcupacionService::MAX_DIAS) {
            $desde = $hasta->subDays(OcupacionService::MAX_DIAS);
        }

        $alc = self::alcance();
        $f = [
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'propiedades' => array_values(array_unique(array_filter($v['propiedades'] ?? [], 'strlen'))),
            // Nunca fuera del alcance: un hospedador no puede pedir inmuebles ajenos por la URL
            'inmuebles' => array_values(array_intersect(array_map('intval', $v['inmuebles'] ?? []), $alc['ids'])),
            'estados' => array_values(array_unique(array_map('intval', $v['estados'] ?? []))),
            'inactivos' => (bool) ($v['inactivos'] ?? false),
        ];
        if (!empty($v['inmuebles']) && !$f['inmuebles']) {
            $f['inmuebles'] = [0]; // pidió solo inmuebles ajenos → nada
        }
        sort($f['propiedades']);
        sort($f['inmuebles']);
        sort($f['estados']);

        return [$f, $alc];
    }

    /** Opciones de los filtros (solo lo que el usuario puede ver). */
    private function opciones(array $ids): array
    {
        $conProp = Schema::hasColumn('rsv_catalogo_inmueble', 'id_rsv_propiedad');
        $inm = CatalogoInmueble::query()->whereIn('id', $ids ?: [0])
            ->when($conProp, fn ($q) => $q->with('propiedad:id,nombre,ciudad'))
            ->orderBy('city')->orderBy('name')->get();
        $grupos = [];
        foreach ($inm as $i) {
            $p = $conProp ? $i->propiedad : null;
            $ciudad = trim((string) $i->city) ?: 'Sin ciudad';
            $clave = $p ? 'p:' . $p->id : 'c:' . $ciudad;
            $grupos[$clave] = $p ? $p->nombre . ' · ' . $p->ciudad : $ciudad . ' (sin propiedad)';
        }
        return [
            'grupos' => $grupos,
            'inmuebles' => $inm->map(fn ($i) => ['id' => (int) $i->id, 'nombre' => $i->name . ($i->active ? '' : ' (inactivo)')])->all(),
            'estados' => Status::orderBy('id')->get(['id', 'name', 'libera_fechas'])->all(),
        ];
    }

    /** Filtros como parámetros de URL (para Excel, PDF y accesos rápidos). */
    private function consulta(array $f): array
    {
        return array_filter([
            'desde' => $f['desde'], 'hasta' => $f['hasta'],
            'propiedades' => $f['propiedades'] ?: null,
            'inmuebles' => $f['inmuebles'] ?: null,
            'estados' => $f['estados'] ?: null,
            'inactivos' => $f['inactivos'] ? 1 : null,
        ], fn ($v) => $v !== null);
    }

    private function filtrosTexto(array $f, array $alc): array
    {
        $op = $this->opciones($alc['ids']);
        $nomInm = collect($op['inmuebles'])->pluck('nombre', 'id');
        $nomEst = collect($op['estados'])->pluck('name', 'id');
        return [
            'Periodo' => CarbonImmutable::parse($f['desde'])->format('d/m/Y') . ' – ' . CarbonImmutable::parse($f['hasta'])->format('d/m/Y'),
            'Propiedad' => $f['propiedades'] ? collect($f['propiedades'])->map(fn ($p) => $op['grupos'][$p] ?? $p)->implode(', ') : 'Todas',
            'Inmueble' => $f['inmuebles'] ? collect($f['inmuebles'])->map(fn ($i) => $nomInm[$i] ?? '#' . $i)->implode(', ') : 'Todos',
            'Estado' => $f['estados'] ? collect($f['estados'])->map(fn ($e) => $nomEst[$e] ?? '#' . $e)->implode(', ') : 'Todos',
            'Inactivos' => $f['inactivos'] ? 'Incluidos' : 'Excluidos',
        ];
    }
}
