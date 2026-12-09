<?php

namespace App\Models\Rsv;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Motivo de soporte que el asociado elige antes de abrir WhatsApp o crear un ticket.
 * Administrable en Panel RSV → Soportes → Motivos. No se borran: se desactivan.
 */
class SoporteMotivo extends Model
{
    protected $table = 'rsv_soporte_motivos';

    protected $fillable = ['nombre', 'ayuda', 'orden', 'activo'];

    protected $casts = ['activo' => 'boolean', 'orden' => 'integer'];

    public function solicitudes(): HasMany
    {
        return $this->hasMany(SoporteSolicitud::class, 'id_rsv_soporte_motivo');
    }

    public function scopeActivos(Builder $q): Builder
    {
        return $q->where('activo', true)->orderBy('orden')->orderBy('nombre');
    }

    /** Lista para los formularios del portal; vacía si la tabla aún no existe (antes de migrar). */
    public static function paraPortal()
    {
        // Memo por petición: Mis Reservas pinta el formulario una vez por reserva
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        try {
            return $cache = static::activos()->get(['id', 'nombre', 'ayuda']);
        } catch (\Throwable $e) {
            return $cache = collect();
        }
    }
}
