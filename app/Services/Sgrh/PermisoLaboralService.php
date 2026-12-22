<?php

namespace App\Services\Sgrh;

use App\Http\Controllers\AuditoriaController;
use App\Mail\PermisoLaboralMail;
use App\Models\Sgrh\Empleado;
use App\Models\Sgrh\PermisoSolicitud;
use App\Models\Sgrh\PermisoTipo;
use App\Models\Sgrh\VacacionSolicitud;
use App\Models\User;
use App\Services\Rsv\RsvAcceso;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * SGRH · Permisos laborales. Reglas y flujo en un solo lugar (el controlador solo traduce HTTP):
 *
 * 1. El colaborador (o Talento Humano a su nombre) solicita por días completos o por horas.
 * 2. Paso jefe: lo firma el jefe inmediato del cargo (o el director, si el jefe no tiene usuario).
 *    Misma cadena que vacaciones (VacacionAprobadorResolver).
 * 3. Paso director: lo firma el director del cargo (director_id: el de administración o el
 *    financiero). Se salta si el cargo no tiene director con usuario o si ya firmó él en el paso 1.
 * 4. Paso Talento Humano (permiso sgrh.permiso.th): aprueba eligiendo si es remunerado, con
 *    observación opcional, o rechaza. No aprueba sin soporte si el tipo lo exige.
 * El paso que no tiene firmante se salta: sin jefe ni director con usuario, entra directo a Talento Humano.
 * Nadie resuelve su propia solicitud. Las actualizaciones de estado van con where(estado) para
 * que dos aprobadores simultáneos no resuelvan dos veces.
 */
class PermisoLaboralService
{
    public const PERM_SOLICITAR = 'sgrh.permiso.solicitud.store';
    public const PERM_VER = 'sgrh.permiso.solicitud.index';
    public const PERM_JEFE = 'sgrh.permiso.solicitud.resolver';
    public const PERM_TH = 'sgrh.permiso.th';
    /** Quién recibe el correo del paso de Talento Humano (solo TH; los admins ven la bandeja sin correo). */
    public const PERM_TH_CORREO = 'sgrh.permiso.th.correo';
    public const PERM_TIPOS = 'sgrh.permiso.tipo.gestionar';
    /** Administrador de consulta: ve todos los permisos (bandeja, detalle, soporte, tablero) sin aprobar ni rechazar. */
    public const PERM_CONSULTA = 'sgrh.permiso.consulta';

    /** Días hacia atrás que se aceptan (permisos que se registran después: incapacidad, calamidad). */
    public const DIAS_ATRAS = 60;

    /** Horario laboral en que se aceptan permisos por horas (HH:MM, 24 h). */
    public const HORA_MIN = '06:00';
    public const HORA_MAX = '20:00';

    public function __construct(
        private VacacionAprobadorResolver $resolver,
        private VacacionValidador $validador,
    ) {
    }

    // ── Quién puede qué ──────────────────────────────────────────────────────

    public function empleadoDe(User $user): ?Empleado
    {
        return $this->resolver->empleadoDeUsuario($user);
    }

    public function esTalentoHumano(User $user): bool
    {
        return $this->puede($user, self::PERM_TH);
    }

    /** Ve todos los permisos: Talento Humano o el administrador de consulta. */
    public function verTodos(User $user): bool
    {
        return $this->esTalentoHumano($user) || $this->puede($user, self::PERM_CONSULTA);
    }

    public function esPropia(User $user, PermisoSolicitud $s): bool
    {
        return $this->empleadoDe($user)?->id === $s->empleado_id;
    }

    /** 'jefe_inmediato' | 'director' si $user está en la cadena de mando del solicitante; null si no. */
    public function rolDeJefe(User $user, PermisoSolicitud $s): ?string
    {
        $yo = $this->empleadoDe($user);
        if (!$yo || $yo->id === $s->empleado_id) {
            return null;
        }
        $jefe = $this->resolver->jefeInmediatoDe($s->empleado);
        if ($jefe && $jefe->id === $yo->id) {
            return 'jefe_inmediato';
        }

        return $this->resolver->equipoExtendidoDe($yo)->contains('id', $s->empleado_id) ? 'director' : null;
    }

