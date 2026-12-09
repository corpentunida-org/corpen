<?php

namespace App\Notifications\Rsv;

use App\Models\Rsv\Encuesta;
use App\Services\Rsv\EncuestaService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso al titular de que ya puede calificar su estadía. Correo (enlace firmado que vence con
 * la encuesta) + notificación en la app. Se envía SIN cola: lo dispara el comando diario.
 */
class EncuestaDisponible extends Notification
{
    use Queueable;

    /** true: solo canal app (se usa como respaldo cuando el correo falla). */
    public bool $soloApp = false;

    public function __construct(public Encuesta $encuesta, public string $urlFirmada)
    {
    }

    public function via(object $notifiable): array
    {
        return ($this->soloApp || empty($notifiable->email)) ? ['database'] : ['mail', 'database'];
    }

    protected function asunto(): string
    {
        return '¿Cómo te fue en ' . $this->nombreInmueble() . '? Califica tu estadía';
    }

    protected function introduccion(): array
    {
        return [
            'Esperamos que hayas disfrutado tu estadía en **' . $this->nombreInmueble() . '**'
                . $this->textoFechas() . '.',
            'Tu opinión nos ayuda a mantener los apartamentos en buen estado y a mejorar el servicio para todos los asociados. Te toma unos 2 minutos.',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $msg = (new MailMessage)
            ->subject($this->asunto())
            ->greeting('Hola, ' . EncuestaService::primerNombre($notifiable) . ':');
        foreach ($this->introduccion() as $linea) {
            $msg->line($linea);
        }
        return $msg
            ->action('Calificar mi estadía', $this->urlFirmada)
            ->line('Tienes hasta el **' . optional($this->encuesta->vence_at)->format('d/m/Y') . '** para responder. También la encuentras en la aplicación, en Reservas → Portal Asociado → Reseñas.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'tipo'        => 'rsv.encuesta',
            'encuesta_id' => $this->encuesta->id,
            'reserva'     => optional($this->encuesta->reserva)->codigo_reserva,
            'titulo'      => $this->asunto(),
            'mensaje'     => 'Califica tu estadía en ' . $this->nombreInmueble() . $this->textoFechas() . '.',
            'url'         => route('rsv.cliente.portal', ['tab' => 'resenas']),
            'vence_at'    => optional($this->encuesta->vence_at)->toDateTimeString(),
        ];
    }

    protected function nombreInmueble(): string
    {
        return optional($this->encuesta->inmueble)->name ?? 'el apartamento';
    }

    protected function textoFechas(): string
    {
        $r = $this->encuesta->reserva;
        if (!$r || !$r->fecha_inicio || !$r->fecha_fin) {
            return '';
        }
        return ' (del ' . \Carbon\Carbon::parse($r->fecha_inicio)->format('d/m') . ' al ' . \Carbon\Carbon::parse($r->fecha_fin)->format('d/m/Y') . ')';
    }
}
