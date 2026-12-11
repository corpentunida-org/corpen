<?php

/**
 * ============================================================================
 *  ReservaController · App\Http\Controllers\Rsv · v31
 * ============================================================================
 *
 *  Controller del módulo de Reservas (RSV).
 *
 *  Métodos públicos:
 *  ────────────────────────────────────────────────────────────────────────
 *   · index()             → Listado con filtros (Web/AJAX/JSON)
 *   · create()            → 405 (no implementado para API REST)
 *   · store()             → Endpoint RESTful estándar (StoreReservaRequest)
 *   · storeAjax()         → Creación desde el modal de tab-reservas (AJAX)
 *   · show()              → Detalle con carga profunda de relaciones
 *   · edit()              → 405 (no implementado)
 *   · update()            → Actualización con detección de cambio de estado
 *   · destroy()           → Soft delete (Eliminación visual, preserva BD)
 *   · cambiarEstado()     → Cambio de estado justificado + historial
 *   · fechasOcupadasAjax() → Disponibilidad por inmueble (para mini-calendario)
 *
 *  Helpers privados (motor de reglas):
 *  ────────────────────────────────────────────────────────────────────────
 *   · getEstadosNoBloqueantesIds()  → IDs de estados Cancelada/Rechazada/Anulada.
 *   · getTarifaAplicable()        🆕 v29 → Tarifa ACTIVA del inmueble que rige
 *                                   el rango (si cubre todo el rango se usa
 *                                   esa; si el rango cruza temporadas, rige
 *                                   la tarifa activa del CHECK-IN).
 *   · getLimiteAnualDesdeTarifa() 🆕 v29 → Límite anual leído del MODELO
 *                                   (max_reservas_anuales_cliente).
 *                                   Sin tarifa / null / 0 → 1 (legacy v28).
 *   · validarLimiteAnualCliente() 🆕 v29 → wrapper del motor: devuelve solo
 *                                   el mensaje (o null). El motor único es
 *                                   evaluarLimiteAnual() desde v30-EXC.
 *   · evaluarLimiteAnual()        🆕 v30 → motor ÚNICO de la regla del año:
 *                                   mensaje + contexto completo para auditar.
 *   · resolverExcepcionLimite()   🆕 v31 → decide el salto del bloque con
 *                                   motivo obligatorio (revalidación
 *                                   server-side). SIN validar usuario ni
 *                                   rol: quien corre el controlador YA ES
 *                                   admin (lo garantiza la ruta).
 *   · textoAuditoriaExcepcion()   🆕 v31 → texto de auditoría completo
 *                                   (por qué + contexto del límite saltado)
 *                                   guardado en el HistorialEstado, en la
 *                                   MISMA transacción (sin tabla extra).
 *   · respuesta422Excepcion()     🆕 v30 → 422 uniforme con datos de la
 *                                   excepción para el front.
 *
 *  Reglas de negocio críticas (NO REMOVER):
 *  ────────────────────────────────────────────────────────────────────────
 *   1. storeAjax() SIEMPRE asigna estado "Pendiente" (ignora el del form).
 *   2. 🆕 v29 · LÍMITE ANUAL DE RESERVAS POR ASOCIADO — YA NO ESTÁ QUEMADO:
 *      · Ventana ROLLING de ±1 año alrededor del check-in nuevo (se mantiene
 *        la lógica v28/v28.1: whereBetween + exclusión de Cancelada/
 *        Rechazada/Anulada). El check-in (fecha_inicio) define la ventana y
 *        se cuentan reservas ACTIVAS de CUALQUIER inmueble (como en v28).
 *      · El MÁXIMO permitido se lee del modelo TarifaTemporada:
 *        max_reservas_anuales_cliente de la TARIFA ACTIVA del inmueble que
 *        cubre el check-in. Si no hay tarifa activa aplicable o el campo es
 *        null / 0 / vacío → límite 1 (retrocompatible con v28).
 *      · Se pasa de exists() a COUNT(): el límite ahora puede ser 1, 2, 3...
 *      · La regla vive SOLO en validarLimiteAnualCliente() (antes estaba
 *        duplicada en store(), update() y storeAjax() con mensajes distintos).
 *   2b. 🆕 v29 · SOLO TARIFAS ACTIVAS (active = true) APLICAN:
 *      · Una tarifa DESACTIVADA deja de gobernar monto mínimo, días máximos
 *        y límite anual de las reservas nuevas.
 *      · fechasOcupadasAjax() deja de entregar tarifas inactivas al
 *        mini-calendario.
 *      · Semántica del catálogo: un inmueble puede tener muchas temporadas
 *        al año pero solo UNA activa por período; pueden coexistir dos
 *        activas de distinto año (la fecha del check-in decide cuál rige).
 *   3. storeAjax() valida SOLAPAMIENTO de fechas contra reservas existentes
 *      del mismo inmueble + bloqueos de calendario + día de alistamiento.
 *   4. storeAjax() valida monto mínimo según tarifa aplicable
 *      (precio_minimo_reserva) o 200.000 si no hay tarifa.
 *   5. storeAjax() valida noches máximas según tarifa aplicable (dias_maximos).
 *   6. Toda creación/actualización/cambio de estado registra HistorialEstado.
 *      🆕 v29 · storeAjax() deja en el historial el límite anual aplicado.
 *   7. La creación/actualización va envuelta en DB::transaction para rollback.
 *   8. fechasOcupadasAjax() incluye datos del TITULAR.
 *   9. 🆕 v29 · update() valida límite anual y solapamiento aunque el form
 *      solo envíe UNA de las dos fechas (v28 se saltaba TODAS las
 *      validaciones si faltaba una; la faltante se toma de la reserva actual).
 *  10. 🆕 v30-EXC · EXCEPCIONES A POLÍTICAS CON AUDITORÍA OBLIGATORIA
 *      (🆕 v31 · SIN validación de rol y SIN tabla dedicada):
 *      · El bloque del LÍMITE ANUAL (y SOLO ese) puede saltarse con
 *        justificación: la alerta 422 sale igual; si la petición envía
 *        motivo_excepcion (obligatorio, 10-1000 caracteres) la operación
 *        continúa y se guarda TODA la auditoría.
 *      · 🆕 v31 · Quien ejecuta este controlador YA ES admin (lo garantiza
 *        la ruta/middleware): NO se valida usuario, rol ni permiso. La
 *        única condición server-side es el motivo válido (revalidado).
 *      · Auditoría ATÓMICA: el texto de auditoría (justificación + quién +
 *        contexto del límite saltado) va en el comentario del
 *        HistorialEstado, DENTRO de la misma transacción: si falla se
 *        revierte TODO (sin auditoría no hay excepción).
 *      · NO son excepcionables: solapamiento, bloqueos de calendario,
 *        monto mínimo y días máximos (reglas físicas/contrato).
 *      · Trazabilidad: rsv_historial_estados ya guarda quién (id_user),
 *        cuándo (created_at) y por qué (comentario) — no hace falta una
 *        tabla rsv_excepciones_politicas (retirada en v31).
 *
 *  🆕 v31 · SIN TABLA DEDICADA DE AUDITORÍA (rsv_excepciones_politicas
 *  retirada a petición del admin):
 *  ────────────────────────────────────────────────────────────────────────
 *  La auditoría de la excepción vive en rsv_historial_estados (ya existe):
 *  el comentario del historial guarda el código de política, la
 *  justificación OBLIGATORIA y el contexto del límite saltado (conteo,
 *  límite, ventana, tarifa, fechas). Quién y cuándo ya los guarda la
 *  propia tabla (id_user, created_at). Cero migraciones nuevas.
 *
 *  CONTRATO PARA EL FRONT (modal de tab-reservas):
 *  ────────────────────────────────────────────────────────────────────────
 *  · 422 con límite alcanzado: { ok|success: false, message: <alerta v29>,
 *      excepcion: { disponible: true, requiere_motivo: true,
 *      error_motivo: null|"...", campo: "motivo_excepcion",
 *      min_caracteres: 10, max_caracteres: 1000,
 *      codigo_politica: "LIMITE_ANUAL_ASOCIADO" } }
 *    (🆕 v31 · el bloque "excepcion" va SIEMPRE: no hay validación de rol.)
 *  · Reintento: mismo form + campo "motivo_excepcion" (textarea).
 *  · Éxito con excepción: la respuesta de éxito NO cambia; la auditoría
 *    completa queda en el HistorialEstado de la reserva.
 *  ============================================================================
 */

