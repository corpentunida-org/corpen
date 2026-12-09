<?php

namespace App\Notifications\Rsv;

use App\Models\Rsv\Encuesta;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Alerta al responsable del inmueble (o a quienes tienen rsv.novedades.gestionar): calificación
 * baja (general o algún aspecto <= umbral) y/o daños reportados. Correo + app, con enlace al
 * panel admin (pestaña Encuestas del inmueble).
 */
class AlertaEncuesta extends Notification
{
    use Queueable;

    /** @param string[] $motivos */
    public function __construct(public Encuesta $encuesta, public array $motivos)
    {
    }

    public function via(object $notifiable): array
    {
        return empty($notifiable->email) ? ['database'] : ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $e = $this->encuesta;
        $msg = (new MailMessage)
            ->subject('Alerta de encuesta · ' . $this->inmueble() . ' · reserva ' . $this->codigo())
            ->greeting('Alerta de satisfacción')
            ->line('El asociado **' . (optional($e->user)->name ?? '—') . '** respondió la encuesta de su estadía en **' . $this->inmueble() . '**' . $this->fechas() . ':');
        foreach ($this->motivos as $m) {
            $msg->line('• ' . $m);
        }
        return $msg->action('Ver la respuesta', $this->url())
            ->line('Si se reportaron daños, quedó una novedad abierta para hacerle seguimiento.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'tipo'        => 'rsv.encuesta.alerta',
            'encuesta_id' => $this->encuesta->id,
            'titulo'      => 'Alerta: ' . $this->inmueble() . ' · reserva ' . $this->codigo(),
            'mensaje'     => implode(' · ', $this->motivos),
            'url'         => $this->url(),
        ];
    }

    private function url(): string
    {
        return route('rsv.admin.dashboard', [
            'inmueble_id' => $this->encuesta->id_rsv_catalogo_inmueble,
            'tab'         => 'encuestas',
            'encuesta'    => $this->encuesta->id,
        ]);
    }

    private function inmueble(): string
    {
        return optional($this->encuesta->inmueble)->name ?? 'inmueble';
    }

    private function codigo(): string
    {
        return (string) (optional($this->encuesta->reserva)->codigo_reserva ?? $this->encuesta->id_rsv_reservas);
    }

    private function fechas(): string
    {
        $r = $this->encuesta->reserva;
        return ($r && $r->fecha_inicio && $r->fecha_fin)
            ? ' (del ' . \Carbon\Carbon::parse($r->fecha_inicio)->format('d/m') . ' al ' . \Carbon\Carbon::parse($r->fecha_fin)->format('d/m/Y') . ')'
            : '';
    }
}
