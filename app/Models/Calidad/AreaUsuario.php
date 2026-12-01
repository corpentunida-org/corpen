<?php

namespace App\Models\Calidad;

use App\Models\Sgrh\Area;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pertenencia de un usuario a un área (sgrh_areas) dentro del módulo Calidad, con su rol:
 *   consulta    → techo «descargar» en lo que llega por el área; piso «descargar» en los documentos del área
 *   editor      → techo «eliminar»; piso «editar» en los documentos del área; registra a su nombre
 *   responsable → sin techo («administrar»); piso «editar» en los documentos del área
 */
class AreaUsuario extends Model
{
    public const CONSULTA    = 'consulta';
    public const EDITOR      = 'editor';
    public const RESPONSABLE = 'responsable';

    public const ROLES = [self::CONSULTA, self::EDITOR, self::RESPONSABLE];

    /** Roles que permiten subir y modificar documentos del área. */
    public const ROLES_EDICION = [self::EDITOR, self::RESPONSABLE];

    protected $table = 'cal_area_usuario';

    protected $fillable = ['area_id', 'user_id', 'rol'];

    protected static function booted(): void
    {
        // Cambiar la pertenencia a un área cambia el permiso efectivo: invalida las cachés.
        $invalidar = function (self $m) {
            \App\Services\Calidad\CalidadAcceso::olvidar((int) $m->user_id);
            \App\Services\Calidad\Permisos\ResolvedorPermisos::invalidar();
        };
        static::saved($invalidar);
        static::deleted($invalidar);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
