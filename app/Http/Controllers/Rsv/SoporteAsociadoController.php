<?php

namespace App\Http\Controllers\Rsv;

use App\Http\Controllers\Controller;
use App\Models\Rsv\Reserva;
use App\Services\Rsv\RsvAcceso;
use App\Services\Rsv\RsvSoporteAsociado;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Soporte dentro de la reserva (Portal Asociado): si hay agente en línea se habilita el chat;
 * si no, se le ofrece al asociado crear un ticket en la plataforma Soportes.
 */
class SoporteAsociadoController extends Controller
{
    /** GET: ¿hay algún agente de soporte RSV en línea? (el portal lo consulta al abrir la pestaña) */
    public function estado(Request $request): JsonResponse
    {
        $n = RsvSoporteAsociado::agentesEnLinea(Auth::id())->count();

        return response()->json([
            'en_linea'   => $n > 0,
            'agentes'    => $n,
            'canal'      => $n > 0 ? 'plataforma' : null,
            'en_horario' => \App\Services\Rsv\HorarioSoporte::enHorario(),
            'horario'    => \App\Services\Rsv\HorarioSoporte::texto(),
        ]);
    }

    /** POST: crea un ticket en scp_soportes asociado a la reserva del titular. */
    public function crearTicket(Request $request): JsonResponse
    {
        $data = $request->validate([
            // Opcional: desde la pestaña Soporte del portal puede ser una consulta general sin reserva
            'id_rsv_reservas' => 'nullable|integer|exists:rsv_reservas,id',
            'id_rsv_soporte_motivo' => 'nullable|integer|exists:rsv_soporte_motivos,id',
            'descripcion'     => 'required|string|min:10|max:2000',
            'adjunto'         => 'nullable|file|mimes:pdf,jpeg,jpg,png|max:10240',
        ], [
            'descripcion.required' => 'Describe el problema.',
            'descripcion.min'      => 'Cuéntanos un poco más (mínimo 10 caracteres).',
            'adjunto.mimes'        => 'El adjunto debe ser PDF, JPG o PNG.',
            'adjunto.max'          => 'El adjunto no puede pesar más de 10 MB.',
        ]);

        $reserva = !empty($data['id_rsv_reservas']) ? Reserva::findOrFail($data['id_rsv_reservas']) : null;
        if ($reserva && !RsvAcceso::esTitular($reserva)) {
            return RsvAcceso::denegado('Solo puedes crear tickets de tus reservas.');
        }

        $motivo = !empty($data['id_rsv_soporte_motivo']) ? \App\Models\Rsv\SoporteMotivo::find($data['id_rsv_soporte_motivo']) : null;
        $descripcion = ($motivo ? 'Motivo: ' . $motivo->nombre . "\n" : '') . $data['descripcion'];

        try {
            $ticket = RsvSoporteAsociado::crearTicket($reserva, Auth::user(), $descripcion, $request->file('adjunto'));
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('RSV ticket: error al crear', ['reserva' => $reserva?->id, 'err' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'No se pudo crear el ticket. Intenta de nuevo.'], 500);
        }

        RsvSoporteAsociado::registrarSolicitud([
            'id_rsv_reservas'       => $reserva?->id,
            'id_user'               => Auth::id(),
            'id_rsv_soporte_motivo' => $motivo?->id,
            'canal'                 => 'ticket',
            'detalle'               => \Illuminate\Support\Str::limit(trim($data['descripcion']), 495),
            'id_scp_soporte'        => $ticket->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ticket #' . $ticket->id . ' creado. Nuestro equipo lo atenderá y te contactará.',
            'ticket'  => ['id' => $ticket->id, 'estado' => 'Sin asignar'],
        ], 201);
    }

    /**
     * POST: el asociado eligió agente + motivo → se registra la solicitud y se devuelve el enlace
     * de WhatsApp con el mensaje prellenado. Solo en horario de atención; fuera de horario, ticket.
     */
    public function whatsapp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_rsv_reservas'       => 'required|integer|exists:rsv_reservas,id',
            'agente'                => 'required|integer|min:0|max:20',
            'id_rsv_soporte_motivo' => 'required|integer|exists:rsv_soporte_motivos,id',
            'detalle'               => 'nullable|string|max:500',
        ], [
            'id_rsv_soporte_motivo.required' => 'Elige el motivo de tu solicitud.',
            'detalle.max'                    => 'El detalle no puede superar 500 caracteres.',
        ]);

        $reserva = Reserva::with(['inmueble', 'user'])->findOrFail($data['id_rsv_reservas']);
        if (!RsvAcceso::esTitular($reserva)) {
            return RsvAcceso::denegado('Solo puedes pedir soporte de tus reservas.');
        }
        if (!\App\Services\Rsv\HorarioSoporte::enHorario()) {
            return response()->json([
                'success'      => false,
                'fuera_horario' => true,
                'message'      => 'La atención por WhatsApp es ' . \App\Services\Rsv\HorarioSoporte::texto() . '. Puedes crear un ticket y te contactaremos.',
            ], 409);
        }

        $agentes = $reserva->inmueble ? $reserva->inmueble->agentesWhatsapp() : [];
        $agente  = $agentes[(int) $data['agente']] ?? null;
        if (!$agente) {
            return response()->json(['success' => false, 'message' => 'Ese agente ya no está disponible. Recarga la página.'], 422);
        }

        $motivo = \App\Models\Rsv\SoporteMotivo::find($data['id_rsv_soporte_motivo']);
        RsvSoporteAsociado::registrarSolicitud([
            'id_rsv_reservas'       => $reserva->id,
            'id_user'               => Auth::id(),
            'id_rsv_soporte_motivo' => $motivo->id,
            'canal'                 => 'whatsapp',
            'detalle'               => $data['detalle'] ?? null,
            'agente_nombre'         => \Illuminate\Support\Str::limit($agente['nombre'], 57),
            'agente_numero'         => $agente['numero'],
            'agente_user_id'        => $agente['user_id'] ?? null,
        ]);

        $texto = RsvSoporteAsociado::textoWhatsapp($reserva, $motivo->nombre, $data['detalle'] ?? null);
        return response()->json([
            'success' => true,
            'url'     => 'https://wa.me/' . $agente['numero'] . '?text=' . rawurlencode($texto),
        ]);
    }
}
