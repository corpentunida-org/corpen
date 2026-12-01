<?php

namespace App\Services\Calidad\Permisos;

use App\Models\Calidad\Auditoria;
use App\Models\Calidad\Carpeta;
use App\Models\Calidad\Documento;
use App\Models\Calidad\Permiso;
use App\Models\Sgrh\Area;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Módulo Calidad · cambios de permisos (todo auditado e invalidando la caché del resolvedor).
 *
 *  - Solo se editan los permisos de un elemento con permisos PROPIOS; si hereda, primero hay que
 *    «dejar de heredar», que copia los heredados como punto de partida.
 *  - «Restaurar herencia» borra los propios y vuelve a tomar los del padre (las raíces no pueden).
 *  - cal_carpetas.fuente_permisos_id se mantiene aquí y en CarpetaService::mover().
 */
class PermisosService
{
    public function __construct(private ResolvedorPermisos $resolvedor)
    {
    }

    // ── Lectura ───────────────────────────────────────────────────────────────

    /** Permisos que aplican al elemento (los propios o los de su fuente), con sujetos cargados. */
    public function vigentes(Carpeta|Documento $elemento): Collection
    {
        return Permiso::de($this->resolvedor->fuente($elemento))
            ->with(['area:id,nombre,codigo', 'usuario:id,name,email', 'asignador:id,name'])
            ->get()
            ->sortBy(fn (Permiso $p) => [array_search($p->sujeto_type, array_keys(Permiso::SUJETOS)), -$p->nivel, $p->sujeto_nombre])
            ->values();
    }

    /** Resumen de una línea: «SIS (Administrar), CON (Ver), Todos (Ver)». */
    public function resumen(Carpeta|Documento $elemento): string
    {
        $vigentes = $this->vigentes($elemento);
        if ($vigentes->isEmpty()) {
            return 'Sin permisos asignados (solo el área propietaria y el Administrador documental).';
        }

        return $vigentes->map(fn (Permiso $p) => match ($p->sujeto_type) {
            Permiso::AREA    => ($p->area?->codigo ?? '#' . $p->sujeto_id),
            Permiso::USUARIO => ($p->usuario?->name ?? '#' . $p->sujeto_id),
            default          => 'Todos',
        } . ' (' . $p->nivel_nombre . ')')->implode(', ');
    }

    // ── Herencia ──────────────────────────────────────────────────────────────

    /** Deja de heredar: copia los permisos heredados como permisos propios. */
    public function romperHerencia(Carpeta|Documento $elemento, User $user, string $motivo = 'manual'): void
    {
        if (!$elemento->hereda_permisos) {
            return;
        }

        DB::transaction(function () use ($elemento, $user, $motivo) {
            $fuente = $this->resolvedor->fuente($elemento);
            $copiados = Permiso::de($fuente)->get();
            foreach ($copiados as $p) {
                Permiso::create([
                    'permisible_type' => Permiso::tipoDe($elemento), 'permisible_id' => $elemento->id,
                    'sujeto_type' => $p->sujeto_type, 'sujeto_id' => $p->sujeto_id, 'nivel' => $p->nivel, 'asignado_por' => $user->id,
                ]);
            }

            $elemento->update(['hereda_permisos' => false]);
            if ($elemento instanceof Carpeta) {
                // La carpeta y la parte de su subárbol que heredaba de la misma fuente pasan a depender de ella.
                $viejaFuente = (int) $elemento->fuente_permisos_id;
                Carpeta::withTrashed()->where('path', 'like', $elemento->path . '%')
                    ->where('fuente_permisos_id', $viejaFuente)->update(['fuente_permisos_id' => $elemento->id]);
            }
            ResolvedorPermisos::invalidar();

            $this->auditar('herencia.romper', $elemento, [
                'heredaba_de' => $fuente instanceof Carpeta ? $this->resolvedor->ruta($fuente) : null,
                'copiados'    => $copiados->count(),
                'motivo'      => $motivo,
            ], $user);
        });
        $elemento->refresh();
    }

    /** Restaura la herencia: borra los permisos propios y vuelve a tomar los del padre. */
    public function restaurarHerencia(Carpeta|Documento $elemento, User $user): void
    {
        if ($elemento->hereda_permisos) {
            return;
        }
        if ($elemento instanceof Carpeta && !$elemento->parent_id) {
            throw ValidationException::withMessages(['herencia' => 'Una carpeta raíz no tiene de quién heredar: sus permisos siempre son propios.']);
        }

        DB::transaction(function () use ($elemento, $user) {
            $quitados = Permiso::de($elemento)->get();
            Permiso::de($elemento)->delete();

            $elemento->update(['hereda_permisos' => true]);
            if ($elemento instanceof Carpeta) {
                $nuevaFuente = $this->resolvedor->fuenteDeCarpeta((int) $elemento->parent_id);
                Carpeta::withTrashed()->where('path', 'like', $elemento->path . '%')
                    ->where('fuente_permisos_id', $elemento->id)->update(['fuente_permisos_id' => $nuevaFuente]);
            }
            ResolvedorPermisos::invalidar();

            $this->auditar('herencia.restaurar', $elemento, [
                'permisos_quitados' => $quitados->map(fn ($p) => $this->fotoPermiso($p))->all(),
                'hereda_de'         => $this->resolvedor->ruta($this->resolvedor->fuente($elemento->fresh())),
            ], $user);
        });
        $elemento->refresh();
    }

