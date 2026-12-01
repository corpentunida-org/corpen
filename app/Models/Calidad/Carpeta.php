<?php

namespace App\Models\Calidad;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Carpeta del explorador documental. Jerarquía por parent_id + ruta materializada `path`
 * (/1/5/12/: ids desde la raíz hasta ella misma), que permite traer subárboles con un LIKE.
 *
 * Permisos: hereda los de su padre mientras hereda_permisos = true; fuente_permisos_id apunta a la
 * carpeta (ella misma o un ancestro) cuyos permisos la gobiernan. Las raíces siempre tienen
 * permisos propios. Ver ResolvedorPermisos y PermisosService.
 */
class Carpeta extends Model
{
    use SoftDeletes;

    protected $table = 'cal_carpetas';

    /** Valor por defecto también en memoria (la columna tiene default true en la BD). */
    protected $attributes = ['hereda_permisos' => true];

    protected $fillable = ['nombre', 'parent_id', 'path', 'nivel', 'hereda_permisos', 'fuente_permisos_id', 'creado_por'];

    protected $casts = [
        'nivel'              => 'integer',
        'hereda_permisos'    => 'boolean',
        'fuente_permisos_id' => 'integer',
    ];

    protected static function booted(): void
    {
        // Crear, eliminar o restaurar carpetas cambia qué carpetas alcanza cada fuente de permisos.
        foreach (['created', 'deleted', 'restored'] as $evento) {
            static::$evento(fn () => \App\Services\Calidad\Permisos\ResolvedorPermisos::invalidar());
        }
        static::updated(function (self $c) {
            if ($c->wasChanged(['parent_id', 'path', 'hereda_permisos', 'fuente_permisos_id'])) {
                \App\Services\Calidad\Permisos\ResolvedorPermisos::invalidar();
            }
        });
    }

    /** Permisos propios (solo si no hereda). */
    public function permisos()
    {
        return Permiso::where('permisible_type', Permiso::CARPETA)->where('permisible_id', $this->id);
    }

    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function hijas(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('nombre');
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(Documento::class, 'carpeta_id');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    /** Carpetas raíz. */
    public function scopeRaices(Builder $q): Builder
    {
        return $q->whereNull('parent_id');
    }

    /** La carpeta y todo su subárbol (por la ruta materializada). */
    public function scopeSubarbolDe(Builder $q, self $carpeta): Builder
    {
        return $q->where('path', 'like', $carpeta->path . '%');
    }

    /** Ids de los ancestros, de la raíz hacia abajo (sin incluirla a ella). */
    public function idsAncestros(): array
    {
        $ids = array_map('intval', array_filter(explode('/', (string) $this->path)));
        array_pop($ids);

        return $ids;
    }

    /** Ancestros ordenados desde la raíz: para el breadcrumb. */
    public function ancestros()
    {
        $ids = $this->idsAncestros();

        return $ids ? self::whereIn('id', $ids)->get()->sortBy(fn ($c) => array_search($c->id, $ids))->values() : collect();
    }
}
