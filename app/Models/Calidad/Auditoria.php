<?php

namespace App\Models\Calidad;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rastro de auditoría del módulo: accesos, descargas, cambios de permisos, búsquedas, etc.
 * Sin llaves foráneas para que el registro sobreviva al borrado del documento o la carpeta.
 * Registrar con Auditoria::registrar('descargar', documento: $doc, detalle: [...]).
 */
class Auditoria extends Model
{
    public const UPDATED_AT = null;

    /** Acciones que registra el módulo, con su nombre legible (filtro de la pantalla de auditoría). */
    public const ACCIONES = [
        'documento.ver'              => 'Documento · ver ficha',
        'documento.vista_previa'     => 'Documento · vista previa',
        'documento.descargar'        => 'Documento · descargar',
        'documento.registrar'        => 'Documento · registrar',
        'documento.editar'           => 'Documento · editar metadatos',
        'documento.nueva_version'    => 'Documento · nueva versión',
        'documento.eliminar'         => 'Documento · eliminar',
        'documento.mover'            => 'Documento · mover de carpeta',
        'documento.reindexar'        => 'Documento · reprocesar indexación',
        'documento.indexacion_error' => 'Documento · error de indexación',
        'documento.alerta_vencimiento' => 'Documento · aviso de vencimiento',
        'mantenimiento.limpieza'     => 'Mantenimiento · limpieza de huérfanos',
        'busqueda'                   => 'Búsqueda',
        'busqueda.exportar'          => 'Búsqueda · exportar a Excel',
        'carpeta.crear'              => 'Carpeta · crear',
        'carpeta.renombrar'          => 'Carpeta · renombrar',
        'carpeta.mover'              => 'Carpeta · mover',
        'carpeta.eliminar'           => 'Carpeta · eliminar',
        'permiso.asignar'            => 'Permisos · agregar acceso',
        'permiso.cambiar'            => 'Permisos · cambiar nivel',
        'permiso.quitar'             => 'Permisos · quitar acceso',
        'herencia.romper'            => 'Permisos · dejar de heredar',
        'herencia.restaurar'         => 'Permisos · restaurar herencia',
        'area.asignar'               => 'Área · asignar usuario',
        'area.cambiar_rol'           => 'Área · cambiar rol',
        'area.quitar'                => 'Área · quitar usuario',
        'area.codigo'                => 'Área · cambiar código',
        'area.proceso'               => 'Área · cambiar proceso',
        'proceso.crear'              => 'Mapa de procesos · agregar',
        'proceso.editar'             => 'Mapa de procesos · editar',
        'proceso.eliminar'           => 'Mapa de procesos · eliminar',
        'catalogo.crear'             => 'Catálogo · crear',
        'catalogo.editar'            => 'Catálogo · editar',
        'catalogo.eliminar'          => 'Catálogo · eliminar',
    ];

    protected $table = 'cal_auditoria';

    protected $fillable = ['user_id', 'accion', 'documento_id', 'carpeta_id', 'detalle', 'ip'];

    protected $casts = [
        'detalle'    => 'array',
        'created_at' => 'datetime',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class, 'documento_id')->withTrashed();
    }

    public function carpeta(): BelongsTo
    {
        return $this->belongsTo(Carpeta::class, 'carpeta_id')->withTrashed();
    }

    public static function registrar(
        string $accion,
        ?Documento $documento = null,
        ?Carpeta $carpeta = null,
        array $detalle = [],
        ?int $userId = null,
    ): self {
        $userId ??= auth()->id();

        // Acceso total auditado: lo que hace el Administrador documental queda marcado como tal.
        $user = $userId && auth()->id() === $userId ? auth()->user() : ($userId ? User::find($userId) : null);
        if ($user && \App\Services\Calidad\CalidadAcceso::esAdministrador($user)) {
            $detalle['como_administrador'] = true;
        }

        return self::create([
            'user_id'      => $userId,
            'accion'       => $accion,
            'documento_id' => $documento?->id,
            'carpeta_id'   => $carpeta?->id ?? $documento?->carpeta_id,
            'detalle'      => $detalle ?: null,
            'ip'           => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }
}
