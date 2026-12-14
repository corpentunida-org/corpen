<?php

namespace App\Services\Rsv\Hospedaje;

use App\Models\Rsv\BloqueoCalendario;
use App\Models\Rsv\Novedad;
use App\Models\Rsv\Reserva;
use App\Models\Rsv\ReservaNota;
use App\Models\Rsv\Status;
use App\Models\Rsv\TransaccionFinanciera;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Módulo Hospedador: consultas del panel, resumen de pago (solo lectura), disponibilidad para
 * llegada anticipada, fotos, incumplida, notas y novedades. Ingreso y salida: CheckInService /
 * CheckOutService. Transiciones: ReservaEstadoService.
 */
class HospedajeService
{
    public function __construct(private ReservaEstadoService $estados)
    {
    }

    /** Relaciones del listado y del detalle (evita N+1). */
    public const CON = [
        'inmueble:id,name,city,capacidad_maxima,estado_operativo',
        'user:id,name,nid,email,telefono',
        'status:id,name,color_hex',
        'huespedes',
        'transacciones',
        'estadia',
    ];

    /** Reservas de los inmuebles indicados (ya filtrados por permiso) que tocan el rango. */
    public function consulta(array $inmuebles, Carbon $desde, Carbon $hasta): Builder
    {
        return Reserva::query()
            ->with(self::CON)
            ->whereIn('id_rsv_catalogo_inmueble', $inmuebles ?: [0])
            ->where('fecha_inicio', '<=', $hasta->copy()->endOfDay())
            ->where('fecha_fin', '>=', $desde->copy()->startOfDay())
            ->orderBy('fecha_inicio');
    }

    /**
     * Tarjetas del día: llegadas hoy, salidas hoy, hospedados ahora y llegadas próximas (7 días)
     * con pago aún no confirmado.
     */
    public function resumenHoy(array $inmuebles, ?Carbon $hoy = null): array
    {
        $hoy = ($hoy ?? now())->copy()->startOfDay();
        $base = fn () => Reserva::query()->whereIn('id_rsv_catalogo_inmueble', $inmuebles ?: [0])
            ->whereNotIn('id_rsv_statuses', Status::idsQueLiberanFechas() ?: [0]);

        $idHosp = $this->idSeguro(ReservaEstadoService::HOSPEDADO);
        $idPend = $this->idSeguro(ReservaEstadoService::PENDIENTE);

        return [
            'llegadas_hoy' => $base()->whereDate('fecha_inicio', $hoy)->count(),
            'salidas_hoy'  => $base()->whereDate('fecha_fin', $hoy)->count(),
            'hospedados'   => $idHosp ? $base()->where('id_rsv_statuses', $idHosp)->count() : 0,
            'pago_sin_confirmar' => $idPend ? $base()->where('id_rsv_statuses', $idPend)
                ->whereDate('fecha_inicio', '>=', $hoy)->whereDate('fecha_inicio', '<=', $hoy->copy()->addDays(7))->count() : 0,
        ];
    }

    private function idSeguro(string $clave): ?int
    {
        try {
            return $this->estados->idEstado($clave);
        } catch (TransicionNoPermitida $e) {
            return null;
        }
    }

    /**
     * Estado del pago para el hospedador (solo lectura). Usa las transacciones ya cargadas.
     *
     * @return array{clave: string, etiqueta: string, total: float, abonado: float, saldo: float,
     *               confirmado_por: ?string, confirmado_at: ?Carbon, soportes: Collection}
     */
    /**
     * Categoría de filtro, igual que los chips del panel de reservas y del portal del asociado:
     * «Pendiente» se parte según el soporte de pago — pendiente_subir (sin soporte válido) /
     * pendiente_valida (soporte cargado, Contabilidad no lo aprueba) / pendiente (pago aprobado,
     * falta confirmar). Los demás estados usan su clave (confirmada, hospedado, …).
     */
    public function categoria(Reserva $reserva): ?string
    {
        $clave = $this->estados->clave($reserva);
        if ($clave !== ReservaEstadoService::PENDIENTE) {
            return $clave;
        }
        $txs = $reserva->relationLoaded('transacciones') ? $reserva->transacciones : $reserva->transacciones()->get();
        $conSoporte = $txs->filter(fn ($t) => $t->esSoporteValido());
        if ($conSoporte->isEmpty()) {
            return 'pendiente_subir';
        }
        return $conSoporte->contains(fn ($t) => str_contains(mb_strtolower((string) $t->estado_pago), 'aprob'))
            ? ReservaEstadoService::PENDIENTE : 'pendiente_valida';
    }

