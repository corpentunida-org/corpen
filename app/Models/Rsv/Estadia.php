<?php

namespace App\Models\Rsv;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ingreso y salida REALES de una reserva (lo reservado queda intacto en rsv_reservas). */
class Estadia extends Model
{
    protected $table = 'rsv_estadias';

    protected $fillable = [
        'id_rsv_reservas',
        'ingreso_at', 'ingreso_user_id', 'documento_verificado', 'checklist_entrega', 'observacion_ingreso',
        'fotos_ingreso', 'ingreso_anticipado', 'ingreso_excepcional', 'justificacion_excepcion', 'autorizado_por',
        'salida_at', 'salida_user_id', 'checklist_recepcion', 'estado_apartamento', 'observacion_salida',
        'salida_anticipada',
    ];

    protected $casts = [
        'ingreso_at'          => 'datetime',
        'salida_at'           => 'datetime',
        'checklist_entrega'   => 'array',
        'checklist_recepcion' => 'array',
        'fotos_ingreso'       => 'array',
        'ingreso_anticipado'  => 'boolean',
        'ingreso_excepcional' => 'boolean',
        'salida_anticipada'   => 'boolean',
    ];

    /** Elementos de las listas de entrega y recepción (clave => etiqueta). */
    public const CHECKLIST = [
        'llaves'       => 'Llaves',
        'tarjetas'     => 'Tarjetas de acceso',
        'controles'    => 'Controles (TV / aire)',
        'parqueadero'  => 'Parqueadero / tarjeta de parqueo',
    ];

    /** Detalle que se pide al entregar cada elemento (checklist_entrega guarda {entregado, ...campos}). */
    public const CHECKLIST_DETALLE = [
        'llaves'      => ['cantidad'],
        'tarjetas'    => ['cantidad', 'numero'],
        'controles'   => ['cantidad'],
        'parqueadero' => ['placa', 'numero'],
    ];

    /** Placa colombiana, validación flexible: ABC123 (carro), ABC12D / ABC12 (moto). Sin espacios ni guiones. */
    public const PLACA_REGEX = '/^[A-Z]{3}\d{2}[A-Z0-9]?$/';

    public static function normalizarPlaca(?string $placa): string
    {
        return strtoupper(preg_replace('/[^0-9A-Za-z]+/', '', (string) $placa));
    }

    /**
     * Convierte lo enviado por el formulario (checklist[clave][entregado|cantidad|numero|placa]) en la
     * estructura que se guarda. Los no entregados quedan {entregado: false}.
     */
    public static function checklistDesdeFormulario(array $entrada): array
    {
        $salida = [];
        foreach (self::CHECKLIST_DETALLE as $clave => $campos) {
            $item = (array) ($entrada[$clave] ?? []);
            $entregado = !empty($item['entregado']);
            $fila = ['entregado' => $entregado];
            if ($entregado) {
                foreach ($campos as $c) {
                    $v = $item[$c] ?? null;
                    if ($c === 'cantidad') {
                        $fila[$c] = max(1, (int) ($v ?: 1));
                    } elseif ($c === 'placa') {
                        $fila[$c] = self::normalizarPlaca($v) ?: null;
                    } else {
                        $fila[$c] = trim((string) $v) !== '' ? trim((string) $v) : null;
                    }
                }
            }
            $salida[$clave] = $fila;
        }
        return $salida;
    }

    /**
     * Texto legible de una lista guardada. Acepta el formato estructurado y el anterior
     * (clave => bool), p. ej. «Llaves ×2, Parqueadero / tarjeta de parqueo (placa ABC123, n.º 12)».
     */
    public static function describirChecklist(?array $lista): string
    {
        $partes = [];
        foreach ((array) $lista as $clave => $v) {
            $entregado = is_array($v) ? !empty($v['entregado']) : (bool) $v;
            if (!$entregado) {
                continue;
            }
            $txt = self::CHECKLIST[$clave] ?? $clave;
            if (is_array($v)) {
                if (!empty($v['cantidad'])) {
                    $txt .= ' ×' . (int) $v['cantidad'];
                }
                $extra = array_filter([
                    !empty($v['placa']) ? 'placa ' . $v['placa'] : null,
                    !empty($v['numero']) ? 'n.º ' . $v['numero'] : null,
                ]);
                if ($extra) {
                    $txt .= ' (' . implode(', ', $extra) . ')';
                }
            }
            $partes[] = $txt;
        }
        return implode(', ', $partes);
    }

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class, 'id_rsv_reservas');
    }

    public function registroIngreso(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ingreso_user_id');
    }

    public function registroSalida(): BelongsTo
    {
        return $this->belongsTo(User::class, 'salida_user_id');
    }

    public function autorizador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autorizado_por');
    }
}