    /** Paso 1: solo el jefe designado (así el director no se salta la firma del jefe inmediato). */
    public function puedeResolverJefe(User $user, PermisoSolicitud $s): bool
    {
        return $s->estado === 'pendiente_jefe' && $this->puede($user, self::PERM_JEFE) && $this->rolDeJefe($user, $s) !== null
            && $this->aprobadorJefe($s->empleado)?->id === $user->id;
    }

    /** Paso 2: solo el director del cargo del colaborador. */
    public function puedeResolverDirector(User $user, PermisoSolicitud $s): bool
    {
        return $s->estado === 'pendiente_director' && $this->puede($user, self::PERM_JEFE) && !$this->esPropia($user, $s)
            && $this->aprobadorDirector($s->empleado)?->id === $user->id;
    }

    public function puedeResolverTh(User $user, PermisoSolicitud $s): bool
    {
        return $s->estado === 'pendiente_th' && $this->esTalentoHumano($user) && !$this->esPropia($user, $s);
    }

    public function puedeVer(User $user, PermisoSolicitud $s): bool
    {
        return $this->esPropia($user, $s) || $this->verTodos($user) || $this->rolDeJefe($user, $s) !== null
            || $this->jefesAInformar($s)->contains('id', $user->id);
    }

    /**
     * Jefes que deben enterarse de la aprobación final: el jefe que aprobó el paso 1 y el director
     * del cargo del colaborador (aunque no haya intervenido). Ambos pueden ver la solicitud y su soporte.
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    public function jefesAInformar(PermisoSolicitud $s)
    {
        $director = $s->empleado ? $this->resolver->directorDe($s->empleado) : null;

        return collect([
            $s->jefe_user_id ? User::find($s->jefe_user_id) : null,
            $s->director_user_id ? User::find($s->director_user_id) : null,
            ($director && $director->id !== $s->empleado_id) ? $director->user : null,
        ])->filter(fn (?User $u) => $u && !$u->bloqueado && $u->id !== $s->empleado?->user?->id)->unique('id')->values();
    }

    /** Bandeja: todas para Talento Humano y el administrador de consulta; para un jefe, las de su equipo directo y extendido. */
    public function visiblesPara(User $user): Builder
    {
        if ($this->verTodos($user)) {
            return PermisoSolicitud::query();
        }
        $yo = $this->empleadoDe($user);
        if (!$yo || !$this->puede($user, self::PERM_JEFE)) {
            return PermisoSolicitud::whereRaw('1 = 0');
        }
        $ids = $this->resolver->equipoDirectoDe($yo)->pluck('id')
            ->merge($this->resolver->equipoExtendidoDe($yo)->pluck('id'))
            ->reject(fn ($id) => $id === $yo->id)->unique();

        return PermisoSolicitud::whereIn('empleado_id', $ids);
    }

    /**
     * Lo que $user tiene por resolver HOY (para la alerta de la barra superior): como jefe, los
     * pendientes del jefe de su equipo; como Talento Humano con correo (PERM_TH_CORREO), los
     * pendientes de TH menos los propios. Mismo criterio que los correos.
     *
     * @return \Illuminate\Support\Collection<int, PermisoSolicitud>
     */
    public function pendientesPorResolver(User $user)
    {
        $lista = collect();
        $yo = $this->empleadoDe($user);
        if ($yo && $this->puede($user, self::PERM_JEFE)) {
            $ids = $this->resolver->equipoDirectoDe($yo)->pluck('id')
                ->merge($this->resolver->equipoExtendidoDe($yo)->pluck('id'))
                ->reject(fn ($id) => $id === $yo->id)->unique()->values();
            if ($ids->isNotEmpty()) {
                // Solo las que le tocan como aprobador (a quien le llegó el correo), no a toda la cadena.
                $lista = $lista->merge(PermisoSolicitud::with('empleado.tercero', 'tipo')->where('estado', 'pendiente_jefe')
                    ->whereIn('empleado_id', $ids)->get()
                    ->filter(fn (PermisoSolicitud $s) => $this->aprobadorJefe($s->empleado)?->id === $user->id));
                $lista = $lista->merge(PermisoSolicitud::with('empleado.tercero', 'tipo')->where('estado', 'pendiente_director')
                    ->whereIn('empleado_id', $ids)->get()
                    ->filter(fn (PermisoSolicitud $s) => $this->aprobadorDirector($s->empleado)?->id === $user->id));
            }
        }
        if ($this->puede($user, self::PERM_TH_CORREO) && $this->esTalentoHumano($user)) {
            $lista = $lista->merge(PermisoSolicitud::with('empleado.tercero', 'tipo')->where('estado', 'pendiente_th')
                ->when($yo, fn ($q) => $q->where('empleado_id', '!=', $yo->id))->get());
        }

        return $lista->unique('id')->sortBy([['fecha_inicio', 'asc'], ['id', 'asc']])->values();
    }

