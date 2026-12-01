<?php

namespace App\Services\Calidad\Busqueda;

use App\Models\Calidad\Carpeta;
use App\Models\Calidad\Documento;
use App\Models\Calidad\Etiqueta;
use App\Models\Calidad\Serie;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Búsqueda con MySQL FULLTEXT (modo booleano) sobre:
 *   - cal_documentos.texto_busqueda      metadatos normalizados (paso 5)
 *   - cal_fragmentos.contenido_normalizado  texto del PDF por página (paso 6)
 *
 * Relevancia: radicado/referencia exacta (1000) > título (40 por término) > palabras clave (30)
 * > asunto (20) > coincidencia en metadatos (hasta 20) > contenido (hasta 15), más un bonus de
 * 5 si el estado es vigente y hasta 5 por antigüedad (decae en 2 años).
 *
 * La consulta SIEMPRE parte de Documento::visiblesPara($user): conteos, páginas, sugerencias y
 * exportación nunca incluyen documentos que el usuario no puede ver.
 */
class BuscadorMysql implements BuscadorDocumentos
{
    private const T = 'cal_documentos';

    public function __construct(private Resaltador $resaltador)
    {
    }

    public function buscar(CriteriosBusqueda $criterios, User $user, int $porPagina = 15, int $pagina = 1): LengthAwarePaginator
    {
        $texto = new ConsultaTexto($criterios->texto);
        $paginado = $this->consulta($criterios, $texto, $user)->paginate($porPagina, ['*'], 'page', max(1, $pagina));

        $docs = $paginado->getCollection();
        $docs->load(['area:id,nombre,codigo', 'tipoDocumental:id,nombre,codigo', 'estado:id,nombre,color,es_vigente', 'carpeta:id,nombre']);
        $this->adornar($docs, $texto);

        return $paginado;
    }

    public function porRadicado(string $texto, User $user): ?Documento
    {
        $x = mb_strtoupper(trim($texto));
        if (!preg_match((string) config('documentos.radicado.patron'), $x)) {
            return null;
        }
        // Acepta el consecutivo sin ceros a la izquierda: SIS-MAN-2026-42 → SIS-MAN-2026-0042.
        $partes = explode('-', $x);
        $ultimo = array_pop($partes);
        $relleno = implode('-', [...$partes, str_pad(ltrim($ultimo, '0') ?: '0', (int) config('documentos.radicado.digitos_consecutivo', 4), '0', STR_PAD_LEFT)]);

        return Documento::query()->visiblesPara($user)->whereIn('radicado', array_unique([$x, $relleno]))->first();
    }

    public function sugerencias(string $texto, User $user, int $limite = 8): array
    {
        $x = trim($texto);
        if (mb_strlen($x) < 2) {
            return [];
        }
        $like = $this->escaparLike(mb_substr($x, 0, 80));
        $visibles = fn () => Documento::query()->visiblesPara($user);

        $radicados = $visibles()->where('radicado', 'like', "{$like}%")->orderByDesc('id')->limit(3)->get(['id', 'radicado', 'titulo'])
            ->map(fn ($d) => ['tipo' => 'radicado', 'texto' => $d->radicado, 'detalle' => $d->titulo, 'documento_id' => $d->id]);
        $titulos = $visibles()->where('titulo', 'like', "%{$like}%")->orderByDesc('fecha_documento')->limit(5)->get(['id', 'radicado', 'titulo'])
            ->map(fn ($d) => ['tipo' => 'titulo', 'texto' => $d->titulo, 'detalle' => $d->radicado, 'documento_id' => $d->id]);
        $etiquetas = Etiqueta::where('nombre', 'like', $this->escaparLike(Etiqueta::normalizar(mb_substr($x, 0, 60))) . '%')
            ->whereHas('documentos', fn ($d) => $d->visiblesPara($user))
            ->orderBy('nombre')->limit(4)->pluck('nombre')
            ->map(fn ($n) => ['tipo' => 'etiqueta', 'texto' => $n, 'detalle' => 'Palabra clave', 'documento_id' => null]);

        return $radicados->concat($titulos)->unique('documento_id')->concat($etiquetas)->take($limite)->values()->all();
    }

    public function exportar(CriteriosBusqueda $criterios, User $user, int $maximo = 5000): Collection
    {
        return $this->consulta($criterios, new ConsultaTexto($criterios->texto), $user)
            ->with(['area:id,nombre,codigo', 'tipoDocumental:id,nombre', 'serie:id,nombre', 'estado:id,nombre', 'carpeta:id,nombre', 'autor:id,name', 'etiquetas:id,nombre'])
            ->limit($maximo)->get();
    }

    // ── Construcción de la consulta ───────────────────────────────────────────