namespace App\Http\Controllers\Rsv;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rsv\StoreReservaRequest;
use App\Http\Requests\Rsv\UpdateReservaRequest;
use App\Models\Rsv\CatalogoInmueble;
use App\Models\Rsv\HistorialEstado;
use App\Models\Rsv\OrigenReserva;
use App\Models\Rsv\Reserva;
use App\Models\Rsv\Status;
use App\Models\Rsv\TarifaTemporada;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class ReservaController extends Controller
{
    private const MONTO_MIN_BASE = 200000;
    /** Máximo de DÍAS por estadía si la tarifa no define dias_maximos (5 días = 4 noches). */
    public const DIAS_MAX_BASE = 5;

    /* ═══ 🆕 v31-EXC · EXCEPCIONES A POLÍTICAS · SIN VALIDAR ROL, SIN TABLA ═══
       Quien ejecuta este controlador YA ES admin (lo garantiza la ruta):
       NO se valida usuario, rol ni permiso. La alerta 422 sale igual, pero
       si la petición envía motivo_excepcion (10-1000 caracteres), la
       operación continúa y TODA la auditoría se guarda en el comentario del
       HistorialEstado DENTRO de la misma transacción (si el historial
       falla, la reserva NO se guarda). Sin tabla dedicada. */
    private const CODIGO_POLITICA_LIMITE_ANUAL = 'LIMITE_ANUAL_ASOCIADO';
    private const CODIGO_POLITICA_VENTANA_1_ANIO = 'VENTANA_RESERVA_1_ANIO';
    private const MOTIVO_EXC_MIN               = 10;
    private const MOTIVO_EXC_MAX               = 1000;

    /** Estados cuyas reservas no ocupan fechas: regla única en Status::idsQueLiberanFechas(). */
    private function getEstadosNoBloqueantesIds(): array
    {
        return Status::idsQueLiberanFechas();
    }

    /**
     * Estados que NO cuentan para el límite "Rsv. Máx/Año": Cancelada/Rechazada/Anulada +
     * "Re asignada" (el administrador, por fuerza mayor, pasó la reserva a otro asociado: la
     * original libera las fechas y la nueva, enlazada con id_rsv_reserva_origen, las ocupa).
     * Regla propia, distinta de la de fechas: una "Incumplida" libera fechas pero SÍ consume el
     * cupo anual del asociado (no llegó sin avisar).
     */
    private function getEstadosExcluidosLimiteIds(): array
    {
        try {
            return Status::where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%cancela%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%rechaz%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%anulad%'])
                  ->orWhereRaw("REPLACE(LOWER(name), ' ', '') LIKE ?", ['%reasignad%']);
            })->pluck('id')->map(fn ($id) => (int) $id)->all();
        } catch (\Throwable $e) {
            Log::warning('getEstadosExcluidosLimiteIds: ' . $e->getMessage());
            return [];
        }
    }

    /* ═══════════════════════════════════════════════════════════════════════
     * 🆕 v29 · MOTOR DE TARIFA APLICABLE Y LÍMITE ANUAL (antes quemado en v28)
     * ═══════════════════════════════════════════════════════════════════════ */

    /**
     * Tarifa que rige la reserva: por INMUEBLE y AÑO DE LA RESERVA, con fallback a la
     * última registrada si ese año no tiene tarifa. La regla vive en
     * TarifaTemporada::aplicable() (la misma que usa el Portal Cliente para mostrar precios).
     */
    private function getTarifaAplicable($idInmueble, \Illuminate\Support\Carbon $fi, \Illuminate\Support\Carbon $ff): ?TarifaTemporada
    {
        try {
            return TarifaTemporada::aplicable((int) $idInmueble, $fi, $ff);
        } catch (Throwable $e) {
            Log::warning('getTarifaAplicable: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * 🆕 v29 · Límite anual por asociado leído del MODELO (ya no está quemado).
     *
     * max_reservas_anuales_cliente de la tarifa aplicable.
     * Sin tarifa / null / 0 / vacío → 1 (comportamiento legacy de v28).
     */
    private function getLimiteAnualDesdeTarifa(?TarifaTemporada $tarifa): int
    {
        return self::limiteAnualDe($tarifa);
    }

    /** Días del periodo de la política "Rsv. Máx/Año". */
    public const DIAS_PERIODO_LIMITE = 365;

    /** Límite "Rsv. Máx/Año" de una tarifa (null/0 → 1). Público para el calendario del Portal Cliente. */
    public static function limiteAnualDe(?TarifaTemporada $tarifa): int
    {
        $valor = (int) ($tarifa->max_reservas_anuales_cliente ?? 0);
        return $valor > 0 ? $valor : 1;
    }

    /**
     * Llegadas (Y-m-d) de las reservas ACTIVAS del asociado que todavía pueden pesar en la
     * política de 365 días (llegada > hoy − 365). Mismo criterio de estados que evaluarLimiteAnual():
     * el calendario del Portal Cliente las usa para bloquear llegadas que superarían el límite.
     */
    public function llegadasActivasDe($idUsuario): array
    {
        if (empty($idUsuario)) {
            return [];
        }
        $estadosNoBloqueantes = $this->getEstadosExcluidosLimiteIds();
        $query = Reserva::where('id_user', $idUsuario)
            ->whereNotNull('fecha_inicio')
            ->whereDate('fecha_inicio', '>', now()->subDays(self::DIAS_PERIODO_LIMITE)->toDateString());
        if (!empty($estadosNoBloqueantes)) {
            $query->whereNotIn('id_rsv_statuses', $estadosNoBloqueantes);
        }
        return $query->pluck('fecha_inicio')
            ->map(fn ($f) => \Illuminate\Support\Carbon::parse($f)->format('Y-m-d'))
            ->sort()->values()->all();
    }

    /**
     * MOTOR ÚNICO de la política "Rsv. Máx/Año" (store/update/storeAjax y checkout del cliente).
     *
     * Regla: el asociado puede tener como máximo N reservas ACTIVAS (de cualquier inmueble)
     * dentro de CUALQUIER periodo de 365 días. N = max_reservas_anuales_cliente de la tarifa
     * del inmueble y año de la reserva (null/0 → 1). Con N = 1: entre dos reservas debe haber
     * al menos 365 días. Con N = 2 o 3: ningún periodo de 365 días puede contener más de N.
     *
     * Se revisan todos los periodos de 365 días que contienen la nueva llegada (fi): empiezan
     * en una llegada existente (o en fi) entre fi-364 y fi. Se cuentan solo las llegadas (fecha_inicio)
     * a menos de 365 días de fi; Cancelada/Rechazada/Anulada no cuentan; en update() se excluye la propia.
     *
     * Devuelve UN array con TODO lo necesario para validar Y auditar:
     *   mensaje (null si cumple) · conteo (reservas existentes en el periodo más cargado) · limite
     *   ventana_desde/hasta (ese periodo) · tarifa_id · tarifa_nombre · limite_origen
     */
    /* Público: el checkout del Portal Cliente lo usa para avisar ANTES de confirmar,
       con la misma regla con la que storeAjax valida al guardar. */
    public function evaluarLimiteAnual($idUsuario, \Illuminate\Support\Carbon $fi, ?int $excluirReservaId = null, ?TarifaTemporada $tarifa = null): array
    {
        $limite  = $this->getLimiteAnualDesdeTarifa($tarifa);
        $diasPer = self::DIAS_PERIODO_LIMITE;
        $fi      = $fi->copy()->startOfDay();

        // Llegadas existentes a menos de 365 días (antes o después) de la nueva llegada
        $estadosNoBloqueantes = $this->getEstadosExcluidosLimiteIds();
        $query = Reserva::where('id_user', $idUsuario)
            ->whereNotNull('fecha_inicio')
            ->whereDate('fecha_inicio', '>', $fi->copy()->subDays($diasPer)->toDateString())
            ->whereDate('fecha_inicio', '<', $fi->copy()->addDays($diasPer)->toDateString());
        if (!empty($estadosNoBloqueantes)) {
            $query->whereNotIn('id_rsv_statuses', $estadosNoBloqueantes);
        }
        if (!empty($excluirReservaId)) {
            $query->where('id', '!=', $excluirReservaId);
        }
        $llegadas = $query->pluck('fecha_inicio')
            ->map(fn ($f) => \Illuminate\Support\Carbon::parse($f)->startOfDay())
            ->sort()->values();

        // Periodo de 365 días (que contiene fi) con más reservas existentes
        $conteo = 0;
        $peorDesde = $fi->copy();
        $inicios = $llegadas->filter(fn ($d) => $d->lte($fi))->push($fi->copy());
        foreach ($inicios as $desde) {
            $hasta = $desde->copy()->addDays($diasPer - 1);
            $n = $llegadas->filter(fn ($d) => $d->gte($desde) && $d->lte($hasta))->count();
            if ($n > $conteo) { $conteo = $n; $peorDesde = $desde->copy(); }
        }
        $limiteInferior = $peorDesde->format('Y-m-d');
        $limiteSuperior = $peorDesde->copy()->addDays($diasPer - 1)->format('Y-m-d');

        // 🆕 v30-EXC · origen del límite, tal cual lo informa el mensaje v29
        $limiteOrigen = $tarifa
            ? 'Tarifa "' . $tarifa->nombre_temporada . '" (max_reservas_anuales_cliente)'
            : 'Sistema: 1 reserva/año (sin tarifa activa aplicable)';

        $base = [
            'conteo'        => $conteo,
            'limite'        => $limite,
            'ventana_desde' => $limiteInferior,
            'ventana_hasta' => $limiteSuperior,
            'tarifa_id'     => $tarifa->id ?? null,
            'tarifa_nombre' => $tarifa->nombre_temporada ?? null,
            'limite_origen' => $limiteOrigen,
        ];

        if ($conteo < $limite) {
            $base['mensaje'] = null;
            return $base;
        }

        $origenLimite = $tarifa
            ? 'La tarifa "' . $tarifa->nombre_temporada . '" permite un máximo de ' . $limite . ' reserva(s) por cada 365 días por asociado.'
            : 'Se aplica el límite del sistema: 1 reserva por cada 365 días (sin tarifa activa aplicable a la fecha del check-in).';

        $base['mensaje'] = 'El asociado ya tiene ' . $conteo . ' reserva(s) ACTIVA(S) en un periodo de 365 días que incluye la nueva llegada '
            . '(del ' . $peorDesde->format('d/m/Y') . ' al ' . $peorDesde->copy()->addDays($diasPer - 1)->format('d/m/Y') . '; se cuentan reservas de cualquier inmueble). '
            . $origenLimite . ' '
            . 'Si canceló una reserva, verifique que su estado sea "Cancelada", "Rechazada" o "Anulada".';
        return $base;
    }

    /**
     * 🆕 v29 · Wrapper de compatibilidad: devuelve SOLO el mensaje (o null).
     * Desde v30-EXC el motor real es evaluarLimiteAnual(); la regla y el
     * mensaje son IDÉNTICOS (una sola implementación, cero duplicación).
     */
    private function validarLimiteAnualCliente($idUsuario, \Illuminate\Support\Carbon $fi, ?int $excluirReservaId = null, ?TarifaTemporada $tarifa = null): ?string
    {
        return $this->evaluarLimiteAnual($idUsuario, $fi, $excluirReservaId, $tarifa)['mensaje'];
    }

    /* ═══════════════ 🆕 v31-EXC · EXCEPCIONES A POLÍTICAS CON AUDITORÍA ═══════════════ */
    /* 🆕 v31 · esAdminRsv() ELIMINADO: ya NO se valida usuario, rol ni
       permiso — quien corre este controlador YA ES admin por la ruta. */

    /**
     * 🆕 v31-EXC · Decide si el bloque del límite anual se salta o no.
     *
     * Revalidación SERVER-SIDE: la excepción SOLO se concede si el usuario tiene
     * el permiso directo PERMISO_EXCEPCION_LIMITE Y envía un motivo_excepcion válido
     * (10-1000 caracteres). La ruta /rsv solo exige sesión (clientes incluidos), así
     * que el permiso es lo que impide que un cliente se salte el límite enviando un
     * motivo a mano. Sin permiso: el límite se aplica siempre y no se ofrece excepción.
     *
     * mensaje null → no hubo bloque: proceder sin excepción.
     * Devuelve:
     *   proceder         bool → continuar la operación
     *   motivo           ?str → justificación validada (para la auditoría)
     *   requiere_motivo  bool → la alerta salió y se espera la justificación
     *   error_motivo     ?str → motivo enviado pero inválido (corto/largo)
     *   puede_exceptuar  bool → el usuario tiene el permiso (el front ofrece el modal)
     */
    private function resolverExcepcionLimite(Request $request, ?string $mensaje): array
    {
        if ($mensaje === null) {
            return ['proceder' => true, 'motivo' => null, 'requiere_motivo' => false, 'error_motivo' => null, 'puede_exceptuar' => false];
        }

        if (!$this->puedeExceptuarLimite()) {
            if (trim((string) $request->input('motivo_excepcion', '')) !== '') {
                Log::warning('Excepción de límite anual RECHAZADA: usuario sin permiso ' . self::PERMISO_EXCEPCION_LIMITE, [
                    'user_id' => Auth::id(),
                ]);
            }
            return ['proceder' => false, 'motivo' => null, 'requiere_motivo' => false, 'error_motivo' => null, 'puede_exceptuar' => false];
        }

        $motivo = trim((string) $request->input('motivo_excepcion', ''));
        $largo  = mb_strlen($motivo);

        if ($motivo === '') {
            return ['proceder' => false, 'motivo' => null, 'requiere_motivo' => true, 'error_motivo' => null, 'puede_exceptuar' => true];
        }

        if ($largo < self::MOTIVO_EXC_MIN || $largo > self::MOTIVO_EXC_MAX) {
            return ['proceder' => false, 'motivo' => null, 'requiere_motivo' => true, 'puede_exceptuar' => true,
                'error_motivo' => 'La justificación debe tener entre ' . self::MOTIVO_EXC_MIN . ' y ' . self::MOTIVO_EXC_MAX . ' caracteres (enviada: ' . $largo . ').'];
        }

        return ['proceder' => true, 'motivo' => $motivo, 'requiere_motivo' => false, 'error_motivo' => null, 'puede_exceptuar' => true];
    }

    /** Permiso directo (Matriz de Permisos) para exceptuar la política "Rsv. Máx/Año". Ver RsvPermissionsSeeder. */
    public const PERMISO_EXCEPCION_LIMITE = 'rsv.reservas.excepcion';

    private function puedeExceptuarLimite(): bool
    {
        // Permiso directo (Matriz) o por rol rsv.admin
        return \App\Services\Rsv\RsvAcceso::puede(self::PERMISO_EXCEPCION_LIMITE);
    }

    /**
     * 422 uniforme del límite anual.
     * $campoEstado = 'ok' (storeAjax) | 'success' (store/update) para
     * respetar el formato de respuesta de cada endpoint.
     * El bloque "excepcion" (señal para que el modal pida la justificación) SOLO
     * se envía a quien tiene el permiso PERMISO_EXCEPCION_LIMITE.
     */
    private function respuesta422Excepcion(string $campoEstado, string $mensaje, array $excepcion): JsonResponse
    {
        $payload = [
            $campoEstado => false,
            'message'    => $mensaje,
        ];
        if (empty($excepcion['puede_exceptuar'])) {
            return response()->json($payload, 422);
        }
        $payload['excepcion'] = [
            'disponible'      => true,
            'requiere_motivo' => true,
            'error_motivo'    => $excepcion['error_motivo'] ?? null,
            'campo'           => 'motivo_excepcion',
            'min_caracteres'  => self::MOTIVO_EXC_MIN,
            'max_caracteres'  => self::MOTIVO_EXC_MAX,
            'codigo_politica' => self::CODIGO_POLITICA_LIMITE_ANUAL,
        ];
        return response()->json($payload, 422);
    }

    /**
     * 🆕 v31-EXC · Texto de AUDITORÍA de la excepción (SIN tabla dedicada).
     * Se incrusta en el comentario del HistorialEstado, que ya guarda QUIÉN
     * (id_user) y CUÁNDO (created_at); aquí va el POR QUÉ (justificación
     * obligatoria) y el contexto exacto del límite que se saltó.
     * Se construye ANTES de la transacción y se guarda DENTRO de ella: si el
     * historial falla, TODO se revierte (sin auditoría no hay excepción).
     */
    private function textoAuditoriaExcepcion(
        array $evaluacion,
        string $metodo,
        $idReserva,
        $idAsociado,
        string $motivo,
        ?string $checkIn = null,
        ?string $checkOut = null,
        $idInmueble = null
    ): string {
        $contexto = 'metodo=' . $metodo
            . ' · reserva=' . ($idReserva !== null ? (int) $idReserva : 'nueva')
            . ' · asociado=' . (int) $idAsociado
            . ' · inmueble=' . ($idInmueble !== null ? (int) $idInmueble : 'n/d')
            . ' · check-in=' . ($checkIn ?? 'n/d')
            . ' · check-out=' . ($checkOut ?? 'n/d')
            . ' · conteo_activo=' . (int) ($evaluacion['conteo'] ?? 0)
            . ' · limite=' . (int) ($evaluacion['limite'] ?? 0)
            . ' · ventana=' . ($evaluacion['ventana_desde'] ?? '') . ' → ' . ($evaluacion['ventana_hasta'] ?? '')
            . ' · origen=' . (string) ($evaluacion['limite_origen'] ?? '');

        return '⚠ EXCEPCIÓN ' . self::CODIGO_POLITICA_LIMITE_ANUAL
            . ' · justificación: "' . mb_substr($motivo, 0, self::MOTIVO_EXC_MAX) . '"'
            . ' · [' . $contexto . ']';
    }


    public function index(Request $request): View|JsonResponse|RedirectResponse
    {
        try {
            $query = Reserva::with([
                'inmueble',
                'user',
                'status',
                'origen',
                'huespedes',
                'transacciones',
                'historialEndosos',
            ]);

            if ($request->filled('search')) {
                $search = trim($request->search);
                $query->where(function ($q) use ($search) {
                    $q->where('codigo_reserva', 'like', "%{$search}%")
                      ->orWhere('comentario_reserva', 'like', "%{$search}%")
                      ->orWhereHas('user', function ($u) use ($search) {
                          $u->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                      })
                      ->orWhereHas('inmueble', function ($i) use ($search) {
                          $i->where('name', 'like', "%{$search}%");
                      });
                });
            }

            if ($request->filled('id_rsv_statuses')) {
                $query->where('id_rsv_statuses', $request->id_rsv_statuses);
            }
            if ($request->filled('id_rsv_catalogo_inmueble')) {
                $query->where('id_rsv_catalogo_inmueble', $request->id_rsv_catalogo_inmueble);
            }
            if ($request->filled('fecha_desde')) {
                $query->whereDate('fecha_inicio', '>=', $request->fecha_desde);
            }
            if ($request->filled('fecha_hasta')) {
                $query->whereDate('fecha_fin', '<=', $request->fecha_hasta);
            }

            $perPage = $request->get('per_page', 15);
            $reservas = $query->orderBy('created_at', 'desc')->paginate($perPage);

            if ($request->wantsJson() && !$request->ajax()) {
                return response()->json([
                    'success' => true,
                    'data'    => $reservas->items(),
                ], 200);
            }

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'html'    => view('rsv.reservas.partials.tabla-registros', compact('reservas'))->render(),
                ], 200);
            }

            return view('rsv.reservas.index', compact('reservas'));

        } catch (Throwable $e) {
            Log::error('Error en ReservaController@index: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 500);
            }
            return back()->with('error', 'Ocurrió un error al cargar las reservas.');
        }
    }

    public function create(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Método no implementado para API REST.',
        ], 405);
    }

    public function store(StoreReservaRequest $request): JsonResponse
    {
        try {
            $validatedData = $request->validated();

            if ((int) ($validatedData['id_user'] ?? 0) !== (int) Auth::id()
                && !\App\Services\Rsv\RsvAcceso::puede(\App\Services\Rsv\RsvAcceso::RESERVAS_CREAR_OTRO)) {
                return \App\Services\Rsv\RsvAcceso::denegado('Solo puedes crear reservas a tu nombre.');
            }

            $fi = \Illuminate\Support\Carbon::parse($validatedData['fecha_inicio'])->startOfDay();
            $ff = \Illuminate\Support\Carbon::parse($validatedData['fecha_fin'])->startOfDay();

            // ─── 🆕 v31-EXC · LÍMITE ANUAL + EXCEPCIÓN CON AUDITORÍA ───
            // Regla unificada en evaluarLimiteAnual() (motor v30 del validador
            // v29): ventana rolling ±1 año + máximo de la tarifa ACTIVA
            // (max_reservas_anuales_cliente; null/0 → 1).
            // Si excede: la alerta sale igual; con motivo_excepcion
            // (obligatorio), continúa Y SE AUDITA (sin validar rol: quien
            // ejecuta ya es admin por la ruta).
            $tarifaLimite = $this->getTarifaAplicable($validatedData['id_rsv_catalogo_inmueble'], $fi, $ff);
            $evalLimite = $this->evaluarLimiteAnual((int) $validatedData['id_user'], $fi, null, $tarifaLimite);

            $excepcionLimite = $this->resolverExcepcionLimite($request, $evalLimite['mensaje']);

            if (!$excepcionLimite['proceder']) {
                return $this->respuesta422Excepcion('success', $evalLimite['mensaje'], $excepcionLimite);
            }

            $motivoExcepcion = $excepcionLimite['motivo']; // null si no hubo bloque

            $estadosNoBloqueantes = $this->getEstadosNoBloqueantesIds();

            // ─── Validar solapamiento de fechas (defensa en profundidad) ───
            $solapada = Reserva::where('id_rsv_catalogo_inmueble', $validatedData['id_rsv_catalogo_inmueble'])
                ->whereNotNull('fecha_inicio')
                ->whereNotNull('fecha_fin')
                ->where('fecha_inicio', '<', $ff)
                ->whereRaw('DATE_ADD(fecha_fin, INTERVAL 1 DAY) > ?', [$fi])
                ->when(!empty($estadosNoBloqueantes), function ($q) use ($estadosNoBloqueantes) {
                    $q->whereNotIn('id_rsv_statuses', $estadosNoBloqueantes);
                })
                ->exists();

            if ($solapada) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe una reserva para este inmueble que se solapa con el rango '
                        . $fi->format('d/m/Y') . ' - ' . $ff->format('d/m/Y')
                        . '. Elija otro rango de fechas.',
                ], 422);
            }

            // ─── Validar bloqueos de calendario ───
            if (class_exists(\App\Models\Rsv\BloqueoCalendario::class)) {
                $bloqueado = \App\Models\Rsv\BloqueoCalendario::where('id_rsv_catalogo_inmueble', $validatedData['id_rsv_catalogo_inmueble'])
                    ->whereNotNull('fecha_inicio')
                    ->whereNotNull('fecha_fin')
                    ->where('fecha_inicio', '<', $ff)
                    ->where('fecha_fin', '>', $fi)
                    ->exists();

                if ($bloqueado) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El rango seleccionado está bloqueado en el calendario del inmueble. Elija otro rango.',
                    ], 422);
                }
            }

            /* 🆕 v31-EXC · texto de auditoría (justificación + contexto del
               límite saltado); se incrusta en el historial DENTRO de la
               transacción: si el historial falla, no se guarda nada */
            $textoAuditoria = $motivoExcepcion !== null
                ? $this->textoAuditoriaExcepcion(
                    $evalLimite, 'store', null, (int) $validatedData['id_user'],
                    $motivoExcepcion,
                    $validatedData['fecha_inicio'] ?? null, $validatedData['fecha_fin'] ?? null,
                    $validatedData['id_rsv_catalogo_inmueble'] ?? null)
                : '';

            $reserva = DB::transaction(function () use ($validatedData, $textoAuditoria) {
                $validatedData['codigo_reserva'] = 'RSV-' . strtoupper(uniqid());
                $reserva = Reserva::create($validatedData);

                HistorialEstado::create([
                    'id_rsv_reservas'          => $reserva->id,
                    'id_rsv_statuses_anterior' => null,
                    'id_rsv_statuses_nuevo'    => $reserva->id_rsv_statuses,
                    'id_user'                  => Auth::id() ?? $reserva->id_user,
                    /* 🆕 v31-EXC · el historial ES la auditoría (quién/cuándo/
                       por qué/contexto) · sin auditoría no hay excepción */
                    'comentario'               => 'Creación inicial de la reserva.'
                        . ($textoAuditoria !== '' ? ' · ' . $textoAuditoria : ''),
                ]);
                return $reserva;
            });

            $reserva->load(['inmueble', 'user', 'status', 'origen']);

            return response()->json([
                'success' => true,
                'message' => 'Reserva creada exitosamente.',
                'data'    => $reserva,
            ], 201);

        } catch (Throwable $e) {
            Log::error('Error en ReservaController@store: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al registrar la reserva.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function show(string $id): JsonResponse
    {
        try {
            $reserva = Reserva::with([
                'inmueble', 'user', 'status', 'origen', 'huespedes',
                'transacciones.pasarela', 'itinerarios', 'mensajes',
                'reviews', 'historialEstados', 'historialEndosos',
            ])->find($id);

            if (!$reserva) {
                return response()->json([
                    'success' => false,
                    'message' => 'La reserva solicitada no existe.',
                ], 404);
            }
            return response()->json([
                'success' => true,
                'message' => 'Reserva obtenida exitosamente.',
                'data'    => $reserva,
            ], 200);

        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener la reserva.',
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

    public function update(UpdateReservaRequest $request, string $id): JsonResponse
    {
        try {
            $reserva = Reserva::find($id);

            if (!$reserva) {
                return response()->json([
                    'success' => false,
                    'message' => 'La reserva solicitada no existe.',
                ], 404);
            }

            $validatedData = $request->validated();

            // ─── 🆕 v29 · FECHAS EFECTIVAS ───
            // Si el form solo envía una fecha, la otra se toma de la reserva
            // actual (v28 se saltaba TODAS las validaciones en ese caso).
            $efFi = isset($validatedData['fecha_inicio'])
                ? \Illuminate\Support\Carbon::parse($validatedData['fecha_inicio'])->startOfDay()
                : ($reserva->fecha_inicio ? \Illuminate\Support\Carbon::parse($reserva->fecha_inicio)->startOfDay() : null);
            $efFf = isset($validatedData['fecha_fin'])
                ? \Illuminate\Support\Carbon::parse($validatedData['fecha_fin'])->startOfDay()
                : ($reserva->fecha_fin ? \Illuminate\Support\Carbon::parse($reserva->fecha_fin)->startOfDay() : null);

            $cambiaFechas  = isset($validatedData['fecha_inicio']) || isset($validatedData['fecha_fin']);
            $cambiaUsuario = array_key_exists('id_user', $validatedData)
                && (int) $validatedData['id_user'] !== (int) $reserva->id_user;

            // Reactivar sin cambiar fechas (de un estado que libera fechas a uno que ocupa):
            // validar que nadie haya tomado ese rango mientras estuvo liberada.
            if (!$cambiaFechas && isset($validatedData['id_rsv_statuses'])
                && Status::liberaFechas($reserva->id_rsv_statuses)
                && !Status::liberaFechas($validatedData['id_rsv_statuses'])
                && ($choque = $this->reservaQueSolapa($reserva))) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede reactivar: mientras estuvo liberada, la reserva '
                        . ($choque->codigo_reserva ?: '#' . $choque->id)
                        . ' ocupó esas fechas (o su día de alistamiento).',
                ], 422);
            }

            // 🆕 v31 · inicialización fuera del if (evita variables no definidas
            // cuando el form no cambia fechas ni titular)
            $motivoExcepcion = null;
            $evalLimite = null;
            $userIdLimite = null;

            if ($cambiaFechas || $cambiaUsuario) {

                // ─── 🆕 v31-EXC · LÍMITE ANUAL + EXCEPCIÓN CON AUDITORÍA ───
                // Motor evaluarLimiteAnual() (se excluye la propia reserva,
                // como en v29). Si excede: alerta igual; motivo obligatorio
                // → continúa Y SE AUDITA en la transacción (sin validar rol).
                if ($efFi) {
                    $userIdLimite = $validatedData['id_user'] ?? $reserva->id_user;
                    $tarifaLimite = $this->getTarifaAplicable($reserva->id_rsv_catalogo_inmueble, $efFi, $efFf ?? $efFi);
                    $evalLimite = $this->evaluarLimiteAnual((int) $userIdLimite, $efFi, (int) $reserva->id, $tarifaLimite);

                    $excepcionLimite = $this->resolverExcepcionLimite($request, $evalLimite['mensaje']);

                    if (!$excepcionLimite['proceder']) {
                        return $this->respuesta422Excepcion('success', $evalLimite['mensaje'], $excepcionLimite);
                    }

                    $motivoExcepcion = $excepcionLimite['motivo'];
                }

                // ─── Validación de Solapamiento (v29: también si solo cambia una fecha) ───
                if ($cambiaFechas && $efFi && $efFf) {
                    $estadosNoBloqueantes = $this->getEstadosNoBloqueantesIds();

                    $solapada = Reserva::where('id_rsv_catalogo_inmueble', $reserva->id_rsv_catalogo_inmueble)
                        ->where('id', '!=', $reserva->id)
                        ->whereNotNull('fecha_inicio')
                        ->whereNotNull('fecha_fin')
                        ->where('fecha_inicio', '<', $efFf)
                        ->whereRaw('DATE_ADD(fecha_fin, INTERVAL 1 DAY) > ?', [$efFi])
                        ->when(!empty($estadosNoBloqueantes), function ($q) use ($estadosNoBloqueantes) {
                            $q->whereNotIn('id_rsv_statuses', $estadosNoBloqueantes);
                        })
                        ->exists();

                    if ($solapada) {
                        return response()->json([
                            'success' => false,
                            'message' => 'El nuevo rango de fechas se solapa con otra reserva existente (o su día de alistamiento).',
                        ], 422);
                    }
                }
            }

            /* 🆕 v31-EXC · texto de auditoría (justificación + contexto del
               límite saltado); se incrusta en el historial DENTRO de la
               transacción: si el historial falla, no se guarda nada */
            $textoAuditoria = ($motivoExcepcion !== null && $evalLimite !== null)
                ? $this->textoAuditoriaExcepcion(
                    $evalLimite, 'update', $reserva->id, (int) $userIdLimite,
                    $motivoExcepcion,
                    $efFi ? $efFi->toDateString() : null, $efFf ? $efFf->toDateString() : null,
                    $reserva->id_rsv_catalogo_inmueble)
                : '';

            DB::transaction(function () use ($reserva, $validatedData, $textoAuditoria) {
                $estadoAnterior = $reserva->id_rsv_statuses;
                $nuevoEstado = $validatedData['id_rsv_statuses'] ?? $estadoAnterior;

                $reserva->update($validatedData);

                if ($estadoAnterior !== $nuevoEstado) {
                    HistorialEstado::create([
                        'id_rsv_reservas'          => $reserva->id,
                        'id_rsv_statuses_anterior' => $estadoAnterior,
                        'id_rsv_statuses_nuevo'    => $nuevoEstado,
                        'id_user'                  => Auth::id() ?? $reserva->id_user,
                        /* 🆕 v31-EXC · el historial ES la auditoría */
                        'comentario'               => 'Actualización de estado en modificación general de reserva.'
                            . ($textoAuditoria !== '' ? ' · ' . $textoAuditoria : ''),
                    ]);
                } elseif ($textoAuditoria !== '') {
                    /* 🆕 v31-EXC · sin cambio de estado, la excepción igual
                       queda auditada en el historial de la reserva */
                    HistorialEstado::create([
                        'id_rsv_reservas'          => $reserva->id,
                        'id_rsv_statuses_anterior' => $estadoAnterior,
                        'id_rsv_statuses_nuevo'    => $nuevoEstado,
                        'id_user'                  => Auth::id() ?? $reserva->id_user,
                        'comentario'               => 'Excepción de límite anual aplicada en modificación general de reserva.'
                            . ' · ' . $textoAuditoria,
                    ]);
                }
            });

            $reserva->load(['inmueble', 'user', 'status', 'origen']);
            return response()->json([
                'success' => true,
                'message' => 'Reserva actualizada exitosamente.',
                'data'    => $reserva,
            ], 200);

        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al actualizar la reserva.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function destroy(string $id): JsonResponse
    {
        try {
            $reserva = Reserva::find($id);

            if (!$reserva) {
                return response()->json([
                    'success' => false,
                    'message' => 'La reserva solicitada no existe.',
                ], 404);
            }

            DB::transaction(function () use ($reserva) {
                $reserva->delete();
            });

            return response()->json([
                'success' => true,
                'message' => 'Reserva archivada/eliminada lógicamente de manera exitosa.',
            ], 200);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al procesar la solicitud.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Otra reserva del mismo inmueble que ocupa (estado que no libera fechas) el rango de
     * $reserva, incluido el día de alistamiento. Misma condición que store/update.
     */
    private function reservaQueSolapa(Reserva $reserva): ?Reserva
    {
        if (!$reserva->fecha_inicio || !$reserva->fecha_fin) {
            return null;
        }
        $libres = $this->getEstadosNoBloqueantesIds();
        $fi = $reserva->getRawOriginal('fecha_inicio');
        $ff = $reserva->getRawOriginal('fecha_fin');

        return Reserva::where('id_rsv_catalogo_inmueble', $reserva->id_rsv_catalogo_inmueble)
            ->where('id', '!=', $reserva->id)
            ->whereNotNull('fecha_inicio')
            ->whereNotNull('fecha_fin')
            ->where('fecha_inicio', '<', $ff)
            ->whereRaw('DATE_ADD(fecha_fin, INTERVAL 1 DAY) > ?', [$fi])
            ->when($libres, fn ($q) => $q->whereNotIn('id_rsv_statuses', $libres))
            ->orderBy('fecha_inicio')
            ->first();
    }

    /**
     * Trazabilidad de la reasignación: enlaza la reserva original (en estado "Re asignada") con
     * la reserva nueva del otro titular (rsv_reservas.id_rsv_reserva_origen) y deja constancia en
     * el historial de AMBAS. No cambia estados ni fechas.
     * POST rsv.reservas.reasignacion · body: codigo (código o id de la reserva nueva)
     */
    public function vincularReasignacion(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['codigo' => 'required|string|max:60'], [
            'codigo.required' => 'Escribe el código de la reserva nueva (la del otro titular).',
        ]);
        $falla = fn (string $m) => response()->json(['success' => false, 'message' => $m], 422);

        $original = Reserva::with(['status', 'user'])->find($id);
        if (!$original) {
            return response()->json(['success' => false, 'message' => 'La reserva original no existe.'], 404);
        }
        $nombreEstado = str_replace(' ', '', mb_strtolower((string) optional($original->status)->name));
        if (!str_contains($nombreEstado, 'reasignad')) {
            return $falla('Primero pasa esta reserva al estado «Re asignada».');
        }

        $codigo = ltrim(trim($data['codigo']), '#');
        $nueva = Reserva::with('user')->where('codigo_reserva', $codigo)->first()
            ?? (ctype_digit($codigo) ? Reserva::with('user')->find((int) $codigo) : null);
        if (!$nueva) {
            return $falla('No se encontró la reserva «' . $codigo . '».');
        }
        if ($nueva->id === $original->id || (int) $original->id_rsv_reserva_origen === (int) $nueva->id) {
            return $falla('La reserva nueva debe ser otra distinta a la original.');
        }
        if ((int) $nueva->id_user === (int) $original->id_user) {
            return $falla('La reserva nueva es del mismo titular: la reasignación debe ser a otro asociado.');
        }
        if ($nueva->id_rsv_reserva_origen && (int) $nueva->id_rsv_reserva_origen !== (int) $original->id) {
            return $falla('Esa reserva ya está vinculada a otra reasignación.');
        }
        if ((int) $nueva->id_rsv_reserva_origen === (int) $original->id) {
            return response()->json(['success' => true, 'message' => 'Ya estaban vinculadas.'], 200);
        }

        $cod = fn (Reserva $r) => $r->codigo_reserva ?: ('#' . $r->id);
        $quien = optional(Auth::user())->name ?? 'sistema';

        DB::transaction(function () use ($original, $nueva, $cod, $quien) {
            $nueva->update(['id_rsv_reserva_origen' => $original->id]);

            HistorialEstado::create([
                'id_rsv_reservas'          => $original->id,
                'id_rsv_statuses_anterior' => $original->id_rsv_statuses,
                'id_rsv_statuses_nuevo'    => $original->id_rsv_statuses,
                'id_user'                  => Auth::id() ?? $original->id_user,
                'comentario'               => 'Reasignación vinculada: pasa a la reserva ' . $cod($nueva)
                    . ' (titular ' . (optional($nueva->user)->name ?? 'N/D') . '). Registrado por ' . $quien . '.',
            ]);
            HistorialEstado::create([
                'id_rsv_reservas'          => $nueva->id,
                'id_rsv_statuses_anterior' => $nueva->id_rsv_statuses,
                'id_rsv_statuses_nuevo'    => $nueva->id_rsv_statuses,
                'id_user'                  => Auth::id() ?? $nueva->id_user,
                'comentario'               => 'Viene de la reasignación de la reserva ' . $cod($original)
                    . ' (titular ' . (optional($original->user)->name ?? 'N/D') . '). Registrado por ' . $quien . '.',
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Reasignación vinculada: ' . $cod($original) . ' → ' . $cod($nueva) . '.',
        ], 200);
    }

    public function cambiarEstado(Request $request, string $id): JsonResponse
    {
        try {
            $reserva = Reserva::find($id);
            if (!$reserva) {
                return response()->json([
                    'success' => false,
                    'message' => 'La reserva solicitada no existe.',
                ], 404);
            }

            $validatedData = $request->validate([
                'id_rsv_statuses' => 'required|exists:rsv_statuses,id',
                'comentario'       => 'nullable|string',
            ]);

            $estadoAnterior = $reserva->id_rsv_statuses;
            $nuevoEstado = $validatedData['id_rsv_statuses'];

            // Una reserva cancelada, incumplida, rechazada o anulada no cambia de estado; solo un
            // administrador del módulo (rsv.config.gestionar, rol rsv.admin) puede reabrirla.
            $nombreAnterior = mb_strtolower((string) Status::whereKey($estadoAnterior)->value('name'));
            $cerradaDefinitiva = false;
            foreach (['cancel', 'incumpl', 'rechaz', 'anul'] as $k) {
                if (str_contains($nombreAnterior, $k)) { $cerradaDefinitiva = true; break; }
            }
            if ($cerradaDefinitiva && !\App\Services\Rsv\RsvAcceso::puede(\App\Services\Rsv\RsvAcceso::CONFIG)) {
                return \App\Services\Rsv\RsvAcceso::denegado('La reserva está ' . $nombreAnterior
                    . ' y ya no se puede cambiar de estado. Comunícate con un administrador del módulo de reservas.');
            }

            // Cancelar exige permiso propio (la ruta ya exige rsv.reservas.gestionar)
            $nombreNuevo = mb_strtolower((string) Status::whereKey($nuevoEstado)->value('name'));
            if (str_contains($nombreNuevo, 'cancel')
                && !\App\Services\Rsv\RsvAcceso::puede(\App\Services\Rsv\RsvAcceso::RESERVAS_CANCELAR)) {
                return \App\Services\Rsv\RsvAcceso::denegado('No tienes permiso para cancelar reservas.');
            }

            if ((int) $estadoAnterior === (int) $nuevoEstado) {
                return response()->json([
                    'success' => false,
                    'message' => 'La reserva ya se encuentra en el estado indicado.',
                ], 422);
            }

            // Reactivar (de un estado que libera fechas a uno que ocupa): mientras estuvo
            // cancelada/incumplida/re asignada otra reserva pudo tomar esas fechas.
            if (Status::liberaFechas($estadoAnterior) && !Status::liberaFechas($nuevoEstado)) {
                $choque = $this->reservaQueSolapa($reserva);
                if ($choque) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No se puede reactivar: mientras estuvo liberada, la reserva '
                            . ($choque->codigo_reserva ?: '#' . $choque->id)
                            . ' ocupó esas fechas (o su día de alistamiento).',
                    ], 422);
                }
            }

            DB::transaction(function () use ($reserva, $estadoAnterior, $nuevoEstado, $validatedData) {
                $reserva->update(['id_rsv_statuses' => $nuevoEstado]);
                HistorialEstado::create([
                    'id_rsv_reservas'          => $reserva->id,
                    'id_rsv_statuses_anterior' => $estadoAnterior,
                    'id_rsv_statuses_nuevo'    => $nuevoEstado,
                    'id_user'                  => Auth::id() ?? $reserva->id_user,
                    'comentario'               => $validatedData['comentario'] ?? 'Cambio manual de estado.',
                ]);
            });

            $reserva->load(['status']);
            return response()->json([
                'success' => true,
                'message' => 'Estado de la reserva cambiado exitosamente.',
                'data'    => $reserva,
            ], 200);

        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al cambiar el estado.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function fechasOcupadasAjax(Request $request, string $inmueble): JsonResponse
    {
        try {
            $inmuebleObj = CatalogoInmueble::find($inmueble);
            if (!$inmuebleObj) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'Inmueble no encontrado.',
                ], 404);
            }

            $excludeId = $request->integer('exclude');
            $estadosNoBloqueantes = $this->getEstadosNoBloqueantesIds();

            $reservasQuery = Reserva::with('user')
                ->where('id_rsv_catalogo_inmueble', $inmueble)
                ->whereNotNull('fecha_inicio')
                ->whereNotNull('fecha_fin')
                ->when(!empty($estadosNoBloqueantes), function ($q) use ($estadosNoBloqueantes) {
                    $q->whereNotIn('id_rsv_statuses', $estadosNoBloqueantes);
                })
                ->when($excludeId, function ($q) use ($excludeId) {
                    $q->where('id', '!=', $excludeId);
                });

            $reservas = $reservasQuery->get(['id', 'codigo_reserva', 'fecha_inicio', 'fecha_fin', 'id_user', 'id_rsv_statuses']);

            $ocupadas = [];
            foreach ($reservas as $r) {
                try {
                    $fi = \Illuminate\Support\Carbon::parse($r->fecha_inicio)->startOfDay();
                    $ff = \Illuminate\Support\Carbon::parse($r->fecha_fin)->startOfDay();

                    $titular = null;
                    if ($r->user) {
                        $titular = [
                            'name'  => (string) ($r->user->name ?? ''),
                            'nid'   => (string) ($r->user->nid ?? ''),
                            'email' => (string) ($r->user->email ?? ''),
                        ];
                    }

                    $ocupadas[] = [
                        'inicio'  => $fi->format('Y-m-d'),
                        'fin'     => $ff->format('Y-m-d'),
                        'tipo'    => 'reserva',
                        'codigo'  => (string) ($r->codigo_reserva ?? ''),
                        'titular' => $titular,
                    ];

                    $alistamiento = $ff->copy()->addDay();
                    $ocupadas[] = [
                        'inicio'  => $alistamiento->format('Y-m-d'),
                        'fin'     => $alistamiento->format('Y-m-d'),
                        'tipo'    => 'alistamiento',
                        'codigo'  => (string) ($r->codigo_reserva ?? ''),
                        'titular' => $titular,
                    ];
                } catch (\Throwable $ex) {
                    continue;
                }
            }

            if (class_exists(\App\Models\Rsv\BloqueoCalendario::class)) {
                try {
                    $bloqueos = \App\Models\Rsv\BloqueoCalendario::where('id_rsv_catalogo_inmueble', $inmueble)
                        ->whereNotNull('fecha_inicio')
                        ->whereNotNull('fecha_fin')
                        ->get(['fecha_inicio', 'fecha_fin']);
                    foreach ($bloqueos as $b) {
                        try {
                            $fi = \Illuminate\Support\Carbon::parse($b->fecha_inicio)->startOfDay();
                            $ff = \Illuminate\Support\Carbon::parse($b->fecha_fin)->startOfDay();
                            $ocupadas[] = [
                                'inicio'  => $fi->format('Y-m-d'),
                                'fin'     => $ff->format('Y-m-d'),
                                'tipo'    => 'bloqueo',
                                'codigo'  => '',
                                'titular' => null,
                            ];
                        } catch (\Throwable $ex) {}
                    }
                } catch (\Throwable $ex) {}
            }

            $tarifas = [];
            $hoy = now()->startOfDay();
            if (class_exists(TarifaTemporada::class)) {
                try {
                    // 🆕 v29 · Solo tarifas ACTIVAS llegan al mini-calendario
                    // (una desactivada deja de mostrarse/aplicar en nueva reserva).
                    $tarifasDb = TarifaTemporada::where('id_rsv_catalogo_inmueble', $inmueble)
                        ->where('active', true)
                        ->whereDate('fecha_fin', '>=', $hoy->toDateString())
                        ->orderBy('fecha_inicio')
                        ->get([
                            'nombre_temporada', 'fecha_inicio', 'fecha_fin',
                            'precio_noche', 'precio_fin_semana',
                            'precio_minimo_reserva', 'dias_maximos',
                            'max_reservas_anuales_cliente', 'active',
                        ]);

                    foreach ($tarifasDb as $t) {
                        $tarifas[] = [
                            'nombre'                => $t->nombre_temporada,
                            'inicio'                => optional($t->fecha_inicio)->format('Y-m-d'),
                            'fin'                   => optional($t->fecha_fin)->format('Y-m-d'),
                            'precio_noche'          => (float) ($t->precio_noche ?? 0),
                            'precio_fin_semana'     => (float) ($t->precio_fin_semana ?? 0),
                            'precio_minimo_reserva' => (float) ($t->precio_minimo_reserva ?? 0),
                            'dias_maximos'          => (int) ($t->dias_maximos ?? 0),
                            'max_reservas_anuales_cliente' => (int) ($t->max_reservas_anuales_cliente ?? 0), // 🆕 v29
                            'active'                => (bool) ($t->active ?? true),
                        ];
                    }
                } catch (\Throwable $ex) {}
            }

            return response()->json([
                'ok'             => true,
                'inmueble'       => ['id' => $inmuebleObj->id, 'name' => $inmuebleObj->name],
                'ocupadas'       => $ocupadas,
                'tarifas'        => $tarifas,
                'monto_min_base' => self::MONTO_MIN_BASE,
            ], 200);

        } catch (Throwable $e) {
            return response()->json([
                'ok'      => false,
                'message' => 'Error al obtener fechas ocupadas.',
            ], 500);
        }
    }

    public function storeAjax(Request $request): JsonResponse
    {
        $rules = [
            'id_rsv_catalogo_inmueble' => 'required|integer|exists:App\Models\Rsv\CatalogoInmueble,id',
            'id_user'                  => 'required|integer|exists:App\Models\User,id',
            'fecha_inicio'             => 'required|date|date_format:Y-m-d',
            'fecha_fin'                => 'required|date|date_format:Y-m-d|after_or_equal:fecha_inicio',
            'monto_total'              => 'required|numeric|min:0',
            'id_rsv_origen_reservas'   => 'nullable|integer|exists:App\Models\Rsv\OrigenReserva,id',
            'comentario_reserva'       => 'nullable|string|max:2000',
        ];

        try {
            $data = $request->validate($rules);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'ok'      => false,
                'message' => 'Datos inválidos.',
                'errors'  => $e->errors(),
            ], 422);
        }

        // Reservar a nombre de OTRO asociado solo con permiso (antes bastaba con cambiar id_user)
        if ((int) $data['id_user'] !== (int) Auth::id()
            && !\App\Services\Rsv\RsvAcceso::puede(\App\Services\Rsv\RsvAcceso::RESERVAS_CREAR_OTRO)) {
            return response()->json(['ok' => false, 'success' => false, 'message' => 'Solo puedes crear reservas a tu nombre.'], 403);
        }

        try {
            $fi = \Illuminate\Support\Carbon::parse($data['fecha_inicio'])->startOfDay();
            $ff = \Illuminate\Support\Carbon::parse($data['fecha_fin'])->startOfDay();
            $noches = (int) $fi->diffInDays($ff);

            // VENTANA DE RESERVA: la llegada puede ser como máximo 1 año después de hoy
            // (misma regla del módulo anterior, ResReservaController; el calendario la aplica igual).
            // Excepción: quien tiene el permiso de crear reservas a otro asociado puede pasarse;
            // queda auditado en el historial de la reserva (quién/cuándo en la fila, detalle en el comentario).
            $limiteLlegada = \Illuminate\Support\Carbon::today()->addYear();
            $auditoriaVentana = '';
            if ($fi->gt($limiteLlegada)) {
                if (!\App\Services\Rsv\RsvAcceso::puede(\App\Services\Rsv\RsvAcceso::RESERVAS_CREAR_OTRO)) {
                    return response()->json([
                        'ok'      => false,
                        'success' => false,
                        'message' => 'Solo se puede reservar con llegada hasta el ' . $limiteLlegada->format('d/m/Y') . ' (1 año a partir de hoy).',
                    ], 422);
                }
                $auditoriaVentana = '⚠ EXCEPCIÓN ' . self::CODIGO_POLITICA_VENTANA_1_ANIO
                    . ' · llegada ' . $fi->format('Y-m-d') . ' supera el límite ' . $limiteLlegada->format('Y-m-d')
                    . ' · autorizada por ' . (Auth::user()->name ?? 'n/d') . ' (user ' . Auth::id() . ')'
                    . ' con permiso ' . \App\Services\Rsv\RsvAcceso::RESERVAS_CREAR_OTRO;
                Log::info('Reserva fuera de la ventana de 1 año autorizada por permiso', [
                    'user_id'    => Auth::id(),
                    'asociado'   => (int) $data['id_user'],
                    'inmueble'   => (int) $data['id_rsv_catalogo_inmueble'],
                    'llegada'    => $fi->format('Y-m-d'),
                    'limite'     => $limiteLlegada->format('Y-m-d'),
                ]);
            }

            $estadosNoBloqueantes = $this->getEstadosNoBloqueantesIds();

            // ─── 3 · 🆕 v29 · TARIFA APLICABLE PRIMERO (v28 la consultaba después) ───
            // getTarifaAplicable() SOLO devuelve tarifas ACTIVAS: al desactivar
            // una temporada, esta deja de gobernar monto mínimo, días máximos
            // y límite anual de las reservas nuevas.
            $montoMinAplicable = self::MONTO_MIN_BASE;
            $diasMaxAplicable  = self::DIAS_MAX_BASE;
            $tarifaAplicable   = $this->getTarifaAplicable($data['id_rsv_catalogo_inmueble'], $fi, $ff);

            if ($tarifaAplicable) {
                if ($tarifaAplicable->precio_minimo_reserva > 0) {
                    $montoMinAplicable = max(self::MONTO_MIN_BASE, (float) $tarifaAplicable->precio_minimo_reserva);
                }
                if ($tarifaAplicable->dias_maximos > 0) {
                    $diasMaxAplicable = (int) $tarifaAplicable->dias_maximos;
                }
            }

            // ─── 2 · 🆕 v31-EXC · LÍMITE ANUAL + EXCEPCIÓN CON AUDITORÍA ───
            // Ventana rolling ±1 año alrededor del check-in nuevo (se mantiene
            // v28/v28.1). El máximo se lee de max_reservas_anuales_cliente de la
            // tarifa ACTIVA aplicable; sin tarifa / null / 0 → 1 (legacy v28).
            // Si excede: la alerta sale igual; con motivo_excepcion
            // (obligatorio), continúa Y SE AUDITA (sin validar rol).
            $evalLimite = $this->evaluarLimiteAnual((int) $data['id_user'], $fi, null, $tarifaAplicable);

            $excepcionLimite = $this->resolverExcepcionLimite($request, $evalLimite['mensaje']);

            if (!$excepcionLimite['proceder']) {
                return $this->respuesta422Excepcion('ok', $evalLimite['mensaje'], $excepcionLimite);
            }

            $motivoExcepcion = $excepcionLimite['motivo']; // null si no hubo bloque

            if ((float) $data['monto_total'] < $montoMinAplicable) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'El monto total debe ser mayor o igual a $' . number_format($montoMinAplicable, 0)
                        . ' ' . ($tarifaAplicable ? '(según tarifa)' : '(mínimo del sistema)'),
                ], 422);
            }

            // DÍAS MÁX. cuenta días de estadía (check-in y check-out incluidos): días = noches + 1.
            // Ej.: dias_maximos = 5 → máximo 4 noches (15 al 19). Mismo límite que aplica el calendario.
            $diasEstadia = $noches + 1;
            if ($diasEstadia > $diasMaxAplicable) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'El rango seleccionado (' . $noches . ' noches · ' . $diasEstadia . ' días) excede el máximo de '
                        . $diasMaxAplicable . ' días (' . ($diasMaxAplicable - 1) . ' noches) '
                        . ($tarifaAplicable ? 'de la tarifa ' . $tarifaAplicable->nombre_temporada . '.' : 'del sistema.'),
                ], 422);
            }

            // ─── 6 · VALIDAR SOLAPAMIENTO DE FECHAS + DÍA DE ALISTAMIENTO ───
            $solapada = Reserva::where('id_rsv_catalogo_inmueble', $data['id_rsv_catalogo_inmueble'])
                ->whereNotNull('fecha_inicio')
                ->whereNotNull('fecha_fin')
                ->where('fecha_inicio', '<', $ff)
                ->whereRaw('DATE_ADD(fecha_fin, INTERVAL 1 DAY) > ?', [$fi])
                ->when(!empty($estadosNoBloqueantes), function ($q) use ($estadosNoBloqueantes) {
                    $q->whereNotIn('id_rsv_statuses', $estadosNoBloqueantes);
                })
                ->exists();

            if ($solapada) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'Ya existe una reserva (o su día de alistamiento) para este inmueble que se solapa con el rango. '
                        . 'Recuerde que después de cada salida hay 1 día de alistamiento bloqueado.',
                ], 422);
            }

            if (class_exists(\App\Models\Rsv\BloqueoCalendario::class)) {
                $bloqueado = \App\Models\Rsv\BloqueoCalendario::where('id_rsv_catalogo_inmueble', $data['id_rsv_catalogo_inmueble'])
                    ->whereNotNull('fecha_inicio')
                    ->whereNotNull('fecha_fin')
                    ->where('fecha_inicio', '<', $ff)
                    ->where('fecha_fin', '>', $fi)
                    ->exists();

                if ($bloqueado) {
                    return response()->json([
                        'ok'      => false,
                        'message' => 'El rango seleccionado está bloqueado en el calendario del inmueble.',
                    ], 422);
                }
            }
        } catch (Throwable $e) {
            return response()->json([
                'ok'      => false,
                'message' => 'Error al validar reglas de negocio: ' . $e->getMessage(),
            ], 500);
        }

        $pendiente = Status::whereRaw('LOWER(name) LIKE ?', ['%pendien%'])
            ->orderBy('id', 'asc')
            ->first();
        if (!$pendiente) {
            $pendiente = Status::orderBy('id', 'asc')->first();
        }
        if (!$pendiente) {
            return response()->json([
                'ok'      => false,
                'message' => 'No hay estados definidos en el catálogo de RSV.',
            ], 422);
        }
        $data['id_rsv_statuses'] = $pendiente->id;
        $data['codigo_reserva'] = $this->generarCodigoReserva();

        // 🆕 v29 · Para dejar trazabilidad del límite aplicado en el historial
        $limiteAnualAplicable = $this->getLimiteAnualDesdeTarifa($tarifaAplicable);

        DB::beginTransaction();
        try {
            $reserva = Reserva::create([
                'codigo_reserva'           => $data['codigo_reserva'],
                'id_rsv_catalogo_inmueble' => $data['id_rsv_catalogo_inmueble'],
                'id_user'                  => $data['id_user'],
                'id_rsv_statuses'          => $data['id_rsv_statuses'],
                'fecha_inicio'             => $data['fecha_inicio'],
                'fecha_fin'                => $data['fecha_fin'],
                'monto_total'              => $data['monto_total'],
                'id_rsv_origen_reservas'   => $data['id_rsv_origen_reservas'] ?? null,
                'comentario_reserva'       => $data['comentario_reserva'] ?? null,
            ]);

            /* 🆕 v31-EXC · auditoría OBLIGATORIA en el historial (quién/
               cuándo/por qué/contexto), MISMA transacción: si el historial
               falla, la reserva NO se guarda. Sin tabla dedicada. */
            $textoAuditoria = $motivoExcepcion !== null
                ? $this->textoAuditoriaExcepcion(
                    $evalLimite, 'storeAjax', $reserva->id, (int) $data['id_user'],
                    $motivoExcepcion, $data['fecha_inicio'], $data['fecha_fin'],
                    $data['id_rsv_catalogo_inmueble'])
                : '';

            HistorialEstado::create([
                'id_rsv_reservas'          => $reserva->id,
                'id_rsv_statuses_anterior' => null,
                'id_rsv_statuses_nuevo'    => $reserva->id_rsv_statuses,
                'id_user'                  => Auth::check() ? Auth::id() : $data['id_user'],
                'comentario'               => 'Reserva creada desde tab-reservas · Estado inicial: Pendiente · Año ' . $fi->year
                    . ($tarifaAplicable ? ' · Tarifa aplicada: ' . $tarifaAplicable->nombre_temporada : ' · Sin tarifa aplicable')
                    . ' · Límite anual asociado: ' . $limiteAnualAplicable // 🆕 v29
                    . ($textoAuditoria !== '' ? ' · ' . $textoAuditoria : '') // 🆕 v31-EXC
                    . ($auditoriaVentana !== '' ? ' · ' . $auditoriaVentana : ''),
            ]);

            DB::commit();
            $reserva->load(['user', 'inmueble', 'status']);

            // Correo al asociado (después del commit: si el correo falla, la reserva ya quedó guardada)
            $this->enviarCorreoReservaCreada($reserva);

            return response()->json([
                'ok'      => true,
                'message' => 'Reserva creada correctamente (estado inicial: Pendiente).',
                'reserva' => [
                    'id'        => $reserva->id,
                    'codigo'    => $reserva->codigo_reserva,
                    'titular'   => optional($reserva->user)->name,
                    'inmueble'  => optional($reserva->inmueble)->name,
                    'estado'    => optional($reserva->status)->name,
                    'fecha_ini' => $reserva->fecha_inicio?->format('Y-m-d'),
                    'fecha_fin' => $reserva->fecha_fin?->format('Y-m-d'),
                    'monto'     => (float) $reserva->monto_total,
                ],
            ], 201);

        } catch (Throwable $e) {
            DB::rollBack();
            Log::error('storeAjax reserva: ' . $e->getMessage());
            return response()->json([
                'ok'      => false,
                'message' => 'Error interno al crear la reserva: ' . $e->getMessage(),
            ], 500);
        }
    }

    /** Días hábiles que tiene el asociado para pagar y cargar el soporte. */
    public const DIAS_HABILES_PAGO = 3;

    /** Fecha límite de pago: N días hábiles después de $desde (sin sábados, domingos ni festivos de Colombia). */
    public static function fechaLimitePago(\Illuminate\Support\Carbon $desde, int $diasHabiles = self::DIAS_HABILES_PAGO): \Illuminate\Support\Carbon
    {
        $festivos = app(\App\Services\Sgrh\FestivoColombiaCalculador::class);
        $fecha = $desde->copy()->startOfDay();
        $contados = 0;
        while ($contados < $diasHabiles) {
            $fecha->addDay();
            if ($fecha->isWeekday() && !$festivos->esFestivo($fecha)) {
                $contados++;
            }
        }
        return $fecha;
    }

    /**
     * Plazo de pago de UNA reserva. Cuenta desde la creación o, si contabilidad rechazó un soporte
     * después, desde el último rechazo (el asociado recibe un plazo nuevo para subir otro).
     */
    public static function fechaLimitePagoDe(Reserva $reserva): ?\Illuminate\Support\Carbon
    {
        if (!$reserva->created_at) {
            return null;
        }
        $desde = \Illuminate\Support\Carbon::parse($reserva->created_at);
        $txs = $reserva->relationLoaded('transacciones') ? $reserva->transacciones : $reserva->transacciones()->get();
        $ultimoRechazo = $txs->filter(fn ($t) => $t->tieneSoporte() && $t->estaDescartada() && $t->updated_at)
            ->max(fn ($t) => \Illuminate\Support\Carbon::parse($t->updated_at));
        if ($ultimoRechazo && $ultimoRechazo->gt($desde)) {
            $desde = $ultimoRechazo;
        }
        return self::fechaLimitePago($desde);
    }

    /**
     * Valores de los lineamientos del correo tomados de la CONFIGURACIÓN del apartamento: tarifa
     * aplicable (inmueble + año de la reserva) y capacidad del inmueble. Misma regla que el checkout
     * del Portal Cliente ("Datos a tener en cuenta").
     */
    public static function lineamientosCorreo(Reserva $reserva): array
    {
        $tarifa = $reserva->fecha_inicio
            ? TarifaTemporada::aplicable(
                (int) $reserva->id_rsv_catalogo_inmueble,
                \Illuminate\Support\Carbon::parse($reserva->fecha_inicio),
                $reserva->fecha_fin ? \Illuminate\Support\Carbon::parse($reserva->fecha_fin) : null)
            : null;

        $dias   = ($tarifa && (int) $tarifa->dias_maximos > 0) ? (int) $tarifa->dias_maximos : self::DIAS_MAX_BASE;
        $noches = max(1, $dias - 1);
        $limite = self::limiteAnualDe($tarifa);
        $cap    = (int) (optional($reserva->inmueble)->capacidad_maxima ?? 6);
        $acomp  = max(0, min(($tarifa && $tarifa->max_acompanantes !== null) ? (int) $tarifa->max_acompanantes : $cap - 1, $cap - 1));
        $pers   = $acomp + 1;

        return [
            'plazo_pago'      => self::DIAS_HABILES_PAGO . ' días hábiles',
            'estadia_maxima'  => $dias . ' días / ' . $noches . ' noche' . ($noches === 1 ? '' : 's'),
            'limite_reservas' => $limite . ' reserva' . ($limite === 1 ? '' : 's') . ' por cada 365 días',
            'capacidad'       => $pers . ' persona' . ($pers === 1 ? '' : 's') . ' (titular + hasta ' . $acomp . ' acompañante' . ($acomp === 1 ? '' : 's') . ')',
        ];
    }

    /**
     * Correo "reserva creada" al asociado titular: datos de la reserva + plazo de 3 días hábiles
     * para pagar y cargar el soporte. Reutiliza el Mailable del módulo Reservas (ReservaInmueble,
     * plantilla emails.reserva con los lineamientos). Un fallo de correo solo se registra en el log.
     */
    private function enviarCorreoReservaCreada(Reserva $reserva): void
    {
        try {
            $user = $reserva->user;
            if (!$user || empty($user->email)) {
                Log::warning('Rsv correo reserva creada: el asociado no tiene correo', ['reserva' => $reserva->id]);
                return;
            }

            $inmueble = optional($reserva->inmueble)->name ?? 'el inmueble';
            $limite = self::fechaLimitePago($reserva->created_at ? \Illuminate\Support\Carbon::parse($reserva->created_at) : now());
            $fmt    = fn ($f) => $f ? \Illuminate\Support\Carbon::parse($f)->locale('es')->translatedFormat('l j \d\e F \d\e Y') : '—';

            $texto = 'Su reserva <strong>' . e($reserva->codigo_reserva) . '</strong> en <strong>' . e($inmueble) . '</strong> '
                . 'fue registrada con éxito.<br><br>'
                . '<strong>Llegada:</strong> ' . e($fmt($reserva->fecha_inicio)) . '<br>'
                . '<strong>Salida:</strong> ' . e($fmt($reserva->fecha_fin)) . '<br>'
                . '<strong>Valor a pagar:</strong> $' . number_format((float) $reserva->monto_total, 0, ',', '.') . '<br><br>'
                . 'Tiene <strong>' . self::DIAS_HABILES_PAGO . ' días hábiles</strong> (hasta el <strong>' . e($fmt($limite)) . '</strong>) '
                . 'para realizar el pago y subir el soporte en el Portal de Reservas, sección <em>Mis Reservas</em>. '
                . 'Si no se recibe el soporte en ese plazo, las fechas quedarán libres para otro asociado. ¡Dios le bendiga!';

            $url = url(route('rsv.cliente.portal')) . '?tab=mis-reservas&reserva_id=' . $reserva->id;

            \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\ReservaInmueble(
                $user->name,
                $texto,
                'Reserva ' . $reserva->codigo_reserva . ' · ' . $inmueble,
                true,
                null,
                $url,
                'Ver mi reserva y subir soporte',
                self::lineamientosCorreo($reserva)
            ));
        } catch (Throwable $e) {
            Log::error('Rsv correo reserva creada: ' . $e->getMessage(), ['reserva' => $reserva->id]);
        }
    }

    protected function generarCodigoReserva(): string
    {
        $hoy  = now();
        $pref = 'RSV-' . $hoy->format('Ymd') . '-';

        try {
            $conteo = Reserva::where('codigo_reserva', 'like', $pref . '%')
                ->whereDate('created_at', $hoy->toDateString())
                ->count() + 1;
            $codigo = $pref . str_pad((string) $conteo, 4, '0', STR_PAD_LEFT);

            for ($i = 0; $i < 50; $i++) {
                $existe = Reserva::where('codigo_reserva', $codigo)->exists();
                if (!$existe) {
                    return $codigo;
                }
                $codigo = $pref . str_pad((string) ($conteo + $i + 1), 4, '0', STR_PAD_LEFT) . Str::random(2);
            }
            return $codigo . Str::random(3);
        } catch (Throwable $e) {
            return $pref . str_pad((string) mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
        }
    }

    /**
     * Genera o descarga el comprobante PDF de la reserva con sus huéspedes y transacciones.
     */
    public function descargarPdfComprobante(string $id)
    {
        // Comprobante: solo el titular o quien puede ver todas las reservas (fuera del try, que
        // convertiría el 403 en "no se pudo generar el PDF")
        if (!\App\Services\Rsv\RsvAcceso::titularOPuede((int) $id, \App\Services\Rsv\RsvAcceso::RESERVAS_VER)) {
            abort(403, 'No tienes permiso para ver el comprobante de esta reserva.');
        }

        try {
            $relaciones = ['inmueble', 'user', 'status'];

            $modeloReserva = new Reserva();
            if (method_exists($modeloReserva, 'huespedes')) {
                $relaciones[] = 'huespedes';
            }
            if (method_exists($modeloReserva, 'transacciones')) {
                $relaciones[] = 'transacciones.pasarela';
            }

            $reserva = Reserva::with($relaciones)->findOrFail($id);

            $huespedes = method_exists($reserva, 'huespedes')
                ? ($reserva->huespedes ?? collect())
                : (class_exists(\App\Models\Rsv\ReservaHuesped::class)
                    ? \App\Models\Rsv\ReservaHuesped::where('id_rsv_reservas', $reserva->id)->get()
                    : collect());

            $transacciones = method_exists($reserva, 'transacciones')
                ? ($reserva->transacciones ?? collect())
                : (class_exists(\App\Models\Rsv\TransaccionFinanciera::class)
                    ? \App\Models\Rsv\TransaccionFinanciera::where('id_rsv_reservas', $reserva->id)->get()
                    : collect());

            $html = view('rsv.pdf.comprobante', compact('reserva', 'huespedes', 'transacciones'))->render();

            if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
                return \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)
                    ->setPaper('letter', 'portrait')
                    ->download('comprobante-' . ($reserva->codigo_reserva ?? $reserva->id) . '.pdf');
            }

            return response($html, 200)
                ->header('Content-Type', 'text/html; charset=UTF-8');
        } catch (Throwable $e) {
            Log::error('Error en ReservaController@descargarPdfComprobante: ' . $e->getMessage(), [
                'reserva_id' => $id,
            ]);

            if (request()->wantsJson() || request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se pudo generar el comprobante PDF de la reserva.',
                ], 500);
            }

            return back()->with('error', 'No se pudo generar el comprobante PDF de la reserva.');
        }
    }
}
