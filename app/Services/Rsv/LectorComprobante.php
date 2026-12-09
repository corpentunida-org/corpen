<?php

namespace App\Services\Rsv;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

/**
 * Lee un comprobante de pago (imagen o PDF) y extrae valor, fecha, entidad,
 * referencia, cédula del pagador y si el destinatario es la Asociación.
 *
 * Todo corre en el servidor (sin servicios externos):
 *  - PDF con texto  → pdftotext (exacto, sin OCR)
 *  - PDF escaneado  → pdftoppm + Tesseract
 *  - Imagen         → preprocesado con GD (gris + ampliación) + Tesseract (spa)
 *
 * Es una AYUDA para precargar el formulario y alertar a quien valida: nunca
 * aprueba un pago. Si algo no se reconoce, el campo vuelve null.
 * Requiere en la imagen Docker: tesseract-ocr, tesseract-ocr-spa, poppler-utils.
 */
class LectorComprobante
{
    private const MESES = [
        'ene' => 1, 'feb' => 2, 'mar' => 3, 'abr' => 4, 'may' => 5, 'jun' => 6,
        'jul' => 7, 'ago' => 8, 'sep' => 9, 'set' => 9, 'oct' => 10, 'nov' => 11, 'dic' => 12,
    ];

    /**
     * Canales reconocibles. El orden importa: las billeteras van primero porque
     * su comprobante menciona también el banco DESTINO (ej. Nequi → "Banco Bancolombia").
     * Cada patrón se busca en el texto normalizado (minúsculas, sin tildes).
     */
    private const CANALES = [
        'Nequi'            => ['nequi', 'salio la plata', 'saliola plata', 'envio a banco', 'envioabanco'],
        'Daviplata'        => ['daviplata'],
        'Dale'             => ['dale!', 'app dale', 'cuenta dale'],
        'Banco de Bogota'  => ['banco de bogota'],
        'AvVillas'         => ['av villas', 'avvillas'],
        'BBVA'             => ['bbva'],
        'Bancolombia'      => ['bancolombia'],
    ];

    /** Texto que identifica a la Asociación como destinataria del pago. */
    private const DESTINATARIO = ['gremial'];

    public function disponible(): bool
    {
        return Process::run('tesseract --version')->successful();
    }

    /**
     * @return array{ok:bool, mensaje:?string, valor:?float, fecha:?string, entidad:?string,
     *               referencia:?string, cedula:?string, destinatario_ok:?bool, fuente:?string, texto:string}
     */
    public function leer(string $ruta, ?string $mime = null): array
    {
        $vacio = ['ok' => false, 'mensaje' => null, 'valor' => null, 'fecha' => null, 'entidad' => null,
            'referencia' => null, 'cedula' => null, 'destinatario_ok' => null, 'fuente' => null, 'texto' => ''];

        if (!is_file($ruta)) {
            return ['mensaje' => 'Archivo no encontrado.'] + $vacio;
        }
        if (!$this->disponible()) {
            Log::warning('LectorComprobante: Tesseract no está instalado en el servidor.');
            return ['mensaje' => 'La lectura automática no está disponible en este momento.'] + $vacio;
        }

        $mime = $mime ?: (mime_content_type($ruta) ?: '');
        try {
            [$textos, $fuente] = str_contains($mime, 'pdf') ? $this->textoPdf($ruta) : [$this->ocrImagen($ruta), 'ocr'];
        } catch (\Throwable $e) {
            Log::warning('LectorComprobante: ' . $e->getMessage());
            return ['mensaje' => 'No se pudo leer el comprobante.'] + $vacio;
        }

        $textos = array_values(array_filter($textos, fn ($t) => trim($t) !== ''));
        if (!$textos) {
            return ['mensaje' => 'No se encontró texto legible en el comprobante.', 'fuente' => $fuente] + $vacio;
        }

        // Cada lectura falla en cosas distintas: se toma la primera que reconozca cada campo
        $datos = $this->interpretar($textos[0]);
        foreach (array_slice($textos, 1) as $otro) {
            foreach ($this->interpretar($otro) as $campo => $valor) {
                $datos[$campo] ??= $valor;
            }
        }
        $texto = implode("\n----\n", $textos);
        // La entidad se decide con TODAS las lecturas: una puede perder "Nequi" y dejar solo el banco destino
        $datos['entidad'] = $this->buscarEntidad($this->normalizar($texto));
        $algo = $datos['valor'] !== null || $datos['fecha'] !== null || $datos['referencia'] !== null || $datos['entidad'] !== null;

        return [
            'ok'      => $algo,
            'mensaje' => $algo ? null : 'No se reconocieron los datos del comprobante.',
            'fuente'  => $fuente,
            'texto'   => $texto,
        ] + $datos;
    }

