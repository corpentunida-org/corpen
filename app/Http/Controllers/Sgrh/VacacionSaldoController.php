<?php

namespace App\Http\Controllers\Sgrh;

use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\Controller;
use App\Models\Sgrh\Empleado;
use App\Models\Sgrh\VacacionPolitica;
use App\Services\Sgrh\VacacionSaldoCalculador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VacacionSaldoController extends Controller
{
    use Concerns\OrdenaListado;

    public function __construct(private VacacionSaldoCalculador $calculador)
    {
    }

    private function auditoria($accion)
    {
        app(AuditoriaController::class)->create($accion, 'SGRH');
    }

    /**
     * Listado global de saldos (RRHH). El cálculo se hace en memoria sobre la página actual —
     * no hay un total materializado que se pueda ordenar/filtrar directo en SQL (ver
     * VacacionSaldoCalculador).
     */
    public function index(Request $request)
    {
        $query = Empleado::with('tercero', 'contratoActivo.cargo.area')->where('estado', 'activo');

        if ($request->filled('search')) {
            $query->buscarPorNombre($request->search);
        }

        [$orden, $dir] = $this->ordenSolicitado($request, ['nombre', 'cargo', 'saldo'], 'nombre');
        $politica = VacacionPolitica::vigente();

        // El saldo se calcula para todos los filtrados (no solo la página) porque se puede
        // ordenar por él; son 2 consultas por colaborador y la planta es pequeña.
        $empleados = $query->get();
        $saldos = $empleados->mapWithKeys(fn (Empleado $e) => [
            $e->id => $this->calculador->saldoActual($e, $politica),
        ]);

        $texto = fn (?string $s) => mb_strtolower(\Illuminate\Support\Str::ascii((string) $s));
        $porNombre = fn (Empleado $e) => $texto($e->nombre_apellidos);
        $criterios = match ($orden) {
            // Sin cargo o sin saldo calculable van siempre al final, en cualquier dirección.
            'cargo' => [
                fn (Empleado $e) => $e->contratoActivo?->cargo ? 0 : 1,
                fn (Empleado $e) => $texto($e->contratoActivo?->cargo?->nombre),
            ],
            'saldo' => [
                fn (Empleado $e) => $saldos[$e->id] === null ? 1 : 0,
                fn (Empleado $e) => (float) $saldos[$e->id],
            ],
            default => [],
        };

        $empleados = $empleados->sort(function (Empleado $a, Empleado $b) use ($criterios, $porNombre, $dir, $orden) {
            foreach ($criterios as $i => $c) {
                $cmp = $c($a) <=> $c($b);
                if ($cmp !== 0) {
                    return ($i === 0 || $dir === 'asc') ? $cmp : -$cmp;   // el criterio 0 (vacíos al final) no se invierte
                }
            }
            $cmp = $porNombre($a) <=> $porNombre($b);   // desempate (o criterio principal) por apellidos

            return ($orden === 'nombre' && $dir === 'desc') ? -$cmp : $cmp;
        })->values();

        $paginado = new \Illuminate\Pagination\LengthAwarePaginator(
            $empleados->forPage($request->input('page', 1), 20)->values(),
            $empleados->count(),
            20,
            $request->input('page', 1),
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('sgrh.vacacion.saldo.index', [
            'empleados' => $paginado,
            'saldos' => $saldos,
            'orden' => $orden,
            'dir' => $dir,
        ]);
    }

    public function show(Empleado $empleado)
    {
        $empleado->load('tercero', 'contratoActivo.cargo.area', 'vacacionSolicitudes', 'vacacionAjustes.usuario');
        $politica = VacacionPolitica::vigente();

        return view('sgrh.vacacion.saldo.show', [
            'empleado' => $empleado,
            'saldo' => $this->calculador->saldoActual($empleado, $politica),
            'diasCausados' => $this->calculador->diasCausados($empleado, $politica),
            'diasTomados' => $this->calculador->diasTomados($empleado),
            'politica' => $politica,
        ]);
    }

    public function storeAjuste(Request $request, Empleado $empleado)
    {
        $validated = $request->validate([
            'dias' => 'required|numeric|min:-100|max:100|not_in:0',
            'motivo' => 'required|string|max:255',
        ]);

        $empleado->vacacionAjustes()->create([
            'dias' => $validated['dias'],
            'motivo' => mb_strtoupper(trim(preg_replace('/\s+/', ' ', $validated['motivo'])), 'UTF-8'),
            'user_id' => Auth::id(),
        ]);

        $this->auditoria("Ajuste manual de saldo de vacaciones: {$validated['dias']} días para colaborador " . \App\Http\Controllers\AuditoriaController::refColaborador($empleado->id) . " ({$validated['motivo']})");

        return back()->with('success', 'Ajuste de saldo registrado correctamente.');
    }
}
