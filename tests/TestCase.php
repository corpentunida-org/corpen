<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Freno de seguridad: las pruebas solo corren contra la base "testing" (estructura clonada de
     * desarrollo, sin datos).
     *
     * 1. ANTES de arrancar la app (y de traits como RefreshDatabase, que corren dentro de
     *    parent::setUp()) se revisa la variable de entorno.
     * 2. Después se confirma con la conexión real.
     * Si algo no cuadra, la prueba FALLA sin haber escrito nada.
     */
    protected function setUp(): void
    {
        // El historial de migraciones no corre desde cero (dos migraciones crean `users`), así que
        // RefreshDatabase / DatabaseMigrations vaciarían "testing" y la dejarían inservible.
        // Usar Illuminate\Foundation\Testing\DatabaseTransactions (cada prueba se revierte sola).
        $prohibidos = array_intersect(class_uses_recursive(static::class), [
            \Illuminate\Foundation\Testing\RefreshDatabase::class,
            \Illuminate\Foundation\Testing\DatabaseMigrations::class,
            \Illuminate\Foundation\Testing\LazilyRefreshDatabase::class,
            \Illuminate\Foundation\Testing\DatabaseTruncation::class,
        ]);
        if ($prohibidos) {
            throw new RuntimeException(static::class . ' usa ' . class_basename(reset($prohibidos))
                . ': no permitido (borraría la base testing). Usa DatabaseTransactions.');
        }

        $env = $_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE');
        if ($env !== 'testing') {
            throw new RuntimeException("Pruebas detenidas: DB_DATABASE='{$env}'. Solo se permite 'testing' (revisa force=\"true\" en phpunit.xml).");
        }

        parent::setUp();

        $real = DB::selectOne('select database() d')->d;
        if ($real !== 'testing') {
            throw new RuntimeException("Pruebas detenidas: la conexión real es '{$real}', no 'testing'.");
        }
    }
}