    // ── Asignar / quitar ──────────────────────────────────────────────────────

    /** Agrega un sujeto o cambia su nivel. */
    public function asignar(Carpeta|Documento $elemento, string $sujetoType, ?int $sujetoId, int $nivel, User $user): Permiso
    {
        $this->exigirPropios($elemento);
        if (!Nivel::valido($nivel)) {
            throw ValidationException::withMessages(['nivel' => 'El nivel de permiso no es válido.']);
        }
        $sujetoId = $this->validarSujeto($sujetoType, $sujetoId);

        return DB::transaction(function () use ($elemento, $sujetoType, $sujetoId, $nivel, $user) {
            $clave = ['permisible_type' => Permiso::tipoDe($elemento), 'permisible_id' => $elemento->id,
                'sujeto_type' => $sujetoType, 'sujeto_id' => $sujetoId];
            $existente = Permiso::where($clave)->lockForUpdate()->first();
            $anterior = $existente?->nivel;

            $permiso = Permiso::updateOrCreate($clave, ['nivel' => $nivel, 'asignado_por' => $user->id]);
            if ($anterior !== $nivel) {
                $permiso->load(['area:id,nombre,codigo', 'usuario:id,name']);
                $this->auditar($existente ? 'permiso.cambiar' : 'permiso.asignar', $elemento, [
                    'sujeto' => $permiso->sujeto_nombre, 'sujeto_type' => $sujetoType, 'sujeto_id' => $sujetoId,
                    'antes'  => $anterior ? Nivel::nombre($anterior) : null, 'despues' => Nivel::nombre($nivel),
                ], $user);
            }

            return $permiso;
        });
    }

    public function quitar(Carpeta|Documento $elemento, Permiso $permiso, User $user): void
    {
        $this->exigirPropios($elemento);
        abort_unless($permiso->permisible_type === Permiso::tipoDe($elemento) && $permiso->permisible_id === $elemento->id, 404);

        $permiso->load(['area:id,nombre,codigo', 'usuario:id,name']);
        $permiso->delete();
        $this->auditar('permiso.quitar', $elemento, $this->fotoPermiso($permiso), $user);
    }

    /** Permisos iniciales de una carpeta raíz: el área dueña con «administrar». */
    public function inicializarRaiz(Carpeta $raiz, Area $areaDuena, User $user): void
    {
        $raiz->update(['hereda_permisos' => false, 'fuente_permisos_id' => $raiz->id]);
        Permiso::create([
            'permisible_type' => Permiso::CARPETA, 'permisible_id' => $raiz->id,
            'sujeto_type' => Permiso::AREA, 'sujeto_id' => $areaDuena->id, 'nivel' => Nivel::ADMINISTRAR, 'asignado_por' => $user->id,
        ]);
        $this->auditar('permiso.asignar', $raiz, [
            'sujeto' => "{$areaDuena->codigo} · {$areaDuena->nombre}", 'sujeto_type' => Permiso::AREA, 'sujeto_id' => $areaDuena->id,
            'antes' => null, 'despues' => Nivel::nombre(Nivel::ADMINISTRAR), 'motivo' => 'carpeta raíz nueva',
        ], $user);
    }

    // ── Movimientos ───────────────────────────────────────────────────────────

