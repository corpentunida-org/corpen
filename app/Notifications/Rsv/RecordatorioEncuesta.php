<?php

namespace App\Notifications\Rsv;

/** Recordatorio de encuesta pendiente (a los días configurados en rsv.encuestas.recordatorios_dias). */
class RecordatorioEncuesta extends EncuestaDisponible
{
    protected function asunto(): string
    {
        return 'Recordatorio: califica tu estadía en ' . $this->nombreInmueble();
    }

    protected function introduccion(): array
    {
        return [
            'Aún no nos has contado cómo te fue en **' . $this->nombreInmueble() . '**' . $this->textoFechas() . '.',
            'Son unas pocas preguntas y nos ayudan a cuidar los apartamentos para todos los asociados.',
        ];
    }

    public function toArray(object $notifiable): array
    {
        return ['tipo' => 'rsv.encuesta.recordatorio'] + parent::toArray($notifiable);
    }
}
