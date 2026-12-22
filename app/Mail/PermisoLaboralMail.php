<?php

namespace App\Mail;

use App\Models\Sgrh\PermisoSolicitud;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Aviso de permiso laboral. $paso: 'jefe' (por aprobar), 'director' (por firmar como director, ya aprobado por el jefe), 'th' (por aprobar en TH), 'recibida' (constancia al colaborador), 'resuelta', 'cancelada' (aviso a jefe / Talento Humano) o 'aprobada_jefe' (aprobación final, al jefe y al director). */
class PermisoLaboralMail extends Mailable
{
    public function __construct(public PermisoSolicitud $solicitud, public string $paso)
    {
    }

    public function envelope(): Envelope
    {
        $nombre = $this->solicitud->empleado->nombre_completo;
        $asunto = match ($this->paso) {
            'resuelta' => 'Tu permiso laboral fue ' . ($this->solicitud->estado === 'aprobada' ? 'aprobado' : 'rechazado'),
            'th' => "Permiso laboral de {$nombre} pendiente de Talento Humano",
            'director' => "Permiso laboral de {$nombre} pendiente de tu aprobación como director",
            'recibida' => 'Recibimos tu solicitud de permiso laboral #' . $this->solicitud->id,
            'cancelada' => "{$nombre} canceló el permiso laboral #" . $this->solicitud->id,
            'aprobada_jefe' => "Permiso laboral de {$nombre} aprobado por Talento Humano",
            default => "Nueva solicitud de permiso laboral de {$nombre}",
        };

        return new Envelope(from: new Address(config('mail.from.address'), config('mail.from.name')), subject: 'Corpentunida · ' . $asunto);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.sgrh.permiso-laboral');
    }
}
