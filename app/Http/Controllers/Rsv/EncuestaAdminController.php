<?php

namespace App\Http\Controllers\Rsv;

use App\Http\Controllers\Controller;
use App\Models\Rsv\Novedad;
use App\Models\Rsv\Resena;
use App\Services\Rsv\ResenaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Panel admin · Encuestas: moderación de reseñas y seguimiento de novedades (JSON para el panel).
 * Permisos: RsvAutorizacion (rsv.resenas.* → rsv.resenas.moderar; rsv.novedades.* → rsv.novedades.gestionar).
 */
class EncuestaAdminController extends Controller
{
    public function __construct(private ResenaService $resenas)
    {
    }

    public function aprobar(Request $request, Resena $resena): JsonResponse
    {
        $this->resenas->aprobar($resena, $request->user());
        return $this->okResena($resena, 'Reseña aprobada y publicada.');
    }

    public function rechazar(Request $request, Resena $resena): JsonResponse
    {
        $data = $request->validate(['motivo' => ['required', 'string', 'min:5', 'max:500']],
            ['motivo.required' => 'Escribe el motivo del rechazo (lo verá el asociado).', 'motivo.min' => 'El motivo es muy corto.']);
        $this->resenas->rechazar($resena, $request->user(), $data['motivo']);
        return $this->okResena($resena, 'Reseña rechazada.');
    }

    public function responder(Request $request, Resena $resena): JsonResponse
    {
        $data = $request->validate(['respuesta' => ['nullable', 'string', 'max:1000']]);
        $this->resenas->responder($resena, $request->user(), $data['respuesta'] ?? null);
        return $this->okResena($resena, ($data['respuesta'] ?? '') !== '' ? 'Respuesta publicada.' : 'Respuesta quitada.');
    }

    public function novedadEstado(Request $request, Novedad $novedad): JsonResponse
    {
        $data = $request->validate([
            'estado'      => ['required', 'in:' . implode(',', array_keys(Novedad::ESTADOS))],
            'nota_cierre' => ['nullable', 'required_if:estado,' . Novedad::RESUELTA, 'string', 'max:2000'],
        ], ['nota_cierre.required_if' => 'Para cerrarla, cuenta cómo se resolvió.']);

        $resuelta = $data['estado'] === Novedad::RESUELTA;
        $novedad->forceFill([
            'estado'       => $data['estado'],
            'atendida_por' => $request->user()->id,
            'nota_cierre'  => $data['nota_cierre'] ?? $novedad->nota_cierre,
            'resuelta_at'  => $resuelta ? ($novedad->resuelta_at ?? now()) : null,
        ])->save();

        return response()->json(['ok' => true, 'message' => 'Novedad actualizada: ' . Novedad::ESTADOS[$novedad->estado] . '.',
            'estado' => $novedad->estado, 'estado_txt' => Novedad::ESTADOS[$novedad->estado]]);
    }

    private function okResena(Resena $r, string $msg): JsonResponse
    {
        $r->refresh();
        return response()->json([
            'ok' => true, 'message' => $msg,
            'estado' => $r->estado, 'motivo' => $r->motivo_rechazo, 'respuesta' => $r->respuesta_admin,
            'promedio' => optional($r->inmueble)->calificacion_promedio, 'total' => optional($r->inmueble)->total_resenas,
        ]);
    }
}
