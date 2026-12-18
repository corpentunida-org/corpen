<?php

namespace App\Services\Asociado;

use App\Models\Asociado\MaeAsociado;
use App\Models\Maestras\MaeTerceros;
use App\Models\User;

/**
 * El correo de un asociado vive en tres sitios: el expediente (mae_asociados.correo_pastor), Terceros
 * (MaeTerceros.email, que el expediente ya sincroniza al guardar) y su cuenta de la app (users.email,
 * con el que inicia sesión y recupera la clave). Antes se cambiaba en Gestión de asociados y la
 * cuenta seguía con el correo viejo: el asociado no podía entrar ni recuperar la contraseña.
 *
 * Solo se toca la cuenta de tipo ASOCIADO con la misma cédula (nid); nunca la de un empleado.
 * La carga masiva por Excel NO pasa por aquí a propósito: un archivo desactualizado podría cambiar
 * de golpe el inicio de sesión de cientos de asociados.
 */
class CorreoAsociado
{
    public static function normalizar(?string $correo): string
    {
        return mb_strtolower(trim((string) $correo));
    }

    /** Cuenta de la app del asociado (solo tipo ASOCIADO). */
    public static function usuario(?string $cedula): ?User
    {
        $cedula = trim((string) $cedula);
        return $cedula === '' ? null : User::where('nid', $cedula)->where('type', 'ASOCIADO')->first();
    }

    /**
     * Mensaje de error si el correo ya pertenece a OTRA cuenta (incluidas las eliminadas, que siguen
     * ocupando el correo). Null si está libre, si es de la misma cuenta o si el asociado no tiene cuenta.
     */
    public static function conflicto(?string $cedula, ?string $correo): ?string
    {
        $correo = self::normalizar($correo);
        $propia = self::usuario($cedula);
        if ($correo === '' || !$propia) {
            return null;
        }

        $otra = User::withTrashed()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$correo])
            ->where('id', '!=', $propia->id)
            ->first();
        if (!$otra) {
            return null;
        }

        $quien = $otra->nid ? 'la cédula ' . $otra->nid : 'otro usuario';
        return 'Ese correo ya lo usa la cuenta de ' . $quien . ($otra->trashed() ? ' (eliminada)' : '')
            . ' en la aplicación. Dos cuentas no pueden tener el mismo correo de inicio de sesión: '
            . 'cambie o elimine primero esa cuenta en Administración → Usuarios.';
    }

    /**
     * Expediente → cuenta: si el correo del expediente cambió, lo pone como correo de inicio de sesión.
     * Un correo vacío no borra el de la cuenta (lo necesita para entrar). Devuelve true si cambió.
     */
    public static function desdeExpediente(MaeAsociado $asociado): bool
    {
        // Solo si el correo cambió en ESTE guardado: editar otro dato de un expediente con un correo
        // viejo no debe pisar el correo que el asociado ya usa para entrar.
        if (!$asociado->wasRecentlyCreated && !$asociado->wasChanged('correo_pastor')) {
            return false;
        }
        $correo = self::normalizar($asociado->correo_pastor);
        $usuario = self::usuario($asociado->cedula);
        if ($correo === '' || !$usuario || self::normalizar($usuario->email) === $correo) {
            return false;
        }

        $anterior = $usuario->email;
        $usuario->forceFill(['email' => $correo])->save();
        self::auditar('Se cambió el correo de inicio de sesión de ' . self::ref($usuario)
            . ' desde Gestión de asociados (antes: ' . $anterior . ')');

        return true;
    }

    /**
     * Cuenta → expediente y Terceros: cuando el correo se cambia en Administración → Usuarios o en el
     * perfil del propio asociado. El expediente, al guardarse, también actualiza Terceros.
     */
    public static function desdeUsuario(User $usuario): void
    {
        if ($usuario->type !== 'ASOCIADO' || !$usuario->nid) {
            return;
        }
        $correo = self::normalizar($usuario->email);
        if ($correo === '') {
            return;
        }

        $asociado = MaeAsociado::where('cedula', $usuario->nid)->first();
        if ($asociado) {
            if (self::normalizar($asociado->correo_pastor) !== $correo) {
                $asociado->correo_pastor = $correo;
                $asociado->save();
            }
            return;
        }

        // Sin expediente: al menos Terceros, que es de donde sale el correo para crear el expediente.
        $tercero = MaeTerceros::where('cod_ter', $usuario->nid)->first();
        if ($tercero && self::normalizar($tercero->email) !== $correo) {
            $tercero->email = $correo;
            $tercero->saveQuietly();
        }
    }

    private static function ref(User $u): string
    {
        return \App\Http\Controllers\AuditoriaController::refUsuario($u);
    }

    private static function auditar(string $accion): void
    {
        if (!auth()->check()) {
            return; // la auditoría registra quién hizo el cambio; sin sesión no hay a quién atribuirlo
        }
        app(\App\Http\Controllers\AuditoriaController::class)->create(mb_substr($accion, 0, 250), 'ASOCIADOS');
    }
}
