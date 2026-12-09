<?php

namespace App\Models\Rsv;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Reseña pública de un inmueble. Solo las APROBADAS se muestran a otros asociados, y solo con
 * la calificación general y el comentario (nunca las respuestas de mejora ni de daños).
 */
class Resena extends Model
{
    protected $table = 'rsv_resenas';

    public const PENDIENTE = 'pendiente';
    public const APROBADA  = 'aprobada';
    public const RECHAZADA = 'rechazada';

    protected $fillable = [
        'id_rsv_encuesta', 'id_rsv_reservas', 'id_user', 'id_rsv_catalogo_inmueble', 'calificacion', 'comentario',
        'mostrar_nombre', 'estado', 'motivo_rechazo', 'respuesta_admin', 'respondida_por', 'respondida_at',
        'moderada_por', 'moderada_at', 'id_rsv_review_origen',
    ];

    protected $casts = [
        'calificacion'   => 'integer',
        'mostrar_nombre' => 'boolean',
        'respondida_at'  => 'datetime',
        'moderada_at'    => 'datetime',
    ];

    public function encuesta(): BelongsTo
    {
        return $this->belongsTo(Encuesta::class, 'id_rsv_encuesta');
    }

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class, 'id_rsv_reservas');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function inmueble(): BelongsTo
    {
        return $this->belongsTo(CatalogoInmueble::class, 'id_rsv_catalogo_inmueble');
    }

    public function moderador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderada_por');
    }

    public function scopeAprobadas(Builder $q): Builder
    {
        return $q->where('estado', self::APROBADA);
    }

    /** Nombre a mostrar: "Mónica L." si lo autorizó; si no, "Asociado". */
    public function autorPublico(): string
    {
        if (!$this->mostrar_nombre) {
            return 'Asociado';
        }
        // users.name viene como "APELLIDOS NOMBRES" (ej. "CASTILLO MORENO BRAYAM STIVED" → "Brayam C.")
        $partes = array_values(array_filter(preg_split('/\s+/', trim((string) optional($this->user)->name)) ?: []));
        $n = count($partes);
        if ($n === 0) {
            return 'Asociado';
        }
        $titulo = fn ($s) => mb_convert_case(mb_strtolower($s), MB_CASE_TITLE);
        if ($n === 1) {
            return $titulo($partes[0]);
        }
        $nombre = $partes[$n >= 3 ? 2 : 1];   // 3+ palabras: dos apellidos y luego el nombre; 2: apellido + nombre
        return $titulo($nombre) . ' ' . mb_strtoupper(mb_substr($partes[0], 0, 1)) . '.';
    }
}
