<?php

namespace App\Http\Controllers\Maestras;

use App\Exports\Maestras\MaeTercerosExport;
use App\Http\Controllers\Controller;
use App\Imports\ExcelExport;
use App\Models\Maestras\ComaeTerImportacion;
use App\Models\Maestras\MaeTerceros;
use App\Services\Maestras\ComaeTerImportService;
use App\Services\Maestras\MaeTercerosEstadoImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ComaeTerImportController extends Controller
{
    public function __construct(private ComaeTerImportService $servicio)
    {
    }

    public function index()
    {
        $importaciones = ComaeTerImportacion::with('user')->latest()->paginate(10);

        return view('maestras.comaeter.importar.index', compact('importaciones'));
    }

    public function analizar(Request $request)
    {
        $this->ampliarMemoria();

        $request->validate([
            'archivo' => ['required', 'file', 'mimes:xlsx,xls'],
        ]);

        $nombreOriginal = $request->file('archivo')->getClientOriginalName();
        $token = Str::uuid()->toString();
        $ruta = $request->file('archivo')->storeAs('importaciones-comae-ter', $token . '.xls', 'local');
        $disco = Storage::disk('local');

        $filas = $this->servicio->leerExcel($disco->path($ruta));
        $analisis = $this->servicio->analizar($filas);

        return view('maestras.comaeter.importar.preview', [
            'analisis' => $analisis,
            'token' => $token,
            'archivoNombre' => $nombreOriginal,
        ]);
    }

    public function confirmar(Request $request)
    {
        $this->ampliarMemoria();

        $request->validate(['token' => ['required', 'string'], 'archivo_nombre' => ['required', 'string']]);

        $ruta = 'importaciones-comae-ter/' . $request->input('token') . '.xls';
        $disco = Storage::disk('local');

        if (! $disco->exists($ruta)) {
            return redirect()->route('maestras.comaeter.importar.index')
                ->with('error', 'El archivo ya expiró o fue procesado. Vuelve a subirlo.');
        }

        $filas = $this->servicio->leerExcel($disco->path($ruta));
        $resultado = $this->servicio->aplicar($filas);

        ComaeTerImportacion::create([
            'user_id' => Auth::id(),
            'archivo_nombre' => $request->input('archivo_nombre'),
            'resumen' => $resultado,
        ]);

        $disco->delete($ruta);

        return redirect()->route('maestras.comaeter.importar.index')->with(
            'success',
            "Importación aplicada: {$resultado['insertados']} terceros nuevos creados. De los {$resultado['ya_existian']} que ya existían, {$resultado['enriquecidos']} recibieron datos nuevos en campos que tenían vacíos."
        );
    }

    /**
     * Descarga una copia completa de MaeTerceros con todas sus columnas y registros.
     */
    public function plantilla()
    {
        $this->ampliarMemoria();

        return Excel::download(new MaeTercerosExport, 'Copia_MaeTerceros_CoMae_ter.xlsx');
    }

    public function plantillaImportacion()
    {
        $columnas = Schema::getColumnListing((new MaeTerceros)->getTable());

        return Excel::download(
            new ExcelExport([], $columnas),
            'Plantilla_CoMae_ter_Encabezados.xlsx'
        );
    }

    public function plantillaEstados()
    {
        return Excel::download(
            new ExcelExport([], ['cedula', 'estado']),
            'Plantilla_Actualizar_Estados.xlsx'
        );
    }

    public function analizarEstados(Request $request, MaeTercerosEstadoImportService $servicioEstados)
    {
        $this->ampliarMemoria();

        $request->validate([
            'archivo_estados' => ['required', 'file', 'mimes:xlsx,xls'],
        ]);

        $archivo = $request->file('archivo_estados');
        $analisis = $servicioEstados->analizarDesdeExcel($archivo->getPathname());
        $token = Str::uuid()->toString();
        $ruta = $archivo->storeAs(
            'importaciones-comae-estados',
            $token . '.xlsx',
            'local'
        );

        if ($ruta === false) {
            throw new \RuntimeException('No fue posible guardar temporalmente el Excel de estados.');
        }

        return view('maestras.comaeter.importar.estados-preview', [
            'analisis' => $analisis,
            'archivoNombre' => $archivo->getClientOriginalName(),
            'token' => $token,
        ]);
    }

    public function confirmarEstados(Request $request, MaeTercerosEstadoImportService $servicioEstados)
    {
        $this->ampliarMemoria();
        $request->validate(['token' => ['required', 'uuid']]);

        $ruta = 'importaciones-comae-estados/' . $request->input('token') . '.xlsx';
        $disco = Storage::disk('local');

        if (! $disco->exists($ruta)) {
            return redirect()->route('maestras.comaeter.importar.index')
                ->with('error', 'El Excel de estados ya expiró o fue confirmado. Cárgalo nuevamente.');
        }

        $resultado = $servicioEstados->actualizarDesdeExcel($disco->path($ruta));
        $disco->delete($ruta);

        return redirect()->route('maestras.comaeter.importar.index')->with(
            'success',
            "Actualización aplicada: {$resultado['actualizados']} registros actualizados de {$resultado['leidos']} cédulas. {$resultado['no_encontrados']} no se encontraron en MaeTerceros."
        );
    }

    public function cancelarEstados(Request $request)
    {
        $request->validate(['token' => ['required', 'uuid']]);

        Storage::disk('local')->delete(
            'importaciones-comae-estados/' . $request->input('token') . '.xlsx'
        );

        return redirect()->route('maestras.comaeter.importar.index')
            ->with('success', 'Se canceló la actualización. No se modificó ningún estado.');
    }

    /**
     * Las operaciones con el export CoMae_ter pueden procesar decenas de miles de filas; estos
     * límites se amplían solo para ellas y no de forma global.
     */
    private function ampliarMemoria(): void
    {
        ini_set('memory_limit', '3072M');
        ini_set('max_execution_time', '300');
    }
}
