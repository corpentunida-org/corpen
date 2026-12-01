<?php

namespace App\Models\Calidad;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Quién cambió qué campo de los metadatos de un documento, y cuándo. */
class HistorialCambio extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'cal_historial_cambios';

    protected $fillable = ['documento_id', 'user_id', 'campo', 'valor_anterior', 'valor_nuevo'];

    protected $casts = ['created_at' => 'datetime'];

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class, 'documento_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
