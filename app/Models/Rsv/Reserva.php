<?php

namespace App\Models\Rsv;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;

class Reserva extends Model
{
    use SoftDeletes;

    protected $table = 'rsv_reservas';

    protected $fillable = [
        'codigo_reserva',
        'id_rsv_catalogo_inmueble',
        'id_user',
        'id_rsv_statuses',
        'fecha_inicio',
        'fecha_fin',
        'monto_total',
        'id_rsv_origen_reservas',
        'comentario_reserva',
        'id_rsv_reserva_origen',
    ];

    protected $casts = [
        'fecha_inicio' => 'datetime',
        'fecha_fin' => 'datetime',
        'monto_total' => 'decimal:2',
    ];

    // Relaciones (BelongsTo)
    public function inmueble(): BelongsTo
    {
        return $this->belongsTo(CatalogoInmueble::class, 'id_rsv_catalogo_inmueble');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'id_rsv_statuses');
    }

    /** Reasignación: la reserva original ("Re asignada") de la que viene esta. */
    public function reservaOrigen(): BelongsTo
    {
        return $this->belongsTo(Reserva::class, 'id_rsv_reserva_origen')->withTrashed();
    }

    /** Reasignación: reservas nuevas (otro titular) creadas a partir de esta. */
    public function reasignadaA(): HasMany
    {
        return $this->hasMany(Reserva::class, 'id_rsv_reserva_origen');
    }

    public function origen(): BelongsTo
    {
        return $this->belongsTo(OrigenReserva::class, 'id_rsv_origen_reservas');
    }

    // Relaciones (HasMany)
    public function huespedes(): HasMany
    {
        return $this->hasMany(ReservaHuesped::class, 'id_rsv_reservas');
    }

    public function transacciones(): HasMany
    {
        return $this->hasMany(TransaccionFinanciera::class, 'id_rsv_reservas');
    }

    public function itinerarios(): HasMany
    {
        return $this->hasMany(ItinerarioEvento::class, 'id_rsv_reservas');
    }

    public function mensajes(): HasMany
    {
        return $this->hasMany(Mensaje::class, 'id_rsv_reservas');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'id_rsv_reservas');
    }

    /** Encuesta de satisfacción de la estadía (una por reserva). */
    public function encuesta(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Encuesta::class, 'id_rsv_reservas');
    }

    public function novedades(): HasMany
    {
        return $this->hasMany(Novedad::class, 'id_rsv_reservas');
    }

    /** Ingreso / salida reales (módulo Hospedador). */
    public function estadia(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Estadia::class, 'id_rsv_reservas');
    }

    /** Notas internas (no las ve el asociado). */
    public function notas(): HasMany
    {
        return $this->hasMany(ReservaNota::class, 'id_rsv_reservas')->latest();
    }

    /**
     * Solo reservas de inmuebles que el usuario tiene asignados HOY como hospedador.
     * Es el filtro de seguridad del módulo Hospedador (no depende de la vista).
     */
    public function scopeDeHospedador(\Illuminate\Database\Eloquent\Builder $q, int $userId): \Illuminate\Database\Eloquent\Builder
    {
        return $q->whereIn('id_rsv_catalogo_inmueble', InmuebleHospedador::vigentes()->where('id_user', $userId)->select('id_rsv_catalogo_inmueble'));
    }

    public function historialEstados(): HasMany
    {
        return $this->hasMany(HistorialEstado::class, 'id_rsv_reservas');
    }

    public function historialEndosos(): HasMany
    {
        return $this->hasMany(HistorialEndoso::class, 'id_rsv_reservas');
    }
}
