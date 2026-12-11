<?php

namespace App\Models\Rsv;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pregunta de la encuesta de satisfacción. Versionada: ver la migración
 * create_rsv_encuesta_preguntas_table. Una pregunta con respuestas no se edita en su lugar.
 */
class EncuestaPregunta extends Model
{
    protected $table = 'rsv_encuesta_preguntas';

    public const TIPO_ESTRELLAS = 'estrellas';
    public const TIPO_ESCALA    = 'escala_0_10';
    public const TIPO_SI_NO     = 'si_no';
    public const TIPO_TEXTO     = 'texto';
    public const TIPOS = [self::TIPO_ESTRELLAS, self::TIPO_ESCALA, self::TIPO_SI_NO, self::TIPO_TEXTO];

    /** Aspectos con significado para indicadores, alertas y la ficha pública. */
    public const ASPECTO_GENERAL = 'general';
    public const ASPECTO_NPS     = 'nps';
    public const ASPECTO_DANOS   = 'danos';
    public const ASPECTOS_CALIFICABLES = [
        'limpieza'        => 'Limpieza y aseo',
        'estado_dotacion' => 'Estado y dotación',
        'proceso_reserva' => 'Proceso de reserva',
        'llaves_atencion' => 'Llaves y atención',
        'ubicacion'       => 'Ubicación y entorno',
        'relacion_aporte' => 'Aporte vs. experiencia',
    ];

    public const TIPOS_NOMBRE = [
        self::TIPO_ESTRELLAS => 'Estrellas (1 a 5)',
        self::TIPO_ESCALA    => 'Escala 0 a 10',
        self::TIPO_SI_NO     => 'Sí / No',
        self::TIPO_TEXTO     => 'Texto libre',
    ];

    /**
     * Aspectos con efecto en el sistema. general, nps y danos son únicos entre las vigentes y
     * exigen un tipo fijo (ver TIPO_DE_ASPECTO). Sin aspecto = pregunta informativa.
     */
    public const TIPO_DE_ASPECTO = [
        self::ASPECTO_GENERAL => self::TIPO_ESTRELLAS,
        self::ASPECTO_NPS     => self::TIPO_ESCALA,
        self::ASPECTO_DANOS   => self::TIPO_SI_NO,
    ];

    /** Etiquetas de todos los aspectos que el panel permite asignar. */
    public static function aspectosNombre(): array
    {
        return [self::ASPECTO_GENERAL => 'Calificación general (reseña pública)']
            + self::ASPECTOS_CALIFICABLES
            + [
                self::ASPECTO_NPS   => 'Recomendación (NPS)',
                'gusto'             => 'Lo que más gustó',
                'mejora'            => 'Qué mejorar',
                self::ASPECTO_DANOS => 'Daños / novedades (abre novedad)',
            ];
    }

    protected $fillable = [
        'texto', 'tipo', 'aspecto', 'obligatoria', 'detalle_si', 'orden', 'version_desde', 'version_hasta',
    ];

    protected $casts = [
        'obligatoria'   => 'boolean',
        'detalle_si'    => 'boolean',
        'orden'         => 'integer',
        'version_desde' => 'integer',
        'version_hasta' => 'integer',
    ];

    /** Preguntas que forman la versión $version, en orden. */
    public function scopeDeVersion(Builder $q, int $version): Builder
    {
        return $q->where('version_desde', '<=', $version)
            ->where(fn ($w) => $w->whereNull('version_hasta')->orWhere('version_hasta', '>=', $version))
            ->orderBy('orden')->orderBy('id');
    }

    /** Preguntas vigentes (las que verá una encuesta nueva). */
    public function scopeVigentes(Builder $q): Builder
    {
        return $q->whereNull('version_hasta')->orderBy('orden')->orderBy('id');
    }

    /**
     * Versión vigente del cuestionario: la más alta entre las versiones en que entró alguna
     * pregunta (version_desde) y la siguiente a la última en que se cerró alguna (version_hasta + 1).
     */
    public static function versionVigente(): int
    {
        $desde = (int) static::max('version_desde');
        $hasta = (int) static::max('version_hasta');
        return max(1, $desde, $hasta ? $hasta + 1 : 0);
    }

    public function respuestas(): HasMany
    {
        return $this->hasMany(EncuestaRespuesta::class, 'id_rsv_encuesta_pregunta');
    }

    public function esCalificable(): bool
    {
        return $this->tipo === self::TIPO_ESTRELLAS;
    }
}
