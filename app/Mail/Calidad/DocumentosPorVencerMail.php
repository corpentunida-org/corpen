<?php

namespace App\Mail\Calidad;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

/**
 * Resumen diario de documentos de Calidad que alcanzaron un hito de vencimiento.
 * $avisos: colección de ['documento' => Documento, 'hito' => int, 'dias' => int].
 */
class DocumentosPorVencerMail extends Mailable
{
    public function __construct(public User $usuario, public Collection $avisos)
    {
    }

    public function envelope(): Envelope
    {
        $vencidos = $this->avisos->where('dias', '<=', 0)->count();
        $total = $this->avisos->count();
        $asunto = $vencidos > 0
            ? "Calidad: {$vencidos} documento(s) vencido(s) o que vencen hoy" . ($total > $vencidos ? ' y ' . ($total - $vencidos) . ' por vencer' : '')
            : "Calidad: {$total} documento(s) por vencer";

        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: $asunto,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.calidad.documentos-por-vencer');
    }
}
