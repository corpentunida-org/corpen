<?php

namespace App\Http\Controllers\Contabilidad;

use App\Http\Controllers\Controller;
use App\Models\Contabilidad\ConCuentaBancaria;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConCuentaBancariaController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'periodo' => ['nullable', 'date_format:Y-m'],
        ]);
        $periodo = $validated['periodo'] ?? now()->format('Y-m');
        $inicioPeriodo = Carbon::createFromFormat('!Y-m', $periodo);
        $finPeriodo = $inicioPeriodo->copy()->addMonth();

        $cuentas = ConCuentaBancaria::all();
        $transaccionesConRecibo = DB::table('rec_imputaciones_contables')
            ->select('id_transaccion')
            ->where('estado_conciliacion', '<>', 'Anulado')
            ->groupBy('id_transaccion');

        $resumenesPorCuenta = DB::table('con_extractos_transacciones as extractos')
            ->leftJoinSub($transaccionesConRecibo, 'recibos', function ($join) {
                $join->on('recibos.id_transaccion', '=', 'extractos.id_transaccion');
            })
            ->where('extractos.fecha_movimiento', '>=', $inicioPeriodo)
            ->where('extractos.fecha_movimiento', '<', $finPeriodo)
            ->groupBy('extractos.id_con_cuentas_bancaria')
            ->select('extractos.id_con_cuentas_bancaria')
            ->selectRaw('COUNT(*) as total_extractos')
            ->selectRaw('COALESCE(SUM(extractos.valor_ingreso), 0) as valor_extractos')
            ->selectRaw("
                SUM(CASE
                    WHEN extractos.estado_conciliacion IN ('Conciliado_Auto', 'Conciliado_Manual')
                    THEN 1 ELSE 0
                END) as total_identificados
            ")
            ->selectRaw("
                COALESCE(SUM(CASE
                    WHEN extractos.estado_conciliacion IN ('Conciliado_Auto', 'Conciliado_Manual')
                    THEN extractos.valor_ingreso ELSE 0
                END), 0) as valor_identificados
            ")
            ->selectRaw('SUM(CASE WHEN recibos.id_transaccion IS NOT NULL THEN 1 ELSE 0 END) as total_con_recibo')
            ->selectRaw("
                COALESCE(SUM(CASE
                    WHEN recibos.id_transaccion IS NOT NULL THEN extractos.valor_ingreso ELSE 0
                END), 0) as valor_con_recibo
            ")
            ->get()
            ->keyBy('id_con_cuentas_bancaria');

        return view('contabilidad.cuentas.index', compact('cuentas', 'periodo', 'resumenesPorCuenta'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'banco'         => 'required|string',
            'numero_cuenta' => 'required|string|max:200|unique:con_cuentas_bancarias,numero_cuenta,' . ($conCuentaBancaria->id ?? ''),
            'tipo_cuenta'   => 'required|string|max:45',
            'num_siasoft'   => 'required|integer',
            'estado'        => 'required|string|max:45', // Campo nuevo agregado
            'convenios'     => 'nullable|string|max:45',
            'id_user'       => 'required|integer',
        ]);

        ConCuentaBancaria::create($validated);

        // Redireccionamos a la lista con un mensaje de éxito
        return redirect()->route('contabilidad.cuentas-bancarias.index')
                         ->with('success', '¡Cuenta bancaria creada con éxito!');
    }

    public function update(Request $request, ConCuentaBancaria $conCuentaBancaria)
    {
        $validated = $request->validate([
            'banco'         => 'sometimes|string',
            'numero_cuenta' => 'required|string|max:200|unique:con_cuentas_bancarias,numero_cuenta,' . ($conCuentaBancaria->id ?? ''),
            'tipo_cuenta'   => 'sometimes|string|max:45',
            'num_siasoft'   => 'sometimes|integer',
            'estado'        => 'sometimes|string|max:45', // Campo nuevo agregado
            'convenios'     => 'nullable|string|max:45',
            'id_user'       => 'sometimes|integer',
        ]);

        $conCuentaBancaria->update($validated);

        return redirect()->route('contabilidad.cuentas-bancarias.index')
                         ->with('success', 'Cuenta actualizada correctamente.');
    }

    public function destroy(ConCuentaBancaria $conCuentaBancaria)
    {
        $conCuentaBancaria->delete();

        return redirect()->route('contabilidad.cuentas-bancarias.index')
                         ->with('success', 'Cuenta eliminada.');
    }
}