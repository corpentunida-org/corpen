<?php

namespace App\Services\Calidad;

use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Carpeta;
use App\Models\Calidad\Documento;
use App\Models\User;
use App\Models\Sgrh\Area;
use App\Services\Calidad\CalidadAcceso as A;
use App\Services\Calidad\Permisos\Nivel;
use App\Services\Calidad\Permisos\PermisosService;
use App\Services\Calidad\Permisos\ResolvedorPermisos;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Módulo Calidad · reglas de las carpetas.
 *
 *  - Nombre saneado (sin / \ : * ? " < > |) y único entre hermanas (sin distinguir mayúsculas).
 *  - Jerarquía por parent_id + ruta materializada `path` (/1/5/12/) y `nivel` (0 = raíz).
 *  - Mover actualiza el path y el nivel de TODO el subárbol en una sola consulta.
 *  - Eliminar es soft delete del subárbol y de sus documentos; si hay contenido exige confirmar,
 *    y se niega si el subárbol contiene documentos que el usuario no puede eliminar.
 *  - Permisos: una raíz nace con permisos propios (el área dueña con «administrar»); una subcarpeta
 *    nace heredando. Mover una carpeta que hereda cambia sus permisos según el nuevo padre: si
 *    cambian, se exige confirmar el impacto (PermisosService::impactoMovimiento).
 */
class CarpetaService
{
    public const LARGO_MAXIMO = 150;

    public function __construct(private PermisosService $permisos, private ResolvedorPermisos $resolvedor)
    {
    }

    /** Crea una carpeta. Las raíces requieren el área dueña (queda con «administrar»). */
    public function crear(string $nombre, ?Carpeta $padre, User $user, ?Area $areaDuena = null): Carpeta
    {
        $nombre = $this->sanear($nombre);
        if (!$padre && !$areaDuena) {
            throw ValidationException::withMessages(['area_id' => 'Elige el área dueña de la carpeta raíz: recibirá el permiso «Administrar».']);
        }

        return DB::transaction(function () use ($nombre, $padre, $user, $areaDuena) {
            $this->exigirNombreLibre($nombre, $padre?->id);

            $carpeta = Carpeta::create([
                'nombre'             => $nombre,
                'parent_id'          => $padre?->id,
                'path'               => '/',
                'nivel'              => $padre ? $padre->nivel + 1 : 0,
                'hereda_permisos'    => (bool) $padre,
                'fuente_permisos_id' => $padre ? ($padre->fuente_permisos_id ?: $padre->id) : null,
                'creado_por'         => $user->id,
            ]);
            $carpeta->update(['path' => ($padre?->path ?? '/') . $carpeta->id . '/']);

            Auditoria::registrar('carpeta.crear', carpeta: $carpeta, detalle: ['nombre' => $nombre, 'padre' => $padre?->id], userId: $user->id);
            if (!$padre) {
                $this->permisos->inicializarRaiz($carpeta, $areaDuena, $user);
            }

            return $carpeta->fresh();
        });
    }

    public function renombrar(Carpeta $carpeta, string $nombre, User $user): Carpeta
    {
        $nombre = $this->sanear($nombre);
        if ($nombre === $carpeta->nombre) {
            return $carpeta;
        }

        return DB::transaction(function () use ($carpeta, $nombre, $user) {
            $this->exigirNombreLibre($nombre, $carpeta->parent_id, $carpeta->id);
            $anterior = $carpeta->nombre;
            $carpeta->update(['nombre' => $nombre]);

            Auditoria::registrar('carpeta.renombrar', carpeta: $carpeta, detalle: ['anterior' => $anterior, 'nuevo' => $nombre], userId: $user->id);

            return $carpeta;
        });
    }

    /**
     * Mueve la carpeta (con todo su contenido) bajo $destino, o a la raíz si $destino es null.
     * Si hereda y con el movimiento cambian sus permisos, exige $confirmarPermisos.
     */
    public function mover(Carpeta $carpeta, ?Carpeta $destino, User $user, bool $confirmarPermisos = false): Carpeta
    {
        if ($destino && ($destino->id === $carpeta->id || str_starts_with($destino->path, $carpeta->path))) {
            throw ValidationException::withMessages(['destino' => 'No puedes mover una carpeta dentro de sí misma ni de una de sus subcarpetas.']);
        }
        if ((int) $carpeta->parent_id === (int) $destino?->id) {
            return $carpeta;
        }

        $impacto = $this->permisos->impactoMovimiento($carpeta, $destino);
        if ($impacto['cambia'] && !$confirmarPermisos) {
            throw ValidationException::withMessages(['confirmar_permisos' => 'Al moverla cambian sus permisos. ' . $impacto['texto']]);
        }

        return DB::transaction(function () use ($carpeta, $destino, $user, $impacto) {
            $this->exigirNombreLibre($carpeta->nombre, $destino?->id, $carpeta->id);

            // Permisos: a la raíz se lleva los que tenía (se vuelven propios); bajo otra carpeta, si
            // hereda, la parte de su subárbol que heredaba con ella pasa a la fuente del destino.
            if ($carpeta->hereda_permisos) {
                if (!$destino) {
                    $this->permisos->romperHerencia($carpeta, $user, 'movida a la raíz');
                } else {
                    Carpeta::withTrashed()->where('path', 'like', $carpeta->path . '%')
                        ->where('fuente_permisos_id', (int) $carpeta->fuente_permisos_id)
                        ->update(['fuente_permisos_id' => $this->resolvedor->fuenteDeCarpeta($destino->id)]);
                }
            }

            $viejo = $carpeta->path;
            $nuevo = ($destino?->path ?? '/') . $carpeta->id . '/';
            $delta = ($destino ? $destino->nivel + 1 : 0) - $carpeta->nivel;
            $origen = $carpeta->parent_id;

            $carpeta->update(['parent_id' => $destino?->id]);
            // Todo el subárbol (incluidas las eliminadas, para mantener la ruta coherente).
            DB::table('cal_carpetas')->where('path', 'like', $viejo . '%')->update([
                'path'       => DB::raw('CONCAT(' . DB::getPdo()->quote($nuevo) . ', SUBSTRING(path, ' . (mb_strlen($viejo) + 1) . '))'),
                'nivel'      => DB::raw('nivel + (' . (int) $delta . ')'),
                'updated_at' => now(),
            ]);

            ResolvedorPermisos::invalidar();

            Auditoria::registrar('carpeta.mover', carpeta: $carpeta, detalle: [
                'desde' => $origen, 'hacia' => $destino?->id,
                'permisos' => $impacto['cambia'] ? ['desde' => $impacto['desde'], 'hacia' => $impacto['hacia'],
                    'ganan' => $impacto['ganan'], 'pierden' => $impacto['pierden'], 'cambian' => $impacto['cambian']] : 'sin cambios',
            ], userId: $user->id);

            return $carpeta->fresh();
        });
    }

    /** Cuántas subcarpetas y documentos hay en el subárbol (sin contar la carpeta misma). */
    public function contenido(Carpeta $carpeta): array
    {
        $ids = $this->idsSubarbol($carpeta);

        return [
            'subcarpetas' => count($ids) - 1,
            'documentos'  => Documento::whereIn('carpeta_id', $ids)->count(),
        ];
    }

    /**
     * Soft delete de la carpeta, sus subcarpetas y sus documentos.
     * Si hay contenido y no se confirmó, lanza error pidiendo confirmación.
     */
    public function eliminar(Carpeta $carpeta, User $user, bool $confirmado = false): array
    {
        $ids = $this->idsSubarbol($carpeta);
        $contenido = $this->contenido($carpeta);
        $tieneContenido = $contenido['subcarpetas'] > 0 || $contenido['documentos'] > 0;

        if ($tieneContenido && !$confirmado) {
            throw ValidationException::withMessages(['confirmar' => sprintf(
                'La carpeta «%s» contiene %d subcarpeta(s) y %d documento(s). Confirma para eliminarla con todo su contenido.',
                $carpeta->nombre, $contenido['subcarpetas'], $contenido['documentos'],
            )]);
        }

        $ajenos = Documento::whereIn('carpeta_id', $ids)->count()
            - Documento::conNivel($user, Nivel::ELIMINAR)->whereIn('carpeta_id', $ids)->count();
        if ($ajenos > 0) {
            throw ValidationException::withMessages(['confirmar' => "No puedes eliminar «{$carpeta->nombre}»: contiene {$ajenos} documento(s) que no tienes permiso de eliminar."]);
        }

        DB::transaction(function () use ($ids, $carpeta, $contenido, $user) {
            Documento::whereIn('carpeta_id', $ids)->get()->each->delete();
            Carpeta::whereIn('id', $ids)->orderByDesc('nivel')->get()->each->delete();

            Auditoria::registrar('carpeta.eliminar', carpeta: $carpeta, detalle: $contenido + ['nombre' => $carpeta->nombre], userId: $user->id);
        });

        return $contenido;
    }

    /**
     * Árbol completo para el panel lateral: [carpeta, hijas[]] ordenado por nombre.
     * Si $soloIds viene, se dejan solo esas carpetas (para ocultar carpetas vacías).
     */
    public function arbol(?array $soloIds = null): Collection
    {
        $todas = Carpeta::orderBy('nombre')->get(['id', 'nombre', 'parent_id', 'path', 'nivel']);
        if ($soloIds !== null) {
            $todas = $todas->whereIn('id', $soloIds)->values();
        }
        $porPadre = $todas->groupBy(fn ($c) => (int) $c->parent_id);

        $armar = function (int $padreId) use (&$armar, $porPadre) {
            return ($porPadre[$padreId] ?? collect())->map(fn ($c) => ['carpeta' => $c, 'hijas' => $armar($c->id)])->values();
        };

        return $armar(0);
    }

    /**
     * Ids de las carpetas que tienen algún documento visible para el usuario en su subárbol
     * (las propias y todos sus ancestros). Base de la opción "ocultar carpetas vacías".
     */
    public function idsConDocumentosVisibles(User $user): array
    {
        $paths = Carpeta::whereIn('id', Documento::visiblesPara($user)->whereNotNull('carpeta_id')->distinct()->pluck('carpeta_id'))
            ->pluck('path');

        return $paths->flatMap(fn ($p) => array_map('intval', array_filter(explode('/', $p))))->unique()->values()->all();
    }

    /** Opciones para "Mover a…": todas las carpetas menos la propia y su subárbol. */
    public function destinosPosibles(Carpeta $carpeta): Collection
    {
        return $this->ordenJerarquico(Carpeta::where('path', 'not like', $carpeta->path . '%')->get(['id', 'nombre', 'path', 'nivel']));
    }

    /**
     * Carpetas en orden jerárquico (para selects con sangría). Con $user, solo aquellas donde
     * alcanza $minimo (p. ej. «editar» para registrar documentos, «administrar» para mover).
     */
    public function listaJerarquica(?User $user = null, int $minimo = Nivel::VER): Collection
    {
        $q = Carpeta::query();
        if ($user && !A::esAdministrador($user)) {
            $q->whereIn('id', $this->resolvedor->idsCarpetasCon($user, $minimo) ?: [0]);
        }

        return $this->ordenJerarquico($q->get(['id', 'nombre', 'path', 'nivel', 'hereda_permisos', 'fuente_permisos_id']));
    }

    /**
     * Carpetas que el usuario puede recorrer en el explorador: las que puede ver, las que contienen
     * documentos que puede ver y los ancestros de ambas (para llegar a ellas). null = todas (administrador).
     */
    public function idsNavegables(User $user): ?array
    {
        if (A::esAdministrador($user)) {
            return null;
        }
        $ids = array_unique(array_merge(
            $this->resolvedor->idsCarpetasCon($user, Nivel::VER),
            Documento::visiblesPara($user)->distinct()->pluck('carpeta_id')->map(fn ($id) => (int) $id)->all(),
        ));
        if (!$ids) {
            return [];
        }

        return Carpeta::whereIn('id', $ids)->pluck('path')
            ->flatMap(fn ($p) => array_map('intval', array_filter(explode('/', $p))))->unique()->values()->all();
    }

    public function sanear(string $nombre): string
    {
        $nombre = trim(preg_replace('/\s+/u', ' ', str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], ' ', strip_tags($nombre))));

        if ($nombre === '' || $nombre === '.' || $nombre === '..') {
            throw ValidationException::withMessages(['nombre' => 'Escribe un nombre válido para la carpeta.']);
        }
        if (mb_strlen($nombre) > self::LARGO_MAXIMO) {
            throw ValidationException::withMessages(['nombre' => 'El nombre admite máximo ' . self::LARGO_MAXIMO . ' caracteres.']);
        }

        return $nombre;
    }

    private function exigirNombreLibre(string $nombre, ?int $padreId, ?int $excepto = null): void
    {
        $existe = Carpeta::query()
            ->when($padreId, fn ($q) => $q->where('parent_id', $padreId), fn ($q) => $q->whereNull('parent_id'))
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])
            ->when($excepto, fn ($q) => $q->where('id', '!=', $excepto))
            ->lockForUpdate()
            ->exists();

        if ($existe) {
            throw ValidationException::withMessages(['nombre' => "Ya existe una carpeta llamada «{$nombre}» en esta ubicación."]);
        }
    }

    private function idsSubarbol(Carpeta $carpeta): array
    {
        return Carpeta::where('path', 'like', $carpeta->path . '%')->pluck('id')->all();
    }

    /** Ordena por la cadena de nombres desde la raíz (padre antes que hijas, hermanas por nombre). */
    private function ordenJerarquico(Collection $carpetas): Collection
    {
        $nombres = Carpeta::withTrashed()->pluck('nombre', 'id');

        return $carpetas->sortBy(fn ($c) => collect(explode('/', trim($c->path, '/')))
            ->map(fn ($id) => mb_strtolower($nombres[(int) $id] ?? ''))->implode("\x00"))->values();
    }
}
