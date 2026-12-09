<?php

namespace App\Models\Rsv;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Respuesta a una pregunta. pregunta_texto y aspecto son copia del momento en que se respondió. */
class EncuestaRespuesta extends Model
{
    protected $table = 'rsv_encuesta_respuestas';

    protected $fillable = [
        'id_rsv_encuesta', 'id_rsv_encuesta_pregunta', 'pregunta_texto', 'aspecto', 'valor_numerico', 'valor_texto',
    ];

    protected $casts = [
        'valor_numerico' => 'integer',
    ];

    public function encuesta(): BelongsTo
    {
        return $this->belongsTo(Encuesta::class, 'id_rsv_encuesta');
    }

    public function pregunta(): BelongsTo
    {
        return $this->belongsTo(EncuestaPregunta::class, 'id_rsv_encuesta_pregunta');
    }
}
