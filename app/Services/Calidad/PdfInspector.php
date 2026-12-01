<?php

namespace App\Services\Calidad;

use Smalot\PdfParser\Parser;
use Throwable;

/**
 * Lectura del PDF: verificación de que el contenido real es un PDF y metadatos del archivo
 * (título, autor, páginas) para precargar el formulario. Nunca lanza excepción por un PDF raro:
 * devuelve lo que pueda leer.
 */
class PdfInspector
{
    /** El archivo empieza con la firma %PDF- (además de la validación de MIME real). */
    public function esPdf(string $ruta): bool
    {
        $h = @fopen($ruta, 'rb');
        if (!$h) {
            return false;
        }
        $inicio = (string) fread($h, 1024);
        fclose($h);

        return str_contains($inicio, '%PDF-');
    }

    /** ['titulo' => ?, 'autor' => ?, 'paginas' => ?, 'metadatos' => [...]] */
    public function metadatos(string $ruta): array
    {
        try {
            $pdf = (new Parser())->parseFile($ruta);
            $d = $pdf->getDetails();

            $limpiar = fn ($v) => is_string($v) && trim($v) !== '' ? mb_substr(trim(strip_tags($v)), 0, 255) : null;

            return [
                'titulo'    => $limpiar($d['Title'] ?? null),
                'autor'     => $limpiar($d['Author'] ?? null),
                'paginas'   => isset($d['Pages']) ? (int) $d['Pages'] : count($pdf->getPages()),
                'metadatos' => collect($d)->filter(fn ($v) => is_scalar($v))->map(fn ($v) => mb_substr((string) $v, 0, 500))->all(),
            ];
        } catch (Throwable $e) {
            return ['titulo' => null, 'autor' => null, 'paginas' => null, 'metadatos' => ['error_lectura' => mb_substr($e->getMessage(), 0, 300)]];
        }
    }
}
