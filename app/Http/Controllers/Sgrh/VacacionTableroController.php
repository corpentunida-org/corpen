<?php

namespace App\Http\Controllers\Sgrh;

use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\Controller;
use App\Models\Sgrh\Area;
use App\Services\Sgrh\TableroExcel;
use App\Services\Sgrh\VacacionTableroService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Tablero de vacaciones: RRHH ve todo, el jefe su equipo, el colaborador lo suyo. */
class VacacionTableroController extends Controller
{
    public function __construct(private VacacionTableroService $tablero)
    {
    }

    public function index(Request $request)
    {
        return view('sgrh.vacacion.tablero.index', $this->datos($request) + [
            'areas' => Area::orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function pdf(Request $request)
    {
        $d = $this->datos($request, true);
        $this->auditoria('PDF', $d);

        return Pdf::loadView('sgrh.vacacion.tablero.pdf', $d)->setPaper('letter', 'landscape')
            ->download('tablero-vacaciones-' . $d['f']['desde'] . '-a-' . $d['f']['hasta'] . '.pdf');
    }

    public function excel(Request $request)
    {
        $d = $this->datos($request, true);
        $this->auditoria('Excel', $d);
        $k = $d['resumen']['kpis'];

        $hojas = [TableroExcel::resumen('Tablero de vacaciones', $d['alcanceTexto'], $d['filtrosTexto'], [
            'Solicitudes del periodo' => $k['total'], 'Pendientes (hoy)' => $k['pendientes'], 'Aprobadas' => $k['aprobadas'],
            'Rechazadas' => $k['rechazadas'], 'Canceladas' => $k['canceladas'], 'Días aprobados' => $k['dias'],
            'Días de vacaciones colectivas' => $k['dias_colectivas'], 'Aprobadas adelantadas' => $k['adelantadas'],
            'Personas con vacaciones aprobadas' => $k['personas'],
        ])];
        $t = $d['resumen']['tendencia'];
        $filas = [['Estado', ...$t['meses']]];
        foreach ($t['series'] as $estado => $valores) {
            $filas[] = [VacacionTableroService::ESTADOS[$estado], ...$valores];
        }
        $hojas[] = ['titulo' => 'Tendencia 12 meses', 'filas' => $filas];
        $hojas[] = ['titulo' => 'Por tipo', 'filas' => [['Tipo', 'Solicitudes', 'Días (aprobados)'],
            ...array_map(fn ($r) => [$r['nombre'], $r['solicitudes'], $r['dias']], $d['resumen']['tipos'])]];
        $hojas[] = ['titulo' => 'Áreas', 'filas' => [['Área', 'Días (aprobados)', 'Personas', 'Solicitudes'],
            ...array_map(fn ($r) => [$r['area'], $r['dias'], $r['personas'], $r['solicitudes']], $d['resumen']['areas'])]];
        $hojas[] = ['titulo' => 'De vacaciones ' . ($d['ausentesMes'] ?? 'semana'), 'filas' => [['Colaborador', 'Área', 'Tipo', 'Fechas', 'Días hábiles', 'Regresa', 'Estado', 'Hoy'],
            ...array_map(fn ($r) => [$r['nombre'], $r['area'], $r['detalle'], $r['fechas'], $r['dias'], $r['regresa'], $r['estado'], $r['hoy'] ? 'Sí' : ''], $d['ausentes']['filas'])]];

        $conCedula = $d['conCedula'];
        $filas = [array_values(array_filter(['#', $conCedula ? 'Cédula' : null, 'Colaborador', 'Área', 'Tipo', 'Adelantada', 'Fecha inicio',
            'Fecha fin', 'Días hábiles', 'Estado', 'Resolvió', 'Rol', 'Fecha resolución', 'Motivo rechazo', 'Observaciones']))];
        foreach ($d['detalle'] as $v) {
            $fila = [$v->id, $v->empleado->nombre_apellidos, $v->area?->nombre ?? 'Sin área', VacacionTableroService::TIPOS[$v->tipo] ?? $v->tipo,
                $v->es_adelantada ? 'Sí' : 'No', $v->fecha_inicio->format('d/m/Y'), $v->fecha_fin->format('d/m/Y'), (float) $v->dias_habiles,
                VacacionTableroService::ESTADOS[$v->estado] ?? $v->estado, $v->aprobador?->name ?? '',
                ['jefe_inmediato' => 'Jefe inmediato', 'director' => 'Director', 'rrhh' => 'RRHH'][$v->rol_aprobador] ?? '',
                $v->fecha_resolucion?->format('d/m/Y H:i') ?? '', $v->motivo_rechazo ?? '', $v->observaciones ?? ''];
            if ($conCedula) {
                array_splice($fila, 1, 0, [(string) $v->empleado->cod_ter]);
            }
            $filas[] = $fila;
        }
        $hojas[] = ['titulo' => 'Detalle', 'filas' => $filas];

        return response()->download(TableroExcel::guardar($hojas), 'tablero-vacaciones-' . $d['f']['desde'] . '-a-' . $d['f']['hasta'] . '.xlsx')
            ->deleteFileAfterSend();
    }

    private function datos(Request $request, bool $conDetalle = false): array
    {
        $request->validate([
            'desde' => ['nullable', 'date'], 'hasta' => ['nullable', 'date'], 'area' => ['nullable', 'integer'],
            'tipo' => ['nullable', 'string', 'max:30'], 'estado' => ['nullable', 'string', 'max:30'],
            'ausentes_mes' => ['nullable', 'date_format:Y-m'],
        ]);
        $user = Auth::user();
        abort_unless($user->can('sgrh.vacacion.solicitud.index') || $user->can('sgrh.vacacion.saldo.index'), 403);
        $alcance = $this->tablero->alcance($user);
        $f = $this->tablero->filtros($request->only('desde', 'hasta', 'area', 'tipo', 'estado'));

        return [
            'f' => $f,
            'resumen' => $this->tablero->resumen($alcance, $f, $request->boolean('refrescar')),
            'ausentes' => $this->tablero->ausentes($alcance, $f['area'], ...$this->rangoAusentes($request)),
            'ausentesMes' => $request->input('ausentes_mes'),
            'ausentesTitulo' => $request->filled('ausentes_mes')
                ? 'en ' . Carbon::createFromFormat('Y-m-d', $request->input('ausentes_mes') . '-01')->locale('es')->translatedFormat('F \\d\\e Y')
                : 'esta semana',
            'alcanceTexto' => $alcance === null ? 'Talento Humano: todos los colaboradores' : (count($alcance) > 1 ? 'Tu equipo y tus vacaciones' : 'Tus vacaciones'),
            'filtrosTexto' => $this->tablero->filtrosTexto($f),
            'detalle' => $conDetalle ? $this->tablero->detalle($alcance, $f) : collect(),
            'conCedula' => $alcance === null,
        ];
    }

    /**
     * Rango de la sección de ausentes: un mes (ausentes_mes=AAAA-MM) o, por defecto, esta semana.
     *
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function rangoAusentes(Request $request): array
    {
        if (! $request->filled('ausentes_mes')) {
            return [null, null];
        }
        $mes = Carbon::createFromFormat('Y-m-d', $request->input('ausentes_mes') . '-01')->startOfDay();

        return [$mes->copy(), $mes->copy()->endOfMonth()->startOfDay()];
    }

    private function auditoria(string $formato, array $d): void
    {
        try {
            app(AuditoriaController::class)->create(
                "Tablero de vacaciones exportado a {$formato} ({$d['detalle']->count()} solicitudes; " . collect($d['filtrosTexto'])->map(fn ($v, $k) => "{$k}: {$v}")->implode(', ') . ')',
                'SGRH'
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
