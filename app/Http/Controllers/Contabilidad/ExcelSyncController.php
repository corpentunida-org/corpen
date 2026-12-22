<?php

namespace App\Http\Controllers\Contabilidad;

use App\Http\Controllers\Controller;
use App\Exports\TransaccionesExport;
use App\Imports\Contabilidad\TransaccionesPreviewImport;
use App\Models\Contabilidad\ConExtractoTransaccion;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class ExcelSyncController extends Controller
{
    public function index()
    {
        return view('contabilidad.extractos.sincronizar');
    }

    public function descargarExcel()
    {
        return Excel::download(new TransaccionesExport, 'Data_Transacciones.xlsx');
    }

    /**
     * Ruta de escape del flujo de sincronización: si recargan la página (F5) o expira el flujo
     * de previsualización, redirige al index con un mensaje amable. Antes vivía como closure en
     * routes/web.php, lo que impedía usar `route:cache` (Laravel no puede serializar closures).
     */
    public function expirado()
    {
        return redirect()->route('contabilidad.sincronizar.index')
            ->withErrors('La página de previsualización expiró o fue recargada. Por favor, selecciona y sube el archivo de nuevo.');
    }

    /**
     * PASO 1: Lee el Excel masivo y lo envía a la vista para previsualización interactiva.
     */
    public function subirExcel(Request $request) 
    {
        // Forzamos al servidor a otorgar recursos máximos para procesar los 100k visuales
        ini_set('memory_limit', '2048M');
        set_time_limit(600); // 10 minutos de procesamiento máximo

        $request->validate([
            'archivo_excel' => 'required|mimes:xlsx,xls|max:61440' // Hasta 60MB
        ]);

        $archivo = $request->file('archivo_excel');

        try {
            $import = new TransaccionesPreviewImport;
            Excel::import($import, $archivo);
            $registrosPrevia = $import->records;

            $hashesExistentes = [];
            $hashesPendientes = [];

            foreach ($registrosPrevia as $registro) {
                $hashesPendientes[$registro['hash_transaccion']] = true;

                if (count($hashesPendientes) === 20000) {
                    $hashesExistentes += $this->buscarHashesEnBase(array_keys($hashesPendientes));
                    $hashesPendientes = [];
                }
            }

            if ($hashesPendientes !== []) {
                $hashesExistentes += $this->buscarHashesEnBase(array_keys($hashesPendientes));
            }

            foreach ($registrosPrevia as &$registro) {
                if (isset($hashesExistentes[$registro['hash_transaccion']])) {
                    $registro['es_duplicado'] = true;
                }
            }
            unset($registro);

            $hashesExistentes = array_keys($hashesExistentes);
        } catch (\Exception $e) {
            Log::error("Error leyendo Excel Sync Masivo: " . $e->getMessage());
            return redirect()->route('contabilidad.sincronizar.index')
                ->withErrors('Error al leer el archivo Excel: ' . $e->getMessage());
        }

        return view('contabilidad.extractos.sincronizar', compact('registrosPrevia', 'hashesExistentes'));
    }

    public function validarHashes(Request $request)
    {
        $validated = $request->validate([
            'hashes' => 'required|array|max:500',
            'hashes.*' => 'required|string|max:255',
        ]);

        return response()->json([
            'hashes' => $this->buscarHashesEnBase(array_unique($validated['hashes'])),
        ]);
    }

    private function buscarHashesEnBase(array $hashes): array
    {
        return ConExtractoTransaccion::query()
            ->whereIn('hash_transaccion', $hashes)
            ->pluck('hash_transaccion')
            ->mapWithKeys(fn ($hash) => [$hash => true])
            ->all();
    }

    /**
     * PASO 2: Toma la colección JSON modificada desde la vista y ejecuta el Upsert en BD.
     */
    public function confirmarSincronizacion(Request $request)
    {
        // Ampliamos límites para procesar el gigantesco string JSON enviado desde el cliente
        ini_set('memory_limit', '2048M');
        set_time_limit(600);

        $datos = json_decode($request->registros_json, true);
        
        if (empty($datos)) {
            return redirect()->route('contabilidad.sincronizar.index')
                ->withErrors('No se recibieron datos en el lote de sincronización.');
        }

        try {
            $guardarLote = static function (array $lote): void {
                if ($lote === []) {
                    return;
                }

                ConExtractoTransaccion::upsert($lote, ['id_transaccion'], [
                    'fecha_movimiento', 'referencia_cedula', 'valor_ingreso',
                    'referencia_oficina', 'id_con_cuentas_bancaria',
                    'estado_conciliacion', 'hash_transaccion', 'updated_at',
                ]);
            };

            DB::transaction(function () use (&$datos, $guardarLote) {
                $lote = [];

                foreach ($datos as $index => $item) {
                    $timestamp = now();
                    $lote[] = [
                        'id_transaccion' => $item['id_transaccion'],
                        'fecha_movimiento' => Carbon::parse($item['fecha_movimiento'])->format('Y-m-d H:i:s'),
                        'referencia_cedula' => $item['referencia_cedula'],
                        'valor_ingreso' => $item['valor_ingreso'],
                        'referencia_oficina' => $item['referencia_oficina'],
                        'id_con_cuentas_bancaria' => $item['id_con_cuentas_bancaria'],
                        'estado_conciliacion' => $item['estado_conciliacion'],
                        'hash_transaccion' => $item['hash_transaccion'],
                        'updated_at' => $timestamp,
                        'created_at' => $timestamp,
                    ];

                    unset($datos[$index]);

                    if (count($lote) === 1000) {
                        $guardarLote($lote);
                        $lote = [];
                    }
                }

                $guardarLote($lote);
            });

            unset($datos);

            return redirect()->route('contabilidad.sincronizar.index')
                ->with('success', 'La sincronización de la base de datos se ha completado correctamente.');

        } catch (\Exception $e) {
            Log::error("Error crítico en el UPSERT de Sincronización: " . $e->getMessage());
            return redirect()->route('contabilidad.sincronizar.index')
                ->withErrors('Fallo en la base de datos al guardar los cambios: ' . $e->getMessage());
        }
    }
}