    private function consulta(CriteriosBusqueda $c, ConsultaTexto $t, User $user): Builder
    {
        $T = self::T;
        $q = Documento::query()->visiblesPara($user)->select("{$T}.*");
        $this->filtrar($q, $c);

        if (!$t->vacia()) {
            $this->aplicarTexto($q, $c, $t);
        }

        match (true) {
            $c->orden === 'titulo'                 => $q->orderBy("{$T}.titulo"),
            $c->orden === 'fecha' || $t->vacia()   => $q->orderByDesc("{$T}.fecha_documento"),
            default                                => $q->orderByDesc('puntaje')->orderByDesc("{$T}.fecha_documento"),
        };

        return $q->orderByDesc("{$T}.id");
    }

    private function aplicarTexto(Builder $q, CriteriosBusqueda $c, ConsultaTexto $t): void
    {
        $T = self::T;
        $bool = $t->booleana();
        $exacto = trim($c->texto);

        // Mejor coincidencia de contenido por documento (solo la versión vigente tiene fragmentos).
        if ($bool !== '') {
            $q->leftJoinSub(
                DB::table('cal_fragmentos as f')->join('cal_versiones as v', 'v.id', '=', 'f.version_id')
                    ->whereRaw('MATCH(f.contenido_normalizado) AGAINST (? IN BOOLEAN MODE)', [$bool])
                    ->groupBy('v.documento_id')
                    ->selectRaw('v.documento_id, MAX(MATCH(f.contenido_normalizado) AGAINST (? IN BOOLEAN MODE)) AS puntaje', [$bool]),
                'fc', 'fc.documento_id', '=', "{$T}.id"
            );
        }

        // Candidatos: radicado/referencia exacta, metadatos, contenido, o términos cortos por LIKE.
        $q->where(function (Builder $w) use ($T, $t, $bool, $exacto) {
            $w->where("{$T}.radicado", $exacto)->orWhere("{$T}.referencia_externa", $exacto);
            if ($bool !== '') {
                $w->orWhereRaw("MATCH({$T}.texto_busqueda) AGAINST (? IN BOOLEAN MODE)", [$bool])
                    ->orWhereNotNull('fc.documento_id');
            }
            if ($cortos = $t->noIndexables()) {
                $w->orWhere(function (Builder $l) use ($T, $cortos) {
                    foreach ($cortos as $x) {
                        $l->whereRaw("CONCAT(' ', COALESCE({$T}.texto_busqueda, '')) LIKE ?", ['% ' . $x['texto'] . '%']);
                    }
                });
            }
        });

        // Obligatorios (+palabra): cada uno en los metadatos O en el contenido.
        foreach ($t->requeridos() as $req) {
            $e = $t->booleanaDe($req);
            $e === ''
                ? $q->whereRaw("CONCAT(' ', COALESCE({$T}.texto_busqueda, '')) LIKE ?", ['% ' . $req['texto'] . '%'])
                : $q->where(fn (Builder $w) => $w->whereRaw("MATCH({$T}.texto_busqueda) AGAINST (? IN BOOLEAN MODE)", [$e])
                    ->orWhereExists($this->fragmentoQueCoincide($e)));
        }

        // Exclusiones (-palabra): no deben aparecer ni en metadatos ni en el contenido.
        foreach ($t->excluidos() as $ex) {
            $e = $t->booleanaDe($ex);
            $e === ''
                ? $q->whereRaw("CONCAT(' ', COALESCE({$T}.texto_busqueda, '')) NOT LIKE ?", ['% ' . $ex['texto'] . '%'])
                : $q->whereRaw("NOT MATCH({$T}.texto_busqueda) AGAINST (? IN BOOLEAN MODE)", [$e])
                    ->whereNotExists($this->fragmentoQueCoincide($e));
        }

        // Relevancia. Las columnas usan utf8mb4_unicode_ci: LIKE ya ignora tildes y mayúsculas.
        $sql = "(CASE WHEN {$T}.radicado = ? OR {$T}.referencia_externa = ? THEN 1000 ELSE 0 END)";
        $b = [$exacto, $exacto];
        foreach ($t->positivos() as $termino) {
            $like = '%' . $termino['texto'] . '%';
            $sql .= " + (CASE WHEN {$T}.titulo LIKE ? THEN 40 ELSE 0 END)"
                . " + (CASE WHEN EXISTS (SELECT 1 FROM cal_documento_etiqueta de JOIN cal_etiquetas et ON et.id = de.etiqueta_id"
                . " WHERE de.documento_id = {$T}.id AND et.nombre LIKE ?) THEN 30 ELSE 0 END)"
                . " + (CASE WHEN {$T}.asunto LIKE ? THEN 20 ELSE 0 END)";
            array_push($b, $like, $like, $like);
        }
        if ($bool !== '') {
            $sql .= " + LEAST(MATCH({$T}.texto_busqueda) AGAINST (? IN BOOLEAN MODE), 10) * 2 + LEAST(COALESCE(fc.puntaje, 0), 10) * 1.5";
            $b[] = $bool;
        }
        $sql .= " + (CASE WHEN EXISTS (SELECT 1 FROM cal_estados_documento ed WHERE ed.id = {$T}.estado_id AND ed.es_vigente = 1) THEN 5 ELSE 0 END)"
            . " + 5 * GREATEST(0, 1 - DATEDIFF(CURDATE(), {$T}.fecha_documento) / 730)";

        $q->selectRaw("({$sql}) AS puntaje", $b);
    }