    /**
     * Chips de estado en el orden del catálogo, con su conteo. «Pendiente (pago aprobado)» solo
     * aparece si hay alguna. @param array<string,int> $conteo  categoria => cantidad
     */
    public function chipsEstado(array $conteo): array
    {
        $chips = [];
        foreach (Status::orderBy('id')->get(['id', 'name', 'color_hex']) as $s) {
            $clave = ReservaEstadoService::claveDeNombre((string) $s->name);
            if (!$clave || isset($chips[$clave])) {
                continue;
            }
            $color = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $s->color_hex) ? $s->color_hex : '#64748b';
            if ($clave === ReservaEstadoService::PENDIENTE) {
                $chips['pendiente_subir'] = ['nombre' => 'Pendiente subir pago', 'color' => $color];
                $chips['pendiente_valida'] = ['nombre' => 'Pendiente validación pago', 'color' => '#0ea5e9'];
                if (($conteo[$clave] ?? 0) > 0) {
                    $chips[$clave] = ['nombre' => $s->name . ' (pago aprobado)', 'color' => $color];
                }
            } else {
                $chips[$clave] = ['nombre' => $s->name, 'color' => $color];
            }
        }
        foreach ($chips as $k => &$c) {
            $c['clave'] = $k;
            $c['cantidad'] = (int) ($conteo[$k] ?? 0);
        }
        return array_values($chips);
    }

    public function resumenPago(Reserva $reserva, bool $conAuditoria = false): array
    {
        $txs = $reserva->relationLoaded('transacciones') ? $reserva->transacciones : $reserva->transacciones()->get();
        $total = (float) $reserva->monto_total;
        $aprobadas = $txs->filter(fn ($t) => mb_strtolower(trim((string) $t->estado_pago)) === 'aprobado');
        $abonado = (float) $aprobadas->sum('monto');
        $enValidacion = $txs->filter(fn ($t) => $t->esSoporteValido() && mb_strtolower(trim((string) $t->estado_pago)) === 'pendiente');
        $rechazadas = $txs->filter(fn ($t) => $t->tieneSoporte() && $t->estaDescartada());

        $estadoRes = $this->estados->clave($reserva);
        if ($aprobadas->isNotEmpty() || in_array($estadoRes, [ReservaEstadoService::CONFIRMADA, ReservaEstadoService::HOSPEDADO, ReservaEstadoService::COMPLETADA], true)) {
            $clave = 'confirmado';
            $etiqueta = 'Pago confirmado por Contabilidad';
        } elseif ($enValidacion->isNotEmpty()) {
            $clave = 'validacion';
            $etiqueta = 'Pago en validación';
        } elseif ($rechazadas->isNotEmpty()) {
            $clave = 'rechazado';
            $etiqueta = 'Soporte rechazado';
        } else {
            $clave = 'sin_soporte';
            $etiqueta = 'Sin soporte de pago';
        }

        $quien = null;
        $cuando = null;
        if ($conAuditoria && $aprobadas->isNotEmpty()) {
            $cambios = TransaccionFinanciera::ultimoCambioDeEstado($aprobadas);
            $ultimo = collect($cambios)->sortByDesc(fn ($c) => optional($c['fecha'] ?? null)->timestamp ?? 0)->first();
            $quien = $ultimo['quien'] ?? null;
            $cuando = $ultimo['fecha'] ?? null;
        }

        return [
            'clave' => $clave,
            'etiqueta' => $etiqueta,
            'total' => $total,
            'abonado' => $abonado,
            'saldo' => max(0, $total - $abonado),
            'confirmado_por' => $quien,
            'confirmado_at' => $cuando,
            'soportes' => $txs->filter(fn ($t) => $t->tieneSoporte())->values(),
        ];
    }

    /**
     * Llegada anticipada: ¿el apartamento está libre desde hoy hasta la fecha de llegada?
     * Ocupado si otra reserva activa sigue (su salida es hoy o después: incluye el día de
     * alistamiento) o si hay un bloqueo de calendario en ese tramo.
     */
    public function disponibleParaIngresoAnticipado(Reserva $reserva, ?Carbon $hoy = null): bool
    {
        $hoy = ($hoy ?? now())->copy()->startOfDay();
        $llegada = Carbon::parse($reserva->fecha_inicio)->startOfDay();
        if ($hoy->gte($llegada)) {
            return true;
        }

        $otra = Reserva::query()
            ->where('id_rsv_catalogo_inmueble', $reserva->id_rsv_catalogo_inmueble)
            ->where('id', '!=', $reserva->id)
            ->whereNotIn('id_rsv_statuses', Status::idsQueLiberanFechas() ?: [0])
            ->where('fecha_inicio', '<', $llegada)
            ->whereDate('fecha_fin', '>=', $hoy)
            ->exists();
        if ($otra) {
            return false;
        }

        return !BloqueoCalendario::query()
            ->where('id_rsv_catalogo_inmueble', $reserva->id_rsv_catalogo_inmueble)
            ->whereNull('deleted_at')
            ->whereDate('fecha_inicio', '<', $llegada)
            ->whereDate('fecha_fin', '>=', $hoy)
            ->exists();
    }

    // ── Fotos (disco privado) ────────────────────────────────────────────────

    /** S3 (privado, URL temporal) si está configurado; si no, disco local privado (storage/app). */
    public static function disco(): string
    {
        return config('filesystems.disks.s3.bucket') ? 's3' : 'local';
    }

    /** @param UploadedFile[] $fotos @return string[] rutas guardadas */
    public function guardarFotos(array $fotos, string $carpeta): array
    {
        $rutas = [];
        foreach (array_slice(array_filter($fotos), 0, (int) config('rsv.hospedaje.max_fotos', 5)) as $foto) {
            if ($foto instanceof UploadedFile && $foto->isValid() && ($ruta = $foto->store($carpeta, self::disco()))) {
                $rutas[] = $ruta;
            }
        }
        return $rutas;
    }

    // ── Acciones ─────────────────────────────────────────────────────────────

    /** Documento comparable: sin puntos, espacios, guiones ni otros separadores; en mayúsculas. */
    public static function normalizarDocumento(?string $doc): string
    {
        return strtoupper(preg_replace('/[^0-9A-Za-z]+/', '', (string) $doc));
    }

    /** ¿El documento escrito es el del asociado titular? (si el titular no tiene documento, no se bloquea) */
    public static function documentoCoincide(Reserva $reserva, ?string $documento): bool
    {
        $titular = self::normalizarDocumento(optional($reserva->user)->nid);
        $doc = self::normalizarDocumento($documento);
        return $doc !== '' && ($titular === '' || hash_equals($titular, $doc));
    }

    /** Fecha y hora desde la que se puede marcar «Incumplida»: día de llegada + hora límite configurada. */
    public static function limiteLlegada(Reserva $reserva): Carbon
    {
        $hora = (string) config('rsv.hospedaje.hora_limite_llegada', '23:59');
        if (!preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $hora)) {
            $hora = '23:59';
        }
        return Carbon::parse($reserva->fecha_inicio)->startOfDay()->setTimeFromTimeString($hora);
    }

    /** No llegó: solo desde Confirmada y pasada la hora límite de llegada. Observación obligatoria. */
    public function marcarIncumplida(Reserva $reserva, User $user, string $rol, string $observacion, ?Carbon $ahora = null): void
    {
        $limite = self::limiteLlegada($reserva);
        if (($ahora ?? now())->lt($limite)) {
            throw new TransicionNoPermitida('Solo se puede marcar como Incumplida a partir del '
                . $limite->format('d/m/Y H:i') . ' (hora límite de llegada).');
        }
        DB::transaction(function () use ($reserva, $user, $rol, $observacion) {
            $reserva = Reserva::whereKey($reserva->id)->lockForUpdate()->firstOrFail();
            $this->estados->transicionar($reserva, ReservaEstadoService::INCUMPLIDA, $user, $rol,
                'No llegó (Incumplida): ' . $observacion);
        });
    }

    public function agregarNota(Reserva $reserva, User $user, string $rol, string $nota): ReservaNota
    {
        return ReservaNota::create(['id_rsv_reservas' => $reserva->id, 'id_user' => $user->id, 'rol' => $rol, 'nota' => $nota]);
    }

    /** Novedad de daño o mantenimiento del apartamento (con o sin reserva) para administración. */
    public function reportarNovedad(int $inmuebleId, ?int $reservaId, User $user, string $tipo, string $descripcion,
        ?float $valor = null, array $fotos = []): Novedad
    {
        $rutas = $this->guardarFotos($fotos, 'rsv_novedades/' . ($reservaId ?: 'inmueble-' . $inmuebleId));
        return Novedad::create([
            'id_rsv_reservas'          => $reservaId,
            'id_rsv_catalogo_inmueble' => $inmuebleId,
            'tipo'                     => $tipo,
            'origen'                   => Novedad::ORIGEN_HOSPEDADOR,
            'descripcion'              => $descripcion,
            'valor_estimado'           => $valor,
            'fotos'                    => $rutas ?: null,
            'estado'                   => Novedad::ABIERTA,
            'reportada_por'            => $user->id,
        ]);
    }

    /** URL para ver una foto guardada por este módulo (S3 temporal o ruta protegida local). */
    public static function urlFoto(string $ruta): ?string
    {
        try {
            if (self::disco() === 's3') {
                return Storage::disk('s3')->temporaryUrl($ruta, now()->addMinutes(30));
            }
            return route('rsv.hospedaje.foto', ['ruta' => base64_encode($ruta)]);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
