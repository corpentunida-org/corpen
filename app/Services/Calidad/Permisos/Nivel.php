<?php

namespace App\Services\Calidad\Permisos;

/**
 * Niveles de permiso del módulo Calidad, acumulativos: cada uno incluye a los anteriores.
 *
 *  ver         → ficha, metadatos y aparecer en la búsqueda (sin el PDF)
 *  descargar   → + vista previa y descarga del PDF
 *  editar      → + metadatos, nueva versión, reprocesar; en carpetas: registrar documentos
 *  eliminar    → + eliminar documentos (y subcarpetas vacías)
 *  administrar → + gestionar permisos y herencia; crear, renombrar y mover subcarpetas
 */
final class Nivel
{
    public const NINGUNO     = 0;
    public const VER         = 1;
    public const DESCARGAR   = 2;
    public const EDITAR      = 3;
    public const ELIMINAR    = 4;
    public const ADMINISTRAR = 5;

    public const NOMBRES = [
        self::VER         => 'Ver',
        self::DESCARGAR   => 'Descargar',
        self::EDITAR      => 'Editar',
        self::ELIMINAR    => 'Eliminar',
        self::ADMINISTRAR => 'Administrar',
    ];

    public const DESCRIPCIONES = [
        self::VER         => 'Ve la ficha y los metadatos; aparece en la búsqueda. No abre el PDF.',
        self::DESCARGAR   => 'Además abre la vista previa y descarga el PDF.',
        self::EDITAR      => 'Además edita metadatos, sube versiones y registra documentos en la carpeta.',
        self::ELIMINAR    => 'Además elimina documentos.',
        self::ADMINISTRAR => 'Además gestiona permisos y herencia, y crea, renombra y mueve subcarpetas.',
    ];

    public static function nombre(int $nivel): string
    {
        return self::NOMBRES[$nivel] ?? 'Sin acceso';
    }

    public static function valido(int $nivel): bool
    {
        return isset(self::NOMBRES[$nivel]);
    }
}
