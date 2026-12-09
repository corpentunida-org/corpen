<?php

namespace App\Models\Sgrh;

use Illuminate\Database\Eloquent\Model;

/**
 * Área de la estructura organizacional. Catálogo propio de SGRH — sus filas iniciales se
 * copiaron una sola vez desde gdo_area (módulo Archivo/"Gestión"), pero no queda enlazada a
 * esa tabla: gdo_area sigue existiendo aparte, sin sincronización posterior.
 */
class Area extends Model
{
    protected $table = 'sgrh_areas';

    // codigo: abreviatura del área (SIS, CON, TH…); la usa el radicado del módulo Calidad.
    // cal_proceso_id: proceso o subproceso del área en el mapa de procesos del módulo Calidad.
    protected $fillable = ['nombre', 'codigo', 'cal_proceso_id', 'descripcion', 'cargo_responsable_id', 'activo'];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function cargos()
    {
        return $this->hasMany(Cargo::class, 'sgrh_area_id');
    }

    /**
     * Cargo "jefe" de esta área (equivalente a GdoArea::jefeCargo() del módulo legado).
     */
    public function cargoResponsable()
    {
        return $this->belongsTo(Cargo::class, 'cargo_responsable_id');
    }

    /** Módulo Calidad: usuarios que pertenecen al área (con su rol en cal_area_usuario). */
    public function calidadUsuarios()
    {
        return $this->hasMany(\App\Models\Calidad\AreaUsuario::class, 'area_id');
    }

    /** Módulo Calidad: proceso o subproceso del área (el tipo de proceso es su ancestro). */
    public function calidadProceso()
    {
        return $this->belongsTo(\App\Models\Calidad\Proceso::class, 'cal_proceso_id');
    }
}
