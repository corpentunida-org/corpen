<?php

namespace App\Http\Controllers\Sgrh;

use App\Http\Controllers\Controller;
use App\Models\Sgrh\Empleado;
use App\Models\Sgrh\PermisoSolicitud;
use App\Models\Sgrh\PermisoTipo;
use App\Services\Sgrh\PermisoLaboralService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/** Permisos laborales: autoservicio del colaborador, bandeja del jefe y de Talento Humano. */
class PermisoSolicitudController extends Controller
{
    private const SOPORTE = ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'];

    public function __construct(private PermisoLaboralService $servicio)
    {
    }

    public function mis()
    {
        $empleado = $this->servicio->empleadoDe(Auth::user());
        $solicitudes = $empleado
            ? $empleado->permisoSolicitudes()->with('tipo')->paginate(20)
            : null;

        return view('sgrh.permiso.solicitud.mis', compact('empleado', 'solicitudes'));
    }

    public function create()
    {
        $user = Auth::user();
        $empleado = $this->servicio->empleadoDe($user);
        $esTh = $this->servicio->esTalentoHumano($user);
        if (!$empleado && !$esTh) {
            return redirect()->route('sgrh.permiso.solicitud.mis')
                ->with('error', 'Tu cuenta no está vinculada a ningún colaborador (el correo de tu usuario no coincide con un correo corporativo). Contacta a Talento Humano.');
        }

        return view('sgrh.permiso.solicitud.create', [
            'empleado' => $empleado,
            'tipos' => PermisoTipo::activos()->get(),
            'colaboradores' => $esTh
                ? Empleado::with('tercero')->where('estado', 'activo')->get()->sortBy(fn ($e) => mb_strtolower($e->nombre_apellidos))->values()
                : collect(),
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $datos = $this->validarFormulario($request);

        // Solo Talento Humano registra a nombre de otro colaborador.
        $empleado = (!empty($datos['empleado_id']) && $this->servicio->esTalentoHumano($user))
            ? Empleado::where('estado', 'activo')->findOrFail($datos['empleado_id'])
            : $this->servicio->empleadoDe($user);
        if (!$empleado) {
            return back()->withInput()->with('error', 'Tu cuenta no está vinculada a ningún colaborador. Contacta a Talento Humano.');
        }

        $s = $this->servicio->crear($empleado, $this->datosPermiso($datos), $request->file('soporte'), $user);

        $msg = $s->estado === 'pendiente_jefe' ? 'Permiso enviado a tu jefe inmediato.' : 'Permiso enviado a Talento Humano (el cargo no tiene jefe inmediato ni director con usuario).';

        return redirect()->route('sgrh.permiso.solicitud.show', $s)->with('success', $msg);
    }

    public function edit(PermisoSolicitud $permiso)
    {
        abort_unless($this->servicio->puedeEditar(Auth::user(), $permiso), 403, 'Este permiso ya no se puede editar: alguien ya lo firmó.');

        return view('sgrh.permiso.solicitud.create', [
            'editar' => $permiso->load('empleado.tercero'),
            'empleado' => $permiso->empleado,
            'tipos' => PermisoTipo::activos()->get(),
            'colaboradores' => collect(),
        ]);
    }

    public function update(Request $request, PermisoSolicitud $permiso)
    {
        $user = Auth::user();
        abort_unless($this->servicio->puedeEditar($user, $permiso), 403, 'Este permiso ya no se puede editar: alguien ya lo firmó.');
        // Al editar, el soporte solo es obligatorio si el tipo lo exige y todavía no hay uno.
        $datos = $this->validarFormulario($request, (bool) $permiso->soporte_ruta);
        if (!$this->servicio->editar($user, $permiso, $this->datosPermiso($datos), $request->file('soporte'))) {
            return redirect()->route('sgrh.permiso.solicitud.show', $permiso)
                ->with('error', 'No se guardaron los cambios: alguien firmó el permiso mientras lo editabas.');
        }

        return redirect()->route('sgrh.permiso.solicitud.show', $permiso)->with('success', 'Permiso actualizado.');
    }

    private function validarFormulario(Request $request, bool $yaTieneSoporte = false): array
    {
        return $request->validate([
            'empleado_id' => ['nullable', 'integer'],
            'permiso_tipo_id' => ['required', 'integer'],
            'modalidad' => ['required', 'in:dias,horas'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['nullable', 'date'],
            'hora_inicio' => ['nullable', 'date_format:H:i'],
            'hora_fin' => ['nullable', 'date_format:H:i'],
            'motivo' => ['required', 'string', 'max:1000'],
            // Obligatorio al enviar si el tipo lo exige (marca «Requiere soporte» del catálogo).
            'soporte' => [
                \Illuminate\Validation\Rule::requiredIf(fn () => !$yaTieneSoporte
                    && (bool) PermisoTipo::whereKey((int) $request->input('permiso_tipo_id'))->value('requiere_soporte')),
                'nullable', ...self::SOPORTE,
            ],
        ], [
            'soporte.required' => 'Adjunta el soporte: este tipo de permiso lo exige.',
        ], [
            'permiso_tipo_id' => 'tipo de permiso', 'fecha_inicio' => 'fecha de inicio', 'fecha_fin' => 'fecha final',
            'hora_inicio' => 'hora de inicio', 'hora_fin' => 'hora final',
        ]);
    }

    private function datosPermiso(array $datos): array
    {
        return [
            'permiso_tipo_id' => (int) $datos['permiso_tipo_id'],
            'por_horas' => $datos['modalidad'] === 'horas',
            'fecha_inicio' => $datos['fecha_inicio'],
            'fecha_fin' => $datos['fecha_fin'] ?? null,
            'hora_inicio' => $datos['hora_inicio'] ?? null,
            'hora_fin' => $datos['hora_fin'] ?? null,
            'motivo' => $datos['motivo'],
        ];
    }

    public function show(PermisoSolicitud $permiso)
    {
        $user = Auth::user();
        abort_unless($this->servicio->puedeVer($user, $permiso), 403);
        $permiso->load('empleado.tercero', 'empleado.contratoActivo.cargo', 'tipo', 'jefe', 'director', 'talentoHumano', 'creadoPor');
        $propia = $this->servicio->esPropia($user, $permiso);

        return view('sgrh.permiso.solicitud.show', [
            'solicitud' => $permiso,
            'puedeJefe' => $this->servicio->puedeResolverJefe($user, $permiso),
            'puedeDirector' => $this->servicio->puedeResolverDirector($user, $permiso),
            'puedeTh' => $this->servicio->puedeResolverTh($user, $permiso),
            'puedeCancelar' => $this->servicio->puedeCancelar($user, $permiso),
            'puedeEditar' => $this->servicio->puedeEditar($user, $permiso),
            'puedeAdjuntar' => $permiso->estaPendiente() && ($propia || $this->servicio->esTalentoHumano($user)),
            'aprobadorJefe' => $permiso->estado === 'pendiente_jefe' ? $this->servicio->aprobadorJefe($permiso->empleado) : null,
            // Director que firmará (se muestra mientras su paso no haya pasado).
            'aprobadorDirector' => in_array($permiso->estado, ['pendiente_jefe', 'pendiente_director'], true) ? $this->servicio->aprobadorDirector($permiso->empleado) : null,
        ]);
    }

    /** Alerta de la barra superior: lo que el usuario tiene por resolver hoy (JSON, se consulta cada 5 min). */
    public function alertas()
    {
        $user = Auth::user();
        $pendientes = $this->servicio->recibeAlertas($user) ? $this->servicio->pendientesPorResolver($user) : collect();
        $estados = $pendientes->pluck('estado')->unique();

        return response()->json([
            'pendientes_count' => $pendientes->count(),
            // Todos los ids pendientes: el navegador avisa de nuevo cuando aparece uno que no había visto.
            'ids' => $pendientes->pluck('id')->values(),
            'pendientes' => $pendientes->take(10)->map(fn (PermisoSolicitud $s) => [
                'id' => $s->id,
                'nombre' => $s->empleado->nombre_apellidos,
                'detalle' => $s->tipo->nombre . ' · ' . $s->fechas_texto,
                'estado' => $s->estado_texto,
                'url' => route('sgrh.permiso.solicitud.show', $s),
            ])->values(),
            'unica_url' => $pendientes->count() === 1 ? route('sgrh.permiso.solicitud.show', $pendientes->first()) : null,
            'bandeja_url' => route('sgrh.permiso.solicitud.bandeja', ['estado' => $estados->count() === 1 ? $estados->first() : 'pendientes']),
        ]);
    }

    public function bandeja(Request $request)
    {
        $user = Auth::user();
        $esTh = $this->servicio->esTalentoHumano($user);
        $verTodos = $this->servicio->verTodos($user);
        $esJefe = $user->can(PermisoLaboralService::PERM_JEFE);
        abort_unless($verTodos || $esJefe, 403);
        // El administrador de consulta (sin pasos que resolver) arranca en los permisos otorgados.
        $estado = $request->input('estado', $esTh ? 'pendiente_th' : ($esJefe ? 'pendientes' : 'aprobada'));
        $query = $this->servicio->visiblesPara($user)->with('empleado.tercero', 'tipo');
        if ($estado === 'pendientes') {
            $query->pendientes();
        } elseif (isset(PermisoSolicitud::ESTADOS[$estado])) {
            $query->where('estado', $estado);
        }
        if ($request->filled('tipo')) {
            $query->where('permiso_tipo_id', (int) $request->tipo);
        }
        if ($request->filled('desde')) {
            $query->where('fecha_fin', '>=', $request->date('desde'));
        }
        if ($request->filled('hasta')) {
            $query->where('fecha_inicio', '<=', $request->date('hasta'));
        }
        $solicitudes = $query->orderByDesc('fecha_inicio')->orderByDesc('id')->paginate(25)->appends($request->query());

        return view('sgrh.permiso.solicitud.bandeja', [
            'solicitudes' => $solicitudes,
            'estado' => $estado,
            'esTh' => $esTh,
            'verTodos' => $verTodos,
            'tipos' => PermisoTipo::orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function aprobarJefe(Request $request, PermisoSolicitud $permiso)
    {
        // Misma ruta para la firma del jefe y la del director: el servicio decide según el estado.
        $datos = $request->validate(['observacion' => ['nullable', 'string', 'max:1000']]);
        if (!$this->servicio->aprobarJefe(Auth::user(), $permiso, $datos['observacion'] ?? null)) {
            return back()->with('error', 'Este permiso ya había sido resuelto por otra persona.');
        }

        return back()->with('success', $permiso->fresh()->estado === 'pendiente_director'
            ? 'Permiso aprobado. Pasa al director.' : 'Permiso aprobado. Pasa a Talento Humano.');
    }

    public function aprobarTh(Request $request, PermisoSolicitud $permiso)
    {
        $datos = $request->validate([
            'remunerado' => ['required', 'in:0,1'],
            'observacion' => ['nullable', 'string', 'max:1000'],
        ], ['remunerado.required' => 'Indica si el permiso es remunerado o no.']);
        if (!$this->servicio->aprobarTh(Auth::user(), $permiso, $datos['remunerado'] === '1', $datos['observacion'] ?? null)) {
            return back()->with('error', 'Este permiso ya había sido resuelto por otra persona.');
        }

        return back()->with('success', 'Permiso aprobado.');
    }

    public function rechazar(Request $request, PermisoSolicitud $permiso)
    {
        $datos = $request->validate(['motivo_rechazo' => ['required', 'string', 'max:1000']]);
        if (!$this->servicio->rechazar(Auth::user(), $permiso, $datos['motivo_rechazo'])) {
            return back()->with('error', 'Este permiso ya había sido resuelto.');
        }

        return back()->with('success', 'Permiso rechazado.');
    }

    public function cancelar(Request $request, PermisoSolicitud $permiso)
    {
        $datos = $request->validate(['motivo_cancelacion' => ['required', 'string', 'max:1000']],
            ['motivo_cancelacion.required' => 'Indica por qué cancelas el permiso.']);
        if (!$this->servicio->cancelar(Auth::user(), $permiso, $datos['motivo_cancelacion'])) {
            return back()->with('error', 'Este permiso ya no se puede cancelar: ya empezó o ya fue resuelto.');
        }

        return back()->with('success', 'Permiso cancelado.');
    }

    public function adjuntarSoporte(Request $request, PermisoSolicitud $permiso)
    {
        $user = Auth::user();
        abort_unless($permiso->estaPendiente() && ($this->servicio->esPropia($user, $permiso) || $this->servicio->esTalentoHumano($user)), 403);
        $request->validate(['soporte' => ['required', ...self::SOPORTE]]);
        $this->servicio->guardarSoporte($permiso, $request->file('soporte'));

        return back()->with('success', 'Soporte adjuntado.');
    }

    public function verSoporte(PermisoSolicitud $permiso)
    {
        abort_unless($this->servicio->puedeVer(Auth::user(), $permiso) && $permiso->soporte_ruta, 404);
        $disco = Storage::disk($permiso->soporte_disco ?: 'local');
        if ($permiso->soporte_disco === 's3') {
            return redirect()->away($disco->temporaryUrl($permiso->soporte_ruta, now()->addMinutes(10)));
        }
        abort_unless($disco->exists($permiso->soporte_ruta), 404);

        return response()->file($disco->path($permiso->soporte_ruta), [
            'Content-Disposition' => 'inline; filename="' . addslashes($permiso->soporte_nombre ?: basename($permiso->soporte_ruta)) . '"',
        ]);
    }
}
