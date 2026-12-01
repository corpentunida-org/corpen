<?php

/*
 * Proceso hijo de RadicadoConcurrenciaTest (no es una prueba). Arranca la aplicación contra la
 * base «testing», espera al instante de inicio común y repite N veces, cada vez en su propia
 * transacción, una de estas operaciones:
 *
 *   radicado  → RadicadoService::siguiente()                       (solo el consecutivo)
 *   registrar → DocumentoService::registrar() completo con un PDF  (archivo, radicado, etiquetas…)
 *
 * Imprime un radicado por línea. Ante cualquier error escribe en STDERR y sale con código 1.
 *
 * Uso: php pedir_radicados.php radicado  {inicio} {cantidad} {area_id} {tipo_id}
 *      php pedir_radicados.php registrar {inicio} {cantidad} {json_datos} {user_id} {ruta_pdf}
 */

use App\Models\User;
use App\Services\Calidad\DocumentoService;
use App\Services\Calidad\RadicadoService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

$raiz = dirname(__DIR__, 4);
require $raiz . '/vendor/autoload.php';
$app = require $raiz . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    $base = DB::selectOne('select database() as base')->base;
    if ($base !== 'testing') {
        throw new RuntimeException("Se esperaba la base «testing» y se conectó a «{$base}».");
    }

    [, $modo, $inicio, $cantidad] = $argv;
    while (microtime(true) < (float) $inicio) {
        usleep(500);
    }

    for ($i = 0; $i < (int) $cantidad; $i++) {
        if ($modo === 'radicado') {
            echo DB::transaction(fn () => app(RadicadoService::class)->siguiente((int) $argv[4], (int) $argv[5])), PHP_EOL;
        } elseif ($modo === 'registrar') {
            $archivo = new UploadedFile($argv[6], 'concurrente.pdf', 'application/pdf', null, true);
            $doc = app(DocumentoService::class)->registrar(json_decode($argv[4], true), $archivo, User::findOrFail((int) $argv[5]));
            echo $doc->radicado, PHP_EOL;
        } else {
            throw new InvalidArgumentException("Modo desconocido: {$modo}");
        }
    }
} catch (Throwable $e) {
    fwrite(STDERR, get_class($e) . ': ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
