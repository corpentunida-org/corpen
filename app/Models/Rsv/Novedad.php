<?php

namespace App\Models\Rsv;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Daño, faltante o novedad reportada en la encuesta, con seguimiento hasta resolverla. */
class Novedad extends Model
{
    protected $table = 'rsv_novedades';

    public const ABIERTA     = 'abierta';
    public const EN_REVISION = 'en_revision';
    public const RESUELTA    = 'resuelta';
    // tipo / origen (NULL en las novedades anteriores = daño reportado en la encuesta)
    public const TIPO_DANO = 'dano';
    public const TIPO_MANTENIMIENTO = 'mantenimiento';
    public const TIPOS = [self::TIPO_DANO => 'Daño', self::TIPO_MANTENIMIENTO => 'Mantenimiento'];
    public const ORIGEN_ENCUESTA = 'encuesta';
    public const ORIGEN_HOSPEDADOR = 'hospedador';

    public const ESTADOS = [self::ABIERTA => 'Abierta', self::EN_REVISION => 'En revisión', self::RESUELTA => 'Resuelta'];

    protected $fillable = [
        'id_rsv_reservas', 'id_rsv_encuesta', 'id_rsv_catalogo_inmueble', 'tipo', 'origen', 'descripcion',
        'valor_estimado', 'fotos', 'estado',
        'reportada_por', 'atendida_por', 'nota_cierre', 'resuelta_at',
    ];

    protected $casts = [
        'fotos'       => 'array',
        'resuelta_at' => 'datetime',
        'valor_estimado' => 'decimal:2',
    ];

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class, 'id_rsv_reservas');
    }

    public function encuesta(): BelongsTo
    {
        return $this->belongsTo(Encuesta::class, 'id_rsv_encuesta');
    }

    public function inmueble(): BelongsTo
    {
        return $this->belongsTo(CatalogoInmueble::class, 'id_rsv_catalogo_inmueble');
    }

    public function atendidaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atendida_por');
    }

    /** URLs para ver las fotos (S3 temporal 30 min en producción; disco public en desarrollo). */
    public function urlsFotos(): array
    {
        // Las del módulo Hospedador van al disco privado del módulo (S3 o local protegido)
        if ($this->origen === self::ORIGEN_HOSPEDADOR) {
            return collect($this->fotos ?? [])->map(fn ($r) => \App\Services\Rsv\Hospedaje\HospedajeService::urlFoto($r))
                ->filter()->values()->all();
        }
        $disco = TransaccionFinanciera::discoSoportes();
        return collect($this->fotos ?? [])->map(function ($ruta) use ($disco) {
            try {
                return $disco === 'public'
                    ? \Illuminate\Support\Facades\Storage::disk('public')->url($ruta)
                    : \Illuminate\Support\Facades\Storage::disk('s3')->temporaryUrl($ruta, now()->addMinutes(30));
            } catch (\Throwable $e) {
                return null;
            }
        })->filter()->values()->all();
    }

    public function scopeAbiertas(Builder $q): Builder
    {
        return $q->where('estado', '!=', self::RESUELTA);
    }
}
