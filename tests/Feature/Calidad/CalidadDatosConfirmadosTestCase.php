<?php

namespace Tests\Feature\Calidad;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Base para pruebas que necesitan datos CONFIRMADOS (commit), como la búsqueda FULLTEXT: InnoDB
 * no ve en el índice las filas de una transacción abierta, así que DatabaseTransactions no sirve.
 *
 * Antes de cada prueba guarda el número de filas y el id máximo de cada tabla de "testing"; al
 * terminar borra exactamente lo creado (id > máximo previo, o la tabla completa si estaba vacía y
 * no tiene id) y verifica que todos los conteos vuelvan a ser los de antes. Si algo no se puede
 * limpiar, la prueba falla con el nombre de la tabla.
 */
abstract class CalidadDatosConfirmadosTestCase extends CalidadBase
{
    /** @var array<string, int> */
    private array $filasAntes = [];

    /** @var array<string, int> */
    private array $idMaximoAntes = [];

    protected function antesDeCrearDatos(): void
    {
        $this->exigirBaseTesting();

        foreach ($this->tablas() as $tabla) {
            $this->filasAntes[$tabla] = DB::table($tabla)->count();
        }
        foreach ($this->tablasConId() as $tabla) {
            $this->idMaximoAntes[$tabla] = (int) DB::table($tabla)->max('id');
        }

        $this->beforeApplicationDestroyed(fn () => $this->limpiar());
    }

    private function limpiar(): void
    {
        $this->exigirBaseTesting();
        $sinLimpiar = [];

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($this->filasAntes as $tabla => $antes) {
                if (DB::table($tabla)->count() === $antes) {
                    continue;
                }
                if (array_key_exists($tabla, $this->idMaximoAntes)) {
                    DB::table($tabla)->where('id', '>', $this->idMaximoAntes[$tabla])->delete();
                } elseif ($antes === 0) {
                    DB::table($tabla)->delete();
                }
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        foreach ($this->filasAntes as $tabla => $antes) {
            if (($ahora = DB::table($tabla)->count()) !== $antes) {
                $sinLimpiar[] = "{$tabla} ({$antes} → {$ahora})";
            }
        }
        if ($sinLimpiar) {
            throw new RuntimeException('La base testing quedó con datos de la prueba: ' . implode(', ', $sinLimpiar));
        }
    }

    private function exigirBaseTesting(): void
    {
        $base = DB::selectOne('select database() as base')->base;
        if ($base !== 'testing') {
            throw new RuntimeException("Las pruebas con datos confirmados solo corren sobre «testing» (conectado a «{$base}»).");
        }
    }

    private function tablas(): array
    {
        return array_map(fn ($r) => $r->t, DB::select(
            "select table_name as t from information_schema.tables where table_schema = database() and table_type = 'BASE TABLE'"
        ));
    }

    private function tablasConId(): array
    {
        return array_map(fn ($r) => $r->t, DB::select(
            "select c.table_name as t from information_schema.columns c
             join information_schema.tables tb on tb.table_schema = c.table_schema and tb.table_name = c.table_name and tb.table_type = 'BASE TABLE'
             where c.table_schema = database() and c.column_name = 'id' and c.extra like '%auto_increment%'"
        ));
    }
}
