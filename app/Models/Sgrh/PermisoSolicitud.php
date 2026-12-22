<?php

namespace App\Models\Sgrh;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Solicitud de permiso laboral. Estados: pendiente_jefe → pendiente_director → pendiente_th → aprobada (se salta
 * el paso que no tenga firmante o que repita a la misma persona), o rechazada
 * en cualquiera de los pasos; cancelada por el propio colaborador mientras está pendiente o, si ya
 * estaba aprobada, antes de que empiece (conserva th_user_id: así se distingue en el tablero).
 */
class PermisoSolicitud extends Model
{
    protected $table = 'sgrh_permiso_solicitudes';

    public const PENDIENTES = ['pendiente_jefe', 'pendiente_director', 'pendiente_th'];

    public const ESTADOS = [
        'pendiente_jefe' => 'Pendiente del jefe',
        'pendiente_th'   => 'Pendiente de Talento Humano',
        'aprobada'       => 'Aprobada',
        'rechazada'      => 'Rechazada',
        'cancelada'      => 'Cancelada',
        // Al final: el orden de esta lista es el de las series del tablero (colores validados en ese orden).
        'pendiente_director' => 'Pendiente del director',
    ];

    protected $fillable = [
        'empleado_id', 'area_id', 'permiso_tipo_id', 'fecha_inicio', 'fecha_fin', 'por_horas', 'hora_inicio', 'hora_fin',
        'dias_habiles', 'horas', 'motivo', 'soporte_ruta', 'soporte_nombre', 'soporte_disco', 'estado',
        'jefe_user_id', 'jefe_rol', 'jefe_fecha', 'jefe_observacion', 'director_user_id', 'director_fecha', 'director_observacion',
        'th_user_id', 'th_fecha', 'th_observacion', 'remunerado', 'motivo_rechazo', 'rechazada_en', 'motivo_cancelacion', 'cancelada_fecha', 'creado_por_user_id',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'por_horas' => 'boolean',
        'dias_habiles' => 'decimal:2',
        'horas' => 'decimal:2',
        'remunerado' => 'boolean',
        'jefe_fecha' => 'datetime',
        'director_fecha' => 'datetime',
        'th_fecha' => 'datetime',
        'cancelada_fecha' => 'datetime',
    ];

    /** Guarda el área del colaborador al crear, para que los informes no cambien si se mueve de área. */
    protected static function booted(): void
    {
        static::creating(function (self $s) {
            // Si el código llega antes que la migración 2026_12_16_100000, no se toca la columna.
            static $tieneArea = null;
            $tieneArea ??= \Illuminate\Support\Facades\Schema::hasColumn($s->getTable(), 'area_id');
            if ($tieneArea) {
                $s->area_id ??= $s->empleado?->area_actual_id;
            }
        });
    }

    public function area()
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    public function empleado()
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }

    public function tipo()
    {
        return $this->belongsTo(PermisoTipo::class, 'permiso_tipo_id');
    }

    public function jefe()
    {
        return $this->belongsTo(User::class, 'jefe_user_id');
    }

    public function director()
    {
        return $this->belongsTo(User::class, 'director_user_id');
    }

    public function talentoHumano()
    {
        return $this->belongsTo(User::class, 'th_user_id');
    }

    public function creadoPor()
    {
        return $this->belongsTo(User::class, 'creado_por_user_id');
    }

    public function scopePendientes($query)
    {
        return $query->whereIn('estado', self::PENDIENTES);
    }

    public function estaPendiente(): bool
    {
        return in_array($this->estado, self::PENDIENTES, true);
    }

    /** Momento en que empieza el permiso: la hora de inicio si es por horas; si no, el inicio del día. */
    public function momentoInicio(): \Carbon\CarbonInterface
    {
        $inicio = $this->fecha_inicio->copy()->startOfDay();
        if ($this->por_horas && $this->hora_inicio) {
            [$h, $m] = array_map('intval', explode(':', $this->hora_inicio));
            $inicio->setTime($h, $m);
        }

        return $inicio;
    }

    /** Pendiente y sin ninguna firma todavía: cambiarla después saltaría lo que ya aprobaron. */
    public function esEditable(): bool
    {
        return $this->estaPendiente() && !$this->jefe_user_id && !$this->director_user_id && !$this->th_user_id;
    }

    /** Pendiente, o aprobado que todavía no empieza (lo ya disfrutado no se cancela). */
    public function esCancelable(): bool
    {
        return $this->estaPendiente() || ($this->estado === 'aprobada' && now()->lt($this->momentoInicio()));
    }

    /** Cancelada por el colaborador cuando Talento Humano ya la había aprobado. */
    public function canceladaTrasAprobar(): bool
    {
        return $this->estado === 'cancelada' && $this->th_user_id !== null;
    }

    public function getEstadoTextoAttribute(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    /** «8:00 a. m. a 10:30 a. m. (2,5 h)» si es por horas, «3 días hábiles» si es por días. */
    public function getDuracionTextoAttribute(): string
    {
        if ($this->por_horas) {
            $rango = $this->horario_texto;
            return $this->horas !== null ? $rango . ' (' . rtrim(rtrim(number_format((float) $this->horas, 2, ',', ''), '0'), ',') . ' h)' : $rango;
        }
        $d = rtrim(rtrim(number_format((float) $this->dias_habiles, 2, ',', ''), '0'), ',');

        return $d . ' día' . ((float) $this->dias_habiles === 1.0 ? '' : 's') . ' hábil' . ((float) $this->dias_habiles === 1.0 ? '' : 'es');
    }

    /** «2:00 p. m.» a partir de «14:00» o «14:00:00». */
    public static function horaTexto(?string $hora): string
    {
        if (!$hora) {
            return '';
        }
        [$h, $m] = array_map('intval', explode(':', $hora));

        return (($h % 12) ?: 12) . ':' . str_pad((string) $m, 2, '0', STR_PAD_LEFT) . ($h < 12 ? ' a. m.' : ' p. m.');
    }

    /** «8:00 a. m. a 10:30 a. m.» (vacío si es por días). */
    public function getHorarioTextoAttribute(): string
    {
        return $this->por_horas ? self::horaTexto($this->hora_inicio) . ' a ' . self::horaTexto($this->hora_fin) : '';
    }

    public function getFechasTextoAttribute(): string
    {
        $ini = $this->fecha_inicio->format('d/m/Y');
        $fin = $this->fecha_fin->format('d/m/Y');

        return $ini === $fin ? $ini : "{$ini} a {$fin}";
    }
}
