<?php

namespace App\Models\Rsv;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class Status extends Model
{
    use SoftDeletes; // Aplicando eliminación lógica

    protected $table = 'rsv_statuses';

    protected $fillable = [
        'name',
        'color_hex',
        'libera_fechas',
    ];

    protected $casts = [
        'libera_fechas' => 'boolean',
    ];

    /** Caché por request de idsQueLiberanFechas(). */
    private static ?array $idsLiberan = null;

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'id_rsv_statuses');
    }

    /**
     * REGLA ÚNICA de disponibilidad: ids de los estados cuyas reservas NO ocupan el inmueble.
     * Cualquier otro estado (incluido uno nuevo) ocupa fechas: es preferible bloquear de más
     * que permitir dos reservas en las mismas fechas.
     * Fuente: la columna libera_fechas (editable en Reservas → Estados). Si la migración aún no
     * corrió, se cae a la regla por nombre (cancelada, rechazada, anulada, incumplida, re asignada).
     */
    public static function idsQueLiberanFechas(): array
    {
        if (self::$idsLiberan !== null) {
            return self::$idsLiberan;
        }
        try {
            if (Schema::hasColumn('rsv_statuses', 'libera_fechas')) {
                $ids = static::where('libera_fechas', true)->pluck('id');
            } else {
                $ids = static::where(function ($q) {
                    $q->whereRaw('LOWER(name) LIKE ?', ['%cancela%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%rechaz%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%anulad%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%incumpl%'])
                      ->orWhereRaw("REPLACE(LOWER(name), ' ', '') LIKE ?", ['%reasignad%']);
                })->pluck('id');
            }
            return self::$idsLiberan = $ids->map(fn ($id) => (int) $id)->all();
        } catch (\Throwable $e) {
            Log::warning('Status::idsQueLiberanFechas: ' . $e->getMessage());
            return [];
        }
    }

    /** ¿La reserva (o el id de estado) deja libres sus fechas? */
    public static function liberaFechas($reservaOIdEstado): bool
    {
        $id = is_object($reservaOIdEstado) ? ($reservaOIdEstado->id_rsv_statuses ?? null) : $reservaOIdEstado;
        return $id !== null && in_array((int) $id, self::idsQueLiberanFechas(), true);
    }

    /** Invalida la caché (al crear/editar estados en la misma petición o en pruebas). */
    public static function olvidarCache(): void
    {
        self::$idsLiberan = null;
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::olvidarCache());
        static::deleted(fn () => self::olvidarCache());
    }
}
