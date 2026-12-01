<?php

namespace App\Models\Calidad;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Versión física (PDF) de un documento. `ruta` es interna del disco y NUNCA se expone: la vista
 * previa y la descarga pasan por rutas firmadas que validan la Policy.
 */
class Version extends Model
{
    protected $table = 'cal_versiones';

    protected $fillable = [
        'documento_id', 'version', 'nombre_original', 'disco', 'ruta', 'mime', 'tamano',
        'hash_sha256', 'paginas', 'metadatos', 'subido_por',
    ];

    protected $hidden = ['ruta', 'disco'];

    protected $casts = [
        'version'   => 'integer',
        'tamano'    => 'integer',
        'paginas'   => 'integer',
        'metadatos' => 'array',
    ];

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class, 'documento_id');
    }

    public function fragmentos(): HasMany
    {
        return $this->hasMany(Fragmento::class, 'version_id')->orderBy('pagina')->orderBy('orden');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subido_por');
    }

    /** Tamaño legible (KB / MB). */
    public function getTamanoLegibleAttribute(): string
    {
        $b = (int) $this->tamano;

        return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : number_format($b / 1024, 0, ',', '.') . ' KB';
    }
}
