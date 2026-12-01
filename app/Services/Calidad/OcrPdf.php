<?php

namespace App\Services\Calidad;

use Symfony\Component\Process\Process;
use Throwable;

/**
 * OCR de páginas escaneadas con poppler (pdftoppm) + tesseract. Se usa solo si
 * config('documentos.indexacion.ocr') está activo Y los dos programas existen en el contenedor
 * (hoy el Dockerfile no los trae: `apt-get install -y poppler-utils tesseract-ocr tesseract-ocr-spa`).
 */
class OcrPdf
{
    private ?bool $disponible = null;

    public function activo(): bool
    {
        return (bool) config('documentos.indexacion.ocr', false);
    }

    /** Ambos programas responden. Se evalúa una sola vez por instancia. */
    public function disponible(): bool
    {
        if ($this->disponible === null) {
            $this->disponible = $this->responde(['pdftoppm', '-v']) && $this->responde(['tesseract', '--version']);
        }

        return $this->disponible;
    }

    /** Texto reconocido de una página (1..n). Lanza RuntimeException si un programa falla. */
    public function textoDePagina(string $rutaPdf, int $pagina): string
    {
        $base = tempnam(sys_get_temp_dir(), 'calocr');
        @unlink($base);
        $imagen = $base . '.png';

        try {
            $this->ejecutar(['pdftoppm', '-f', (string) $pagina, '-l', (string) $pagina, '-r', '300', '-gray', '-png', '-singlefile', $rutaPdf, $base], 120);

            return $this->ejecutar(['tesseract', $imagen, 'stdout', '-l', (string) config('documentos.indexacion.ocr_idioma', 'spa')], 180);
        } finally {
            @unlink($imagen);
        }
    }

    private function ejecutar(array $comando, int $timeout): string
    {
        $p = new Process($comando, null, null, null, $timeout);
        $p->mustRun();

        return $p->getOutput();
    }

    private function responde(array $comando): bool
    {
        try {
            $p = new Process($comando, null, null, null, 10);
            $p->run();

            return $p->isSuccessful();
        } catch (Throwable) {
            return false;
        }
    }
}