    /** Extrae los campos de un texto ya leído (público para poder probarlo aparte). */
    public function interpretar(string $texto): array
    {
        $lineas = array_values(array_filter(array_map('trim', preg_split('/\R/u', $texto)), fn ($l) => $l !== ''));
        $norm = $this->normalizar($texto);

        return [
            'valor'           => $this->buscarValor($lineas),
            'fecha'           => $this->buscarFecha($norm),
            'entidad'         => $this->buscarEntidad($norm),
            'referencia'      => $this->buscarReferencia($lineas),
            'cedula'          => $this->buscarCedula($lineas),
            'destinatario_ok' => $this->contiene($norm, self::DESTINATARIO) ? true : null,
        ];
    }

    // ───────────────────────── lectura ─────────────────────────

    private function textoPdf(string $ruta): array
    {
        $r = Process::timeout(30)->run(['pdftotext', '-layout', '-l', '2', $ruta, '-']);
        if ($r->successful() && mb_strlen(trim($r->output())) > 20) {
            return [[$r->output()], 'pdf'];
        }
        // PDF escaneado: rasterizar la primera página y pasarla por OCR
        $base = tempnam(sys_get_temp_dir(), 'cmp');
        try {
            Process::timeout(30)->run(['pdftoppm', '-png', '-r', '200', '-f', '1', '-l', '1', '-singlefile', $ruta, $base])->throw();
            return [$this->ocrImagen($base . '.png'), 'pdf-ocr']; // ya es una lista de textos
        } finally {
            @unlink($base);
            @unlink($base . '.png');
        }
    }

    /** Dos lecturas: la imagen original (principal) y la preprocesada (completa lo que falte). */
    private function ocrImagen(string $ruta): array
    {
        $prep = $this->preprocesar($ruta);
        try {
            $textos = [];
            foreach (array_filter([$ruta, $prep]) as $img) {
                $r = Process::timeout(60)->run(['tesseract', $img, '-', '-l', 'spa', '--psm', '6']);
                if ($r->successful()) $textos[] = $r->output();
            }
            return $textos;
        } finally {
            if ($prep) @unlink($prep);
        }
    }

    /** Escala de grises y ampliación (los pantallazos pequeños se leen mucho mejor al doble). */
    private function preprocesar(string $ruta): ?string
    {
        if (!function_exists('imagecreatefromstring')) return null;
        $img = @imagecreatefromstring((string) file_get_contents($ruta));
        if (!$img) return null;

        $w = imagesx($img);
        $h = imagesy($img);
        $factor = $w < 1000 ? min(3, (int) ceil(1400 / max(1, $w))) : 1;
        if ($factor > 1) {
            $big = imagecreatetruecolor($w * $factor, $h * $factor);
            imagefill($big, 0, 0, imagecolorallocate($big, 255, 255, 255));
            imagecopyresampled($big, $img, 0, 0, 0, 0, $w * $factor, $h * $factor, $w, $h);
            $img = $big;
        }
        imagefilter($img, IMG_FILTER_GRAYSCALE);
        imagefilter($img, IMG_FILTER_CONTRAST, -25);

        $salida = tempnam(sys_get_temp_dir(), 'ocr') . '.png';
        imagepng($img, $salida);
        return $salida;
    }

    // ───────────────────────── reglas ─────────────────────────

    /** Valor: primero junto a una etiqueta (Valor, Monto, ¿Cuánto?, Total); si no, el mayor $ del texto. */
    private function buscarValor(array $lineas): ?float
    {
        $etiquetas = '/(valor(\s+pagado|\s+total|\s+transferido)?|monto|cu[aá]nto|total(\s+pagado)?|importe)\b/iu';
        $excluir   = '/(osto\b|osto de|comisi[oó]n|iva|saldo|cuota de manejo)/iu'; // "osto": el OCR a veces pierde la C de "Costo"

        foreach ($lineas as $i => $l) {
            if (!preg_match($etiquetas, $l) || preg_match($excluir, $l)) continue;
            foreach ([$l, $lineas[$i + 1] ?? ''] as $cand) {
                $v = $this->primerMonto($cand);
                if ($v !== null && $v > 0) return $v;
            }
        }

        $mayor = null;
        foreach ($lineas as $l) {
            if (preg_match($excluir, $l)) continue;
            if (preg_match_all('/\$\s?[\d.,]{4,}/u', $l, $m)) {
                foreach ($m[0] as $s) {
                    $v = $this->aNumero($s);
                    if ($v !== null && ($mayor === null || $v > $mayor)) $mayor = $v;
                }
            }
        }
        return ($mayor !== null && $mayor > 0) ? $mayor : null;
    }

    private function primerMonto(string $l): ?float
    {
        return preg_match('/\$?\s?(\d{1,3}(?:[.,]\d{3})+(?:[.,]\d{1,2})?|\d{4,}(?:[.,]\d{1,2})?)/u', $l, $m)
            ? $this->aNumero($m[1]) : null;
    }

    /** "$250.000,00" / "250,000.00" / "250000" → 250000.0 (formato colombiano y anglosajón). */
    private function aNumero(string $s): ?float
    {
        $s = preg_replace('/[^\d.,]/', '', $s);
        if ($s === '') return null;
        if (preg_match('/^(.*)[.,](\d{1,2})$/', $s, $m) && preg_match('/[.,]\d{3}$|^\d+$/', $m[1])) {
            return (float) (preg_replace('/\D/', '', $m[1]) . '.' . $m[2]);
        }
        return (float) preg_replace('/\D/', '', $s);
    }

