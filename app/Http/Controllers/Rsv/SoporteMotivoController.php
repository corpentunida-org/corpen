<?php

namespace App\Http\Controllers\Rsv;

use App\Http\Controllers\Controller;
use App\Models\Rsv\SoporteMotivo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Panel RSV → Soportes → Motivos e indicadores: motivos que el asociado elige antes de abrir
 * WhatsApp o crear un ticket. No se eliminan (tienen solicitudes asociadas): se desactivan.
 * Permisos: ver = rsv.panel.acceder · escribir = rsv.config.gestionar (RsvAutorizacion).
 */
class SoporteMotivoController extends Controller
{
    private function validar(Request $request): array
    {
        return $request->validate([
            'nombre' => 'required|string|max:120',
            'ayuda'  => 'nullable|string|max:255',
            'orden'  => 'nullable|integer|min:0|max:9999',
        ], [
            'nombre.required' => 'Escribe el nombre del motivo.',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validar($request);
        $data['orden'] ??= ((int) SoporteMotivo::max('orden')) + 10;
        $m = SoporteMotivo::create($data + ['activo' => true]);
        return response()->json(['success' => true, 'message' => 'Motivo «' . $m->nombre . '» creado.']);
    }

    public function update(Request $request, SoporteMotivo $motivo): JsonResponse
    {
        $data = $this->validar($request);
        $data['orden'] ??= $motivo->orden;
        $motivo->update($data);
        return response()->json(['success' => true, 'message' => 'Motivo actualizado.']);
    }

    public function toggle(SoporteMotivo $motivo): JsonResponse
    {
        $motivo->update(['activo' => !$motivo->activo]);
        return response()->json([
            'success' => true,
            'activo'  => $motivo->activo,
            'message' => $motivo->activo ? 'Motivo activado: el asociado lo verá.' : 'Motivo desactivado: ya no se le muestra al asociado.',
        ]);
    }
}
