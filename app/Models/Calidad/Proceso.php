<?php

namespace App\Models\Calidad;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Mapa de procesos (tres niveles): tipo de proceso → proceso → subproceso.
 * Se administra en Calidad → Usuarios por área.
 */
class Proceso extends Model
{
    public const TIPO = 1;
    public const PROCESO = 2;
    public const SUBPROCESO = 3;

    /** Nombre de cada nivel (singular) para mensajes y formularios. */
    public const NIVELES = [
        self::TIPO       => 'tipo de proceso',
        self::PROCESO    => 'proceso',
        self::SUBPROCESO => 'subproceso',
    ];

    protected $table = 'cal_procesos';

    protected $fillable = ['padre_id', 'nivel', 'nombre', 'orden', 'activo'];

    protected $casts = [
        'nivel'  => 'integer',
        'orden'  => 'integer',
        'activo' => 'boolean',
    ];

    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'padre_id');
    }

    public function hijos(): HasMany
    {
        return $this->hasMany(self::class, 'padre_id')->orderBy('orden')->orderBy('nombre');
    }

    /** Áreas asignadas directamente a este proceso o subproceso. */
    public function areas(): HasMany
    {
        return $this->hasMany(\App\Models\Sgrh\Area::class, 'cal_proceso_id')->orderBy('nombre');
    }

    /** Cadena desde el tipo: [tipo, proceso, subproceso?]. */
    public function cadena(): array
    {
        $cadena = [];
        for ($p = $this; $p; $p = $p->padre) {
            array_unshift($cadena, $p);
        }

        return $cadena;
    }

    /** "TIPO › PROCESO › SUBPROCESO" para mostrar. */
    public function getRutaAttribute(): string
    {
        return implode(' › ', array_map(fn ($p) => $p->nombre, $this->cadena()));
    }

    public function getNombreNivelAttribute(): string
    {
        return self::NIVELES[$this->nivel] ?? 'elemento';
    }

    /** Árbol completo (tipos con procesos y subprocesos), activos e inactivos, en orden. */
    public static function arbol(): Collection
    {
        $areas = fn ($q) => $q->select('id', 'nombre', 'codigo', 'cal_proceso_id');

        return self::whereNull('padre_id')
            ->with(['hijos.hijos', 'hijos.areas' => $areas, 'hijos.hijos.areas' => $areas])
            ->orderBy('orden')->orderBy('nombre')->get();
    }
}
