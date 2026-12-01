<?php

namespace App\Models\Calidad;

use App\Models\Sgrh\Area;
use App\Models\User;
use App\Services\Calidad\CalidadAcceso;
use App\Services\Calidad\Permisos\Nivel;
use App\Services\Calidad\Permisos\ResolvedorPermisos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Documento registrado en el gestor documental (metadatos del formulario + versiones del PDF).
 *
 * VISIBILIDAD: toda consulta de documentos que llegue al usuario (explorador, búsqueda,
 * autocompletado, conteos, vista previa, descarga) DEBE pasar por Documento::visiblesPara($user).
 */
class Documento extends Model
{
    use SoftDeletes;


    public const INDEX_PENDIENTE  = 'pendiente';
    public const INDEX_PROCESANDO = 'procesando';
    public const INDEX_INDEXADO   = 'indexado';
    public const INDEX_ERROR      = 'error';

    protected $table = 'cal_documentos';

    /** Valor por defecto también en memoria (la columna tiene default true en la BD). */
    protected $attributes = ['hereda_permisos' => true];

    protected $fillable = [
        'radicado', 'carpeta_id', 'area_id', 'tipo_documental_id', 'serie_id', 'estado_id',
        'titulo', 'asunto', 'descripcion', 'fecha_documento', 'emisor', 'destinatario', 'tercero',
        'referencia_externa', 'hereda_permisos', 'fecha_vencimiento', 'retencion_anios', 'observaciones',
        'version_actual', 'texto_busqueda', 'estado_indexacion', 'error_indexacion', 'subido_por',
    ];

    protected $hidden = ['texto_busqueda'];

    protected $casts = [
        'fecha_documento'   => 'date',
        'fecha_vencimiento' => 'date',
        'retencion_anios'   => 'integer',
        'version_actual'    => 'integer',
        'hereda_permisos'   => 'boolean',
    ];

    // ── Relaciones ────────────────────────────────────────────────────────────

    public function carpeta(): BelongsTo
    {
        return $this->belongsTo(Carpeta::class, 'carpeta_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    public function tipoDocumental(): BelongsTo
    {
        return $this->belongsTo(TipoDocumental::class, 'tipo_documental_id');
    }

    public function serie(): BelongsTo
    {
        return $this->belongsTo(Serie::class, 'serie_id');
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoDocumento::class, 'estado_id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subido_por');
    }

    public function versiones(): HasMany
    {
        return $this->hasMany(Version::class, 'documento_id')->orderByDesc('version');
    }

    /** Versión vigente (la de número version_actual). */
    public function versionVigente(): HasOne
    {
        return $this->hasOne(Version::class, 'documento_id')->ofMany('version', 'max');
    }

    public function etiquetas(): BelongsToMany
    {
        return $this->belongsToMany(Etiqueta::class, 'cal_documento_etiqueta', 'documento_id', 'etiqueta_id')
            ->orderBy('nombre');
    }

    /** Permisos propios (solo si no hereda de su carpeta). */
    public function permisos()
    {
        return Permiso::where('permisible_type', Permiso::DOCUMENTO)->where('permisible_id', $this->id);
    }
    public function historial(): HasMany
    {
        return $this->hasMany(HistorialCambio::class, 'documento_id')->latest('created_at');
    }

    // ── Visibilidad ───────────────────────────────────────────────────────────

    /**
     * Documentos que el usuario puede VER (nivel ≥ ver; ver ResolvedorPermisos):
     *  - Administrador documental: todos.
     *  - Heredan y su carpeta toma permisos de una fuente donde el usuario (o su área, o «todos») tiene acceso.
     *  - Tienen permisos propios que lo incluyen.
     *  - Son de un área a la que pertenece (piso del área propietaria).
     * Los ids de carpetas y documentos accesibles se precalculan y cachean por usuario: la consulta
     * queda en tres whereIn, sin subconsultas por documento.
     */
    public function scopeVisiblesPara(Builder $q, ?User $user): Builder
    {
        return $this->scopeConNivel($q, $user, Nivel::VER);
    }

    /** Documentos sobre los que el usuario tiene al menos $minimo (misma regla que el resolvedor). */
    public function scopeConNivel(Builder $q, ?User $user, int $minimo): Builder
    {
        if ($user === null || !CalidadAcceso::puede($user, CalidadAcceso::ACCEDER)) {
            return $q->whereRaw('1 = 0');
        }
        if (CalidadAcceso::esAdministrador($user)) {
            return $q;
        }

        $resolvedor = app(ResolvedorPermisos::class);
        if ($resolvedor->conTecho($user, $minimo) < $minimo) {
            return $q->whereRaw('1 = 0');   // sin permiso de escritura no alcanza ese nivel en nada
        }
        $carpetas = $resolvedor->idsCarpetasCon($user, $minimo) ?: [0];
        $propios  = $resolvedor->idsDocumentosPropiosCon($user, $minimo) ?: [0];
        // Piso del área propietaria: solo las áreas donde el piso de su rol alcanza el mínimo.
        $areas = array_keys(array_filter(CalidadAcceso::areasDe($user),
            fn ($rol) => (ResolvedorPermisos::PISO_AREA_PROPIETARIA[$rol] ?? 0) >= $minimo)) ?: [0];
        $tabla = $this->getTable();

        return $q->where(fn (Builder $w) => $w
            ->where(fn (Builder $h) => $h->where("$tabla.hereda_permisos", true)->whereIn("$tabla.carpeta_id", $carpetas))
            ->orWhere(fn (Builder $p) => $p->where("$tabla.hereda_permisos", false)->whereIn("$tabla.id", $propios))
            ->orWhereIn("$tabla.area_id", $areas));
    }
    /** ¿Este documento concreto es visible para el usuario? */
    public function esVisiblePara(?User $user): bool
    {
        return app(ResolvedorPermisos::class)->nivelDocumento($user, $this) >= Nivel::VER;
    }
    // ── Otros scopes ──────────────────────────────────────────────────────────

    /** Vencen dentro de N días (o ya vencidos si $incluirVencidos). */
    public function scopePorVencer(Builder $q, int $dias, bool $incluirVencidos = false): Builder
    {
        $q->whereNotNull('fecha_vencimiento')->whereDate('fecha_vencimiento', '<=', now()->addDays($dias));

        return $incluirVencidos ? $q : $q->whereDate('fecha_vencimiento', '>=', now()->toDateString());
    }
}
