<?php

namespace App\Http\Controllers\Sgrh\Concerns;

use Illuminate\Http\Request;

/**
 * Orden por columna en los listados de RRHH: lee ?orden=…&dir=asc|desc de la URL y lo valida
 * contra las columnas permitidas de cada pantalla. Los encabezados usan <x-sgrh.th-orden>.
 */
trait OrdenaListado
{
    /** @return array{0: string, 1: string} [orden, dir] */
    protected function ordenSolicitado(Request $request, array $permitidos, string $defecto, string $dirDefecto = 'asc'): array
    {
        $orden = in_array($request->input('orden'), $permitidos, true) ? $request->input('orden') : $defecto;
        $dir = in_array($request->input('dir'), ['asc', 'desc'], true)
            ? $request->input('dir')
            : ($orden === $defecto ? $dirDefecto : 'asc');

        return [$orden, $dir];
    }

    /**
     * ORDER BY sobre una expresión SQL fija (columna o subconsulta del código, nunca del
     * usuario), dejando los vacíos al final en cualquier sentido.
     */
    protected function ordenarPor($query, string $expresion, string $dir, bool $vaciosAlFinal = true)
    {
        $dir = $dir === 'desc' ? 'desc' : 'asc';
        if ($vaciosAlFinal) {
            $query->orderByRaw("{$expresion} IS NULL");
        }

        return $query->orderByRaw("{$expresion} {$dir}");
    }
}
