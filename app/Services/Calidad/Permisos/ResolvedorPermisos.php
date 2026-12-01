<?php

namespace App\Services\Calidad\Permisos;

use App\Models\Calidad\AreaUsuario;
use App\Models\Calidad\Carpeta;
use App\Models\Calidad\Documento;
use App\Models\Calidad\Permiso;
use App\Models\User;
use App\Services\Calidad\CalidadAcceso as A;
use Illuminate\Support\Facades\Cache;

/**
 * Módulo Calidad · permiso EFECTIVO de un usuario sobre una carpeta o documento.
 *
 *   nivel = máx( permiso directo del usuario,
 *                permisos de sus áreas (cada uno acotado por el TECHO de su rol en esa área),
 *                permiso de «todos» )                    ← en la FUENTE efectiva
 *           con piso: área propietaria del documento (editor/responsable → editar, consulta → descargar)
 *           acotado por: sin calidad.documentos.escribir → máximo descargar
 *   Administrador documental → administrar siempre (sus accesos se auditan como tales).
 *
 * Fuente efectiva: el documento si tiene permisos propios; si no, la carpeta indicada por
 * cal_carpetas.fuente_permisos_id de su carpeta (la primera de la ruta con permisos propios).
 *
 * Caché: el «mapa» de un usuario (qué fuentes le dan qué nivel) y el mapa carpeta → fuente se
 * guardan en Cache bajo una VERSIÓN global; cualquier cambio de permisos, de pertenencia a áreas o
 * de la estructura de carpetas llama a invalidar(), que sube la versión y descarta todo de golpe.
 */
class ResolvedorPermisos
{
    private const CLAVE_VERSION = 'calidad:permisos:version';
    private const MINUTOS = 30;

    /** Techo del permiso que llega por un área, según el rol de la persona en ella. */
    public const TECHO_ROL = [
        AreaUsuario::CONSULTA    => Nivel::DESCARGAR,
        AreaUsuario::EDITOR      => Nivel::ELIMINAR,
        AreaUsuario::RESPONSABLE => Nivel::ADMINISTRAR,
    ];

    /** Piso sobre los documentos de su propia área, según el rol. */
    public const PISO_AREA_PROPIETARIA = [
        AreaUsuario::CONSULTA    => Nivel::DESCARGAR,
        AreaUsuario::EDITOR      => Nivel::EDITAR,
        AreaUsuario::RESPONSABLE => Nivel::EDITAR,
    ];

    /** Memoria por petición: [version => [clave => valor]]. */
    private static array $memo = [];

    // ── Invalidación ──────────────────────────────────────────────────────────

    public static function invalidar(): void
    {
        if (!Cache::has(self::CLAVE_VERSION)) {
            Cache::forever(self::CLAVE_VERSION, 1);
        }
        Cache::increment(self::CLAVE_VERSION);
        self::$memo = [];
    }

    private function version(): int
    {
        return (int) Cache::rememberForever(self::CLAVE_VERSION, fn () => 1);
    }

    private function recordar(string $clave, callable $calcular): mixed
    {
        $v = $this->version();
        if (array_key_exists($clave, self::$memo[$v] ?? [])) {
            return self::$memo[$v][$clave];
        }
        self::$memo = [$v => self::$memo[$v] ?? []];   // descarta versiones viejas

        return self::$memo[$v][$clave] = Cache::remember("calidad:permisos:v{$v}:{$clave}", now()->addMinutes(self::MINUTOS), $calcular);
    }

    // ── Mapas ─────────────────────────────────────────────────────────────────

    /**
     * Niveles que el usuario obtiene en cada fuente con permisos propios, ANTES del piso del área
     * propietaria y del techo de escritura: ['carpeta' => [id => nivel], 'documento' => [id => nivel]].
     */
    public function mapa(User $user): array
    {
        return $this->recordar("u{$user->id}:mapa", function () use ($user) {
            $areas = A::areasDe($user);
            $filas = Permiso::query()
                ->where(fn ($q) => $q
                    ->where(fn ($u) => $u->where('sujeto_type', Permiso::USUARIO)->where('sujeto_id', $user->id))
                    ->orWhere(fn ($a) => $a->where('sujeto_type', Permiso::AREA)->whereIn('sujeto_id', array_keys($areas) ?: [0]))
                    ->orWhere('sujeto_type', Permiso::TODOS))
                ->get(['permisible_type', 'permisible_id', 'sujeto_type', 'sujeto_id', 'nivel']);

            $mapa = [Permiso::CARPETA => [], Permiso::DOCUMENTO => []];
            foreach ($filas as $f) {
                $nivel = $f->sujeto_type === Permiso::AREA
                    ? min($f->nivel, self::TECHO_ROL[$areas[$f->sujeto_id]] ?? Nivel::NINGUNO)
                    : $f->nivel;
                $actual = $mapa[$f->permisible_type][$f->permisible_id] ?? Nivel::NINGUNO;
                $mapa[$f->permisible_type][$f->permisible_id] = max($actual, $nivel);
            }

            return $mapa;
        });
    }

