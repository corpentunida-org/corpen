<?php

namespace App\Models\Rsv;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Propiedad (edificio, conjunto o sede) que agrupa apartamentos de Rsv. Puede haber varias por
 * ciudad. Tabla: rsv_propiedades. Un inmueble sin propiedad se agrupa por su ciudad.
 */
class Propiedad extends Model
{
    protected $table = 'rsv_propiedades';

    protected $fillable = ['nombre', 'ciudad', 'active'];

    protected $casts = ['active' => 'boolean'];

    public function inmuebles(): HasMany
    {
        return $this->hasMany(CatalogoInmueble::class, 'id_rsv_propiedad');
    }

    /**
     * Busca o crea la propiedad por nombre dentro de la ciudad (sin distinguir mayúsculas).
     * Nombre vacío → null (el inmueble queda sin propiedad).
     */
    public static function resolver(?string $nombre, ?string $ciudad): ?int
    {
        $nombre = trim(preg_replace('/\s+/', ' ', (string) $nombre));
        $ciudad = trim(preg_replace('/\s+/', ' ', (string) $ciudad));
        if ($nombre === '') {
            return null;
        }
        $existente = static::whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])
            ->whereRaw('LOWER(ciudad) = ?', [mb_strtolower($ciudad)])
            ->value('id');

        return (int) ($existente ?: static::create(['nombre' => $nombre, 'ciudad' => $ciudad, 'active' => true])->id);
    }
}
