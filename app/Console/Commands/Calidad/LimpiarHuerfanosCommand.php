<?php

namespace App\Console\Commands\Calidad;

use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Etiqueta;
use App\Models\Calidad\Permiso;
use App\Models\Calidad\Version;
use App\Services\Calidad\Permisos\ResolvedorPermisos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Limpieza de restos del módulo Calidad. Se corre a mano (no está programado):
 *
 *   php artisan calidad:limpiar-huerfanos --dry-run     ← primero ver qué haría
 *   php artisan calidad:limpiar-huerfanos
 *
 * Qué limpia:
 *  1. Archivos PDF en el disco que ninguna versión referencia (cargas que fallaron a medias).
 *     Las versiones de documentos eliminados (papelera) SÍ cuentan como referencia: no se tocan.
 *  2. Permisos (cal_permisos) cuyo usuario, área, carpeta o documento ya no existe.
 *  3. Etiquetas que ningún documento usa (tampoco los eliminados).
 * Qué solo reporta: versiones cuyo archivo no está en el disco (no se puede recuperar solo).
 *
 * Salvaguardas: no toca nada creado en las últimas --horas (cargas en curso), y si fuera a borrar
 * más de la mitad de los archivos del disco se detiene (p. ej. una base restaurada que no
 * corresponde a ese disco) salvo que se pase --forzar.
 */
class LimpiarHuerfanosCommand extends Command
{
    protected $signature = 'calidad:limpiar-huerfanos
        {--dry-run : Solo mostrar qué se limpiaría}
        {--horas=24 : No tocar archivos ni etiquetas más recientes que esto}
        {--forzar : Borrar archivos aunque sean más de la mitad de los del disco}';

    protected $description = 'Calidad: borra archivos, permisos y etiquetas huérfanos y reporta versiones sin archivo';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $horas = max(0, (int) $this->option('horas'));
        $limite = now()->subHours($horas);
        $prefijo = $dryRun ? '[dry-run] ' : '';
        $resumen = [];

        // ── 1. Archivos sin versión ─────────────────────────────────────────────
        $disco = config('documentos.disco');
        $base = trim(config('documentos.carpeta_base'), '/');
        $storage = Storage::disk($disco);
        $archivos = $storage->allFiles($base);
        $referenciados = Version::where('disco', $disco)->pluck('ruta')->flip();
        $huerfanos = array_values(array_filter($archivos, fn ($ruta) => !$referenciados->has($ruta)));
        $recientes = 0;
        $huerfanos = array_values(array_filter($huerfanos, function ($ruta) use ($storage, $limite, &$recientes) {
            if ($storage->lastModified($ruta) > $limite->getTimestamp()) {
                $recientes++;

                return false;
            }

            return true;
        }));

        $abortar = count($archivos) >= 10 && count($huerfanos) > count($archivos) / 2 && !$this->option('forzar');
        if ($abortar) {
            $this->error(sprintf(
                'Se borrarían %d de %d archivos del disco «%s». Es demasiado: ¿la base corresponde a este disco? No se borra ningún archivo (usa --forzar si estás seguro).',
                count($huerfanos), count($archivos), $disco));
        }
        foreach ($huerfanos as $ruta) {
            $this->line("{$prefijo}Archivo huérfano: {$ruta}");
            if (!$dryRun && !$abortar) {
                $storage->delete($ruta);
            }
        }
        $resumen['archivos_huerfanos'] = ($abortar || $dryRun) ? 0 : count($huerfanos);
        if ($recientes) {
            $this->line("Archivos sin versión pero recientes (menos de {$horas} h), se conservan: {$recientes}");
        }

        // ── 2. Versiones sin archivo (solo reporte) ─────────────────────────────
        $existentes = array_flip($archivos);
        $sinArchivo = Version::query()->with(['documento' => fn ($q) => $q->withTrashed()->select('id', 'radicado')])
            ->where('disco', $disco)->get(['id', 'documento_id', 'version', 'ruta'])
            ->filter(fn ($v) => !isset($existentes[$v->ruta]));
        foreach ($sinArchivo as $v) {
            $this->warn("Versión sin archivo en el disco: {$v->documento?->radicado} v{$v->version} ({$v->ruta})");
        }

        // ── 3. Permisos huérfanos ───────────────────────────────────────────────
        $permisos = Permiso::query()->where(fn ($q) => $q
            ->where(fn ($w) => $w->where('sujeto_type', Permiso::USUARIO)->whereNotIn('sujeto_id', DB::table('users')->select('id')))
            ->orWhere(fn ($w) => $w->where('sujeto_type', Permiso::AREA)->whereNotIn('sujeto_id', DB::table('sgrh_areas')->select('id')))
            ->orWhere(fn ($w) => $w->where('permisible_type', Permiso::CARPETA)->whereNotIn('permisible_id', DB::table('cal_carpetas')->select('id')))
            ->orWhere(fn ($w) => $w->where('permisible_type', Permiso::DOCUMENTO)->whereNotIn('permisible_id', DB::table('cal_documentos')->select('id'))))
            ->get();
        foreach ($permisos as $p) {
            $this->line("{$prefijo}Permiso huérfano #{$p->id}: {$p->permisible_type} {$p->permisible_id} → {$p->sujeto_type} {$p->sujeto_id}");
        }
        if (!$dryRun && $permisos->isNotEmpty()) {
            Permiso::whereIn('id', $permisos->modelKeys())->delete();
            ResolvedorPermisos::invalidar();
        }
        $resumen['permisos_huerfanos'] = $dryRun ? 0 : $permisos->count();

        // ── 4. Etiquetas sin uso ────────────────────────────────────────────────
        $etiquetas = Etiqueta::query()
            ->whereNotIn('id', DB::table('cal_documento_etiqueta')->select('etiqueta_id'))
            ->where('created_at', '<', $limite)
            ->get(['id', 'nombre']);
        foreach ($etiquetas as $e) {
            $this->line("{$prefijo}Etiqueta sin uso: {$e->nombre}");
        }
        if (!$dryRun && $etiquetas->isNotEmpty()) {
            Etiqueta::whereIn('id', $etiquetas->modelKeys())->delete();
        }
        $resumen['etiquetas_sin_uso'] = $dryRun ? 0 : $etiquetas->count();

        // ── Resumen ─────────────────────────────────────────────────────────────
        $this->newLine();
        $this->table(['Concepto', $dryRun ? 'Se limpiaría' : 'Limpiado'], [
            ['Archivos sin versión', count($huerfanos) . ($abortar ? ' (detenido)' : '')],
            ['Permisos huérfanos', $permisos->count()],
            ['Etiquetas sin uso', $etiquetas->count()],
            ['Versiones sin archivo (solo reporte)', $sinArchivo->count()],
        ]);

        if (!$dryRun && array_sum($resumen) > 0) {
            Auditoria::registrar('mantenimiento.limpieza', detalle: $resumen + ['disco' => $disco], userId: null);
            Log::info('calidad:limpiar-huerfanos', $resumen);
        }

        return $abortar || $sinArchivo->isNotEmpty() ? self::FAILURE : self::SUCCESS;
    }
}
