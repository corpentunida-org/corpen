<?php

namespace App\Http\Controllers\Rsv;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rsv\Hospedaje\CheckInRequest;
use App\Http\Requests\Rsv\Hospedaje\CheckOutRequest;
use App\Http\Requests\Rsv\Hospedaje\IncumplidaRequest;
use App\Http\Requests\Rsv\Hospedaje\NotaRequest;
use App\Http\Requests\Rsv\Hospedaje\NovedadRequest;
use App\Models\Rsv\CatalogoInmueble;
use App\Models\Rsv\Estadia;
use App\Models\Rsv\InmuebleHospedador;
use App\Models\Rsv\Novedad;
use App\Models\Rsv\Reserva;
use App\Services\Rsv\Hospedaje\CheckInService;
use App\Services\Rsv\Hospedaje\CheckOutService;
use App\Services\Rsv\Hospedaje\HospedajeService;
use App\Services\Rsv\Hospedaje\ReservaEstadoService;
use App\Services\Rsv\Hospedaje\TransicionNoPermitida;
use App\Services\Rsv\RsvAcceso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Módulo Hospedador: panel de llegadas y salidas, detalle, ingreso, salida, incumplida, notas,
 * novedades y asignación de hospedadores (administración).
 *
 * Seguridad en capas: RsvAutorizacion exige rsv.hospedaje.operar o .autorizar para todo
 * rsv.hospedaje.*; ReservaPolicy exige que la reserva sea de un inmueble asignado; las consultas
 * se filtran por RsvAcceso::inmueblesHospedaje(). Los pagos no se tocan aquí (solo lectura).
 */
class HospedajeController extends Controller
{
    use \Illuminate\Foundation\Auth\Access\AuthorizesRequests;

    public function __construct(private HospedajeService $hospedaje, private ReservaEstadoService $estados)
    {
    }

