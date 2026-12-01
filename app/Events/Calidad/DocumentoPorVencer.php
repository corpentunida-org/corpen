<?php

namespace App\Events\Calidad;

use App\Models\Calidad\Documento;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Un documento vigente alcanzó un hito de vencimiento (calidad:alertas-vencimiento).
 * Se dispara una vez por documento + hito + fecha de vencimiento, cuando el aviso por correo ya salió.
 *
 * $hito: días del hito alcanzado (30, 7, 0…). $diasRestantes: días que faltan hoy (negativo = vencido).
 */
class DocumentoPorVencer
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Documento $documento,
        public int $hito,
        public int $diasRestantes,
        public array $destinatarios = [],
    ) {
    }
}
