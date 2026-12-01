<?php

namespace App\Models\Calidad;

use App\Models\Sgrh\Area;
use App\Models\User;
use App\Services\Calidad\Permisos\Nivel;
use App\Services\Calidad\Permisos\ResolvedorPermisos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Permiso propio de una carpeta o documento (cal_permisos). Solo existen filas para los elementos
 * que NO heredan; los que heredan toman las de su carpeta fuente (ver ResolvedorPermisos).
 *
 * Tipos guardados como texto corto ('carpeta', 'documento', 'area', 'usuario', 'todos') y no como
 * nombre de clase: no se usa morphMap global para no afectar a otros módulos.
 */
class Permiso extends Model
{
    public const CARPETA   = 'carpeta';
    public const DOCUMENTO = 'documento';

    public const AREA    = 'area';
    public const USUARIO = 'usuario';
    public const TODOS   = 'todos';

    public const SUJETOS = [self::AREA => 'Área', self::USUARIO => 'Usuario', self::TODOS => 'Todos'];

    protected $table = 'cal_permisos';

    protected $fillable = ['permisible_type', 'permisible_id', 'sujeto_type', 'sujeto_id', 'nivel', 'asignado_por'];

    protected $casts = ['permisible_id' => 'integer', 'sujeto_id' => 'integer', 'nivel' => 'integer'];

    protected static function booted(): void
    {
        static::saved(fn () => ResolvedorPermisos::invalidar());
        static::deleted(fn () => ResolvedorPermisos::invalidar());
    }

    public static function tipoDe(Carpeta|Documento $elemento): string
    {
        return $elemento instanceof Carpeta ? self::CARPETA : self::DOCUMENTO;
    }

    public function scopeDe(Builder $q, Carpeta|Documento $elemento): Builder
    {
        return $q->where('permisible_type', self::tipoDe($elemento))->where('permisible_id', $elemento->getKey());
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'sujeto_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sujeto_id');
    }

    public function asignador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asignado_por');
    }

    public function getNivelNombreAttribute(): string
    {
        return Nivel::nombre($this->nivel);
    }

    /** Nombre legible del sujeto (requiere area/usuario cargados para no hacer consultas). */
    public function getSujetoNombreAttribute(): string
    {
        return match ($this->sujeto_type) {
            self::AREA    => $this->area ? "{$this->area->codigo} · {$this->area->nombre}" : "Área #{$this->sujeto_id}",
            self::USUARIO => $this->usuario ? "{$this->usuario->name}" : "Usuario #{$this->sujeto_id}",
            default       => 'Todos los usuarios del módulo',
        };
    }
}
