<?php

namespace App\Models\Rsv;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class TransaccionFinanciera extends Model
{
    use SoftDeletes;

    protected $table = 'rsv_transacciones_financieras';

    protected $fillable = [
        'id_rsv_reservas',
        'monto',
        'moneda',
        'estado_pago',
        'id_rsv_pasarela',
        'metodo_pago',
        'referencia_externa',
        'soporte_pago',
        'lectura_comprobante',
    ];

    protected $casts = [
        'monto'               => 'decimal:2',
        'lectura_comprobante' => 'array',
    ];

    /**
     * Diferencias entre lo que dice el comprobante (lectura OCR) y lo registrado.
     * Lista de textos para quien valida; vacía si coincide o si no hubo lectura.
     * Un dato que el OCR no pudo leer NO genera alerta (no es lo mismo que "no coincide").
     */
    public function alertasLectura(): array
    {
        $l = $this->lectura_comprobante;
        if (!is_array($l) || empty($l['ok'])) return [];

        $alertas = [];
        if (!empty($l['valor']) && abs((float) $l['valor'] - (float) $this->monto) >= 1) {
            $alertas[] = 'El comprobante dice $' . number_format((float) $l['valor'], 0, ',', '.')
                . ' y se registró $' . number_format((float) $this->monto, 0, ',', '.') . '.';
        }
        $clave = fn ($s) => preg_replace('/[^a-z]/', '', strtr(mb_strtolower((string) $s),
            ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n']));
        $nomPasarela = optional($this->pasarela)->nombre;
        if (!empty($l['entidad']) && $nomPasarela && $clave($l['entidad']) !== $clave($nomPasarela)) {
            $alertas[] = 'El comprobante es de ' . $l['entidad'] . ' y se registró como ' . $nomPasarela . '.';
        }
        if (!empty($l['fecha']) && $l['fecha'] > now()->toDateString()) {
            $alertas[] = 'La fecha del comprobante (' . \Carbon\Carbon::parse($l['fecha'])->format('d/m/Y') . ') es futura.';
        }
        if (($l['destinatario_ok'] ?? null) !== true) {
            $alertas[] = 'No aparece la Asociación como destinataria en el comprobante.';
        }
        return $alertas;
    }

    /**
     * Genera la URL de acceso al soporte de pago.
     *
     * - Si no existe soporte, devuelve '#'.
     * - Si ya es una URL completa, la devuelve tal cual.
     * - Si es una ruta de S3, genera una URL temporal de 30 minutos.
     * - Si ocurre un error, devuelve '#'.
     */
    /**
     * Disco donde se guardan los soportes: S3 cuando hay bucket configurado (producción);
     * si no (entorno de desarrollo sin AWS), el disco "public" local. Antes se forzaba S3 y,
     * sin bucket, la subida fallaba en silencio y quedaba soporte_pago = "0".
     */
    public static function discoSoportes(): string
    {
        return config('filesystems.disks.s3.bucket') ? 's3' : 'public';
    }

    /** ¿Tiene un soporte de pago real? (vacío o "0" = subida fallida → no cuenta). */
    public function tieneSoporte(): bool
    {
        $v = trim((string) ($this->soporte_pago ?? ''));
        return $v !== '' && $v !== '0';
    }

    /** Contabilidad lo rechazó / anuló (o falló): no cuenta como pago reportado. */
    public function estaDescartada(): bool
    {
        $e = mb_strtolower((string) ($this->estado_pago ?? ''));
        foreach (['rechaz', 'anul', 'cancel', 'fallid'] as $k) {
            if (str_contains($e, $k)) return true;
        }
        return false;
    }

    /** Soporte que cuenta para la reserva: archivo real y no rechazado / anulado. */
    public function esSoporteValido(): bool
    {
        return $this->tieneSoporte() && !$this->estaDescartada();
    }

    protected function urlSoportePago(): Attribute
    {
        return Attribute::make(
            get: function () {
                $value = $this->soporte_pago;

                if (!$value || trim((string) $value) === '0') {
                    return '#';
                }

                // Si ya contiene una URL HTTP/HTTPS válida, se conserva.
                if (
                    filter_var($value, FILTER_VALIDATE_URL)
                    && in_array(
                        strtolower(parse_url($value, PHP_URL_SCHEME) ?? ''),
                        ['http', 'https'],
                        true
                    )
                ) {
                    return $value;
                }

                try {
                    if (self::discoSoportes() === 'public') {
                        return Storage::disk('public')->url($value);
                    }
                    return Storage::disk('s3')->temporaryUrl(
                        $value,
                        now()->addMinutes(30)
                    );
                } catch (\Throwable $e) {
                    report($e);

                    return '#';
                }
            }
        );
    }

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(
            Reserva::class,
            'id_rsv_reservas'
        );
    }

    public function pasarela(): BelongsTo
    {
        return $this->belongsTo(
            Pasarela::class,
            'id_rsv_pasarela'
        );
    }

    /**
     * Quién y cuándo dejó cada pago en su estado actual, para mostrarlo en las tablas.
     * Fuente: rsv_audit_logs (cada UPDATED que cambia estado_pago guarda usuario y hora). Los pagos
     * del sistema anterior aprobados por el comando rsv:aprobar-pagos-migrados no pasan por la
     * auditoría: se reconocen por su línea en el historial de la reserva.
     *
     * @param  iterable<self>  $transacciones
     * @return array<int, array{quien: string, fecha: ?\Illuminate\Support\Carbon}>  por id de pago
     */
    public static function ultimoCambioDeEstado(iterable $transacciones): array
    {
        $txs = collect($transacciones)->filter(fn ($t) => $t && $t->id);
        if ($txs->isEmpty()) {
            return [];
        }
        $out = [];
        try {
            $logs = \Illuminate\Support\Facades\DB::table('rsv_audit_logs as a')
                ->leftJoin('users as u', 'u.id', '=', 'a.id_user')
                ->where('a.tabla_afectada', (new self)->getTable())
                ->where('a.accion', 'UPDATED')
                ->whereIn('a.registro_id', $txs->pluck('id')->all())
                ->whereNotNull(\Illuminate\Support\Facades\DB::raw("JSON_EXTRACT(a.datos_nuevos, '$.estado_pago')"))
                ->orderBy('a.id')
                ->get(['a.registro_id', 'a.created_at', 'u.name']);
            foreach ($logs as $l) { // en orden: queda el último cambio
                $out[(int) $l->registro_id] = [
                    'quien' => (string) ($l->name ?: 'Sistema'),
                    'fecha' => $l->created_at ? \Illuminate\Support\Carbon::parse($l->created_at) : null,
                ];
            }

            $sinLog = $txs->filter(fn ($t) => !isset($out[$t->id]) && mb_strtolower((string) $t->estado_pago) === 'aprobado');
            if ($sinLog->isNotEmpty()) {
                $hist = \Illuminate\Support\Facades\DB::table('rsv_historial_estados')
                    ->whereIn('id_rsv_reservas', $sinLog->pluck('id_rsv_reservas')->unique()->all())
                    ->where('comentario', 'like', 'Pago aprobado por migraci%')
                    ->get(['comentario', 'created_at']);
                foreach ($hist as $h) {
                    if (preg_match('/TX #(\d+)/', (string) $h->comentario, $m) && $sinLog->contains('id', (int) $m[1])) {
                        $out[(int) $m[1]] = [
                            'quien' => 'Migración (sistema anterior)',
                            'fecha' => $h->created_at ? \Illuminate\Support\Carbon::parse($h->created_at) : null,
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('TransaccionFinanciera::ultimoCambioDeEstado: ' . $e->getMessage());
        }
        return $out;
    }
}
