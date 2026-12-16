<?php

namespace App\Models\Sgrh;

use Illuminate\Database\Eloquent\Model;

/** Tipo de permiso laboral (cita médica, trabajo en casa, licencia…). */
class PermisoTipo extends Model
{
    protected $table = 'sgrh_permiso_tipos';

    protected $fillable = ['nombre', 'descripcion', 'requiere_soporte', 'remunerado_sugerido', 'orden', 'activo'];

    protected $casts = [
        'requiere_soporte' => 'boolean',
        'remunerado_sugerido' => 'boolean',
        'activo' => 'boolean',
    ];

    public function solicitudes()
    {
        return $this->hasMany(PermisoSolicitud::class, 'permiso_tipo_id');
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true)->orderBy('orden')->orderBy('nombre');
    }
}