    /** carpeta id → id de la carpeta fuente de sus permisos (todas las carpetas, no eliminadas). */
    public function fuentes(): array
    {
        return $this->recordar('fuentes', fn () => Carpeta::query()->pluck('fuente_permisos_id', 'id')
            ->map(fn ($f) => (int) $f)->all());
    }

    /** Ids de las carpetas en las que el usuario tiene al menos $minimo (sin contar el administrador). */
    public function idsCarpetasCon(User $user, int $minimo = Nivel::VER): array
    {
        // El techo de escritura depende de la Matriz de Permisos (no de la versión): va fuera de la caché.
        if ($this->conTecho($user, $minimo) < $minimo) {
            return [];
        }

        return $this->recordar("u{$user->id}:carpetas:{$minimo}", function () use ($user, $minimo) {
            $fuentes = array_flip(array_keys(array_filter($this->mapa($user)[Permiso::CARPETA], fn ($n) => $n >= $minimo)));
            if (!$fuentes) {
                return [];
            }

            return array_keys(array_filter($this->fuentes(), fn ($f) => isset($fuentes[$f])));
        });
    }

    /** Ids de documentos con permisos propios donde el usuario alcanza al menos $minimo. */
    public function idsDocumentosPropiosCon(User $user, int $minimo = Nivel::VER): array
    {
        if ($this->conTecho($user, $minimo) < $minimo) {
            return [];
        }

        return array_keys(array_filter($this->mapa($user)[Permiso::DOCUMENTO], fn ($n) => $n >= $minimo));
    }

    // ── Nivel efectivo ────────────────────────────────────────────────────────

    public function nivelCarpeta(?User $user, Carpeta $carpeta): int
    {
        if (!$user || !A::puede($user, A::ACCEDER)) {
            return Nivel::NINGUNO;
        }
        if (A::esAdministrador($user)) {
            return Nivel::ADMINISTRAR;
        }
        $fuente = (int) ($carpeta->fuente_permisos_id ?: $carpeta->id);

        return $this->conTecho($user, $this->mapa($user)[Permiso::CARPETA][$fuente] ?? Nivel::NINGUNO);
    }

    public function nivelDocumento(?User $user, Documento $documento): int
    {
        if (!$user || !A::puede($user, A::ACCEDER)) {
            return Nivel::NINGUNO;
        }
        if (A::esAdministrador($user)) {
            return Nivel::ADMINISTRAR;
        }

        $mapa = $this->mapa($user);
        $base = $documento->hereda_permisos
            ? $mapa[Permiso::CARPETA][$this->fuenteDeCarpeta((int) $documento->carpeta_id)] ?? Nivel::NINGUNO
            : $mapa[Permiso::DOCUMENTO][$documento->id] ?? Nivel::NINGUNO;

        $rol = A::areasDe($user)[(int) $documento->area_id] ?? null;
        if ($rol) {
            $base = max($base, self::PISO_AREA_PROPIETARIA[$rol]);
        }

        return $this->conTecho($user, $base);
    }

    public function nivel(?User $user, Carpeta|Documento $elemento): int
    {
        return $elemento instanceof Carpeta ? $this->nivelCarpeta($user, $elemento) : $this->nivelDocumento($user, $elemento);
    }

    public function puede(?User $user, Carpeta|Documento $elemento, int $minimo): bool
    {
        return $this->nivel($user, $elemento) >= $minimo;
    }

    /** Sin el permiso global de escritura, nadie pasa de «descargar» (salvo el administrador). */
    public function conTecho(User $user, int $nivel): int
    {
        return A::puede($user, A::ESCRIBIR) ? $nivel : min($nivel, Nivel::DESCARGAR);
    }

    public function fuenteDeCarpeta(int $carpetaId): int
    {
        return $this->fuentes()[$carpetaId] ?? $carpetaId;
    }

    // ── Fuente y explicación ──────────────────────────────────────────────────

