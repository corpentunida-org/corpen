<?php

namespace App\Notifications\Rsv;

use App\Models\Rsv\Resena;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Aviso en la app al asociado: su reseña se publicó o no (con el motivo). Sin correo. */
class ResenaModerada extends Notification
{
    use Queueable;

    public function __construct(public Resena $resena)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $inm = optional($this->resena->inmueble)->name ?? 'el apartamento';
        $aprobada = $this->resena->estado === Resena::APROBADA;
        return [
            'tipo'      => 'rsv.resena.moderada',
            'resena_id' => $this->resena->id,
            'titulo'    => $aprobada ? 'Publicamos tu reseña' : 'Tu reseña no se publicó',
            'mensaje'   => $aprobada
                ? "Tu reseña sobre {$inm} ya la pueden ver los demás asociados. ¡Gracias!"
                : "Tu reseña sobre {$inm} no se publicó" . ($this->resena->motivo_rechazo ? ': ' . $this->resena->motivo_rechazo : '.'),
            'url'       => route('rsv.cliente.portal', ['tab' => 'resenas']),
        ];
    }
}
