<?php

namespace App\Models\Rsv;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $table = 'rsv_reviews';

    /**
     * Aspectos que el asociado califica, todos en un mismo envío (valor guardado en tipo_evaluacion
     * => nombre visible). Cada aspecto con estrellas es una fila; el comentario único va en la fila
     * «General», que siempre se crea (con o sin estrellas).
     */
    public const ASPECTOS = [
        'General'            => 'Estadía general',
        'Inmueble'           => 'Inmueble',
        'Limpieza'           => 'Limpieza',
        'Atencion'           => 'Atención',
        'AtencionHospedador' => 'Atención hospedador',
    ];

    /** ¿Es la fila del aspecto general (la que lleva el comentario)? Antiguas: «general» o vacío. */
    public function esGeneral(): bool
    {
        return strcasecmp((string) ($this->tipo_evaluacion ?: 'general'), 'general') === 0;
    }

    /** Nombre visible del aspecto; las reseñas antiguas guardaban «general» en minúscula. */
    public function getAspectoNombreAttribute(): ?string
    {
        $valor = (string) ($this->tipo_evaluacion ?? '');
        if ($valor === '') {
            return null;
        }
        foreach (self::ASPECTOS as $clave => $nombre) {
            if (strcasecmp($clave, $valor) === 0) {
                return $nombre;
            }
        }

        return $valor;
    }

    protected $fillable = [
        'id_rsv_reservas',
        'id_user_autor',
        'id_rsv_tipo_receptor',
        'tipo_evaluacion',
        'puntuacion',
        'comentario',
    ];

    protected $casts = [
        'puntuacion' => 'integer',
    ];

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class, 'id_rsv_reservas');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'id_user_autor');
    }

    public function tipoReceptor(): BelongsTo
    {
        return $this->belongsTo(TipoReceptor::class, 'id_rsv_tipo_receptor');
    }
}
