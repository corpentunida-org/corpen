<?php

namespace App\Http\Controllers\Rsv;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rsv\ResponderEncuestaRequest;
use App\Models\Rsv\Encuesta;
use App\Services\Rsv\EncuestaService;
use Illuminate\Http\Request;

/**
 * Encuesta de satisfacción del asociado (formulario web).
 *
 * mostrar: destino del enlace del correo, del botón de Mis Reservas y de la pestaña Reseñas.
 * Si trae firma, debe ser válida (no vencida ni alterada); siempre, solo el TITULAR la abre.
 * responder: valida (ResponderEncuestaRequest + EncuestaPolicy) y guarda con EncuestaService.
 */
class EncuestaController extends Controller
{
    public function mostrar(Request $request, Encuesta $encuesta)
    {
        if ($request->has('signature') && !$request->hasValidSignature()) {
            return redirect()->route('rsv.cliente.portal', ['tab' => 'resenas'])
                ->with('error', 'El enlace de la encuesta venció o no es válido.');
        }
        abort_unless($request->user()->can('ver', $encuesta), 403, 'Esta encuesta no es tuya.');

        $encuesta->load(['reserva', 'inmueble', 'respuestas', 'resena', 'novedades']);

        return view('rsv.cliente.encuesta', [
            'encuesta'  => $encuesta,
            'preguntas' => $encuesta->preguntas(),
            'puede'     => $request->user()->can('responder', $encuesta),
        ]);
    }

    /**
     * «Calificar» desde Mis Reservas o Pagos → Reseñas: abre la encuesta de esa reserva (la misma
     * del correo); si aún no existe y la estadía ya terminó, la crea. Solo el titular.
     */
    public function abrir(Request $request, int $reserva, EncuestaService $servicio)
    {
        $res = \App\Models\Rsv\Reserva::with('encuesta')->findOrFail($reserva);
        abort_unless((int) $res->id_user === (int) $request->user()->id, 403, 'Esta reserva no es tuya.');

        if ($res->encuesta) {
            return redirect()->route('rsv.cliente.encuesta.mostrar', $res->encuesta);
        }
        if (!$servicio->esCalificable($res)) {
            return redirect()->route('rsv.cliente.portal', ['tab' => 'mis-reservas', 'reserva_id' => $res->id])
                ->with('error', 'Esta reserva todavía no se puede calificar: se califica después de la salida y si la reserva no fue cancelada.');
        }

        return redirect()->route('rsv.cliente.encuesta.mostrar', $servicio->abrirParaReserva($res));
    }

    /** Ficha pública del inmueble (JSON): promedio, barras por aspecto y reseñas aprobadas paginadas. */
    public function resenasInmueble(Request $request, int $inmueble, \App\Services\Rsv\ResenaService $resenas)
    {
        return response()->json($resenas->ficha($inmueble, max(1, (int) $request->query('page', 1))));
    }

    public function responder(ResponderEncuestaRequest $request, Encuesta $encuesta, EncuestaService $servicio)
    {
        try {
            $servicio->responder($encuesta, $request->validated(), $request->file('fotos', []) ?: []);
        } catch (\RuntimeException $e) {
            return redirect()->route('rsv.cliente.encuesta.mostrar', $encuesta)->with('error', $e->getMessage());
        }

        return redirect()->route('rsv.cliente.encuesta.mostrar', $encuesta)
            ->with('ok', '¡Gracias! Recibimos tu calificación.');
    }
}
