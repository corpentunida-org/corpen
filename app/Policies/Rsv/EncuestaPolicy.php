<?php

namespace App\Policies\Rsv;

use App\Models\Rsv\Encuesta;
use App\Models\User;

/** Encuesta de satisfacción: solo el titular la ve y la responde, una vez, después del check-out. */
class EncuestaPolicy
{
    public function ver(User $user, Encuesta $encuesta): bool
    {
        return (int) $encuesta->id_user === (int) $user->id;
    }

    public function responder(User $user, Encuesta $encuesta): bool
    {
        if (!$this->ver($user, $encuesta) || !$encuesta->estaAbierta()) {
            return false;
        }
        // Defensa extra: la salida debe haber pasado (la encuesta solo se crea después, pero se revalida)
        $fin = optional($encuesta->reserva)->fecha_fin;
        return $fin && \Illuminate\Support\Carbon::parse($fin)->lt(today());
    }
}
