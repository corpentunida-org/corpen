<?php

namespace App\Http\Requests\Rsv\Concerns;

/**
 * Agentes de WhatsApp del inmueble (crear / editar / edición rápida).
 * El formulario envía whatsapp_agentes[i][nombre|numero] y la marca whatsapp_agentes_enviado=1;
 * sin la marca no se toca la lista (otros formularios del inmueble no la envían).
 */
trait AgentesWhatsappInmueble
{
    protected function normalizarAgentesWhatsapp(): void
    {
        if (!$this->has('whatsapp_agentes_enviado')) {
            return;
        }
        $filas = [];
        foreach ((array) $this->input('whatsapp_agentes', []) as $a) {
            $nombre = trim((string) ($a['nombre'] ?? ''));
            $numero = preg_replace('/\D+/', '', (string) ($a['numero'] ?? ''));
            if ($nombre === '' && $numero === '') {
                continue; // fila vacía
            }
            $filas[] = ['nombre' => $nombre, 'numero' => $numero, 'user_id' => !empty($a['user_id']) ? (int) $a['user_id'] : null];
        }
        $this->merge(['whatsapp_agentes' => $filas ?: null]);
    }

    protected function reglasAgentesWhatsapp(): array
    {
        return [
            'whatsapp_agentes'          => ['sometimes', 'nullable', 'array', 'max:10'],
            'whatsapp_agentes.*.nombre' => ['required', 'string', 'max:60'],
            'whatsapp_agentes.*.numero' => ['required', 'digits_between:10,15'],
            // Usuario de la plataforma que atiende ese WhatsApp (ve sus pendientes en la bandeja)
            'whatsapp_agentes.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }

    protected function mensajesAgentesWhatsapp(): array
    {
        return [
            'whatsapp_agentes.max'                     => 'Máximo 10 agentes de WhatsApp por inmueble.',
            'whatsapp_agentes.*.nombre.required'       => 'Cada agente de WhatsApp necesita un nombre.',
            'whatsapp_agentes.*.numero.required'       => 'Cada agente de WhatsApp necesita un número.',
            'whatsapp_agentes.*.numero.digits_between' => 'El WhatsApp debe tener el indicativo y el número (10 a 15 dígitos), p. ej. 573001234567.',
        ];
    }
}
