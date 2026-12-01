<?php

namespace App\Models\Calidad;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Catálogo de tipos documentales (Acta, Contrato, Manual…). El código entra en el radicado. */
class TipoDocumental extends Model
{
    protected $table = 'cal_tipos_documentales';

    protected $fillable = ['nombre', 'codigo', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function documentos(): HasMany
    {
        return $this->hasMany(Documento::class, 'tipo_documental_id');
    }

    public function scopeActivos(Builder $q): Builder
    {
        return $q->where('activo', true)->orderBy('nombre');
    }
}
