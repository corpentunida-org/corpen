<?php

namespace App\Models\Rsv;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Encuesta de satisfacción de una reserva (una por reserva, la responde el titular). */
class Encuesta extends Model
{
    protected $table = 'rsv_encuestas';

    public const PENDIENTE  = 'pendiente';
    public const RESPONDIDA = 'respondida';
    public const VENCIDA    = 'vencida';

    protected $fillable = [
        'id_rsv_reservas', 'id_user', 'id_rsv_catalogo_inmueble', 'version', 'estado',
        'enviada_at', 'recordatorios_enviados', 'ultimo_recordatorio_at', 'respondida_at', 'vence_at',
        'calificacion_general', 'nps', 'con_danos',
    ];

    protected $casts = [
        'version'                => 'integer',
        'enviada_at'             => 'datetime',
        'recordatorios_enviados' => 'integer',
        'ultimo_recordatorio_at' => 'datetime',
        'respondida_at'          => 'datetime',
        'vence_at'               => 'datetime',
        'calificacion_general'   => 'integer',
        'nps'                    => 'integer',
        'con_danos'              => 'boolean',
    ];

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class, 'id_rsv_reservas');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function inmueble(): BelongsTo
    {
        return $this->belongsTo(CatalogoInmueble::class, 'id_rsv_catalogo_inmueble');
    }

    public function respuestas(): HasMany
    {
        return $this->hasMany(EncuestaRespuesta::class, 'id_rsv_encuesta');
    }

    public function resena(): HasOne
    {
        return $this->hasOne(Resena::class, 'id_rsv_encuesta');
    }

    public function novedades(): HasMany
    {
        return $this->hasMany(Novedad::class, 'id_rsv_encuesta');
    }

    /** Preguntas de la versión con la que se envió esta encuesta. */
    public function preguntas()
    {
        return EncuestaPregunta::deVersion($this->version)->get();
    }

    public function scopePendientes(Builder $q): Builder
    {
        return $q->where('estado', self::PENDIENTE);
    }

    /** ¿Se puede responder ahora? (pendiente y sin vencer) */
    public function estaAbierta(): bool
    {
        return $this->estado === self::PENDIENTE && (!$this->vence_at || $this->vence_at->isFuture());
    }
}