    /** Elemento cuyos permisos aplican: el mismo, o la carpeta de la que hereda. */
    public function fuente(Carpeta|Documento $elemento): Carpeta|Documento
    {
        if ($elemento instanceof Documento) {
            if (!$elemento->hereda_permisos) {
                return $elemento;
            }

            return Carpeta::withTrashed()->findOrFail($this->fuenteDeCarpeta((int) $elemento->carpeta_id));
        }

        return $elemento->hereda_permisos
            ? Carpeta::withTrashed()->findOrFail($elemento->fuente_permisos_id ?: $elemento->id)
            : $elemento;
    }

    /**
     * Nivel efectivo con su explicación paso a paso (pantalla «Ver acceso efectivo»).
     *
     * @return array{nivel:int, pasos:array<int, array{tipo:string, texto:string}>, fuente:Carpeta|Documento}
     */
    public function explicar(User $user, Carpeta|Documento $elemento): array
    {
        $fuente = $this->fuente($elemento);
        $pasos = [];
        $fin = function (int $n) use (&$pasos, $fuente) {
            return ['nivel' => $n, 'pasos' => $pasos, 'fuente' => $fuente];
        };

        if (!A::puede($user, A::ACCEDER)) {
            $pasos[] = ['tipo' => 'bloqueo', 'texto' => 'No tiene el permiso calidad.acceder (Matriz de Permisos): no entra al módulo.'];

            return $fin(Nivel::NINGUNO);
        }
        if (A::esAdministrador($user)) {
            $pasos[] = ['tipo' => 'admin', 'texto' => 'Es Administrador documental: acceso total. Sus accesos quedan auditados como administrador.'];

            return $fin(Nivel::ADMINISTRAR);
        }

        $pasos[] = ['tipo' => 'fuente', 'texto' => $fuente instanceof Documento
            ? 'El documento tiene permisos propios.'
            : ($fuente->is($elemento) ? 'La carpeta tiene permisos propios.' : 'Hereda los permisos de la carpeta «' . $this->ruta($fuente) . '».')];

        $areas = A::areasDe($user);
        $filas = Permiso::de($fuente)->with(['area:id,nombre,codigo', 'usuario:id,name'])->get();
        $base = Nivel::NINGUNO;
        foreach ($filas as $f) {
            $nivel = null;
            if ($f->sujeto_type === Permiso::USUARIO && $f->sujeto_id === $user->id) {
                $nivel = $f->nivel;
                $pasos[] = ['tipo' => 'suma', 'texto' => "Permiso directo al usuario: {$f->nivel_nombre}."];
            } elseif ($f->sujeto_type === Permiso::AREA && isset($areas[$f->sujeto_id])) {
                $rol = $areas[$f->sujeto_id];
                $nivel = min($f->nivel, self::TECHO_ROL[$rol]);
                $texto = "Por el área {$f->sujeto_nombre}: {$f->nivel_nombre}";
                $texto .= $nivel < $f->nivel ? " → limitado a " . Nivel::nombre($nivel) . " por su rol «{$rol}» en esa área." : " (su rol: {$rol}).";
                $pasos[] = ['tipo' => 'suma', 'texto' => $texto];
            } elseif ($f->sujeto_type === Permiso::TODOS) {
                $nivel = $f->nivel;
                $pasos[] = ['tipo' => 'suma', 'texto' => "Permiso para todos los usuarios del módulo: {$f->nivel_nombre}."];
            }
            if ($nivel !== null) {
                $base = max($base, $nivel);
            }
        }
        if ($base === Nivel::NINGUNO) {
            $pasos[] = ['tipo' => 'info', 'texto' => 'Ninguno de los permisos de la fuente lo incluye (ni a él ni a sus áreas).'];
        }

        if ($elemento instanceof Documento && ($rol = $areas[(int) $elemento->area_id] ?? null)) {
            $piso = self::PISO_AREA_PROPIETARIA[$rol];
            $pasos[] = ['tipo' => 'piso', 'texto' => 'Pertenece al área propietaria (' . ($elemento->area?->codigo ?? '#' . $elemento->area_id)
                . ") como {$rol}: mínimo " . Nivel::nombre($piso) . ($piso > $base ? ' (sube su nivel).' : ' (no cambia su nivel).')];
            $base = max($base, $piso);
        }

        if (!A::puede($user, A::ESCRIBIR) && $base > Nivel::DESCARGAR) {
            $pasos[] = ['tipo' => 'techo', 'texto' => 'Su perfil no tiene calidad.documentos.escribir (Matriz de Permisos): máximo Descargar.'];
            $base = Nivel::DESCARGAR;
        }

        return $fin($base);
    }

    /** Ruta legible de una carpeta: /Contratos/2026. */
    public function ruta(Carpeta $carpeta): string
    {
        return '/' . $carpeta->ancestros()->push($carpeta)->pluck('nombre')->implode('/');
    }
}
