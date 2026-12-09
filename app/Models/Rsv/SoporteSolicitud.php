<?php

namespace App\Models\Rsv;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Solicitud de soporte del portal por WhatsApp o ticket. Trazabilidad completa: quién la pidió,
 * motivo, agente al que llegó y el cierre (quién, cuándo, observación y soporte adjunto).
 */
class SoporteSolicitud extends Model
{
    public const PENDIENTE = 'pendiente';
    public const CERRADA   = 'cerrada';

    protected $table = 'rsv_soporte_solicitudes';

    protected $fillable = [
        'id_rsv_reservas', 'id_user', 'id_rsv_soporte_motivo', 'canal', 'estado', 'detalle',
        'agente_nombre', 'agente_numero', 'agente_user_id', 'id_scp_soporte',
        'cerrada_at', 'cerrada_por', 'observacion_cierre', 'adjunto_cierre',
    ];

    protected $casts = ['cerrada_at' => 'datetime'];

    public function motivo(): BelongsTo
    {
        return $this->belongsTo(SoporteMotivo::class, 'id_rsv_soporte_motivo');
    }

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class, 'id_rsv_reservas');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'id_user');
    }

    public function agenteUser(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'agente_user_id');
    }

    public function cerradaPor(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'cerrada_por');
    }

    public function estaCerrada(): bool
    {
        return $this->estado === self::CERRADA;
    }

    /** Disco del soporte del cierre: S3 con bucket (producción) o "public" en desarrollo. */
    public static function discoAdjuntos(): string
    {
        return config('filesystems.disks.s3.bucket') ? 's3' : 'public';
    }
}
