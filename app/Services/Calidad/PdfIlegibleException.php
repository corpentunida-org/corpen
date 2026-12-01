<?php

namespace App\Services\Calidad;

use RuntimeException;

/**
 * Error permanente de indexación (PDF dañado, cifrado o archivo inexistente): reintentar no sirve,
 * así que el job lo marca como error de una vez en lugar de agotar los reintentos.
 */
class PdfIlegibleException extends RuntimeException
{
}
