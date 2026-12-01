<?php

namespace App\Events\Calidad;

use App\Models\Calidad\Documento;
use App\Models\Calidad\Version;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Se dispara (después del commit) al registrar un documento o subir una nueva versión.
 * El paso de indexación escucha este evento para despachar ProcesarDocumentoJob.
 */
class DocumentoRegistrado
{
    use Dispatchable, SerializesModels;

    public function __construct(public Documento $documento, public Version $version, public bool $esNuevaVersion = false)
    {
    }
}
