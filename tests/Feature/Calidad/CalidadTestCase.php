<?php

namespace Tests\Feature\Calidad;

use Illuminate\Foundation\Testing\DatabaseTransactions;

/**
 * Base de la mayoría de pruebas del módulo Calidad: cada prueba corre en una transacción que se
 * revierte (DatabaseTransactions) sobre la base "testing".
 */
abstract class CalidadTestCase extends CalidadBase
{
    use DatabaseTransactions;
}
