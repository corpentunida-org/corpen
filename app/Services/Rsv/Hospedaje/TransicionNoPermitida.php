<?php

namespace App\Services\Rsv\Hospedaje;

/** Transición de estado o acción de hospedaje no permitida: el mensaje se muestra tal cual al usuario. */
class TransicionNoPermitida extends \DomainException
{
}
