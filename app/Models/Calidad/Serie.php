<?php

namespace App\Models\Calidad;

use App\Models\Correspondencia\Trd;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Serie / subserie documental (alineada con las Tablas de Retención Documental). Una subserie
 * tiene parent_id. Puede enlazarse opcionalmente a la TRD de Correspondencia (corr_trd).
 */
class Serie extends Model
{
    protected $table = 'cal_series';

    protected $fillable = ['nombre', 'codigo', 'parent_id', 'retencion_anios', 'corr_trd_id', 'activo'];

    protected $casts = [
        'activo'          => 'boolean',
        'retencion_anios' => 'integer',
    ];

    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function subseries(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('nombre');
    }

    public function trd(): BelongsTo
    {
        return $this->belongsTo(Trd::class, 'corr_trd_id', 'id_trd');
    }

    public function scopeActivas(Builder $q): Builder
    {
        return $q->where('activo', true)->orderBy('codigo');
    }

    /** "Serie / Subserie" para mostrar en listas. */
    public function getNombreCompletoAttribute(): string
    {
        return $this->padre ? $this->padre->nombre . ' / ' . $this->nombre : $this->nombre;
    }
}
