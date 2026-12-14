<?php

namespace App\Models\Rsv;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nota interna de una reserva (no la ve el asociado). */
class ReservaNota extends Model
{
    protected $table = 'rsv_reserva_notas';

    protected $fillable = ['id_rsv_reservas', 'id_user', 'rol', 'nota'];

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class, 'id_rsv_reservas');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
