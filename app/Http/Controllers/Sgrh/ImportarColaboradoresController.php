<?php

namespace App\Http\Controllers\Sgrh;

use App\Http\Controllers\Controller;
use App\Services\Sgrh\ImportadorColaboradores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * SGRH · Colaboradores → Importar. Dos pasos: (1) subir el Excel y ver la vista previa (nuevos,
 * cambios y avisos, sin grabar); (2) confirmar. El archivo queda en el disco local privado
 * mientras tanto y se borra al confirmar o al subir otro. Exige sgrh.empleado.store y
 * sgrh.empleado.update (crea y modifica colaboradores).
 */
class ImportarColaboradoresController extends Controller
{
    private const CARPETA = 'sgrh-importaciones';
    private const SESION = 'sgrh_importar_colaboradores';

    public function __construct(private ImportadorColaboradores $importador)
    {
    }

    public function form(): View
    {
        return view('sgrh.empleado.importar', ['resultado' => null, 'token' => null]);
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
            Log::error('SGRH importar colaboradores: no se pudo guardar el archivo', ['ruta' => $this->ruta($token)]);
            return back()->withErrors(['archivo' => 'No se pudo guardar el archivo en el servidor (revisa los permisos de storage/app/' . self::CARPETA . ').']);
        }
        $request->session()->put(self::SESION, $token);

        $resultado = $this->importador->analizar($this->ruta($token));
        if ($resultado['error']) {
            $this->borrarPendiente($request);
            return back()->withErrors(['archivo' => $resultado['error']]);
        }

        return view('sgrh.empleado.importar', [
            'resultado' => $resultado,
            'token'     => $token,
            'archivo'   => $request->file('archivo')->getClientOriginalName(),
        ]);
    }

    public function confirmar(Request $request): RedirectResponse
    {
        $token = (string) $request->input('token');
        if ($token === '' || $token !== $request->session()->get(self::SESION) || !Storage::disk('local')->exists(self::CARPETA . "/{$token}.xlsx")) {
            return redirect()->route('sgrh.empleado.importar')
                ->withErrors(['archivo' => 'La vista previa venció o ya se usó. Sube el archivo de nuevo.']);
        }

        // Se vuelve a analizar al confirmar: si alguien cambió datos entre la vista previa y la
        // confirmación, se graba lo vigente y no un plan viejo.
        $resultado = $this->importador->analizar($this->ruta($token));
        if ($resultado['error']) {
            $this->borrarPendiente($request);
            return redirect()->route('sgrh.empleado.importar')->withErrors(['archivo' => $resultado['error']]);
        }

        $hecho = $this->importador->ejecutar($resultado);
        $this->borrarPendiente($request);

        Log::info('SGRH importación de colaboradores', ['user' => $request->user()->id] + $hecho);

        return redirect()->route('sgrh.empleado.index')->with('success',
            "Importación terminada: {$hecho['creados']} colaboradores nuevos (inactivos hasta registrarles contrato) y {$hecho['actualizados']} actualizados.");
    }

    public function plantilla(): BinaryFileResponse
    {
        return response()->download($this->importador->plantilla(), 'Plantilla_Colaboradores.xlsx')->deleteFileAfterSend();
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
