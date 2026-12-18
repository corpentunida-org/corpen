<?php

namespace App\Http\Controllers\Rsv;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rsv\StoreTransaccionFinancieraRequest;
use App\Http\Requests\Rsv\UpdateTransaccionFinancieraRequest;
use App\Mail\ReservaInmueble;
use App\Models\Rsv\TransaccionFinanciera;
use App\Services\Rsv\RsvAcceso;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class TransaccionFinancieraController extends Controller
{
    /**
     * FIX 1364: la columna id_rsv_pasarela es NOT NULL sin default.
     * Cuando el formulario no envía pasarela ("— Directo —"), resolvemos
     * automáticamente una pasarela representativa del catálogo:
     *   1) Busca una llamada "Directo"/"Efectivo".
     *   2) Si no existe, la CREA automáticamente.
     *   3) Si falla la creación, toma la primera del catálogo.
     * Devuelve null solo si la tabla rsv_pasarelas está vacía e infutable.
     */
    private function resolverPasarelaDirecta(): ?int
    {
        try {
            if (!class_exists(\App\Models\Rsv\Pasarela::class)) {
                return null;
            }

            $col = Schema::hasColumn('rsv_pasarelas', 'name') ? 'name' : 'nombre';

            // 1) Buscar una pasarela "Directo" o "Efectivo"
            $pasarela = \App\Models\Rsv\Pasarela::query()
                ->where(function ($w) use ($col) {
                    $w->where($col, 'like', '%directo%')
                      ->orWhere($col, 'like', '%efectivo%');
                })
                ->orderBy('id')
                ->first();

            // 2) No existe → crearla (así "Directo" siempre está disponible)
            if (!$pasarela) {
                try {
                    $pasarela = \App\Models\Rsv\Pasarela::create([$col => 'Directo']);
                } catch (Throwable $eCreate) {
                    Log::warning('resolverPasarelaDirecta (create): ' . $eCreate->getMessage());
                    // 3) Fallback: primera del catálogo
                    $pasarela = \App\Models\Rsv\Pasarela::orderBy('id')->first();
                }
            }

            return $pasarela?->id;
        } catch (\Throwable $e) {
            Log::warning('resolverPasarelaDirecta: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Listado de transacciones con filtros y paginación.
     * Compatible con web y JSON.
     */
    public function index(Request $request): View|JsonResponse|RedirectResponse
    {
        try {
            $query = TransaccionFinanciera::with(['reserva', 'pasarela']);

            if ($request->filled('id_rsv_reservas')) {
                $query->where('id_rsv_reservas', $request->id_rsv_reservas);
            }

            if ($request->filled('id_rsv_pasarela')) {
                $query->where('id_rsv_pasarela', $request->id_rsv_pasarela);
            }

            if ($request->filled('estado_pago')) {
                $query->where('estado_pago', $request->estado_pago);
            }

            if ($request->filled('metodo_pago')) {
                $query->where('metodo_pago', $request->metodo_pago);
            }

            if ($request->filled('search')) {
                $search = $request->search;

                $query->where(function ($q) use ($search) {
                    $q->where('referencia_externa', 'like', "%{$search}%")
                      ->orWhere('metodo_pago', 'like', "%{$search}%");
                });
            }

            $perPage = max(1, min((int) $request->input('per_page', 15), 100));

            $transacciones = $query
                ->orderByDesc('created_at')
                ->paginate($perPage)
                ->withQueryString();

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Listado de transacciones financieras obtenido exitosamente.',
                    'data'    => $transacciones,
                ], 200);
            }

            return view('rsv.transacciones-financieras.index', compact('transacciones'));

        } catch (Throwable $e) {
            Log::error('Error en TransaccionFinancieraController@index: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ocurrió un error al obtener el listado de transacciones financieras.',
                    'error'   => config('app.debug') ? $e->getMessage() : null,
                ], 500);
            }

            return back()->with('error', 'Ocurrió un error al obtener el listado de transacciones financieras.');
        }
    }

    public function create(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Método no implementado para API REST.',
        ], 405);
    }

    /**
     * Registrar una transacción financiera mediante StoreTransaccionFinancieraRequest.
     * FIX 1364: garantiza id_rsv_pasarela (resolución automática si viene vacío).
     */
    /**
     * Lectura OCR del soporte recién subido (se hace en el servidor: no se confía en lo que
     * precargó el navegador). Nunca bloquea el registro: si falla, queda null.
     */
    private function leerSoporte(Request $request): ?array
    {
        try {
            $archivo = $request->file('soporte_pago');
            $r = app(\App\Services\Rsv\LectorComprobante::class)->leer($archivo->getRealPath(), $archivo->getMimeType());
            unset($r['texto']);
            return $r + ['leido_en' => now()->toDateTimeString()];
        } catch (Throwable $e) {
            Log::warning('Rsv lectura de comprobante: ' . $e->getMessage());
            return null;
        }
    }

    public function store(StoreTransaccionFinancieraRequest $request): JsonResponse
    {
        $validatedData = $request->validated();

        // El asociado solo reporta pagos de SUS reservas. Todo pago nuevo entra "Pendiente", también
        // los que registra contabilidad: aprobar o rechazar se hace con «Verificar», que además
        // confirma la reserva y deja la observación (antes un pago podía nacer Aprobado con la
        // reserva aún Pendiente).
        $puedeValidar = RsvAcceso::puede(RsvAcceso::PAGOS_VALIDAR);
        if (!$puedeValidar && !RsvAcceso::esTitular((int) ($validatedData['id_rsv_reservas'] ?? 0))) {
            return RsvAcceso::denegado('Solo puedes reportar pagos de tus reservas.');
        }
        $validatedData['estado_pago'] = 'Pendiente';

        // Procesar archivo cargado si proviene de multipart/form-data
        if ($request->hasFile('soporte_pago')) {
            // Disco según entorno (S3 con bucket; si no, "public"). Si la subida falla, se
            // rechaza: antes quedaba soporte_pago = "0" y el pago parecía tener soporte.
            $path = $request->file('soporte_pago')->store('soportes_pagos', TransaccionFinanciera::discoSoportes());
            if (!$path) {
                Log::error('Rsv soporte de pago: no se pudo guardar el archivo', ['disco' => TransaccionFinanciera::discoSoportes()]);
                return response()->json(['success' => false, 'message' => 'No se pudo guardar el archivo del soporte. Intenta de nuevo.'], 422);
            }
            $validatedData['soporte_pago'] = $path;
            $validatedData['lectura_comprobante'] = $this->leerSoporte($request);
        }

        DB::beginTransaction();

        try {
            // ── FIX 1364: la columna es NOT NULL — resolvemos pasarela si viene vacía ──
            if (empty($validatedData['id_rsv_pasarela'])) {
                $idPasarela = $this->resolverPasarelaDirecta();

                if (!$idPasarela) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'No se puede registrar el pago: el catálogo rsv_pasarelas está vacío. Configure al menos una pasarela (ej. "Directo").',
                    ], 422);
                }
                $validatedData['id_rsv_pasarela'] = $idPasarela;
            }

            $transaccion = DB::transaction(function () use ($validatedData) {
                $trx = TransaccionFinanciera::create($validatedData);
                $trx->load(['reserva', 'pasarela']);
                return $trx;
            });

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Transacción financiera registrada exitosamente.',
                'data'    => $transaccion,
            ], 201);

        } catch (Throwable $e) {
            DB::rollBack();
            Log::error('Error en TransaccionFinancieraController@store: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al registrar la transacción financiera.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Actualizar una transacción financiera mediante UpdateTransaccionFinancieraRequest.
     */
    public function update(UpdateTransaccionFinancieraRequest $request, string $id): JsonResponse
    {
        $validatedData = $request->validated();

        if ($request->hasFile('soporte_pago')) {
            // Disco según entorno (S3 con bucket; si no, "public"). Si la subida falla, se
            // rechaza: antes quedaba soporte_pago = "0" y el pago parecía tener soporte.
            $path = $request->file('soporte_pago')->store('soportes_pagos', TransaccionFinanciera::discoSoportes());
            if (!$path) {
                Log::error('Rsv soporte de pago: no se pudo guardar el archivo', ['disco' => TransaccionFinanciera::discoSoportes()]);
                return response()->json(['success' => false, 'message' => 'No se pudo guardar el archivo del soporte. Intenta de nuevo.'], 422);
            }
            $validatedData['soporte_pago'] = $path;
            $validatedData['lectura_comprobante'] = $this->leerSoporte($request); // soporte nuevo → lectura nueva
        }

        try {
            $transaccion = TransaccionFinanciera::find($id);

            if (!$transaccion) {
                return response()->json([
                    'success' => false,
                    'message' => 'La transacción financiera solicitada no existe.',
                ], 404);
            }

            // «Editar» corrige datos (valor, método, referencia, soporte) pero no decide el pago:
            // aprobar/rechazar va por «Verificar» (confirma la reserva y deja observación) y quitar
            // una aprobación por «Anular aprobación». Solo se permite devolver un pago a Pendiente
            // (p. ej. un rechazado que se vuelve a revisar), y nunca si está aprobado.
            if (array_key_exists('estado_pago', $validatedData)) {
                $nuevo = mb_strtolower(trim((string) $validatedData['estado_pago']));
                $actual = mb_strtolower(trim((string) $transaccion->estado_pago));
                if ($nuevo !== $actual) {
                    if (self::estaAprobado($transaccion)) {
                        return response()->json([
                            'success' => false,
                            'message' => 'El pago está aprobado: para cambiar su estado usa «Anular aprobación» y deja la observación.',
                        ], 422);
                    }
                    if ($nuevo !== 'pendiente') {
                        return response()->json([
                            'success' => false,
                            'message' => 'Para aprobar o rechazar el pago usa «Verificar»: así se confirma la reserva y queda la observación.',
                            'errors'  => ['estado_pago' => ['Usa «Verificar» para aprobar o rechazar.']],
                        ], 422);
                    }
                }
            }
            unset($validatedData['motivo_rechazo']); // el rechazo con aviso al asociado va por «Verificar»

            DB::transaction(function () use ($transaccion, $validatedData) {
                $transaccion->update($validatedData);
            });

            $transaccion->load(['reserva', 'pasarela']);

            return response()->json([
                'success' => true,
                'message' => 'Transacción financiera actualizada exitosamente.',
                'data'    => $transaccion,
            ], 200);

        } catch (Throwable $e) {
            Log::error('Error en TransaccionFinancieraController@update: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al actualizar la transacción financiera.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /** Marca en el historial de la reserva de la revisión de comprobante (una sola vez por reserva). */
    public const PREFIJO_REVISION = 'Revisión de comprobante solicitada';

    /** Historial de la revisión ya solicitada para la reserva (null si nunca se pidió). */
    public static function revisionSolicitada(int $idReserva): ?\App\Models\Rsv\HistorialEstado
    {
        return \App\Models\Rsv\HistorialEstado::where('id_rsv_reservas', $idReserva)
            ->where('comentario', 'like', self::PREFIJO_REVISION . '%')
            ->orderBy('id')
            ->first();
    }

    /**
     * Verificación de pago en un paso (mismo flujo del módulo Reservas anterior):
     *  - confirmar: el pago queda Aprobado y, si la reserva está Pendiente, pasa a Confirmada
     *    (con historial). Si se pide, se avisa al asociado por correo.
     *  - rechazar: el pago queda Rechazado; la observación es el motivo que recibe el asociado
     *    junto con el nuevo plazo para subir otro soporte.
     *  - revision: correo al asociado para que revise el comprobante, con 3 días hábiles para cargar
     *    uno correcto. Solo UNA vez por reserva; el pago sigue Pendiente y al vencer el plazo quien
     *    valida decide (confirmar o rechazar).
     * La observación es obligatoria y queda en el historial de la reserva.
     */
    public function verificar(Request $request, string $id): JsonResponse
    {
        $datos = $request->validate([
            'accion'      => 'required|in:confirmar,confirmar_cero,rechazar,revision',
            'observacion' => 'required|string|max:500',
            'notificar'   => 'nullable|boolean',
        ], [
            'observacion.required' => 'Escribe una observación: queda en el historial de la reserva.',
        ]);

        $tx = TransaccionFinanciera::with(['reserva.status', 'reserva.user', 'reserva.inmueble'])->find($id);
        if (!$tx || !$tx->reserva) {
            return response()->json(['success' => false, 'message' => 'La transacción o su reserva no existe.'], 404);
        }

        $estadoPago = mb_strtolower((string) $tx->estado_pago);
        if (str_contains($estadoPago, 'anul')) {
            return response()->json(['success' => false, 'message' => 'La transacción está anulada; no se puede verificar.'], 422);
        }

        $reserva    = $tx->reserva;
        // «Confirmar con valor cero» (membresías, cortesías): la reserva se confirma pero el valor de la
        // reserva y el de este pago quedan en $0, para no sumar en los ingresos por inmueble. Los valores
        // originales quedan en el historial.
        $cero       = $datos['accion'] === 'confirmar_cero';
        $confirmar  = $datos['accion'] === 'confirmar' || $cero;
        $notificar  = $request->boolean('notificar');
        $obs        = trim($datos['observacion']);
        $estadoRes  = mb_strtolower((string) optional($reserva->status)->name);

        if ($datos['accion'] === 'revision') {
            return $this->solicitarRevision($tx, $reserva, $obs);
        }

        if ($confirmar && \App\Models\Rsv\Status::liberaFechas($reserva)) {
            return response()->json([
                'success' => false,
                'message' => 'La reserva está ' . (optional($reserva->status)->name ?: 'cerrada')
                    . ': no se puede confirmar desde aquí. Comunícate con un administrador del módulo de reservas.',
            ], 422);
        }

        if ($cero) {
            // Otro pago ya aprobado con valor contradice una reserva sin costo: primero se anula ese pago.
            $otroAprobado = TransaccionFinanciera::where('id_rsv_reservas', $reserva->id)
                ->where('id', '!=', $tx->id)
                ->whereRaw("LOWER(TRIM(estado_pago)) IN ('aprobado', 'completado', 'pagado', 'ok')")
                ->where('monto', '>', 0)
                ->exists();
            if ($otroAprobado) {
                return response()->json([
                    'success' => false,
                    'message' => 'La reserva ya tiene otro pago aprobado con valor. Anúlalo antes de confirmarla con valor cero.',
                ], 422);
            }
        }

        $idConfirmada = $confirmar && str_contains($estadoRes, 'pendien')
            ? \App\Models\Rsv\Status::whereRaw('LOWER(name) LIKE ?', ['%confirm%'])->value('id')
            : null;

        $fmtPesos = fn ($v) => '$' . number_format((float) $v, 0, ',', '.');
        $comentario = $cero
            ? 'Confirmada con valor cero (TX #' . $tx->id . '; antes: valor reserva ' . $fmtPesos($reserva->monto_total)
                . ', pago ' . $fmtPesos($tx->monto) . '): ' . $obs
            : ($confirmar ? 'Pago verificado' : 'Soporte de pago rechazado')
                . ' (TX #' . $tx->id . ', ' . $fmtPesos($tx->monto) . '): ' . $obs;

        try {
            DB::transaction(function () use ($tx, $reserva, $confirmar, $cero, $comentario, $idConfirmada) {
                $tx->update(['estado_pago' => $confirmar ? 'Aprobado' : 'Rechazado'] + ($cero ? ['monto' => 0] : []));

                $anterior = $reserva->id_rsv_statuses;
                $cambiosReserva = ($idConfirmada ? ['id_rsv_statuses' => $idConfirmada] : [])
                    + ($cero ? ['monto_total' => 0] : []);
                if ($cambiosReserva) {
                    $reserva->update($cambiosReserva);
                }
                \App\Models\Rsv\HistorialEstado::create([
                    'id_rsv_reservas'          => $reserva->id,
                    'id_rsv_statuses_anterior' => $anterior,
                    'id_rsv_statuses_nuevo'    => $idConfirmada ?: $anterior,
                    'id_user'                  => auth()->id() ?? $reserva->id_user,
                    'comentario'               => $comentario,
                ]);
            });
        } catch (Throwable $e) {
            Log::error('Rsv verificar pago: ' . $e->getMessage(), ['transaccion' => $tx->id]);
            return response()->json([
                'success' => false,
                'message' => 'No se pudo registrar la verificación.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }

        $reserva->refresh()->load(['status', 'user', 'inmueble']);
        if ($notificar) {
            $confirmar
                ? $this->notificarPagoVerificado($tx, $reserva, $obs, $cero)
                : $this->notificarSoporteRechazado($tx->fresh(['reserva']), $obs);
        }

        $msg = $cero
            ? 'Reserva ' . $reserva->codigo_reserva . ' ' . ($idConfirmada ? 'confirmada' : 'aprobada') . ' con valor cero: no suma en los ingresos.'
            : ($confirmar
            ? ($idConfirmada ? 'Pago aprobado y reserva ' . $reserva->codigo_reserva . ' confirmada.' : 'Pago aprobado. La reserva sigue en estado ' . (optional($reserva->status)->name ?: '—') . '.')
            : 'Soporte rechazado. El asociado debe subir un nuevo comprobante.');

        return response()->json([
            'success' => true,
            'message' => $msg . ($notificar ? ' Se notificó por correo.' : ''),
            'data'    => ['id' => $tx->id, 'estado_pago' => $tx->estado_pago, 'reserva_estado' => optional($reserva->status)->name],
        ]);
    }

    /**
     * «Pedir revisión»: correo al asociado para que revise su comprobante y cargue uno correcto
     * dentro de 3 días hábiles. Una sola vez por reserva (queda marcada en el historial). El pago
     * no cambia de estado: al vencer el plazo, quien valida confirma o rechaza.
     */
    private function solicitarRevision(TransaccionFinanciera $tx, $reserva, string $obs): JsonResponse
    {
        if (\App\Models\Rsv\Status::liberaFechas($reserva)) {
            return response()->json(['success' => false, 'message' => 'La reserva está ' . (optional($reserva->status)->name ?: 'cerrada') . '; no aplica pedir revisión.'], 422);
        }
        $previa = self::revisionSolicitada($reserva->id);
        if ($previa) {
            return response()->json([
                'success' => false,
                'message' => 'Ya se pidió revisar el comprobante de esta reserva el ' . optional($previa->created_at)->format('d/m/Y')
                    . ' (solo se permite una vez). Ahora confirma o rechaza el soporte.',
            ], 422);
        }
        $user = $reserva->user;
        if (!$user || empty($user->email)) {
            return response()->json(['success' => false, 'message' => 'El asociado no tiene correo registrado: no se le puede enviar la solicitud.'], 422);
        }

        $limite = ReservaController::fechaLimitePago(now());
        $fmt = fn ($f) => \Illuminate\Support\Carbon::parse($f)->locale('es')->translatedFormat('l j \d\e F \d\e Y');

        \App\Models\Rsv\HistorialEstado::create([
            'id_rsv_reservas'          => $reserva->id,
            'id_rsv_statuses_anterior' => $reserva->id_rsv_statuses,
            'id_rsv_statuses_nuevo'    => $reserva->id_rsv_statuses,
            'id_user'                  => auth()->id() ?? $reserva->id_user,
            'comentario'               => self::PREFIJO_REVISION . ' (TX #' . $tx->id . '), plazo hasta el '
                . $limite->format('d/m/Y') . ': ' . $obs,
        ]);

        try {
            $texto = 'Al revisar el soporte de pago por <strong>$' . number_format((float) $tx->monto, 0, ',', '.') . ' COP</strong> '
                . 'de su reserva <strong>' . e($reserva->codigo_reserva) . '</strong> en <strong>' . e(optional($reserva->inmueble)->name ?? 'el inmueble') . '</strong> '
                . 'encontramos algo que debemos aclarar antes de validarlo.<br><br>'
                . '<strong>Por favor revise:</strong> ' . nl2br(e($obs)) . '<br><br>'
                . 'Tiene plazo hasta el <strong>' . e($fmt($limite)) . '</strong> para cargar el comprobante correcto desde el Portal de Reservas. '
                . 'Este plazo adicional se concede una sola vez. ¡Dios le bendiga!';

            Mail::to($user->email)->send(new ReservaInmueble(
                $user->name,
                $texto,
                'Revise su comprobante de pago · Reserva ' . $reserva->codigo_reserva,
                false,
                null,
                url(route('rsv.cliente.portal')) . '?tab=pagos-transacciones&reserva_id=' . $reserva->id . '&subir=1',
                'Cargar el comprobante correcto'
            ));
        } catch (Throwable $e) {
            Log::error('Rsv revisión de comprobante: no se pudo enviar el correo (tx ' . $tx->id . '): ' . $e->getMessage());
            return response()->json([
                'success' => true,
                'message' => 'La revisión quedó registrada (plazo hasta el ' . $limite->format('d/m/Y') . '), pero el correo no se pudo enviar. Avísale al asociado por otro medio.',
                'data'    => ['id' => $tx->id],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Se le pidió al asociado revisar el comprobante. Plazo hasta el ' . $limite->format('d/m/Y') . '.',
            'data'    => ['id' => $tx->id],
        ]);
    }

    /**
     * Correo al asociado: su pago fue verificado (y la reserva confirmada, si aplica).
     * Un fallo del correo solo se registra; no revierte la verificación.
     */
    private function notificarPagoVerificado(TransaccionFinanciera $tx, $reserva, string $obs, bool $cero = false): void
    {
        try {
            $user = $reserva->user;
            if (!$user || empty($user->email)) {
                Log::warning('Rsv pago verificado: asociado sin correo', ['transaccion' => $tx->id]);
                return;
            }
            $fmt = fn ($f) => $f ? \Illuminate\Support\Carbon::parse($f)->locale('es')->translatedFormat('l j \d\e F \d\e Y') : '—';
            $confirmada = str_contains(mb_strtolower((string) optional($reserva->status)->name), 'confirm');

            $texto = ($cero
                    ? 'Revisamos la solicitud '
                    : 'Verificamos su pago por <strong>$' . number_format((float) $tx->monto, 0, ',', '.') . ' COP</strong> ')
                . 'para la reserva <strong>' . e($reserva->codigo_reserva) . '</strong> en <strong>' . e(optional($reserva->inmueble)->name ?? 'el inmueble') . '</strong>'
                . ($confirmada ? ' y su reserva quedó <strong>CONFIRMADA</strong>.' : '.') . '<br><br>'
                . '<strong>Llegada:</strong> ' . e($fmt($reserva->fecha_inicio)) . '<br>'
                . '<strong>Salida:</strong> ' . e($fmt($reserva->fecha_fin)) . '<br><br>'
                . '<strong>Observación:</strong> ' . nl2br(e($obs)) . '<br><br>¡Dios le bendiga!';

            Mail::to($user->email)->send(new ReservaInmueble(
                $user->name,
                $texto,
                ($confirmada ? 'Reserva confirmada' : 'Pago verificado') . ' · ' . $reserva->codigo_reserva,
                true,
                null,
                url(route('rsv.cliente.portal')) . '?tab=mis-reservas&reserva_id=' . $reserva->id,
                'Ver mi reserva',
                ReservaController::lineamientosCorreo($reserva)
            ));
        } catch (Throwable $e) {
            Log::error('Rsv pago verificado: no se pudo enviar el correo (tx ' . $tx->id . '): ' . $e->getMessage());
        }
    }

    /**
     * Correo al asociado: su soporte fue rechazado, con el motivo y el nuevo plazo para subir otro
     * (si la reserva sigue Pendiente). Un fallo del correo solo se registra; no revierte el rechazo.
     */
    private function notificarSoporteRechazado(TransaccionFinanciera $tx, string $motivo): void
    {
        try {
            $reserva = $tx->reserva;
            $user = $reserva ? $reserva->user : null;
            if (!$reserva || !$user || empty($user->email)) {
                Log::warning('Rsv soporte rechazado: asociado sin correo', ['transaccion' => $tx->id]);
                return;
            }
            $reserva->load(['inmueble', 'status', 'transacciones']);
            $fmt = fn ($f) => \Illuminate\Support\Carbon::parse($f)->locale('es')->translatedFormat('l j \d\e F \d\e Y');
            $pendiente = str_contains(mb_strtolower((string) optional($reserva->status)->name), 'pendien');
            $limite = $pendiente ? ReservaController::fechaLimitePagoDe($reserva) : null;

            $texto = 'Contabilidad revisó el soporte de pago por <strong>$' . number_format((float) $tx->monto, 0, ',', '.') . ' COP</strong> '
                . 'que cargó el ' . e(optional($tx->created_at)->format('d/m/Y')) . ' para su reserva <strong>' . e($reserva->codigo_reserva) . '</strong> '
                . 'en <strong>' . e(optional($reserva->inmueble)->name ?? 'el inmueble') . '</strong> y <strong>no pudo validarlo</strong>.<br><br>'
                . ($motivo !== '' ? '<strong>Motivo:</strong> ' . nl2br(e($motivo)) . '<br><br>' : '')
                . 'Por favor cargue un comprobante de pago válido desde el Portal de Reservas'
                . ($limite ? ' a más tardar el <strong>' . e($fmt($limite)) . '</strong>; si no se recibe, la reserva se cancelará automáticamente' : '')
                . '. ¡Dios le bendiga!';

            Mail::to($user->email)->send(new ReservaInmueble(
                $user->name,
                $texto,
                'Soporte de pago rechazado · Reserva ' . $reserva->codigo_reserva,
                false,
                null,
                url(route('rsv.cliente.portal')) . '?tab=pagos-transacciones&reserva_id=' . $reserva->id . '&subir=1',
                'Subir un nuevo soporte'
            ));
        } catch (Throwable $e) {
            Log::error('Rsv soporte rechazado: no se pudo enviar el correo (tx ' . $tx->id . '): ' . $e->getMessage());
        }
    }

    public function show(string $id): JsonResponse
    {
        try {
            $transaccion = TransaccionFinanciera::with(['reserva', 'pasarela'])->find($id);

            if (!$transaccion) {
                return response()->json([
                    'success' => false,
                    'message' => 'La transacción financiera solicitada no existe.',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Transacción financiera obtenida exitosamente.',
                'data'    => $transaccion,
            ], 200);

        } catch (Throwable $e) {
            Log::error('Error en TransaccionFinancieraController@show: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener la transacción financiera.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function edit(string $id): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Método no implementado para API REST.',
        ], 405);
    }

    /**
     * ════════════════════════════════════════════════════════════════
     * ELIMINACIÓN LÓGICA (Soft Delete) — REGULA DE NEGOCIO:
     * · NUNCA se borra el registro (se usa SoftDeletes de Laravel).
     * · NUNCA se borra el soporte de S3: permanece visible/auditable.
     * · Se marca estado_pago = 'Anulado' y se llena 'deleted_at' (excluido del balance).
     * ════════════════════════════════════════════════════════════════
     */
    /** ¿El pago está aprobado? (mismos valores que la pestaña Verificación de Pago) */
    private static function estaAprobado(TransaccionFinanciera $tx): bool
    {
        return in_array(mb_strtolower(trim((string) $tx->estado_pago)), ['aprobado', 'completado', 'pagado', 'ok'], true);
    }

    /**
     * Anular la APROBACIÓN de un pago (no se elimina): vuelve a Pendiente para validarlo de nuevo.
     * Observación obligatoria, que queda en el historial de la reserva. El estado de la reserva no
     * se toca: si estaba Confirmada por este pago, se avisa para revisarla en Reservas.
     */
    public function anularAprobacion(Request $request, string $id): JsonResponse
    {
        $datos = $request->validate([
            'observacion' => 'required|string|max:500',
        ], [
            'observacion.required' => 'Escribe por qué se anula la aprobación: queda en el historial de la reserva.',
        ]);

        $tx = TransaccionFinanciera::with(['reserva.status'])->find($id);
        if (!$tx) {
            return response()->json(['success' => false, 'message' => 'La transacción no existe.'], 404);
        }
        if (!self::estaAprobado($tx)) {
            return response()->json(['success' => false, 'message' => 'Este pago no está aprobado.'], 422);
        }

        DB::transaction(function () use ($tx, $datos) {
            $tx->update(['estado_pago' => 'Pendiente']);
            if ($tx->reserva) {
                \App\Models\Rsv\HistorialEstado::create([
                    'id_rsv_reservas'          => $tx->reserva->id,
                    'id_rsv_statuses_anterior' => $tx->reserva->id_rsv_statuses,
                    'id_rsv_statuses_nuevo'    => $tx->reserva->id_rsv_statuses,
                    'id_user'                  => auth()->id() ?? $tx->reserva->id_user,
                    'comentario'               => 'Aprobación de pago anulada (TX #' . $tx->id . ', $'
                        . number_format((float) $tx->monto, 0, ',', '.') . '): ' . trim($datos['observacion']),
                ]);
            }
        });

        Log::info('Rsv aprobación de pago anulada', ['transaccion' => $tx->id, 'user' => auth()->id()]);

        $estRes = (string) optional(optional($tx->reserva)->status)->name;
        $aviso = str_contains(mb_strtolower($estRes), 'confirm')
            ? ' La reserva sigue Confirmada: si ya no corresponde, cámbiala en Reservas.'
            : '';

        return response()->json([
            'success' => true,
            'message' => 'Aprobación anulada: el pago volvió a Pendiente de validación.' . $aviso,
            'data'    => ['id' => $tx->id],
        ]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        // Contabilidad no anula pagos: los aprueba o rechaza con «Verificar». Anular queda solo
        // para el administrador del módulo (sin botón en el panel).
        if (!RsvAcceso::puede(RsvAcceso::CONFIG)) {
            return RsvAcceso::denegado('Los pagos no se anulan: usa «Verificar» para aprobar o rechazar el soporte.');
        }

        $datos = $request->validate([
            'observacion' => 'required|string|max:500',
        ], [
            'observacion.required' => 'Escribe por qué se anula la transacción: queda en el historial de la reserva.',
        ]);

        try {
            // Nota: find() ya ignora automáticamente los registros que tengan 'deleted_at' lleno.
            $transaccion = TransaccionFinanciera::with('reserva')->find($id);

            if (!$transaccion) {
                return response()->json([
                    'success' => false,
                    'message' => 'La transacción financiera solicitada no existe o ya fue eliminada.',
                ], 404);
            }

            // Un pago aprobado no se elimina: primero se anula la aprobación (con su observación)
            if (self::estaAprobado($transaccion)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Un pago aprobado no se puede eliminar. Usa «Anular aprobación».',
                ], 422);
            }

            DB::transaction(function () use ($transaccion, $datos) {
                // 1. Mantenemos tu lógica de cambiar el estado
                $transaccion->update(['estado_pago' => 'Anulado']);

                // 2. Aplicamos la eliminación lógica nativa (llena la columna deleted_at)
                $transaccion->delete();

                if ($transaccion->reserva) {
                    \App\Models\Rsv\HistorialEstado::create([
                        'id_rsv_reservas'          => $transaccion->reserva->id,
                        'id_rsv_statuses_anterior' => $transaccion->reserva->id_rsv_statuses,
                        'id_rsv_statuses_nuevo'    => $transaccion->reserva->id_rsv_statuses,
                        'id_user'                  => auth()->id() ?? $transaccion->reserva->id_user,
                        'comentario'               => 'Transacción anulada (TX #' . $transaccion->id . ', $'
                            . number_format((float) $transaccion->monto, 0, ',', '.') . '): ' . trim($datos['observacion']),
                    ]);
                }
            });

            Log::info('Transacción financiera ANULADA y ELIMINADA LÓGICAMENTE', [
                'id'      => $transaccion->id,
                'reserva' => $transaccion->id_rsv_reservas,
                'soporte' => $transaccion->soporte_pago, // se conserva
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Transacción eliminada lógicamente. El registro y su soporte se conservan para auditoría.',
            ], 200);

        } catch (Throwable $e) {
            Log::error('Error en TransaccionFinancieraController@destroy: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al anular la transacción financiera.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}
