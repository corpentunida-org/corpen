<?php

namespace App\Models\Calidad;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Aviso de vencimiento ya enviado (documento + hito + fecha avisada). Ver calidad:alertas-vencimiento. */
class AlertaVencimiento extends Model
{
    protected $table = 'cal_alertas_vencimiento';

    public $timestamps = false;

    protected $fillable = ['documento_id', 'hito', 'fecha_vencimiento', 'destinatarios', 'enviado_en'];

    protected $casts = [
        'hito'              => 'integer',
        'fecha_vencimiento' => 'date',
        'destinatarios'     => 'array',
        'enviado_en'        => 'datetime',
    ];

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class, 'documento_id')->withTrashed();
    }
}
