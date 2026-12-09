<?php

namespace App\Http\Controllers\Rsv;

use App\Http\Controllers\Controller;
use App\Models\Rsv\SoporteSolicitud;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Panel RSV → Soportes → Bandeja: los agentes cierran las solicitudes de WhatsApp o ticket con una
 * observación y un soporte (archivo). El ticket del módulo Soportes sigue su propio flujo.
 * Permiso: rsv.soportes.responder (RsvAutorizacion, prefijo rsv.soporte-solicitudes.).
 */
class SoporteSolicitudController extends Controller
{
    public function cerrar(Request $request, SoporteSolicitud $solicitud): JsonResponse
    {
        $data = $request->validate([
            'observacion_cierre' => 'required|string|min:5|max:2000',
            'adjunto_cierre'     => 'required|file|mimes:pdf,jpeg,jpg,png,webp|max:10240',
        ], [
            'observacion_cierre.required' => 'Escribe la observación del cierre.',
            'observacion_cierre.min'      => 'La observación es muy corta.',
            'adjunto_cierre.required'     => 'Adjunta el soporte del cierre (captura de la conversación, PDF, etc.).',
            'adjunto_cierre.mimes'        => 'El soporte debe ser PDF, JPG, PNG o WEBP.',
            'adjunto_cierre.max'          => 'El soporte no puede pesar más de 10 MB.',
        ]);

        if ($solicitud->estaCerrada()) {
            return response()->json(['success' => false, 'message' => 'Esta solicitud ya fue cerrada por ' . (optional($solicitud->cerradaPor)->name ?? 'otro agente') . '.'], 409);
        }

        try {
            $disco = SoporteSolicitud::discoAdjuntos();
            $ruta  = $request->file('adjunto_cierre')->store('rsv/soporte_cierres', $disco);
            if (!$ruta) {
                throw new \RuntimeException('no se guardó el archivo');
            }
        } catch (\Throwable $e) {
            Log::error('Rsv bandeja: no se pudo guardar el soporte del cierre · ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'No se pudo guardar el soporte. Intenta de nuevo.'], 500);
        }

        $solicitud->update([
            'estado'             => SoporteSolicitud::CERRADA,
            'cerrada_at'         => now(),
            'cerrada_por'        => Auth::id(),
            'observacion_cierre' => trim($data['observacion_cierre']),
            'adjunto_cierre'     => $disco . ':' . $ruta,
        ]);

        return response()->json(['success' => true, 'message' => 'Solicitud #' . $solicitud->id . ' cerrada.']);
    }

    /**
     * Responder al asociado desde la Bandeja: el mensaje queda en el chat de su reserva (rsv_mensajes,
     * a nombre del agente) y se le avisa por correo. La solicitud sigue pendiente hasta que se cierre.
     */
    public function responder(Request $request, SoporteSolicitud $solicitud): JsonResponse
    {
        $data = $request->validate([
            'respuesta' => 'required|string|min:2|max:1000',
        ], [
            'respuesta.required' => 'Escribe la respuesta para el asociado.',
            'respuesta.max'      => 'La respuesta no puede superar 1000 caracteres.',
        ]);

        $reserva = $solicitud->reserva;
        if (!$reserva) {
            return response()->json(['success' => false, 'message' => 'Esta solicitud no tiene reserva: responde por el ticket en el módulo Soportes o por WhatsApp.'], 422);
        }

        $mensaje = \Illuminate\Support\Facades\DB::transaction(function () use ($reserva, $data) {
            // Lo anterior del asociado queda atendido (igual que al responder desde Sin Responder)
            \App\Models\Rsv\Mensaje::where('id_rsv_reservas', $reserva->id)->whereNull('leido_en')->update(['leido_en' => now()]);
            return \App\Models\Rsv\Mensaje::create([
                'id_rsv_reservas'   => $reserva->id,
                'id_user_remitente' => Auth::id(),
                'contenido'         => trim($data['respuesta']),
                'tipo_mensaje'      => 'texto',
                'leido_en'          => now(),
            ]);
        });

        \App\Services\Rsv\RsvSoporteAsociado::notificarRespuesta($reserva, $mensaje);

        return response()->json([
            'success' => true,
            'message' => 'Respuesta enviada a ' . (optional($reserva->user)->name ?? 'el asociado') . ' (chat de la reserva ' . $reserva->codigo_reserva . ' y correo).',
        ]);
    }

    /** Descarga / vista del soporte del cierre (S3 privado o disco public). */
    public function adjunto(SoporteSolicitud $solicitud)
    {
        $valor = (string) $solicitud->adjunto_cierre;
        if ($valor === '' || !str_contains($valor, ':')) {
            abort(404);
        }
        [$disco, $ruta] = explode(':', $valor, 2);
        if (!in_array($disco, ['s3', 'public'], true) || !Storage::disk($disco)->exists($ruta)) {
            abort(404);
        }
        if ($disco === 's3') {
            return redirect()->away(Storage::disk('s3')->temporaryUrl($ruta, now()->addMinutes(10)));
        }
        return Storage::disk($disco)->response($ruta);
    }
}
