<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ContabilidadMantenimiento
{
    public function handle(Request $request, Closure $next)
    {
        $mantenimientoActivo = filter_var(
            Cache::get('contabilidad_mantenimiento_active', false),
            FILTER_VALIDATE_BOOLEAN
        );

        if ($mantenimientoActivo) {
            $rutaPermitida = $request->routeIs(
                'contabilidad.mantenimiento',
                'contabilidad.mantenimiento.toggle'
            );
            $esEcosistemaContable = $request->routeIs('contabilidad.*', 'recaudo.*');

            if (!$rutaPermitida && $esEcosistemaContable) {
                return redirect()->route('contabilidad.mantenimiento');
            }
        }

        return $next($request);
    }
}