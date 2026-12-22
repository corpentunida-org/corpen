<?php

namespace App\Http\Controllers\Sgrh;

use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\Controller;
use App\Models\Sgrh\Area;
use App\Models\Sgrh\PermisoTipo;
use App\Services\Sgrh\PermisoLaboralService;
use App\Services\Sgrh\PermisoTableroExportador;
use App\Services\Sgrh\PermisoTableroService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Tablero de permisos laborales: TH ve todo, el jefe su equipo, el colaborador lo suyo. */
class PermisoTableroController extends Controller
{
    public function __construct(private PermisoTableroService $tablero)
    {
    }

    public function index(Request $request)
    {
        return view('sgrh.permiso.tablero.index', $this->datos($request) + [
            'areas' => Area::orderBy('nombre')->get(['id', 'nombre']),
            'colaboradores' => $this->tablero->colaboradores($this->tablero->alcance(Auth::user())),
            'tipos' => PermisoTipo::orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function pdf(Request $request)
    {
        $d = $this->datos($request, true);
        // ?resumen=1: resumen imprimible (por área y por persona, carta vertical); si no, el tablero completo.
        if ($request->boolean('resumen')) {
            $this->auditoria('PDF (resumen)', $d);

            return Pdf::loadView('sgrh.permiso.tablero.pdf-resumen', $d)->setPaper('letter', 'portrait')
                ->download('resumen-permisos-' . $d['f']['desde'] . '-a-' . $d['f']['hasta'] . '.pdf');
        }
        $this->auditoria('PDF', $d);

        return Pdf::loadView('sgrh.permiso.tablero.pdf', $d)->setPaper('letter', 'landscape')
            ->download('tablero-permisos-' . $d['f']['desde'] . '-a-' . $d['f']['hasta'] . '.pdf');
    }

    public function excel(Request $request, PermisoTableroExportador $exportador)
    {
        $d = $this->datos($request, true);
        $this->auditoria('Excel', $d);

        return response()->download($exportador->excel($d), 'tablero-permisos-' . $d['f']['desde'] . '-a-' . $d['f']['hasta'] . '.xlsx')
            ->deleteFileAfterSend();
    }

    /** Lo que comparten pantalla, PDF y Excel: mismos filtros y mismo alcance. */
    private function datos(Request $request, bool $conDetalle = false): array
    {
        $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
            'area' => ['nullable', 'integer'],
            'empleado' => ['nullable', 'integer'],
            'mes' => ['nullable', 'date_format:Y-m'],
            'resumen' => ['nullable', 'boolean'],
            'tipo' => ['nullable', 'integer'],
            'estado' => ['nullable', 'string', 'max:30'],
            'ausentes_mes' => ['nullable', 'date_format:Y-m'],
        ]);
        $user = Auth::user();
        abort_unless($user->can('sgrh.permiso.solicitud.index') || $user->can('sgrh.permiso.th') || $user->can(PermisoLaboralService::PERM_CONSULTA), 403);
        $alcance = $this->tablero->alcance($user);
        $f = $this->tablero->filtros($request->only('desde', 'hasta', 'mes', 'area', 'empleado', 'tipo', 'estado'));

        return [
            'f' => $f,
            'resumen' => $this->tablero->resumen($alcance, $f, $request->boolean('refrescar')),
            'ausentes' => $this->tablero->ausentes($alcance, $f['area'], ...[...$this->rangoAusentes($request), $f['empleado']]),
            'ausentesMes' => $request->input('ausentes_mes'),
            'ausentesTitulo' => $request->filled('ausentes_mes')
                ? 'en ' . Carbon::createFromFormat('Y-m-d', $request->input('ausentes_mes') . '-01')->locale('es')->translatedFormat('F \\d\\e Y')
                : 'esta semana',
            'alcanceTexto' => $alcance === null ? 'Todos los colaboradores' : (count($alcance) > 1 ? 'Tu equipo y tus permisos' : 'Tus permisos'),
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
                "Tablero de permisos exportado a {$formato} ({$d['detalle']->count()} solicitudes; " . collect($d['filtrosTexto'])->map(fn ($v, $k) => "{$k}: {$v}")->implode(', ') . ')',
                'SGRH'
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