    private function filtrar(Builder $q, CriteriosBusqueda $c): void
    {
        $T = self::T;

        foreach (['area_id', 'tipo_documental_id', 'estado_id', 'subido_por'] as $campo) {
            if (($v = $c->filtro($campo)) !== null) {
                $q->where("{$T}.{$campo}", $v);
            }
        }
        if ($serie = $c->filtro('serie_id')) {   // la serie incluye sus subseries
            $q->where(fn (Builder $w) => $w->where("{$T}.serie_id", $serie)
                ->orWhereIn("{$T}.serie_id", Serie::where('parent_id', $serie)->select('id')));
        }
        foreach (['fecha_desde' => '>=', 'fecha_hasta' => '<='] as $campo => $op) {
            if ($v = $c->filtro($campo)) {
                $q->whereDate("{$T}.fecha_documento", $op, $v);
            }
        }
        foreach (['carga_desde' => '>=', 'carga_hasta' => '<='] as $campo => $op) {
            if ($v = $c->filtro($campo)) {
                $q->whereDate("{$T}.created_at", $op, $v);
            }
        }
        foreach (['emisor', 'destinatario', 'tercero'] as $campo) {
            if ($v = $c->filtro($campo)) {
                $q->where("{$T}.{$campo}", 'like', '%' . $this->escaparLike($v) . '%');
            }
        }
        foreach ($c->filtro('etiquetas', []) as $etiqueta) {
            $q->whereHas('etiquetas', fn ($e) => $e->where('nombre', Etiqueta::normalizar($etiqueta)));
        }
        if ($carpetaId = $c->filtro('carpeta_id')) {
            if ($c->filtro('subcarpetas')) {
                $path = Carpeta::whereKey($carpetaId)->value('path');
                $path
                    ? $q->whereIn("{$T}.carpeta_id", Carpeta::where('path', 'like', $this->escaparLike($path) . '%')->select('id'))
                    : $q->whereRaw('1 = 0');
            } else {
                $q->where("{$T}.carpeta_id", $carpetaId);
            }
        }
        if ($c->filtro('por_vencer')) {
            $q->porVencer((int) config('documentos.alerta_vencimiento_dias', 30));
        }
    }

    /** Agrega título resaltado y el mejor fragmento (con su página) a cada resultado. */
    private function adornar(Collection $docs, ConsultaTexto $t): void
    {
        $mejores = collect();
        $bool = $t->booleana();
        if ($bool !== '' && $docs->isNotEmpty()) {
            $ids = $docs->modelKeys();
            $marcas = implode(',', array_fill(0, count($ids), '?'));
            $mejores = collect(DB::select(
                "SELECT documento_id, pagina, contenido FROM (
                    SELECT v.documento_id, f.pagina, f.contenido, ROW_NUMBER() OVER (
                        PARTITION BY v.documento_id
                        ORDER BY MATCH(f.contenido_normalizado) AGAINST (? IN BOOLEAN MODE) DESC, f.pagina, f.orden) AS rn
                    FROM cal_fragmentos f JOIN cal_versiones v ON v.id = f.version_id
                    WHERE v.documento_id IN ({$marcas}) AND MATCH(f.contenido_normalizado) AGAINST (? IN BOOLEAN MODE)
                ) x WHERE rn = 1",
                [$bool, ...$ids, $bool]
            ))->keyBy('documento_id');
        }

        foreach ($docs as $d) {
            $f = $mejores->get($d->id);
            $html = $f && !$t->vacia() ? $this->resaltador->fragmento($f->contenido, $t) : null;
            $d->setAttribute('fragmento_pagina', $html ? (int) $f->pagina : null);
            $d->setAttribute('fragmento_html', $html ?? ($t->vacia() ? null : $this->resaltador->fragmento((string) $d->asunto, $t)));
            $d->setAttribute('titulo_resaltado', $this->resaltador->todo((string) $d->titulo, $t));
        }
    }

    /** Subconsulta EXISTS: algún fragmento del documento coincide con la expresión booleana. */
    private function fragmentoQueCoincide(string $expresion): \Closure
    {
        return fn ($s) => $s->from('cal_fragmentos as fx')
            ->join('cal_versiones as vx', 'vx.id', '=', 'fx.version_id')
            ->whereColumn('vx.documento_id', self::T . '.id')
            ->whereRaw('MATCH(fx.contenido_normalizado) AGAINST (? IN BOOLEAN MODE)', [$expresion]);
    }

    private function escaparLike(string $v): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $v);
    }
}
