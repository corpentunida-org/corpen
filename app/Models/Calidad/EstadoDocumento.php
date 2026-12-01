<?php

namespace App\Models\Calidad;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Catálogo de estados del documento (Vigente, En revisión, Obsoleto, Anulado…). */
class EstadoDocumento extends Model
{
    public const VIGENTE = 'vigente';

    protected $table = 'cal_estados_documento';

    protected $fillable = ['nombre', 'codigo', 'color', 'es_vigente', 'orden', 'activo'];

    protected $casts = [
        'es_vigente' => 'boolean',
        'activo'     => 'boolean',
        'orden'      => 'integer',
    ];

    public function scopeActivos(Builder $q): Builder
    {
        return $q->where('activo', true)->orderBy('orden');
    }
}
