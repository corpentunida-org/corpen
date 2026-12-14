<?php

namespace App\Policies\Rsv;

use App\Models\Rsv\Reserva;
use App\Models\User;
use App\Services\Rsv\RsvAcceso;

/**
 * Módulo Hospedador: un hospedador solo ve y opera reservas de los inmuebles que tiene asignados
 * HOY; administración (rsv.hospedaje.autorizar) ve todos. Los pagos NO se autorizan aquí: el
 * hospedador no tiene rsv.pagos.validar y las rutas de transacciones lo exigen.
 */
class ReservaPolicy
{
    public function verHospedaje(User $user, Reserva $reserva): bool
    {
        if (RsvAcceso::hospedajeGlobal($user)) {
            return true;
        }
        if (!$this->tienePermiso($user, RsvAcceso::HOSPEDAJE_OPERAR)) {
            return false;
        }
        return in_array((int) $reserva->id_rsv_catalogo_inmueble, RsvAcceso::inmueblesHospedaje($user), true);
    }

    /** Registrar ingreso, salida, incumplida, notas y novedades de la reserva. */
    public function operarHospedaje(User $user, Reserva $reserva): bool
    {
        return $this->verHospedaje($user, $reserva);
    }

    /** Ingreso excepcional (sin pago confirmado o anticipado con autorización): solo administración. */
    public function autorizarIngresoExcepcional(User $user, Reserva $reserva): bool
    {
        return RsvAcceso::hospedajeGlobal($user);
    }

    private function tienePermiso(User $user, string $permiso): bool
    {
        try {
            return $user->can($permiso);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
