<?php

namespace App\Services\Calidad;

use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Documento;
use App\Models\Calidad\EstadoDocumento;
use App\Models\Calidad\Serie;
use App\Models\Calidad\TipoDocumental;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Catálogos administrables del módulo: tipos documentales, series/subseries y estados.
 *
 * Reglas:
 *  - Solo se ELIMINA lo que ningún documento ha usado nunca (incluidos los eliminados, que
 *    conservan sus llaves). Lo demás se DESACTIVA: deja de ofrecerse en los formularios pero se
 *    conserva en los documentos que ya lo tienen.
 *  - El código de un tipo documental forma parte del radicado: no cambia una vez usado.
 *  - El código de un estado es interno (lo usan seeders y reglas): no cambia nunca.
 *  - Siempre debe quedar al menos un tipo y un estado activos (el formulario los exige).
 *  - Una subserie no puede tener subseries (dos niveles: serie / subserie).
 */
class CatalogoService
{
    public const CATALOGOS = [
        'tipos'   => ['modelo' => TipoDocumental::class, 'titulo' => 'Tipos documentales', 'singular' => 'tipo documental', 'fk' => 'tipo_documental_id'],
        'series'  => ['modelo' => Serie::class, 'titulo' => 'Series y subseries', 'singular' => 'serie', 'fk' => 'serie_id'],
        'estados' => ['modelo' => EstadoDocumento::class, 'titulo' => 'Estados del documento', 'singular' => 'estado', 'fk' => 'estado_id'],
    ];

    public const COLORES = [
        'success' => 'Verde', 'primary' => 'Azul', 'info' => 'Celeste', 'warning' => 'Amarillo',
        'danger' => 'Rojo', 'secondary' => 'Gris', 'dark' => 'Negro',
    ];

    public function definicion(string $catalogo): array
    {
        abort_unless(isset(self::CATALOGOS[$catalogo]), 404);

        return self::CATALOGOS[$catalogo];
    }

    public function buscar(string $catalogo, int $id): Model
    {
        return $this->definicion($catalogo)['modelo']::findOrFail($id);
    }

    /** Documentos que usan el elemento (incluye los eliminados con soft delete). */
    public function usos(string $catalogo, Model $item): int
    {
        return Documento::withTrashed()->where($this->definicion($catalogo)['fk'], $item->getKey())->count();
    }

    /** @return array<int,int> id => número de documentos, para todo el catálogo en una consulta. */
    public function conteoUsos(string $catalogo): array
    {
        $fk = $this->definicion($catalogo)['fk'];

        return Documento::withTrashed()->whereNotNull($fk)->groupBy($fk)
            ->selectRaw("{$fk} as id, count(*) as total")->pluck('total', 'id')->map(fn ($n) => (int) $n)->all();
    }

    public function crear(string $catalogo, array $datos): Model
    {
        $modelo = $this->definicion($catalogo)['modelo'];
        $item = DB::transaction(fn () => $modelo::create($this->limpiar($catalogo, $datos)));
        Auditoria::registrar('catalogo.crear', detalle: ['catalogo' => $catalogo, 'id' => $item->getKey(), 'datos' => $item->only($item->getFillable())]);

        return $item;
    }

    public function actualizar(string $catalogo, Model $item, array $datos): Model
    {
        $datos = $this->limpiar($catalogo, $datos);

        if ($catalogo === 'estados') {
            unset($datos['codigo']);
        }
        if ($catalogo === 'tipos' && isset($datos['codigo']) && $datos['codigo'] !== $item->codigo && ($n = $this->usos($catalogo, $item)) > 0) {
            throw ValidationException::withMessages(['codigo' => "No se puede cambiar el código: ya hay {$n} documento(s) con radicados que lo usan."]);
        }
        if ($catalogo === 'series' && !empty($datos['parent_id']) && $item->subseries()->exists()) {
            throw ValidationException::withMessages(['parent_id' => 'Esta serie tiene subseries: no puede convertirse en subserie de otra.']);
        }
        if (in_array($catalogo, ['tipos', 'estados'], true) && $item->activo && empty($datos['activo'])) {
            $this->exigirOtroActivo($catalogo, $item);
        }

        $antes = $item->only($item->getFillable());
        $item->update($datos);
        $cambios = array_diff_assoc(array_map('strval', $item->only($item->getFillable())), array_map('strval', $antes));

        if ($cambios) {
            Auditoria::registrar('catalogo.editar', detalle: [
                'catalogo' => $catalogo, 'id' => $item->getKey(),
                'antes' => array_intersect_key($antes, $cambios), 'despues' => array_intersect_key($item->only($item->getFillable()), $cambios),
            ]);
        }

        return $item;
    }

    public function eliminar(string $catalogo, Model $item): void
    {
        $singular = $this->definicion($catalogo)['singular'];
        if (($n = $this->usos($catalogo, $item)) > 0) {
            throw ValidationException::withMessages(['eliminar' => "No se puede eliminar el {$singular} «{$item->nombre}»: lo usan {$n} documento(s). Desactívalo para que no se ofrezca más."]);
        }
        if ($catalogo === 'series' && $item->subseries()->exists()) {
            throw ValidationException::withMessages(['eliminar' => "La serie «{$item->nombre}» tiene subseries: elimínalas o muévelas primero."]);
        }
        if (in_array($catalogo, ['tipos', 'estados'], true) && $item->activo) {
            $this->exigirOtroActivo($catalogo, $item);
        }

        $datos = $item->only($item->getFillable());
        $item->delete();
        Auditoria::registrar('catalogo.eliminar', detalle: ['catalogo' => $catalogo, 'id' => $item->getKey(), 'datos' => $datos]);
    }

    private function exigirOtroActivo(string $catalogo, Model $item): void
    {
        $modelo = $this->definicion($catalogo)['modelo'];
        if (!$modelo::where('activo', true)->whereKeyNot($item->getKey())->exists()) {
            throw ValidationException::withMessages(['activo' => 'Debe quedar al menos un ' . $this->definicion($catalogo)['singular'] . ' activo.']);
        }
    }

    /** Normaliza los campos según el catálogo (códigos en mayúsculas/minúsculas, nulos, booleanos). */
    private function limpiar(string $catalogo, array $d): array
    {
        $d['nombre'] = trim(preg_replace('/\s+/u', ' ', (string) ($d['nombre'] ?? '')));
        $d['activo'] = (bool) ($d['activo'] ?? false);
        if (array_key_exists('codigo', $d)) {
            $d['codigo'] = $catalogo === 'estados' ? mb_strtolower(trim((string) $d['codigo'])) : mb_strtoupper(trim((string) $d['codigo']));
        }

        return match ($catalogo) {
            'series' => array_merge($d, [
                'parent_id'       => ($d['parent_id'] ?? null) ?: null,
                'retencion_anios' => isset($d['retencion_anios']) && $d['retencion_anios'] !== '' ? (int) $d['retencion_anios'] : null,
                'corr_trd_id'     => ($d['corr_trd_id'] ?? null) ?: null,
            ]),
            'estados' => array_merge($d, ['es_vigente' => (bool) ($d['es_vigente'] ?? false), 'orden' => (int) ($d['orden'] ?? 0)]),
            default   => $d,
        };
    }
}
