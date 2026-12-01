<?php

namespace App\Services\Calidad;

use App\Events\Calidad\DocumentoIndexado;
use App\Models\Calidad\Documento;
use App\Models\Calidad\Fragmento;
use App\Models\Calidad\Version;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;
use Throwable;

/**
 * Indexación de una versión de un documento (la ejecuta ProcesarDocumentoJob en segundo plano):
 *
 *  1. Copia el PDF del disco (local o S3) a un archivo temporal.
 *  2. Extrae metadatos técnicos y el texto página por página (smalot/pdfparser).
 *  3. Si una página casi no tiene texto (escaneada) y el OCR está activo y disponible, la reconoce con OCR.
 *  4. Normaliza (minúsculas, sin tildes) y divide en fragmentos con su número de página.
 *  5. Reemplaza los fragmentos en una transacción y deja el documento en «indexado».
 *
 * Solo se indexa la versión vigente: los fragmentos de versiones anteriores se borran, así la
 * búsqueda por contenido siempre responde con el texto actual.
 */
class IndexadorDocumentos
{
    public function __construct(private OcrPdf $ocr)
    {
    }

    /**
     * Devuelve el número de fragmentos guardados, o null si la versión ya no es la vigente
     * (otra versión más nueva se indexará en su propio job).
     *
     * @throws PdfIlegibleException  error permanente (archivo inexistente, PDF dañado o cifrado)
     */
    public function indexar(Version $version): ?int
    {
        $documento = $version->documento()->first();
        if (!$documento || $documento->version_actual !== $version->version) {
            return null;
        }

        $this->marcar($documento, Documento::INDEX_PROCESANDO);
        $inicio = microtime(true);
        $temporal = $this->copiarATemporal($version);

        try {
            [$paginas, $tecnicos] = $this->extraer($temporal);
            [$paginas, $resumen] = $this->completarConOcr($temporal, $paginas);
        } finally {
            @unlink($temporal);
        }

        $fragmentos = [];
        foreach ($paginas as $numero => $texto) {
            foreach ($this->fragmentar($texto) as $orden => $trozo) {
                $fragmentos[] = [
                    'version_id'            => $version->id,
                    'pagina'                => $numero,
                    'orden'                 => $orden,
                    'contenido'             => $trozo,
                    'contenido_normalizado' => DocumentoService::normalizar($trozo),
                ];
            }
        }

        $resumen += [
            'fragmentos'  => count($fragmentos),
            'caracteres'  => array_sum(array_map('mb_strlen', $paginas)),
            'duracion_ms' => (int) round((microtime(true) - $inicio) * 1000),
            'fecha'       => now()->toDateTimeString(),
        ];

        DB::transaction(function () use ($version, $documento, $fragmentos, $tecnicos, $resumen, $paginas) {
            // Fragmentos de TODAS las versiones del documento: solo queda el texto de la vigente.
            Fragmento::whereIn('version_id', Version::where('documento_id', $documento->id)->select('id'))->delete();
            foreach (array_chunk($fragmentos, 200) as $lote) {
                Fragmento::insert($lote);
            }

            $version->forceFill([
                'paginas'   => $version->paginas ?: count($paginas),
                'metadatos' => array_merge($version->metadatos ?? [], $tecnicos, ['indexacion' => $resumen]),
            ])->saveQuietly();

            Documento::whereKey($documento->id)->update([
                'estado_indexacion' => Documento::INDEX_INDEXADO,
                'error_indexacion'  => null,
            ]);
        });

        event(new DocumentoIndexado($documento->fresh(), $version->fresh(), count($fragmentos)));

        return count($fragmentos);
    }

    /** Deja el documento en «error» con un mensaje legible (sin rutas internas). */
    public function registrarError(int $versionId, string $mensaje): void
    {
        $documentoId = Version::whereKey($versionId)->value('documento_id');
        if ($documentoId) {
            Documento::whereKey($documentoId)->update([
                'estado_indexacion' => Documento::INDEX_ERROR,
                'error_indexacion'  => mb_substr($mensaje, 0, 1000),
            ]);
        }
    }

    /**
     * Divide el texto de una página en trozos de hasta N caracteres, cortando en un espacio o
     * salto de línea cuando es posible (nunca a mitad de palabra salvo palabras gigantes).
     *
     * @return string[]
     */
    public function fragmentar(string $texto): array
    {
        $max = max(200, (int) config('documentos.indexacion.caracteres_por_fragmento', 1500));
        $texto = trim($texto);
        $trozos = [];

        while ($texto !== '') {
            if (mb_strlen($texto) <= $max) {
                $trozos[] = $texto;
                break;
            }
            $corte = mb_substr($texto, 0, $max);
            $pos = max((int) mb_strrpos($corte, ' '), (int) mb_strrpos($corte, "\n"));
            if ($pos < (int) ($max / 2)) {
                $pos = $max;   // no hay espacio razonable: corte duro
            }
            $trozos[] = rtrim(mb_substr($texto, 0, $pos));
            $texto = ltrim(mb_substr($texto, $pos));
        }

        return $trozos;
    }

