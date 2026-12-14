<?php

namespace App\Services\Rsv\Hospedaje;

use App\Models\Rsv\HistorialEstado;
use App\Models\Rsv\Reserva;
use App\Models\Rsv\Status;
use App\Models\User;

/**
 * Transiciones de estado permitidas POR ROL (fuente única para el módulo Hospedador).
 *
 * Los estados son los que ya existen en rsv_statuses; se identifican por nombre (no por id, que
 * puede variar entre bases). Las transiciones de pago (Pendiente → Confirmada) son de
 * Contabilidad en «Verificar» y las de Cancelada / Re asignada son de administración en
 * «Cambiar estado»: este servicio NO las ejecuta.
 */
class ReservaEstadoService
{
    public const PENDIENTE  = 'pendiente';
    public const CONFIRMADA = 'confirmada';
    public const HOSPEDADO  = 'hospedado';
    public const COMPLETADA = 'completada';
    public const CANCELADA  = 'cancelada';
    public const INCUMPLIDA = 'incumplida';
    public const REASIGNADA = 'reasignada';

    /** Patrón LIKE (minúsculas) para hallar cada estado por nombre. */
    private const PATRONES = [
        self::PENDIENTE  => 'pendien%',
        self::CONFIRMADA => '%confirm%',
        self::HOSPEDADO  => '%hosped%',
        self::COMPLETADA => '%complet%',
        self::CANCELADA  => '%cancel%',
        self::INCUMPLIDA => '%incumpl%',
        self::REASIGNADA => '%asignad%',
    ];

    /** rol => [[desde, hacia], …]. Administración puede además hacer lo del hospedador. */
    public const TRANSICIONES = [
        'hospedador' => [
            [self::CONFIRMADA, self::HOSPEDADO],   // ingreso (check-in)
            [self::HOSPEDADO, self::COMPLETADA],   // salida (check-out)
            [self::CONFIRMADA, self::INCUMPLIDA],  // no llegó
        ],
        'administrador' => [
            [self::CONFIRMADA, self::HOSPEDADO],
            [self::PENDIENTE, self::HOSPEDADO],    // ingreso excepcional autorizado (pago sin confirmar)
            [self::HOSPEDADO, self::COMPLETADA],
            [self::CONFIRMADA, self::INCUMPLIDA],
        ],
    ];

    private array $ids = [];

    /** Clave normalizada del estado actual de la reserva (o null si no se reconoce). */
    public function clave(Reserva $reserva): ?string
    {
        $nombre = mb_strtolower(trim((string) (optional($reserva->status)->name ?? Status::whereKey($reserva->id_rsv_statuses)->value('name'))));
        return self::claveDeNombre($nombre);
    }

    /** "Hospedado / En Curso" → hospedado, etc. (mismo criterio que PATRONES). */
    public static function claveDeNombre(string $nombre): ?string
    {
        $n = mb_strtolower(trim($nombre));
        foreach (self::PATRONES as $clave => $patron) {
            $frag = trim($patron, '%');
            $ok = str_starts_with($patron, '%') ? str_contains($n, $frag) : str_starts_with($n, $frag);
            if ($ok) {
                return $clave;
            }
        }
        return null;
    }

    public function idEstado(string $clave): int
    {
        if (!isset($this->ids[$clave])) {
            $id = Status::whereRaw('LOWER(name) LIKE ?', [self::PATRONES[$clave]])->orderBy('id')->value('id');
            if (!$id) {
                throw new TransicionNoPermitida('No existe el estado «' . $clave . '» en el catálogo de estados.');
            }
            $this->ids[$clave] = (int) $id;
        }
        return $this->ids[$clave];
    }

    public function permitida(string $rol, ?string $desde, string $hacia): bool
    {
        return $desde !== null && in_array([$desde, $hacia], self::TRANSICIONES[$rol] ?? [], true);
    }

    /**
     * Cambia el estado (debe llamarse dentro de una transacción) y deja el historial con el rol.
     *
     * @throws TransicionNoPermitida
     */
    public function transicionar(Reserva $reserva, string $hacia, User $user, string $rol, string $comentario): HistorialEstado
    {
        $desde = $this->clave($reserva);
        if (!$this->permitida($rol, $desde, $hacia)) {
            $nombreDesde = optional($reserva->status)->name ?: ($desde ?? 'desconocido');
            throw new TransicionNoPermitida('No se puede pasar la reserva ' . $reserva->codigo_reserva . ' de «'
                . $nombreDesde . '» a «' . $this->nombre($hacia) . '» con el rol ' . $rol . '.');
        }

        $anterior = (int) $reserva->id_rsv_statuses;
        $nuevo = $this->idEstado($hacia);
        $reserva->update(['id_rsv_statuses' => $nuevo]);
        $reserva->unsetRelation('status');

        return HistorialEstado::create([
            'id_rsv_reservas'          => $reserva->id,
            'id_rsv_statuses_anterior' => $anterior,
            'id_rsv_statuses_nuevo'    => $nuevo,
            'id_user'                  => $user->id,
            'rol'                      => $rol,
            'comentario'               => $comentario,
        ]);
    }

    public function nombre(string $clave): string
    {
        return [
            self::PENDIENTE => 'Pendiente', self::CONFIRMADA => 'Confirmada', self::HOSPEDADO => 'Hospedado / En Curso',
            self::COMPLETADA => 'Completada', self::CANCELADA => 'Cancelada', self::INCUMPLIDA => 'Incumplida',
            self::REASIGNADA => 'Re asignada',
        ][$clave] ?? $clave;
    }
}
