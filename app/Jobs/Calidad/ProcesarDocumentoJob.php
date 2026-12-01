<?php

namespace App\Jobs\Calidad;

use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Version;
use App\Services\Calidad\IndexadorDocumentos;
use App\Services\Calidad\PdfIlegibleException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Indexa una versión de un documento en segundo plano (texto por página → cal_fragmentos).
 * Estados del documento: pendiente → procesando → indexado | error. Se puede reprocesar desde la
 * ficha del documento. Recibe solo el id: si la versión desaparece, el job termina sin error.
 */
class ProcesarDocumentoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 600;
    public array $backoff = [30, 120];

    public function __construct(public int $versionId)
    {
        $this->onQueue(config('documentos.indexacion.cola', 'default'));
    }

    public function handle(IndexadorDocumentos $indexador): void
    {
        $version = Version::find($this->versionId);
        if (!$version) {
            return;
        }

        try {
            $indexador->indexar($version);
        } catch (PdfIlegibleException $e) {
            // Permanente: reintentar no lo arregla.
            $this->fail($e);
        }
    }

    /** Agotados los reintentos (o error permanente): el documento queda en «error». */
    public function failed(?Throwable $e): void
    {
        $mensaje = $e instanceof PdfIlegibleException
            ? $e->getMessage()
            : 'Error inesperado al indexar. Intenta reprocesar; si persiste, revisa el log del servidor.';

        app(IndexadorDocumentos::class)->registrarError($this->versionId, $mensaje);

        $documentoId = Version::whereKey($this->versionId)->value('documento_id');
        Auditoria::create([
            'accion'       => 'documento.indexacion_error',
            'documento_id' => $documentoId,
            'detalle'      => ['version_id' => $this->versionId, 'error' => mb_substr((string) $e?->getMessage(), 0, 500)],
        ]);
        Log::warning('Calidad: falló la indexación', ['version_id' => $this->versionId, 'error' => $e?->getMessage()]);
    }
}