    /**
     * Qué cambia en los permisos si el elemento pasa a $destino (null = raíz, solo carpetas).
     *
     * @return array{cambia:bool, desde:?string, hacia:?string, subcarpetas:int, documentos:int,
     *               ganan:array<int,string>, pierden:array<int,string>, cambian:array<int,string>, texto:string}
     */
    public function impactoMovimiento(Carpeta|Documento $elemento, ?Carpeta $destino): array
    {
        $sinCambio = ['cambia' => false, 'desde' => null, 'hacia' => null, 'subcarpetas' => 0, 'documentos' => 0,
            'ganan' => [], 'pierden' => [], 'cambian' => [], 'texto' => ''];

        // Con permisos propios, o una carpeta que va a la raíz (se le copian los que tenía): no cambia nada.
        if (!$elemento->hereda_permisos || ($elemento instanceof Carpeta && $destino === null)) {
            return $sinCambio;
        }

        $viejaFuente = $elemento instanceof Carpeta
            ? (int) $elemento->fuente_permisos_id
            : $this->resolvedor->fuenteDeCarpeta((int) $elemento->carpeta_id);
        $nuevaFuente = $this->resolvedor->fuenteDeCarpeta((int) $destino->id);
        if ($viejaFuente === $nuevaFuente) {
            return $sinCambio;
        }

        $antes = $this->porSujeto(Carpeta::withTrashed()->find($viejaFuente));
        $despues = $this->porSujeto(Carpeta::withTrashed()->find($nuevaFuente));
        $ganan = $pierden = $cambian = [];
        foreach ($despues as $k => [$nombre, $nivel]) {
            if (!isset($antes[$k])) {
                $ganan[] = "{$nombre} (" . Nivel::nombre($nivel) . ')';
            } elseif ($antes[$k][1] !== $nivel) {
                $cambian[] = "{$nombre}: " . Nivel::nombre($antes[$k][1]) . ' → ' . Nivel::nombre($nivel);
            }
        }
        foreach ($antes as $k => [$nombre, $nivel]) {
            if (!isset($despues[$k])) {
                $pierden[] = "{$nombre} (" . Nivel::nombre($nivel) . ')';
            }
        }

        if ($elemento instanceof Carpeta) {
            $ids = Carpeta::where('path', 'like', $elemento->path . '%')->where('fuente_permisos_id', $viejaFuente)->pluck('id');
            $subcarpetas = $ids->count();
            $documentos = Documento::whereIn('carpeta_id', $ids)->where('hereda_permisos', true)->count();
        } else {
            $subcarpetas = 0;
            $documentos = 1;
        }

        $desde = $this->resolvedor->ruta(Carpeta::withTrashed()->find($viejaFuente));
        $hacia = $this->resolvedor->ruta(Carpeta::withTrashed()->find($nuevaFuente));
        $partes = [];
        if ($ganan) {
            $partes[] = 'Ganan acceso: ' . implode(', ', $ganan) . '.';
        }
        if ($pierden) {
            $partes[] = 'Pierden acceso: ' . implode(', ', $pierden) . '.';
        }
        if ($cambian) {
            $partes[] = 'Cambian de nivel: ' . implode(', ', $cambian) . '.';
        }
        $alcance = $elemento instanceof Carpeta
            ? "{$subcarpetas} carpeta(s) y {$documentos} documento(s)"
            : 'El documento';
        $texto = "{$alcance} dejará(n) de heredar los permisos de «{$desde}» y tomará(n) los de «{$hacia}». "
            . ($partes ? implode(' ', $partes) : 'Los permisos son equivalentes.')
            . ' El área propietaria de cada documento conserva su acceso.';

        // Si los permisos resultan idénticos no hay nada que confirmar (aunque cambie la carpeta fuente).
        $cambia = (bool) ($ganan || $pierden || $cambian);

        return ['cambia' => $cambia, 'desde' => $desde, 'hacia' => $hacia, 'subcarpetas' => $subcarpetas, 'documentos' => $documentos,
            'ganan' => $ganan, 'pierden' => $pierden, 'cambian' => $cambian, 'texto' => $cambia ? $texto : ''];
    }

    // ── Internos ──────────────────────────────────────────────────────────────

    private function exigirPropios(Carpeta|Documento $elemento): void
    {
        if ($elemento->hereda_permisos) {
            throw ValidationException::withMessages(['permisos' => 'Este elemento hereda sus permisos. Usa «Dejar de heredar» para poder modificarlos.']);
        }
    }

    private function validarSujeto(string $tipo, ?int $id): int
    {
        return match ($tipo) {
            Permiso::TODOS   => 0,
            Permiso::AREA    => Area::whereKey((int) $id)->exists() ? (int) $id
                : throw ValidationException::withMessages(['sujeto_id' => 'El área no existe.']),
            Permiso::USUARIO => User::whereKey((int) $id)->exists() ? (int) $id
                : throw ValidationException::withMessages(['sujeto_id' => 'El usuario no existe.']),
            default          => throw ValidationException::withMessages(['sujeto_type' => 'Elige un área, un usuario o «Todos».']),
        };
    }

    /** [clave sujeto => [nombre, nivel]] de los permisos de una fuente. */
    private function porSujeto(?Carpeta $fuente): array
    {
        if (!$fuente) {
            return [];
        }

        return Permiso::de($fuente)->with(['area:id,nombre,codigo', 'usuario:id,name'])->get()
            ->mapWithKeys(fn (Permiso $p) => ["{$p->sujeto_type}:{$p->sujeto_id}" => [$p->sujeto_nombre, $p->nivel]])->all();
    }

    private function fotoPermiso(Permiso $p): array
    {
        return ['sujeto' => $p->sujeto_nombre, 'sujeto_type' => $p->sujeto_type, 'sujeto_id' => $p->sujeto_id, 'nivel' => Nivel::nombre($p->nivel)];
    }

    private function auditar(string $accion, Carpeta|Documento $elemento, array $detalle, User $user): void
    {
        Auditoria::registrar(
            $accion,
            documento: $elemento instanceof Documento ? $elemento : null,
            carpeta: $elemento instanceof Carpeta ? $elemento : null,
            detalle: $detalle,
            userId: $user->id,
        );
    }
}
