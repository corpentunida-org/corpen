<?php

namespace App\Services\Sgrh;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Arma un .xlsx a partir de hojas simples (tableros de permisos y de vacaciones).
 * Cada hoja: ['titulo' => string, 'filas' => array<array>, 'encabezado' => fila del encabezado (1 por defecto)].
 * Los textos se escriben como texto explícito (cédulas sin notación científica, nada se lee como fórmula).
 */
class TableroExcel
{
    /** @return string ruta temporal del archivo generado */
    public static function guardar(array $hojas): string
    {
        $libro = new Spreadsheet();
        foreach (array_values($hojas) as $i => $h) {
            self::hoja($i === 0 ? $libro->getActiveSheet() : $libro->createSheet(), $h['titulo'], $h['filas'], $h['encabezado'] ?? 1);
        }
        $libro->getSheet(0)->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $libro->setActiveSheetIndex(0);
        $ruta = tempnam(sys_get_temp_dir(), 'tablero') . '.xlsx';
        (new Xlsx($libro))->save($ruta);

        return $ruta;
    }

    /** Filas de la hoja Resumen: título, alcance, filtros e indicadores (encabezado en la fila que devuelve). */
    public static function resumen(string $titulo, string $alcance, array $filtrosTexto, array $indicadores): array
    {
        $filas = [[$titulo], [$alcance . ' · generado ' . now()->format('d/m/Y H:i')], []];
        foreach ($filtrosTexto as $nombre => $valor) {
            $filas[] = [$nombre, $valor];
        }
        $filas[] = [];
        $encabezado = count($filas) + 1;
        $filas[] = ['Indicador', 'Valor'];
        foreach ($indicadores as $nombre => $valor) {
            $filas[] = [$nombre, $valor];
        }

        return ['titulo' => 'Resumen', 'filas' => $filas, 'encabezado' => $encabezado];
    }

    private static function hoja(Worksheet $hoja, string $titulo, array $filas, int $filaEncabezado): void
    {
        $hoja->setTitle($titulo);
        foreach ($filas as $i => $fila) {
            foreach (array_values($fila) as $j => $valor) {
                $celda = [$j + 1, $i + 1];
                is_int($valor) || is_float($valor)
                    ? $hoja->setCellValue($celda, $valor)
                    : $hoja->setCellValueExplicit($celda, (string) $valor, DataType::TYPE_STRING);
            }
        }
        $ultima = max(1, ...array_map('count', $filas ?: [[]]));
        $rango = 'A' . $filaEncabezado . ':' . Coordinate::stringFromColumnIndex($ultima) . $filaEncabezado;
        $hoja->getStyle($rango)->getFont()->setBold(true);
        $hoja->getStyle($rango)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EEEEEE');
        for ($c = 1; $c <= $ultima; $c++) {
            $hoja->getColumnDimensionByColumn($c)->setAutoSize(true);
        }
        if ($filaEncabezado === 1 && count($filas) > 1) {
            $hoja->freezePane('A2');
            $hoja->setAutoFilter($hoja->calculateWorksheetDimension());
        }
    }
}
