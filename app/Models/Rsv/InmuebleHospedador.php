<?php

namespace App\Models\Rsv;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Asignación hospedador ↔ inmueble. Vigente = hasta NULL. Un inmueble puede tener varios
 * hospedadores y un hospedador varios inmuebles; al retirar a alguien se cierra la fila (no se
 * borra), así queda el historial de quién estuvo a cargo.
 */
class InmuebleHospedador extends Model
{
    protected $table = 'rsv_inmueble_hospedadores';

    protected $fillable = ['id_rsv_catalogo_inmueble', 'id_user', 'desde', 'hasta', 'asignado_por', 'retirado_por'];

    protected $casts = ['desde' => 'date', 'hasta' => 'date'];

    public function inmueble(): BelongsTo
    {
        return $this->belongsTo(CatalogoInmueble::class, 'id_rsv_catalogo_inmueble');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function scopeVigentes(Builder $q): Builder
    {
        return $q->whereNull('hasta');
    }
}