    // ── Internos ──────────────────────────────────────────────────────────────

    private function marcar(Documento $documento, string $estado): void
    {
        Documento::whereKey($documento->id)->update(['estado_indexacion' => $estado, 'error_indexacion' => null]);
    }

    private function copiarATemporal(Version $version): string
    {
        $disco = Storage::disk($version->disco ?: config('documentos.disco'));
        if (!$version->ruta || !$disco->exists($version->ruta)) {
            throw new PdfIlegibleException('El archivo PDF de la versión ' . $version->version . ' no se encuentra en el almacenamiento.');
        }

        $temporal = tempnam(sys_get_temp_dir(), 'caldoc');
        $origen = $disco->readStream($version->ruta);
        $destino = fopen($temporal, 'wb');
        stream_copy_to_stream($origen, $destino);
        fclose($destino);
        if (is_resource($origen)) {
            fclose($origen);
        }

        return $temporal;
    }

    /** @return array{0: array<int,string>, 1: array} texto por página (1..n) y metadatos técnicos */
    private function extraer(string $ruta): array
    {
        try {
            $pdf = (new Parser())->parseFile($ruta);
        } catch (Throwable $e) {
            throw new PdfIlegibleException('No se pudo leer el PDF (posiblemente dañado o cifrado): ' . mb_substr($e->getMessage(), 0, 300), 0, $e);
        }

        $paginas = [];
        foreach ($pdf->getPages() as $i => $pagina) {
            try {
                $paginas[$i + 1] = $this->limpiar($pagina->getText());
            } catch (Throwable) {
                $paginas[$i + 1] = '';   // una página rara no tumba el documento completo
            }
        }

        $d = $pdf->getDetails();
        $cabecera = (string) file_get_contents($ruta, false, null, 0, 1024);
        $tecnicos = array_filter([
            'pdf_version' => preg_match('/%PDF-(\d\.\d)/', $cabecera, $m) ? $m[1] : null,
            'productor'   => is_string($d['Producer'] ?? null) ? mb_substr($d['Producer'], 0, 255) : null,
            'creador'     => is_string($d['Creator'] ?? null) ? mb_substr($d['Creator'], 0, 255) : null,
            'creado_en'   => is_string($d['CreationDate'] ?? null) ? mb_substr($d['CreationDate'], 0, 60) : null,
        ], fn ($v) => $v !== null && $v !== '');

        return [$paginas, $tecnicos];
    }

    /** @return array{0: array<int,string>, 1: array} páginas completadas y resumen de la indexación */
    private function completarConOcr(string $ruta, array $paginas): array
    {
        $minimo = (int) config('documentos.indexacion.min_caracteres_pagina', 20);
        $sinTexto = array_keys(array_filter($paginas, fn ($t) => mb_strlen($t) < $minimo));
        $resumen = ['paginas' => count($paginas), 'paginas_ocr' => 0, 'paginas_sin_texto' => count($sinTexto), 'aviso' => null];

        if (!$sinTexto) {
            return [$paginas, $resumen];
        }

        if (!$this->ocr->activo()) {
            $resumen['aviso'] = count($sinTexto) . ' página(s) sin texto: parece escaneado y el OCR está desactivado. Se puede buscar por metadatos, no por su contenido.';

            return [$paginas, $resumen];
        }
        if (!$this->ocr->disponible()) {
            $resumen['aviso'] = 'El OCR está activado pero pdftoppm/tesseract no están instalados en el servidor; ' . count($sinTexto) . ' página(s) quedaron sin texto.';

            return [$paginas, $resumen];
        }

        foreach ($sinTexto as $n) {
            try {
                $texto = $this->limpiar($this->ocr->textoDePagina($ruta, $n));
                if ($texto !== '') {
                    $paginas[$n] = $texto;
                    $resumen['paginas_ocr']++;
                    $resumen['paginas_sin_texto']--;
                }
            } catch (Throwable $e) {
                $resumen['aviso'] = 'El OCR falló en la página ' . $n . ': ' . mb_substr($e->getMessage(), 0, 200);
            }
        }

        return [$paginas, $resumen];
    }

    /** Quita caracteres de control y espacios repetidos; conserva los saltos de párrafo. */
    private function limpiar(?string $texto): string
    {
        $t = (string) $texto;
        if (!mb_check_encoding($t, 'UTF-8')) {
            $t = mb_convert_encoding($t, 'UTF-8', 'ISO-8859-1');
        }
        $t = preg_replace('/[^\P{C}\n\t]/u', ' ', $t) ?? '';
        $t = preg_replace('/[ \t\x{00A0}]+/u', ' ', $t) ?? '';
        $t = preg_replace('/ *\n */u', "\n", $t) ?? '';
        $t = preg_replace('/\n{3,}/u', "\n\n", $t) ?? '';

        return trim($t);
    }
}
