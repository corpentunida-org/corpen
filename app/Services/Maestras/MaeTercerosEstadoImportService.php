<?php

namespace App\Services\Maestras;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ExcelReaderException;

class MaeTercerosEstadoImportService
{
    private const TABLA = 'MaeTerceros';

    private const TAMANO_LOTE = 500;

    /**
     * Analiza el archivo sin modificar la base de datos.
     *
     * @return array{total:int,coinciden:int,no_encontrados:int,activos:int,inactivos:int,registros:array}
     */
    public function analizarDesdeExcel(string $rutaArchivo): array
    {
        $registros = $this->prepararRegistros($rutaArchivo);
        $existentes = [];

        foreach (array_chunk(array_column($registros, 'cedula'), self::TAMANO_LOTE) as $lote) {
            $terceros = DB::table(self::TABLA)
                ->whereIn('cod_ter', $lote)
                ->get(['cod_ter', 'cod_est']);

            foreach ($terceros as $tercero) {
                $existentes[(string) $tercero->cod_ter] = $tercero;
            }
        }

        $coinciden = 0;
        $activos = 0;
        $inactivos = 0;

        foreach ($registros as &$registro) {
            $tercero = $existentes[$registro['cedula']] ?? null;
            $registro['coincide'] = $tercero !== null;
            $registro['cod_est_actual'] = $tercero?->cod_est;

            if ($tercero !== null) {
                $coinciden++;
                if ($registro['estado'] === 5) {
                    $activos++;
                } else {
                    $inactivos++;
                }
            }
        }
        unset($registro);

        return [
            'total' => count($registros),
            'coinciden' => $coinciden,
            'no_encontrados' => count($registros) - $coinciden,
            'activos' => $activos,
            'inactivos' => $inactivos,
            'registros' => $registros,
        ];
    }

    /**
     * Actualiza únicamente cod_est en terceros que coinciden por cod_ter.
     *
     * @return array{leidos:int,actualizados:int,no_encontrados:int}
     */
    public function actualizarDesdeExcel(string $rutaArchivo): array
    {
        $registros = $this->prepararRegistros($rutaArchivo);
        $porEstado = [5 => [], 1 => []];

        foreach ($registros as $registro) {
            $porEstado[$registro['estado']][] = $registro['cedula'];
        }

        $coincidencias = 0;

        DB::transaction(function () use ($porEstado, &$coincidencias): void {
            foreach ($porEstado as $estado => $cedulas) {
                foreach (array_chunk($cedulas, self::TAMANO_LOTE) as $lote) {
                    $encontradas = DB::table(self::TABLA)
                        ->whereIn('cod_ter', $lote)
                        ->pluck('cod_ter')
                        ->map(fn ($cedula) => (string) $cedula)
                        ->all();

                    $coincidencias += count($encontradas);

                    if ($encontradas !== []) {
                        DB::table(self::TABLA)
                            ->whereIn('cod_ter', $encontradas)
                            ->update(['cod_est' => $estado]);
                    }
                }
            }
        });

        return [
            'leidos' => count($registros),
            'actualizados' => $coincidencias,
            'no_encontrados' => count($registros) - $coincidencias,
        ];
    }

    /**
     * @return array<int,array{fila:int,cedula:string,estado:int}>
     */
    private function prepararRegistros(string $rutaArchivo): array
    {
        $registros = $this->leerRegistros($rutaArchivo);
        $normalizados = [];
        $vistos = [];
        $errores = [];

        foreach ($registros as $registro) {
            $cedula = $this->normalizarCedula($registro['cedula']);
            $estado = $this->normalizarEstado($registro['estado']);

            if ($cedula === null || $estado === null) {
                $errores[] = "fila {$registro['fila']}: cédula o estado inválido";

                continue;
            }

            if (isset($vistos[$cedula])) {
                $errores[] = "fila {$registro['fila']}: cédula duplicada ({$cedula})";

                continue;
            }

            $vistos[$cedula] = true;
            $normalizados[] = [
                'fila' => $registro['fila'],
                'cedula' => $cedula,
                'estado' => $estado,
            ];
        }

        if ($errores !== []) {
            $detalle = implode('; ', array_slice($errores, 0, 10));
            if (count($errores) > 10) {
                $detalle .= '; y '.(count($errores) - 10).' errores más';
            }

            throw ValidationException::withMessages([
                'archivo_estados' => "No se aplicaron cambios. Corrige el Excel: {$detalle}.",
            ]);
        }

        if ($normalizados === []) {
            throw ValidationException::withMessages([
                'archivo_estados' => 'El Excel no contiene filas con cédula y estado para actualizar.',
            ]);
        }

        return $normalizados;
    }

