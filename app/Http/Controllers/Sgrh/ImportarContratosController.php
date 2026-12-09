<?php

namespace App\Http\Controllers\Sgrh;

use App\Http\Controllers\Controller;
use App\Services\Sgrh\ImportadorContratos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * SGRH · Contratos → Importar. Igual que Importar colaboradores: subir el Excel, vista previa
 * (contratos a crear, filas omitidas con su motivo, colaboradores que se activan) y confirmar.
 * Permiso: sgrh.contrato.store (solo crea contratos).
 */
class ImportarContratosController extends Controller
{
    private const CARPETA = 'sgrh-importaciones';
    private const SESION = 'sgrh_importar_contratos';

    public function __construct(private ImportadorContratos $importador)
    {
    }

    public function form(): View
    {
        return view('sgrh.contrato.importar', ['resultado' => null, 'token' => null]);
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
        if (!$request->file('archivo')->storeAs(self::CARPETA, "contratos-{$token}.xlsx", 'local')) {
            Log::error('SGRH importar contratos: no se pudo guardar el archivo', ['ruta' => $this->ruta($token)]);
            return back()->withErrors(['archivo' => 'No se pudo guardar el archivo en el servidor (revisa los permisos de storage/app/' . self::CARPETA . ').']);
        }
        $request->session()->put(self::SESION, $token);
        $crearCargos = $request->boolean('crear_cargos');
        $request->session()->put(self::SESION . '_crear_cargos', $crearCargos);

        $resultado = $this->importador->analizar($this->ruta($token), $crearCargos);
        if ($resultado['error']) {
            $this->borrarPendiente($request);
            return back()->withErrors(['archivo' => $resultado['error']]);
        }

        return view('sgrh.contrato.importar', [
            'resultado' => $resultado,
            'token'     => $token,
            'archivo'   => $request->file('archivo')->getClientOriginalName(),
        ]);
    }

    public function confirmar(Request $request): RedirectResponse
    {
        $token = (string) $request->input('token');
        if ($token === '' || $token !== $request->session()->get(self::SESION) || !Storage::disk('local')->exists(self::CARPETA . "/contratos-{$token}.xlsx")) {
            return redirect()->route('sgrh.contrato.importar')
                ->withErrors(['archivo' => 'La vista previa venció o ya se usó. Sube el archivo de nuevo.']);
        }

        // Se vuelve a analizar al confirmar, para grabar contra los datos vigentes.
        $resultado = $this->importador->analizar($this->ruta($token), (bool) $request->session()->get(self::SESION . '_crear_cargos'));
        if ($resultado['error']) {
            $this->borrarPendiente($request);
            return redirect()->route('sgrh.contrato.importar')->withErrors(['archivo' => $resultado['error']]);
        }

        // Actualizar contratos existentes exige además el permiso de edición (como en la ficha).
        $actualizar = $request->boolean('actualizar');
        if ($actualizar && !$request->user()->can('sgrh.contrato.update')) {
            return redirect()->route('sgrh.contrato.importar')
                ->withErrors(['archivo' => 'No tienes permiso para actualizar contratos existentes (sgrh.contrato.update).']);
        }

        $hecho = $this->importador->ejecutar($resultado, $actualizar);
        $this->borrarPendiente($request);

        Log::info('SGRH importación de contratos', ['user' => $request->user()->id] + $hecho);

        $partes = ["{$hecho['creados']} contratos creados"];
        if ($hecho['actualizados']) {
            $partes[] = "{$hecho['actualizados']} actualizados";
        }
        if ($hecho['cargos']) {
            $partes[] = "{$hecho['cargos']} cargos nuevos en el catálogo";
        }
        $partes[] = "{$hecho['activados']} colaboradores activados";

        return redirect()->route('sgrh.contrato.index')->with('success', 'Importación terminada: ' . implode(', ', $partes) . '.');
    }

    public function plantilla(): BinaryFileResponse
    {
        return response()->download($this->importador->plantilla(), 'Plantilla_Contratos.xlsx')->deleteFileAfterSend();
    }

    private function ruta(string $token): string
    {
        return Storage::disk('local')->path(self::CARPETA . "/contratos-{$token}.xlsx");
    }

    private function borrarPendiente(Request $request): void
    {
        if ($anterior = $request->session()->pull(self::SESION)) {
            Storage::disk('local')->delete(self::CARPETA . "/contratos-{$anterior}.xlsx");
        }
        $request->session()->forget(self::SESION . '_crear_cargos');
    }
}
