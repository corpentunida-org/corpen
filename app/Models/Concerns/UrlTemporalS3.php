<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Enlace temporal (firmado) a un archivo de S3, para listados.
 *
 * NO consulta Storage::exists(): eso es una petición HTTP a S3 por cada fila y hacía que
 * listados con muchos adjuntos tardaran varios segundos. temporaryUrl() solo firma el
 * enlace en local (sin red). Si el archivo no existe, S3 responde 404 al abrir el enlace.
 */
trait UrlTemporalS3
{
    public function urlTemporalS3(?string $nameFile, int $minutos = 5): string
    {
        if (!$nameFile) {
            return '#';
        }
        try {
            return Storage::disk('s3')->temporaryUrl($nameFile, now()->addMinutes($minutos));
        } catch (\Throwable $e) {
            Log::warning('S3: no se pudo firmar ' . $nameFile . ': ' . $e->getMessage());
            return '#';
        }
    }
}
