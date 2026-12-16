<?php

namespace App\Http\Controllers\Sgrh;

use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\Controller;
use App\Services\Sgrh\ImportadorJefesCargos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * SGRH · Cargos → Jefes inmediatos (Excel). Mismo flujo que Importar colaboradores: subir →
 * vista previa → confirmar. Exige sgrh.empleado.update (los cargos no tienen permiso propio).
 */
class ImportarJefesController extends Controller
{
    private const CARPETA = 'sgrh-importaciones';
    private const SESION = 'sgrh_importar_jefes';

    public function __construct(private ImportadorJefesCargos $importador)
    {
    }

    public function form(): View
    {
        return view('sgrh.cargo.importar-jefes', ['resultado' => null, 'token' => null]);
    }

    public function analizar(Request $request): View|RedirectResponse
    {
        $request->validate([
            'archivo' => ['required', 'file', 'mimes:xlsx', 'max:5120'],
        ], [
            'archivo.required' => 'Selecciona el archivo de Excel.',
            'archivo.mimes'    => 'El archivo debe ser un Excel (.xlsx).',
            'archivo.max'      => 'El archivo no puede pesar más de 5 MB.',
        ]);

        $this->borrarPendiente($request);
        $token = (string) Str::uuid();
        if (!$request->file('archivo')->storeAs(self::CARPETA, "{$token}.xlsx", 'local')) {
            return back()->withErrors(['archivo' => 'No se pudo guardar el archivo en el servidor (revisa los permisos de storage/app/' . self::CARPETA . ').']);
        }
        $request->session()->put(self::SESION, $token);

        $resultado = $this->importador->analizar($this->ruta($token));
        if ($resultado['error']) {
            $this->borrarPendiente($request);
            return back()->withErrors(['archivo' => $resultado['error']]);
        }

        return view('sgrh.cargo.importar-jefes', [
            'resultado' => $resultado,
            'token'     => $token,
            'archivo'   => $request->file('archivo')->getClientOriginalName(),
        ]);
    }

    public function confirmar(Request $request): RedirectResponse
    {
        $token = (string) $request->input('token');
        if ($token === '' || $token !== $request->session()->get(self::SESION) || !Storage::disk('local')->exists(self::CARPETA . "/{$token}.xlsx")) {
            return redirect()->route('sgrh.cargo.importar-jefes')
                ->withErrors(['archivo' => 'La vista previa venció o ya se usó. Sube el archivo de nuevo.']);
        }

        $resultado = $this->importador->analizar($this->ruta($token));
        if ($resultado['error']) {
            $this->borrarPendiente($request);
            return redirect()->route('sgrh.cargo.importar-jefes')->withErrors(['archivo' => $resultado['error']]);
        }

        $hecho = $this->importador->ejecutar($resultado);
        $this->borrarPendiente($request);

        if ($hecho['actualizados'] > 0) {
            $detalle = collect($resultado['filas'])->where('accion', 'actualizar')
                ->map(fn ($r) => "{$r['cargo']} → " . ($r['jefe_despues'] ?? 'sin jefe'))->implode('; ');
            app(AuditoriaController::class)->create(
                "Importación de jefes inmediatos: {$hecho['actualizados']} cargos actualizados (" . Str::limit($detalle, 900) . ')', 'SGRH');
        }
        Log::info('SGRH importación de jefes inmediatos', ['user' => $request->user()->id] + $hecho);

        return redirect()->route('sgrh.cargo.index')->with('success',
            "Jefes inmediatos actualizados en {$hecho['actualizados']} cargos.");
    }

    public function plantilla(): BinaryFileResponse
    {
        return response()->download($this->importador->plantilla(), 'Plantilla_Jefes_Inmediatos.xlsx')->deleteFileAfterSend();
    }

    private function ruta(string $token): string
    {
        return Storage::disk('local')->path(self::CARPETA . "/{$token}.xlsx");
    }

    private function borrarPendiente(Request $request): void
    {
        if ($anterior = $request->session()->pull(self::SESION)) {
            Storage::disk('local')->delete(self::CARPETA . "/{$anterior}.xlsx");
        }
    }
}