    public function index(Request $request): View
    {
        $global = RsvAcceso::hospedajeGlobal();
        $permitidos = RsvAcceso::inmueblesHospedaje();
        $inmuebles = CatalogoInmueble::whereIn('id', $permitidos ?: [0])->orderByDesc('active')->orderBy('name')
            ->get(['id', 'name', 'city', 'active', 'capacidad_maxima', 'estado_operativo']);

        // Inmueble seleccionado arriba: se recuerda en la sesión (al volver del detalle sigue el mismo).
        // 0 = todos. Un hospedador con un solo inmueble lo tiene siempre seleccionado.
        if ($request->has('inmueble')) {
            $request->session()->put('rsv.hospedaje.inmueble', (int) $request->input('inmueble'));
        }
        $inmId = (int) $request->session()->get('rsv.hospedaje.inmueble', 0);
        if (count($permitidos) === 1) {
            $inmId = $permitidos[0];
        } elseif (!in_array($inmId, $permitidos, true)) {
            $inmId = 0;
        }
        $filtroInm = $inmId ? [$inmId] : $permitidos;

        $mes = preg_match('/^\d{4}-\d{2}$/', (string) $request->input('mes')) ? (string) $request->input('mes') : now()->format('Y-m');
        $inicioMes = Carbon::createFromFormat('Y-m-d', $mes . '-01')->startOfDay();
        $desde = $request->filled('desde') ? Carbon::parse($request->input('desde')) : $inicioMes->copy();
        $hasta = $request->filled('hasta') ? Carbon::parse($request->input('hasta')) : $inicioMes->copy()->endOfMonth();

        $q = $this->hospedaje->consulta($filtroInm, $desde, $hasta);
        $estado = (string) $request->input('estado', '');
        if ($request->filled('q')) {
            $t = '%' . trim((string) $request->input('q')) . '%';
            $q->where(fn ($w) => $w->where('codigo_reserva', 'like', $t)
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $t)->orWhere('nid', 'like', $t))
                ->orWhereHas('huespedes', fn ($h) => $h->where('numero_documento', 'like', $t)
                    ->orWhereRaw("CONCAT_WS(' ', nombre, apellidos) LIKE ?", [$t]))
                ->orWhereHas('inmueble', fn ($i) => $i->where('name', 'like', $t)));
        }
        // Estado: chips con conteo sobre lo filtrado (mes, inmueble, rango, búsqueda), como en el panel de reservas
        $reservas = $q->get();
        $categorias = $reservas->mapWithKeys(fn ($r) => [$r->id => $this->hospedaje->categoria($r)]);
        $chipsEstado = $this->hospedaje->chipsEstado($categorias->filter()->countBy()->all());
        $totalSinEstado = $reservas->count();
        if ($estado !== '') {
            $reservas = $reservas->filter(fn ($r) => $categorias[$r->id] === $estado)->values();
        }
        $pagos =$reservas->mapWithKeys(fn ($r) => [$r->id => $this->hospedaje->resumenPago($r)]);

        $hospedadores = $global
            ? InmuebleHospedador::with(['user:id,name,email', 'inmueble:id,name'])->vigentes()
                ->when($inmId, fn ($q) => $q->where('id_rsv_catalogo_inmueble', $inmId))
                ->orderBy('id_rsv_catalogo_inmueble')->get()
            : collect();
        $candidatos = $global ? RsvAcceso::usuariosConPermiso(RsvAcceso::HOSPEDAJE_OPERAR) : collect();

        return view('rsv.hospedaje.index', [
            'global' => $global,
            'inmuebles' => $inmuebles,
            'inmId' => $inmId,
            'mes' => $mes,
            'desde' => $desde,
            'hasta' => $hasta,
            'estado' => $estado,
            'reservas' => $reservas,
            'pagos' => $pagos,
            'resumen' => $this->hospedaje->resumenHoy($filtroInm),
            'chipsEstado' => $chipsEstado,
            'totalSinEstado' => $totalSinEstado,
            'hospedadores' => $hospedadores,
            'candidatos' => $candidatos,
        ]);
    }

    public function show(Reserva $reserva): View
    {
        $this->authorize('verHospedaje', $reserva);
        $reserva->load(array_merge(HospedajeService::CON, [
            'historialEstados' => fn ($q) => $q->with(['estadoAnterior:id,name', 'estadoNuevo:id,name', 'user:id,name'])->latest(),
            'notas.user:id,name',
            'novedades',
            'estadia.registroIngreso:id,name', 'estadia.registroSalida:id,name', 'estadia.autorizador:id,name',
        ]));

        $clave = $this->estados->clave($reserva);
        $hoy = today();
        $llegada = Carbon::parse($reserva->fecha_inicio)->startOfDay();
        $salidaDia = Carbon::parse($reserva->fecha_fin)->startOfDay();
        $limiteLlegada = HospedajeService::limiteLlegada($reserva);

        // Aviso de fecha del encabezado
        $aviso = null;
        if ($clave === ReservaEstadoService::CONFIRMADA && $hoy->gt($llegada)) {
            $aviso = ['Llegada vencida', 'hs-bad'];
        } elseif ($clave === ReservaEstadoService::CONFIRMADA && $hoy->eq($llegada)) {
            $aviso = ['Llega hoy', 'hs-ok'];
        } elseif ($clave === ReservaEstadoService::CONFIRMADA && $hoy->copy()->addDay()->eq($llegada)) {
            $aviso = ['Llega mañana', 'hs-info'];
        } elseif ($clave === ReservaEstadoService::HOSPEDADO && $hoy->eq($salidaDia)) {
            $aviso = ['Sale hoy', 'hs-warn'];
        }

        // Contacto rápido: teléfono colombiano de 10 dígitos (se quita +57/57 si viene incluido)
        $tel = preg_replace('/\D+/', '', (string) optional($reserva->user)->telefono);
        if (strlen($tel) === 12 && str_starts_with($tel, '57')) {
            $tel = substr($tel, 2);
        }

        $titularDoc = (string) optional($reserva->user)->nid;

        return view('rsv.hospedaje.show', [
            'aviso' => $aviso,
            'telefono' => $tel,
            'whatsapp' => strlen($tel) === 10 ? 'https://wa.me/57' . $tel : null,
            // El documento completo no se muestra: el hospedador debe pedirlo y escribirlo para verificar
            'documentoOculto' => $titularDoc !== '' ? str_repeat('•', max(0, strlen($titularDoc) - 4)) . substr($titularDoc, -4) : '—',
            'horaCheckin' => (string) config('rsv.hospedaje.hora_checkin', '15:00'),
            'limiteLlegada' => $limiteLlegada,
            'incumplidaHabilitada' => now()->gte($limiteLlegada),
            'reserva' => $reserva,
            'pago' => $this->hospedaje->resumenPago($reserva, true),
            'clave' => $clave,
            'puedeAutorizar' => Auth::user()->can('autorizarIngresoExcepcional', $reserva),
            'puedeIngreso' => in_array($clave, [ReservaEstadoService::CONFIRMADA, ReservaEstadoService::PENDIENTE], true),
            'anticipado' => $hoy->lt($llegada),
            'disponibleAnticipado' => $hoy->lt($llegada) ? $this->hospedaje->disponibleParaIngresoAnticipado($reserva) : true,
            'puedeIncumplida' => $clave === ReservaEstadoService::CONFIRMADA,
            'checklist' => Estadia::CHECKLIST,
            'tiposNovedad' => Novedad::TIPOS,
        ]);
    }

    public function ingreso(CheckInRequest $request, Reserva $reserva, CheckInService $servicio): RedirectResponse
    {
        $this->authorize('operarHospedaje', $reserva);
        $puedeAutorizar = Auth::user()->can('autorizarIngresoExcepcional', $reserva);
        if ($request->boolean('excepcional') && !$puedeAutorizar) {
            return back()->withInput()->with('error', 'Solo un administrador puede autorizar un ingreso excepcional.');
        }
        try {
            $res = $servicio->registrar($reserva->load(['status', 'user', 'inmueble']),
                array_merge($request->validated(), ['fotos' => $request->file('fotos', [])]), Auth::user(), $puedeAutorizar);
        } catch (TransicionNoPermitida $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        return redirect()->route('rsv.hospedaje.show', $reserva)
            ->with('success', 'Ingreso registrado: la reserva quedó «Hospedado / En Curso».'
                . ($res['alertas'] ? ' ' . implode(' ', $res['alertas']) : ''));
    }

    /**
     * Verificación en vivo del documento del titular: responde solo si coincide (no devuelve el
     * documento). La validación definitiva la repite CheckInService al registrar el ingreso.
     */
    public function verificarDocumento(Request $request, Reserva $reserva): \Illuminate\Http\JsonResponse
    {
        $this->authorize('operarHospedaje', $reserva);
        $request->validate(['documento' => 'nullable|string|max:30']);
        $doc = HospedajeService::normalizarDocumento($request->input('documento'));
        return response()->json([
            'coincide' => $doc !== '' && HospedajeService::documentoCoincide($reserva->loadMissing('user:id,nid'), $doc),
        ]);
    }

    public function salida(CheckOutRequest $request, Reserva $reserva, CheckOutService $servicio): RedirectResponse
    {
        $this->authorize('operarHospedaje', $reserva);
        try {
            $res = $servicio->registrar($reserva->load(['status', 'estadia']),
                array_merge($request->validated(), ['fotos_danos' => $request->file('fotos_danos', [])]),
                Auth::user(), RsvAcceso::rolHospedaje());
        } catch (TransicionNoPermitida $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        return redirect()->route('rsv.hospedaje.show', $reserva)
            ->with('success', 'Estadía cerrada: la reserva quedó «Completada» y el apartamento «por limpiar».'
                . ($res['novedad'] ? ' Se reportó la novedad #' . $res['novedad']->id . ' a administración.' : '')
                . ($res['encuesta_enviada'] ? ' Se envió la encuesta de satisfacción al asociado.' : '')
                . ($res['alertas'] ? ' ' . implode(' ', $res['alertas']) : ''));
    }

    public function incumplida(IncumplidaRequest $request, Reserva $reserva): RedirectResponse
    {
        $this->authorize('operarHospedaje', $reserva);
        try {
            $this->hospedaje->marcarIncumplida($reserva->load('status'), Auth::user(), RsvAcceso::rolHospedaje(),
                (string) $request->validated('observacion'));
        } catch (TransicionNoPermitida $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        return redirect()->route('rsv.hospedaje.show', $reserva)->with('success', 'La reserva quedó «Incumplida».');
    }

    public function nota(NotaRequest $request, Reserva $reserva): RedirectResponse
    {
        $this->authorize('operarHospedaje', $reserva);
        $this->hospedaje->agregarNota($reserva, Auth::user(), RsvAcceso::rolHospedaje(), (string) $request->validated('nota'));
        return redirect()->route('rsv.hospedaje.show', $reserva)->with('success', 'Nota agregada.');
    }

    public function novedad(NovedadRequest $request): RedirectResponse
    {
        $inm = (int) $request->validated('id_rsv_catalogo_inmueble');
        abort_unless(in_array($inm, RsvAcceso::inmueblesHospedaje(), true), 403, 'Este inmueble no está asignado a tu usuario.');
        $resId = $request->validated('id_rsv_reservas') ? (int) $request->validated('id_rsv_reservas') : null;
        if ($resId) {
            $reserva = Reserva::findOrFail($resId);
            abort_unless((int) $reserva->id_rsv_catalogo_inmueble === $inm, 422, 'La reserva no es de ese inmueble.');
            $this->authorize('operarHospedaje', $reserva);
        }
        $n = $this->hospedaje->reportarNovedad($inm, $resId, Auth::user(), (string) $request->validated('tipo'),
            (string) $request->validated('descripcion'), $request->filled('valor_estimado') ? (float) $request->input('valor_estimado') : null,
            $request->file('fotos', []));
        $destino = $resId ? redirect()->route('rsv.hospedaje.show', $resId) : redirect()->route('rsv.hospedaje.index');
        return $destino->with('success', 'Novedad #' . $n->id . ' reportada a administración.');
    }

    /** Foto guardada por el módulo en el disco local privado (en S3 se usa URL temporal). */
    public function foto(Request $request)
    {
        $ruta = base64_decode((string) $request->query('ruta'), true) ?: '';
        abort_if($ruta === '' || str_contains($ruta, '..'), 404);
        $reservaId = null;
        $inmId = null;
        if (preg_match('#^rsv_hospedaje/(\d+)/#', $ruta, $m) || preg_match('#^rsv_novedades/(\d+)/#', $ruta, $m)) {
            $reservaId = (int) $m[1];
        } elseif (preg_match('#^rsv_novedades/inmueble-(\d+)/#', $ruta, $m)) {
            $inmId = (int) $m[1];
        } else {
            abort(404);
        }
        if ($reservaId) {
            $this->authorize('verHospedaje', Reserva::findOrFail($reservaId));
        } else {
            abort_unless(in_array($inmId, RsvAcceso::inmueblesHospedaje(), true), 403);
        }
        $disco = HospedajeService::disco();
        abort_unless(Storage::disk($disco)->exists($ruta), 404);
        return $disco === 's3'
            ? redirect()->away(Storage::disk('s3')->temporaryUrl($ruta, now()->addMinutes(10)))
            : response()->file(Storage::disk('local')->path($ruta));
    }

    // ── Asignación de hospedadores (solo administración) ─────────────────────

    public function asignar(Request $request): RedirectResponse
    {
        abort_unless(RsvAcceso::hospedajeGlobal(), 403, 'Solo administración asigna hospedadores.');
        $datos = $request->validate([
            'id_rsv_catalogo_inmueble' => 'required|integer|exists:rsv_catalogo_inmueble,id',
            'id_user' => 'required|integer|exists:users,id',
        ]);
        $candidatos = RsvAcceso::usuariosConPermiso(RsvAcceso::HOSPEDAJE_OPERAR, false)->pluck('id')->map(fn ($v) => (int) $v)->all();
        if (!in_array((int) $datos['id_user'], $candidatos, true)) {
            return back()->with('error', 'El usuario no tiene el rol de hospedador (rsv.hospedador).');
        }
        $ya = InmuebleHospedador::vigentes()->where($datos)->exists();
        if (!$ya) {
            InmuebleHospedador::create($datos + ['desde' => today(), 'asignado_por' => Auth::id()]);
        }
        return back()->with('success', $ya ? 'Ese hospedador ya estaba asignado al inmueble.' : 'Hospedador asignado.');
    }

    public function retirar(InmuebleHospedador $asignacion): RedirectResponse
    {
        abort_unless(RsvAcceso::hospedajeGlobal(), 403, 'Solo administración retira hospedadores.');
        if ($asignacion->hasta === null) {
            $asignacion->update(['hasta' => today(), 'retirado_por' => Auth::id()]);
        }
        return back()->with('success', 'Hospedador retirado del inmueble (queda en el historial).');
    }
}
