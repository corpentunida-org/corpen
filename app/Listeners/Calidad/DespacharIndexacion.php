<?php

namespace App\Listeners\Calidad;

use App\Events\Calidad\DocumentoRegistrado;
use App\Jobs\Calidad\ProcesarDocumentoJob;

/**
 * Al registrar un documento o subir una nueva versión, programa su indexación en la cola
 * (config documentos.indexacion.cola). Laravel descubre este listener por el tipo del parámetro.
 */
class DespacharIndexacion
{
    public function handle(DocumentoRegistrado $event): void
    {
        ProcesarDocumentoJob::dispatch($event->version->id);
    }
}
