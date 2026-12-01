<?php

namespace App\Services\Calidad;

use App\Models\Calidad\TipoDocumental;
use App\Models\Sgrh\Area;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Radicado del documento: {CODIGO_AREA}-{TIPO}-{AÑO}-{CONSECUTIVO} → SIS-MAN-2026-0042.
 *
 * El consecutivo es independiente por área + tipo + año y vive en cal_radicado_consecutivos.
 * Se incrementa con INSERT … ON DUPLICATE KEY UPDATE, que deja la fila bloqueada en exclusiva: DEBE
 * llamarse dentro de la transacción que crea el documento, así dos cargas simultáneas esperan una a
 * la otra y nunca obtienen el mismo número (además cal_documentos.radicado es UNIQUE como segunda
 * barrera). Probado con procesos simultáneos en tests/Feature/Calidad/RadicadoConcurrenciaTest.
 */
class RadicadoService
{
    public function siguiente(int $areaId, int $tipoId, ?int $anio = null): string
    {
        if (DB::transactionLevel() === 0) {
            throw new RuntimeException('RadicadoService::siguiente() debe ejecutarse dentro de una transacción.');
        }

        $anio ??= (int) now()->year;
        $area = Area::findOrFail($areaId);
        $tipo = TipoDocumental::findOrFail($tipoId);
        if (blank($area->codigo)) {
            throw new RuntimeException("El área «{$area->nombre}» no tiene código. Configúralo en Calidad → Usuarios por área.");
        }

        // Una sola sentencia atómica: crea la fila con 1 o suma 1, tomando el bloqueo EXCLUSIVO desde
        // el principio. (Antes era INSERT IGNORE + SELECT … FOR UPDATE: el INSERT IGNORE sobre una fila
        // existente toma un bloqueo compartido y dos cargas simultáneas quedaban en deadlock al
        // intentar subirlo a exclusivo.) La fila queda bloqueada hasta el commit del documento.
        $ahora = now();
        DB::statement(
            'insert into cal_radicado_consecutivos (area_id, tipo_documental_id, anio, ultimo, created_at, updated_at)
             values (?, ?, ?, 1, ?, ?)
             on duplicate key update ultimo = ultimo + 1, updated_at = ?',
            [$areaId, $tipoId, $anio, $ahora, $ahora, $ahora]
        );
        $numero = (int) DB::table('cal_radicado_consecutivos')
            ->where(['area_id' => $areaId, 'tipo_documental_id' => $tipoId, 'anio' => $anio])
            ->value('ultimo');

        return $this->formatear($area->codigo, $tipo->codigo, $anio, $numero);
    }

    public function formatear(string $area, string $tipo, int $anio, int $numero): string
    {
        $digitos = (int) config('documentos.radicado.digitos_consecutivo', 4);

        return strtr(config('documentos.radicado.formato', '{AREA}-{TIPO}-{ANIO}-{CONSECUTIVO}'), [
            '{AREA}'        => strtoupper($area),
            '{TIPO}'        => strtoupper($tipo),
            '{ANIO}'        => (string) $anio,
            '{CONSECUTIVO}' => str_pad((string) $numero, $digitos, '0', STR_PAD_LEFT),
        ]);
    }

    /** ¿El texto tiene forma de radicado? (para ir directo al documento desde la búsqueda). */
    public function pareceRadicado(string $texto): bool
    {
        return (bool) preg_match(config('documentos.radicado.patron'), trim($texto));
    }
}
