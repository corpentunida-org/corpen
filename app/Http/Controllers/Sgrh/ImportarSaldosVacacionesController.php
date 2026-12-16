<?php

namespace App\Http\Controllers\Sgrh;

use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\Controller;
use App\Services\Sgrh\ImportadorSaldosVacaciones;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * SGRH · Saldos de vacaciones → Importar saldo inicial (Excel). Subir con fecha de corte →
 * vista previa (saldo hoy, ajuste, saldo que queda) → confirmar. Exige sgrh.vacacion.saldo.index
 * y sgrh.vacacion.ajuste.store (crea ajustes de saldo).
 */
class ImportarSaldosVacacionesController extends Controller
{
    private const CARPETA = 'sgrh-importaciones';
    private const SESION = 'sgrh_importar_saldos';

    public function __construct(private ImportadorSaldosVacaciones $importador)
    {
    }

    public function form(): View
    {
        return view('sgrh.vacacion.saldo.importar', ['resultado' => null, 'token' => null]);
    }

    public function analizar(Request $request): View|RedirectResponse
    {
        $request->validate([
            'archivo' => ['required', 'file', 'mimes:xlsx', 'max:5120'],
            'corte'   => ['required', 'date', 'before_or_equal:today'],
        ], [
            'archivo.required'      => 'Selecciona el archivo de Excel.',
            'archivo.mimes'         => 'El archivo debe ser un Excel (.xlsx).',
            'archivo.max'           => 'El archivo no puede pesar más de 5 MB.',
            'corte.required'        => 'Indica la fecha de corte de los saldos.',
            'corte.before_or_equal' => 'La fecha de corte no puede ser futura.',
        ]);

        $this->borrarPendiente($request);
        $token = (string) Str::uuid();
        if (!$request->file('archivo')->storeAs(self::CARPETA, "{$token}.xlsx", 'local')) {
            return back()->withErrors(['archivo' => 'No se pudo guardar el archivo en el servidor (revisa los permisos de storage/app/' . self::CARPETA . ').']);
        }
        $corte = Carbon::parse($request->input('corte'))->startOfDay();
        $request->session()->put(self::SESION, ['token' => $token, 'corte' => $corte->toDateString()]);

        $resultado = $this->importador->analizar($this->ruta($token), $corte);
        if ($resultado['error']) {
            $this->borrarPendiente($request);
            return back()->withInput()->withErrors(['archivo' => $resultado['error']]);
        }

        return view('sgrh.vacacion.saldo.importar', [
            'resultado' => $resultado,
            'token'     => $token,
            'archivo'   => $request->file('archivo')->getClientOriginalName(),
        ]);
    }

    public function confirmar(Request $request): RedirectResponse
    {
        $token = (string) $request->input('token');
        $pendiente = $request->session()->get(self::SESION);
        if ($token === '' || ($pendiente['token'] ?? null) !== $token || !Storage::disk('local')->exists(self::CARPETA . "/{$token}.xlsx")) {
            return redirect()->route('sgrh.vacacion.saldo.importar')
                ->withErrors(['archivo' => 'La vista previa venció o ya se usó. Sube el archivo de nuevo.']);
        }

        $resultado = $this->importador->analizar($this->ruta($token), Carbon::parse($pendiente['corte']));
        if ($resultado['error']) {
            $this->borrarPendiente($request);
            return redirect()->route('sgrh.vacacion.saldo.importar')->withErrors(['archivo' => $resultado['error']]);
        }

        $hecho = $this->importador->ejecutar($resultado, $request->user()->id);
        $this->borrarPendiente($request);

        if ($hecho['ajustes'] > 0) {
            app(AuditoriaController::class)->create(
                "Importación de saldo inicial de vacaciones al {$resultado['corte']}: {$hecho['ajustes']} ajustes creados", 'SGRH');
        }
        Log::info('SGRH importación de saldos de vacaciones', ['user' => $request->user()->id, 'corte' => $resultado['corte']] + $hecho);

        return redirect()->route('sgrh.vacacion.saldo.index')->with('success',
            "Saldo inicial cargado: {$hecho['ajustes']} colaboradores ajustados al corte " . Carbon::parse($resultado['corte'])->format('d/m/Y') . '.');
    }

    public function plantilla(Request $request): BinaryFileResponse
    {
        $corte = $request->filled('corte') && strtotime((string) $request->input('corte'))
            ? Carbon::parse($request->input('corte')) : now();

        return response()->download($this->importador->plantilla($corte), 'Plantilla_Saldo_Inicial_Vacaciones.xlsx')->deleteFileAfterSend();
    }

    private function ruta(string $token): string
    {
        return Storage::disk('local')->path(self::CARPETA . "/{$token}.xlsx");
    }

    private function borrarPendiente(Request $request): void
    {
        if ($anterior = $request->session()->pull(self::SESION)) {
            Storage::disk('local')->delete(self::CARPETA . "/{$anterior['token']}.xlsx");
        }
    }
}
