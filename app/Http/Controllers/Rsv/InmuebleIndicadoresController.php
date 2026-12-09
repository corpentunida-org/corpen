<?php

namespace App\Http\Controllers\Rsv;

use App\Http\Controllers\Controller;
use App\Services\Rsv\RsvIndicadoresInmuebles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET JSON: indicadores de reservas por inmueble para el filtro de Propiedades → Indicadores (sin recargar). */
class InmuebleIndicadoresController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'rango'    => 'nullable|in:' . implode(',', array_keys(RsvIndicadoresInmuebles::RANGOS)),
            'desde'    => 'nullable|date',
            'hasta'    => 'nullable|date',
            'base'     => 'nullable|in:creacion,estadia',
            'inmueble' => 'nullable|integer|exists:rsv_catalogo_inmueble,id',
        ]);
        [$desde, $hasta] = RsvIndicadoresInmuebles::rango($data['rango'] ?? '30d', $data['desde'] ?? null, $data['hasta'] ?? null);

        return response()->json(RsvIndicadoresInmuebles::calcular(
            $desde, $hasta, $data['base'] ?? 'creacion', isset($data['inmueble']) ? (int) $data['inmueble'] : null
        ));
    }
}