    /**
     * @return array<int,array{fila:int,cedula:mixed,estado:mixed}>
     */
    private function leerRegistros(string $rutaArchivo): array
    {
        try {
            $tipo = IOFactory::identify($rutaArchivo);
            $reader = IOFactory::createReader($tipo);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($rutaArchivo);
        } catch (ExcelReaderException) {
            throw ValidationException::withMessages([
                'archivo_estados' => 'No se pudo leer el Excel. Verifica que el archivo no esté dañado.',
            ]);
        }

        try {
            foreach ($spreadsheet->getAllSheets() as $sheet) {
                $columnaFinal = $sheet->getHighestColumn();
                $filaFinal = $sheet->getHighestRow();

                for ($filaEncabezado = 1; $filaEncabezado <= min($filaFinal, 15); $filaEncabezado++) {
                    $encabezados = $sheet->rangeToArray(
                        "A{$filaEncabezado}:{$columnaFinal}{$filaEncabezado}",
                        null,
                        false,
                        false
                    )[0];
                    $columnas = $this->mapearEncabezados($encabezados);

                    if (! isset($columnas['cedula'], $columnas['estado'])) {
                        continue;
                    }

                    if ($filaEncabezado >= $filaFinal) {
                        throw ValidationException::withMessages([
                            'archivo_estados' => 'El Excel tiene los encabezados, pero no contiene registros.',
                        ]);
                    }

                    $filas = $sheet->rangeToArray(
                        'A'.($filaEncabezado + 1).':'.$columnaFinal.$filaFinal,
                        null,
                        false,
                        false
                    );
                    $registros = [];

                    foreach ($filas as $indice => $valores) {
                        $cedula = $valores[$columnas['cedula']] ?? null;
                        $estado = $valores[$columnas['estado']] ?? null;

                        if (($cedula === null || trim((string) $cedula) === '')
                            && ($estado === null || trim((string) $estado) === '')) {
                            continue;
                        }

                        $registros[] = [
                            'fila' => $filaEncabezado + $indice + 1,
                            'cedula' => $cedula,
                            'estado' => $estado,
                        ];
                    }

                    if ($registros === []) {
                        throw ValidationException::withMessages([
                            'archivo_estados' => 'El Excel tiene los encabezados, pero no contiene registros.',
                        ]);
                    }

                    return $registros;
                }
            }
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        throw ValidationException::withMessages([
            'archivo_estados' => 'No se encontraron las columnas Cédula y Estado en las primeras filas del Excel.',
        ]);
    }

    private function mapearEncabezados(array $encabezados): array
    {
        $columnas = [];

        foreach ($encabezados as $indice => $encabezado) {
            $nombre = preg_replace(
                '/[^A-Z0-9]/',
                '',
                Str::upper(Str::ascii(trim((string) $encabezado)))
            );

            if ($nombre === 'CEDULA' && ! isset($columnas['cedula'])) {
                $columnas['cedula'] = $indice;
            } elseif ($nombre === 'ESTADO' && ! isset($columnas['estado'])) {
                $columnas['estado'] = $indice;
            }
        }

        return $columnas;
    }

    private function normalizarCedula(mixed $valor): ?string
    {
        $texto = trim((string) $valor);

        if (preg_match('/^\d+$/', $texto)) {
            return $texto;
        }

        if (! is_numeric($texto)) {
            return null;
        }

        $numero = (float) $texto;
        if (! is_finite($numero) || $numero < 0 || floor($numero) !== $numero) {
            return null;
        }

        return sprintf('%.0f', $numero);
    }

    private function normalizarEstado(mixed $valor): ?int
    {
        $estado = Str::upper(Str::ascii(trim((string) $valor)));

        return match ($estado) {
            'ACTIVO', '5' => 5,
            'INACTIVO', '1' => 1,
            default => null,
        };
    }
}