    /** Fecha en formatos de comprobante: "1 de diciembre de 2026", "nov 26 2026", "26nov2026", "02/03/2026". */
    private function buscarFecha(string $n): ?string
    {
        $mes = '(ene|feb|mar|abr|may|jun|jul|ago|sep|set|oct|nov|dic)[a-z]*\.?';
        $intentos = [
            ['/\b(\d{1,2})\s*(?:de\s+)?' . $mes . '\s*(?:de\s+|del\s+)?(\d{4})/u', fn ($m) => [$m[1], $m[2], $m[3]]],
            ['/\b' . $mes . '\s*(\d{1,2}),?\s*(?:de\s+)?(\d{4})/u',                fn ($m) => [$m[2], $m[1], $m[3]]],
            ['/\b(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})\b/u',                     fn ($m) => [$m[1], $m[2], $m[3]]],
            ['/\b(\d{4})[\/\-.](\d{1,2})[\/\-.](\d{1,2})\b/u',                     fn ($m) => [$m[3], $m[2], $m[1]]],
        ];
        foreach ($intentos as [$re, $partes]) {
            if (!preg_match_all($re, $n, $todas, PREG_SET_ORDER)) continue;
            foreach ($todas as $m) {
                [$d, $mm, $a] = $partes($m);
                $mm = ctype_digit((string) $mm) ? (int) $mm : (self::MESES[substr($mm, 0, 3)] ?? 0);
                $d = (int) $d;
                // OCR pega dígitos ("108 diciembre" en vez de "1 de diciembre"): probar el primero solo
                if (($d < 1 || $d > 31) && strlen((string) $d) > 1) $d = (int) substr((string) $d, 0, 1);
                if (checkdate($mm, $d, (int) $a)) {
                    return sprintf('%04d-%02d-%02d', $a, $mm, $d);
                }
            }
        }
        return null;
    }

    private function buscarEntidad(string $n): ?string
    {
        $n = preg_replace('/\s+/u', ' ', $n); // el nombre puede venir partido en dos líneas
        // "Entidad financiera: X" manda sobre la búsqueda general
        if (preg_match('/entidad\s+financiera\s*:?\s*([a-z ]{3,40})/u', $n, $m)) {
            foreach (self::CANALES as $nombre => $pats) {
                if ($this->contiene($m[1], $pats)) return $nombre;
            }
        }
        foreach (self::CANALES as $nombre => $pats) {
            if ($this->contiene($n, $pats)) return $nombre;
        }
        return null;
    }

    /** Referencia: la etiqueta más específica primero; el valor puede estar en la misma línea o en la siguiente. */
    private function buscarReferencia(array $lineas): ?string
    {
        $etiquetas = [
            '/\breferencia\b/iu',
            '/n[uú]mero\s+de\s+(transacci[oó]n|aprobaci[oó]n|comprobante)/iu',
            '/\bcomprobante\s*([nm]o\b\.?|n[°º]|#)/iu', // OCR lee "No." como "Mo."
            '/\bcus\b/iu',
            '/\baprob/iu',
        ];
        foreach ($etiquetas as $re) {
            foreach ($lineas as $i => $l) {
                if (!preg_match($re, $l, $m, PREG_OFFSET_CAPTURE)) continue;
                $resto = mb_substr($l, mb_strlen(substr($l, 0, $m[0][1] + strlen($m[0][0]))));
                foreach ([$resto, $lineas[$i + 1] ?? ''] as $cand) {
                    if (preg_match('/\b([A-Z0-9][A-Z0-9\-]{4,29})\b/u', mb_strtoupper(trim($cand, " :.#")), $v)
                        && preg_match('/\d/', $v[1])) {
                        return $v[1];
                    }
                }
            }
        }
        return null;
    }

    /** Cédula/NIT del PAGADOR (no la del destinatario). Muchos comprobantes no la traen. */
    private function buscarCedula(array $lineas): ?string
    {
        foreach ($lineas as $i => $l) {
            $ln = $this->normalizar($l);
            if (preg_match('/destinatari|beneficiari/u', $ln)) continue;
            // OCR suele dañar la etiqueta ("Nito ce del lente pagador"): se aceptan variantes sueltas
            if (!preg_match('/(\bc\.?\s?c\b|cedula|\bnit\s*o\s*c|documento|identificacion|pagador)/u', $ln)) continue;
            foreach ([$l, $lineas[$i + 1] ?? ''] as $cand) {
                if (preg_match('/\b(\d{6,10})\b/', str_replace(['.', ' '], '', $cand), $m)) return $m[1];
            }
        }
        return null;
    }

    // ───────────────────────── utilidades ─────────────────────────

    private function normalizar(string $s): string
    {
        $s = mb_strtolower($s);
        $s = strtr($s, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
        return preg_replace('/[ \t]+/', ' ', $s);
    }

    private function contiene(string $texto, array $patrones): bool
    {
        foreach ($patrones as $p) {
            if (str_contains($texto, $p)) return true;
        }
        return false;
    }
}