    /** ¿Le corresponde a $user la alerta de permisos (resuelve como jefe o como Talento Humano)? */
    public function recibeAlertas(User $user): bool
    {
        return $this->puede($user, self::PERM_JEFE) || ($this->puede($user, self::PERM_TH_CORREO) && $this->esTalentoHumano($user));
    }

    /** Jefe (con usuario) que resolverá el paso 1: jefe inmediato o, si no tiene usuario, el director. */
    public function aprobadorJefe(Empleado $empleado): ?User
    {
        foreach ([$this->resolver->jefeInmediatoDe($empleado), $this->resolver->directorDe($empleado)] as $jefe) {
            if ($jefe && $jefe->id !== $empleado->id && ($u = $jefe->user) && !$u->bloqueado) {
                return $u;
            }
        }

        return null;
    }

    /** Director (con usuario) que firma el paso 2: el director_id del cargo del colaborador. */
    public function aprobadorDirector(Empleado $empleado): ?User
    {
        $director = $this->resolver->directorDe($empleado);
        $u = ($director && $director->id !== $empleado->id) ? $director->user : null;

        return ($u && !$u->bloqueado) ? $u : null;
    }

    /** Estado al que pasa tras la firma del jefe: al director, salvo que no haya o sea quien ya firmó. */
    private function siguienteTrasJefe(PermisoSolicitud $s, int $jefeUserId): array
    {
        $director = $this->aprobadorDirector($s->empleado);

        return ($director && $director->id !== $jefeUserId) ? ['pendiente_director', $director] : ['pendiente_th', null];
    }

    // ── Crear ────────────────────────────────────────────────────────────────

    /**
     * @param array{permiso_tipo_id:int, por_horas:bool, fecha_inicio:string, fecha_fin:?string, hora_inicio:?string, hora_fin:?string, motivo:string} $datos
     */
    public function crear(Empleado $empleado, array $datos, ?UploadedFile $soporte, User $creador): PermisoSolicitud
    {
        $tipo = PermisoTipo::where('activo', true)->find($datos['permiso_tipo_id']);
        if (!$tipo) {
            throw ValidationException::withMessages(['permiso_tipo_id' => 'El tipo de permiso no existe o está inactivo.']);
        }
        [$campos, $dias, $horas] = $this->validarFechas($empleado, $datos);

        $aprobador = $this->aprobadorJefe($empleado);
        $s = PermisoSolicitud::create($campos + [
            'empleado_id' => $empleado->id,
            'permiso_tipo_id' => $tipo->id,
            'dias_habiles' => $dias,
            'horas' => $horas,
            'motivo' => trim($datos['motivo']),
            'estado' => $aprobador ? 'pendiente_jefe' : 'pendiente_th',
            'jefe_observacion' => $aprobador ? null : 'El cargo no tiene jefe inmediato con usuario en la aplicación: pasa directo a Talento Humano.',
            'creado_por_user_id' => $creador->id,
        ]);

        if ($soporte) {
            $this->guardarSoporte($s, $soporte);
        }

        $this->auditoria("Permiso laboral #{$s->id} ({$tipo->nombre}) solicitado para colaborador " . AuditoriaController::refColaborador($empleado->id) . " ({$s->fechas_texto})");
        $s->estado === 'pendiente_jefe' ? $this->avisar($s, 'jefe', $aprobador) : $this->avisarTalentoHumano($s);
        $this->avisar($s, 'recibida', $empleado->user);   // constancia para el colaborador

        return $s;
    }

