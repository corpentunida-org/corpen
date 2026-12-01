<?php

namespace App\Events\Calidad;

use App\Models\Calidad\Documento;
use App\Models\Calidad\Version;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Se dispara cuando el texto de la versión vigente quedó indexado (listo para la búsqueda por contenido). */
class DocumentoIndexado
{
    use Dispatchable, SerializesModels;

    public function __construct(public Documento $documento, public Version $version, public int $fragmentos)
    {
    }
}
