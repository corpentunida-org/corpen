<?php

namespace App\Policies\Calidad;

use App\Models\Calidad\Carpeta;
use App\Models\User;
use App\Services\Calidad\CalidadAcceso as A;
use App\Services\Calidad\Permisos\Nivel;
use App\Services\Calidad\Permisos\ResolvedorPermisos;

/**
 * Módulo Calidad · carpetas, según el nivel EFECTIVO del usuario en cada una:
 *
 *  ver         → view (entrar y ver su contenido permitido)
 *  editar      → registrarEn (registrar documentos dentro)
 *  administrar → crear subcarpetas, renombrar, mover, eliminar, gestionar permisos y herencia
 *  Carpetas RAÍZ: crearlas exige calidad.carpetas.gestionar (Matriz de Permisos); al crearla se elige
 *  el área dueña, que recibe «administrar». Mover algo a la raíz exige el mismo permiso.
 */
class CarpetaPolicy
{
    public function __construct(private ResolvedorPermisos $resolvedor)
    {
    }

    public function before(User $user, string $habilidad): ?bool
    {
        if (!A::puede($user, A::ACCEDER)) {
            return false;
        }

        return A::esAdministrador($user) ? true : null;
    }

    public function view(User $user, Carpeta $carpeta): bool
    {
        return $this->resolvedor->puede($user, $carpeta, Nivel::VER);
    }

    /** Crear una carpeta raíz (sin padre). */
    public function crearRaiz(User $user): bool
    {
        return A::puede($user, A::CARPETAS) && A::puede($user, A::ESCRIBIR);
    }

    /** Crear una subcarpeta dentro de $padre. */
    public function crearEn(User $user, Carpeta $padre): bool
    {
        return $this->resolvedor->puede($user, $padre, Nivel::ADMINISTRAR);
    }

    /** Registrar documentos dentro de la carpeta. */
    public function registrarEn(User $user, Carpeta $carpeta): bool
    {
        return $this->resolvedor->puede($user, $carpeta, Nivel::EDITAR);
    }

    public function update(User $user, Carpeta $carpeta): bool
    {
        return $this->resolvedor->puede($user, $carpeta, Nivel::ADMINISTRAR);
    }

    /** Mover $carpeta bajo $destino (null = raíz). */
    public function move(User $user, Carpeta $carpeta, ?Carpeta $destino = null): bool
    {
        if (!$this->update($user, $carpeta)) {
            return false;
        }

        return $destino ? $this->crearEn($user, $destino) : $this->crearRaiz($user);
    }

    public function delete(User $user, Carpeta $carpeta): bool
    {
        return $this->update($user, $carpeta);
    }

    public function permisos(User $user, Carpeta $carpeta): bool
    {
        return $this->update($user, $carpeta);
    }
}