    /** El solicitante (o quien la registró a su nombre) la edita mientras nadie la haya firmado. */
    public function puedeEditar(User $user, PermisoSolicitud $s): bool
    {
        return $s->esEditable() && ($this->esPropia($user, $s) || $s->creado_por_user_id === $user->id);
    }

    /**
     * Cambia tipo, fechas/horas, motivo y (opcional) el soporte. No cambia el estado ni el
     * aprobador: sigue en el mismo paso. El update va con where(estado, sin firma) para no pisar
     * una firma que llegue al mismo tiempo.
     *
     * @param array{permiso_tipo_id:int, por_horas:bool, fecha_inicio:string, fecha_fin:?string, hora_inicio:?string, hora_fin:?string, motivo:string} $datos
     */
    public function editar(User $user, PermisoSolicitud $s, array $datos, ?UploadedFile $soporte): bool
    {
        abort_unless($this->puedeEditar($user, $s), 403);
        $tipo = PermisoTipo::where('activo', true)->find($datos['permiso_tipo_id']);
        if (!$tipo) {
            throw ValidationException::withMessages(['permiso_tipo_id' => 'El tipo de permiso no existe o está inactivo.']);
        }
        [$campos, $dias, $horas] = $this->validarFechas($s->empleado, $datos, $s->id);

        $ok = PermisoSolicitud::whereKey($s->id)->where('estado', $s->estado)
            ->whereNull('jefe_user_id')->whereNull('director_user_id')->whereNull('th_user_id')
            ->update($campos + [
                'permiso_tipo_id' => $tipo->id,
                'dias_habiles' => $dias,
                'horas' => $horas,
                'motivo' => trim($datos['motivo']),
            ]) > 0;
        if (!$ok) {
            return false;
        }

        $s->refresh();
        if ($soporte) {
            $this->guardarSoporte($s, $soporte);
        }
        $this->auditoria("Permiso laboral #{$s->id} editado por el solicitante ({$tipo->nombre}, {$s->fechas_texto})");

        return true;
    }

