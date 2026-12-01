<?php

namespace App\Policies\Calidad;

use App\Models\Calidad\Documento;
use App\Models\User;
use App\Services\Calidad\CalidadAcceso as A;
use App\Services\Calidad\Permisos\Nivel;
use App\Services\Calidad\Permisos\ResolvedorPermisos;

/**
 * Módulo Calidad · qué puede hacer un usuario con un documento, según su nivel EFECTIVO
 * (ResolvedorPermisos: herencia por carpetas, áreas, piso del área propietaria y techos).
 *
 *  ver → view · descargar → download (vista previa y descarga) · editar → update, newVersion
 *  eliminar → delete · administrar → permisos (gestionar permisos y herencia)
 *
 * Registrar (create / createEnArea): permiso global de escritura + ser editor o responsable del
 * área a cuyo nombre se registra. La carpeta destino exige además «editar» (CarpetaPolicy::registrarEn).
 */
class DocumentoPolicy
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

    public function view(User $user, Documento $documento): bool
    {
        return $this->resolvedor->puede($user, $documento, Nivel::VER);
    }

    public function download(User $user, Documento $documento): bool
    {
        return $this->resolvedor->puede($user, $documento, Nivel::DESCARGAR);
    }

    /** ¿Puede registrar documentos en general? (alguna área donde escribe). */
    public function create(User $user): bool
    {
        return A::areasDondeEscribe($user) !== [];
    }

    /** ¿Puede registrar a nombre de ESTA área? */
    public function createEnArea(User $user, int $areaId): bool
    {
        return A::editaEnArea($user, $areaId);
    }

    public function update(User $user, Documento $documento): bool
    {
        return $this->resolvedor->puede($user, $documento, Nivel::EDITAR);
    }

    public function newVersion(User $user, Documento $documento): bool
    {
        return $this->update($user, $documento);
    }

    public function delete(User $user, Documento $documento): bool
    {
        return $this->resolvedor->puede($user, $documento, Nivel::ELIMINAR);
    }

    /** Gestionar permisos, dejar de heredar y restaurar la herencia. */
    public function permisos(User $user, Documento $documento): bool
    {
        return $this->resolvedor->puede($user, $documento, Nivel::ADMINISTRAR);
    }
}
