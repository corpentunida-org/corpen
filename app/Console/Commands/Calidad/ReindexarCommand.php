<?php

namespace App\Console\Commands\Calidad;

use App\Jobs\Calidad\ProcesarDocumentoJob;
use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Documento;
use App\Models\Sgrh\Area;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Vuelve a indexar (extraer texto del PDF vigente) documentos de Calidad.
 *
 *   php artisan calidad:reindexar CON-MAN-2026-0001 SIS-INF-2026-0003   ← documentos puntuales
 *   php artisan calidad:reindexar --pendientes                          ← pendientes, con error o atascados
 *   php artisan calidad:reindexar --todos --area=SIS                    ← todo un área (o todo, sin --area)
 *
 * Por defecto encola un ProcesarDocumentoJob por documento (lo procesa el worker); --sync lo hace
 * aquí mismo, útil si el worker no está encendido.
 */
class ReindexarCommand extends Command
{
    /** Minutos tras los cuales un documento «procesando» se considera atascado (worker caído). */
    private const MINUTOS_ATASCADO = 60;

    protected $signature = 'calidad:reindexar
        {radicados?* : Radicados (o ids) de los documentos a reindexar}
        {--pendientes : Los pendientes, con error, o atascados en «procesando»}
        {--todos : Todos los documentos (combinable con --area)}
        {--area= : Solo documentos de esta área (código, p. ej. SIS)}
        {--sync : Procesar aquí mismo en vez de encolar}
        {--dry-run : Solo listar qué se reindexaría}';

    protected $description = 'Calidad: vuelve a indexar el texto de los documentos (todos, pendientes o por radicado)';

    public function handle(): int
    {
        $radicados = $this->argument('radicados');
        if (!$radicados && !$this->option('pendientes') && !$this->option('todos')) {
            $this->error('Indica radicados, --pendientes o --todos.');

            return self::INVALID;
        }

        $q = Documento::query()->with('versionVigente');

        if ($radicados) {
            $q->where(fn (Builder $w) => $w->whereIn('radicado', $radicados)
                ->orWhereIn('id', array_filter($radicados, 'ctype_digit')));
        }
        if ($this->option('pendientes')) {
            $q->where(fn (Builder $w) => $w
                ->whereIn('estado_indexacion', [Documento::INDEX_PENDIENTE, Documento::INDEX_ERROR])
                ->orWhere(fn (Builder $p) => $p->where('estado_indexacion', Documento::INDEX_PROCESANDO)
                    ->where('updated_at', '<', now()->subMinutes(self::MINUTOS_ATASCADO))));
        }
        if ($codigo = $this->option('area')) {
            $area = Area::where('codigo', strtoupper($codigo))->first();
            if (!$area) {
                $this->error("No existe un área con código «{$codigo}».");

                return self::INVALID;
            }
            $q->where('area_id', $area->id);
        }

        $documentos = $q->orderBy('id')->get();
        if ($radicados) {
            $encontrados = $documentos->flatMap(fn ($d) => [$d->radicado, (string) $d->id])->all();
            foreach (array_diff($radicados, $encontrados) as $falta) {
                $this->warn("No se encontró el documento «{$falta}» (o está eliminado).");
            }
        }

        $sinVersion = $documentos->whereNull('versionVigente');
        foreach ($sinVersion as $d) {
            $this->warn("{$d->radicado}: no tiene versión vigente, se omite.");
        }
        $documentos = $documentos->whereNotNull('versionVigente');

        if ($documentos->isEmpty()) {
            $this->info('No hay documentos que reindexar.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            foreach ($documentos as $d) {
                $this->line("[dry-run] {$d->radicado} (v{$d->versionVigente->version}, estado: {$d->estado_indexacion})");
            }
            $this->info("Se reindexarían {$documentos->count()} documento(s).");

            return self::SUCCESS;
        }

        $sync = (bool) $this->option('sync');
        $errores = 0;
        $barra = $this->output->createProgressBar($documentos->count());
        foreach ($documentos as $d) {
            Documento::whereKey($d->id)->update(['estado_indexacion' => Documento::INDEX_PENDIENTE, 'error_indexacion' => null]);
            Auditoria::registrar('documento.reindexar', documento: $d, detalle: [
                'version' => $d->versionVigente->version, 'origen' => 'consola' . ($sync ? ' (sync)' : ''),
            ], userId: null);

            if ($sync) {
                try {
                    ProcesarDocumentoJob::dispatchSync($d->versionVigente->id);
                } catch (\Throwable $e) {
                    $errores++;
                    $this->newLine();
                    $this->error("{$d->radicado}: {$e->getMessage()}");
                }
            } else {
                ProcesarDocumentoJob::dispatch($d->versionVigente->id);
            }
            $barra->advance();
        }
        $barra->finish();
        $this->newLine();

        if ($sync) {
            $conError = Documento::whereIn('id', $documentos->modelKeys())->where('estado_indexacion', Documento::INDEX_ERROR)->count();
            $this->info("Reindexados {$documentos->count()} documento(s); con error: " . max($conError, $errores) . '.');

            return $conError || $errores ? self::FAILURE : self::SUCCESS;
        }

        $this->info("Encolados {$documentos->count()} documento(s) en la cola «" . config('documentos.indexacion.cola') . '». Requiere el worker encendido.');

        return self::SUCCESS;
    }
}