    /** @return array{0: array, 1: ?float, 2: ?float} campos de fecha/hora normalizados, días hábiles, horas */
    private function validarFechas(Empleado $empleado, array $d, ?int $ignorarId = null): array
    {
        $inicio = Carbon::parse($d['fecha_inicio'])->startOfDay();
        $fin = Carbon::parse($d['fecha_fin'] ?: $d['fecha_inicio'])->startOfDay();
        $porHoras = (bool) $d['por_horas'];

        if ($fin->lt($inicio)) {
            throw ValidationException::withMessages(['fecha_fin' => 'La fecha final no puede ser anterior a la inicial.']);
        }
        if ($inicio->lt(today()->subDays(self::DIAS_ATRAS))) {
            throw ValidationException::withMessages(['fecha_inicio' => 'Solo se pueden registrar permisos de hasta ' . self::DIAS_ATRAS . ' días atrás.']);
        }
        if ($fin->gt(today()->addYear())) {
            throw ValidationException::withMessages(['fecha_fin' => 'La fecha final no puede ser de más de un año adelante.']);
        }

        $hIni = $hFin = null;
        $horas = null;
        if ($porHoras) {
            if (empty($d['hora_inicio']) || empty($d['hora_fin'])) {
                throw ValidationException::withMessages(['hora_inicio' => 'Indica la hora de inicio y la hora final.']);
            }
            $hIni = Carbon::createFromFormat('H:i', substr($d['hora_inicio'], 0, 5));
            $hFin = Carbon::createFromFormat('H:i', substr($d['hora_fin'], 0, 5));
            if ($hIni->format('H:i') < self::HORA_MIN || $hFin->format('H:i') > self::HORA_MAX || $hIni->format('H:i') > self::HORA_MAX) {
                throw ValidationException::withMessages(['hora_inicio' => 'Las horas deben estar dentro del horario laboral: de '
                    . PermisoSolicitud::horaTexto(self::HORA_MIN) . ' a ' . PermisoSolicitud::horaTexto(self::HORA_MAX) . '.']);
            }
            if ($inicio->equalTo($fin)) {
                if ($hFin->lte($hIni)) {
                    throw ValidationException::withMessages(['hora_fin' => 'La hora final debe ser posterior a la hora de inicio.']);
                }
                $horas = round($hIni->diffInMinutes($hFin) / 60, 2);
            }
            $hIni = $hIni->format('H:i:s');
            $hFin = $hFin->format('H:i:s');
        }

        $dias = $this->validador->calcularDiasHabiles($inicio, $fin);
        if (!$porHoras && $dias <= 0) {
            throw ValidationException::withMessages(['fecha_inicio' => 'El rango elegido no tiene días hábiles (solo fin de semana o festivos).']);
        }

        // Cruces con otros permisos propios (pendientes o aprobados) y con vacaciones.
        $otros = PermisoSolicitud::where('empleado_id', $empleado->id)
            ->whereIn('estado', array_merge(PermisoSolicitud::PENDIENTES, ['aprobada']))
            ->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))
            ->where('fecha_inicio', '<=', $fin)->where('fecha_fin', '>=', $inicio)->get();
        foreach ($otros as $o) {
            $ambosHorasMismoDia = $porHoras && $o->por_horas && $inicio->equalTo($fin)
                && $o->fecha_inicio->equalTo($o->fecha_fin) && $o->fecha_inicio->equalTo($inicio);
            if (!$ambosHorasMismoDia || ($hIni < $o->hora_fin && $hFin > $o->hora_inicio)) {
                throw ValidationException::withMessages(['fecha_inicio' => "Ya tienes un permiso ({$o->estado_texto}) que se cruza con estas fechas: #{$o->id} del {$o->fechas_texto}."]);
            }
        }
        $vac = VacacionSolicitud::where('empleado_id', $empleado->id)->whereIn('estado', ['pendiente', 'aprobada'])
            ->solapaCon($inicio, $fin)->first();
        if ($vac) {
            throw ValidationException::withMessages(['fecha_inicio' => "Estas fechas se cruzan con tus vacaciones del {$vac->fecha_inicio->format('d/m/Y')} al {$vac->fecha_fin->format('d/m/Y')}."]);
        }

        return [
            ['fecha_inicio' => $inicio->toDateString(), 'fecha_fin' => $fin->toDateString(), 'por_horas' => $porHoras, 'hora_inicio' => $hIni, 'hora_fin' => $hFin],
            ($porHoras && $horas !== null) ? null : $dias,
            $horas,
        ];
    }

    // ── Soporte ──────────────────────────────────────────────────────────────

    public static function disco(): string
    {
        return config('filesystems.disks.s3.bucket') ? 's3' : 'local';
    }

    public function guardarSoporte(PermisoSolicitud $s, UploadedFile $archivo): void
    {
        $disco = self::disco();
        $ext = strtolower($archivo->getClientOriginalExtension() ?: $archivo->extension() ?: 'pdf');
        $ruta = $archivo->storeAs("sgrh_permisos/{$s->id}", Str::uuid() . ".{$ext}", $disco);
        if (!$ruta) {
            Log::error('SGRH permiso: no se pudo guardar el soporte', ['solicitud' => $s->id, 'disco' => $disco]);
            throw ValidationException::withMessages(['soporte' => 'No se pudo guardar el soporte en el servidor. Intenta de nuevo.']);
        }
        $anterior = $s->soporte_ruta ? [$s->soporte_disco, $s->soporte_ruta] : null;
        $s->update(['soporte_ruta' => $ruta, 'soporte_nombre' => Str::limit($archivo->getClientOriginalName(), 250, ''), 'soporte_disco' => $disco]);
        if ($anterior) {
            try {
                Storage::disk($anterior[0])->delete($anterior[1]);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    // ── Resolver ─────────────────────────────────────────────────────────────

    public function aprobarJefe(User $user, PermisoSolicitud $s, ?string $observacion): bool
    {
        if ($s->estado === 'pendiente_director') {
            return $this->aprobarDirector($user, $s, $observacion);
        }
        $rol = $this->rolDeJefe($user, $s);
        abort_unless($rol && $this->puedeResolverJefe($user, $s), 403, 'No eres el jefe inmediato de este colaborador.');

        [$siguiente, $director] = $this->siguienteTrasJefe($s, $user->id);
        $ok = PermisoSolicitud::whereKey($s->id)->where('estado', 'pendiente_jefe')->update([
            'estado' => $siguiente, 'jefe_user_id' => $user->id, 'jefe_rol' => $rol,
            'jefe_fecha' => now(), 'jefe_observacion' => $this->limpio($observacion),
        ]) > 0;
        if ($ok) {
            $s->refresh();
            $this->auditoria("Permiso laboral #{$s->id} aprobado por el jefe (" . AuditoriaController::refUsuario($user->id) . ", {$rol}); pasa "
                . ($director ? 'al director (' . AuditoriaController::refUsuario($director->id) . ')' : 'a Talento Humano'));
            $director ? $this->avisar($s, 'director', $director) : $this->avisarTalentoHumano($s);
        }

        return $ok;
    }

    public function aprobarDirector(User $user, PermisoSolicitud $s, ?string $observacion): bool
    {
        abort_unless($this->puedeResolverDirector($user, $s), 403, 'No eres el director de este colaborador.');

        $ok = PermisoSolicitud::whereKey($s->id)->where('estado', 'pendiente_director')->update([
            'estado' => 'pendiente_th', 'director_user_id' => $user->id,
            'director_fecha' => now(), 'director_observacion' => $this->limpio($observacion),
        ]) > 0;
        if ($ok) {
            $s->refresh();
            $this->auditoria("Permiso laboral #{$s->id} aprobado por el director (" . AuditoriaController::refUsuario($user->id) . '); pasa a Talento Humano');
            $this->avisarTalentoHumano($s);
        }

        return $ok;
    }

    public function aprobarTh(User $user, PermisoSolicitud $s, bool $remunerado, ?string $observacion): bool
    {
        abort_unless($this->esTalentoHumano($user) && !$this->esPropia($user, $s), 403, 'Solo Talento Humano aprueba este paso, y no sus propias solicitudes.');
        if ($s->tipo->requiere_soporte && !$s->soporte_ruta) {
            throw ValidationException::withMessages(['soporte' => 'Este tipo de permiso exige soporte y la solicitud no lo tiene. Pide al colaborador que lo adjunte.']);
        }

        $ok = PermisoSolicitud::whereKey($s->id)->where('estado', 'pendiente_th')->update([
            'estado' => 'aprobada', 'th_user_id' => $user->id, 'th_fecha' => now(),
            'remunerado' => $remunerado, 'th_observacion' => $this->limpio($observacion),
        ]) > 0;
        if ($ok) {
            $s->refresh();
            $this->auditoria("Permiso laboral #{$s->id} aprobado por Talento Humano (" . AuditoriaController::refUsuario($user->id) . '), ' . ($remunerado ? 'remunerado' : 'no remunerado'));
            $this->avisar($s, 'resuelta', $s->empleado->user);
            // El jefe que aprobó y el director del cargo se enteran de la aprobación final.
            $this->jefesAInformar($s)->reject(fn (User $u) => $u->id === $user->id)
                ->each(fn (User $u) => $this->avisar($s, 'aprobada_jefe', $u));
        }

        return $ok;
    }

    public function rechazar(User $user, PermisoSolicitud $s, string $motivo): bool
    {
        if ($s->estado === 'pendiente_jefe') {
            abort_unless($this->puedeResolverJefe($user, $s), 403, 'No eres el jefe de este colaborador.');
            $paso = 'jefe';
            $extra = ['jefe_user_id' => $user->id, 'jefe_rol' => $this->rolDeJefe($user, $s), 'jefe_fecha' => now()];
        } elseif ($s->estado === 'pendiente_director') {
            abort_unless($this->puedeResolverDirector($user, $s), 403, 'No eres el director de este colaborador.');
            $paso = 'director';
            $extra = ['director_user_id' => $user->id, 'director_fecha' => now()];
        } elseif ($s->estado === 'pendiente_th') {
            abort_unless($this->puedeResolverTh($user, $s), 403, 'Solo Talento Humano resuelve este paso.');
            $paso = 'th';
            $extra = ['th_user_id' => $user->id, 'th_fecha' => now()];
        } else {
            return false;
        }

        $ok = PermisoSolicitud::whereKey($s->id)->where('estado', $s->estado)->update($extra + [
            'estado' => 'rechazada', 'rechazada_en' => $paso, 'motivo_rechazo' => $this->limpio($motivo),
        ]) > 0;
        if ($ok) {
            $s->refresh();
            $this->auditoria("Permiso laboral #{$s->id} rechazado por " . ['jefe' => 'el jefe', 'director' => 'el director', 'th' => 'Talento Humano'][$paso] . ' (' . AuditoriaController::refUsuario($user->id) . "): {$motivo}");
            $this->avisar($s, 'resuelta', $s->empleado->user);
        }

        return $ok;
    }

    public function puedeCancelar(User $user, PermisoSolicitud $s): bool
    {
        return $this->esPropia($user, $s) && $s->esCancelable();
    }

    /**
     * El colaborador cancela su permiso: pendiente, o aprobado que aún no empieza (p. ej. le movieron
     * la cita; si la nueva fecha también requiere permiso, solicita uno nuevo). Queda 'cancelada' y
     * deja de contar como ausencia en el tablero. Avisa a quien ya lo tenía en sus manos: el jefe
     * aprobador si estaba en el paso 1; Talento Humano y el jefe que aprobó si estaba en el paso 2 o aprobado.
     */
    public function cancelar(User $user, PermisoSolicitud $s, string $motivo): bool
    {
        abort_unless($this->esPropia($user, $s), 403);
        $previo = $s->estado;
        if (!$s->esCancelable()) {
            return false;
        }

        $ok = PermisoSolicitud::whereKey($s->id)->where('estado', $previo)->update([
            'estado' => 'cancelada', 'motivo_cancelacion' => $this->limpio($motivo), 'cancelada_fecha' => now(),
        ]) > 0;
        if (!$ok) {
            return false;
        }

        $s->refresh();
        $this->auditoria("Permiso laboral #{$s->id} cancelado por el propio colaborador " . AuditoriaController::refColaborador($s->empleado_id)
            . ($previo === 'aprobada' ? ' (ya estaba aprobado)' : '') . ": {$s->motivo_cancelacion}");

        $firmaron = collect([$s->jefe_user_id, $s->director_user_id])->filter()->map(fn ($id) => User::find($id));
        if ($previo === 'pendiente_jefe') {
            $destinos = collect([$this->aprobadorJefe($s->empleado)]);
        } elseif ($previo === 'pendiente_director') {
            $destinos = $firmaron->push($this->aprobadorDirector($s->empleado));
        } else {
            $destinos = $this->destinatariosTalentoHumano($s)->merge($firmaron);
        }
        $solicitanteUserId = $s->empleado->user?->id;
        $destinos->filter()->reject(fn (User $u) => $u->bloqueado || $u->id === $solicitanteUserId)
            ->unique('id')->each(fn (User $u) => $this->avisar($s, 'cancelada', $u));

        return true;
    }

    // ── Avisos por correo (si falla el correo, la solicitud sigue en la bandeja) ──

    private function avisarTalentoHumano(PermisoSolicitud $s): void
    {
        $this->destinatariosTalentoHumano($s)->each(fn (User $u) => $this->avisar($s, 'th', $u));
    }

    /** Talento Humano con permiso de correo, sin bloqueados ni el propio solicitante. */
    private function destinatariosTalentoHumano(PermisoSolicitud $s)
    {
        $solicitanteUserId = $s->empleado->user?->id;

        return RsvAcceso::usuariosConPermiso(self::PERM_TH_CORREO, false)
            ->reject(fn (User $u) => $u->bloqueado || $u->id === $solicitanteUserId || !$this->esTalentoHumano($u))
            ->values();
    }

    private function avisar(PermisoSolicitud $s, string $paso, ?User $destino): void
    {
        if (!$destino?->email) {
            return;
        }
        try {
            Mail::to($destino->email)->send(new PermisoLaboralMail($s->fresh(['empleado.tercero', 'tipo']), $paso));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function puede(User $user, string $permiso): bool
    {
        try {
            return $user->can($permiso);
        } catch (\Throwable $e) {
            return false;   // permiso aún no sembrado
        }
    }

    private function limpio(?string $texto): ?string
    {
        $t = trim(preg_replace('/\s+/u', ' ', (string) $texto));

        return $t === '' ? null : mb_substr($t, 0, 1000);
    }

    private function auditoria(string $accion): void
    {
        try {
            app(AuditoriaController::class)->create($accion, 'SGRH');
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
