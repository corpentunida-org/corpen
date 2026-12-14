<?php

namespace App\Services\Rsv\Hospedaje;

use App\Models\Rsv\Estadia;
use App\Models\Rsv\Reserva;
use App\Models\Rsv\ReservaHuesped;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Registro de ingreso (check-in): Confirmada → Hospedado / En Curso.
 *
 * Reglas:
 *  - Solo desde Confirmada (pago confirmado por Contabilidad). Un administrador puede autorizar
 *    un ingreso excepcional desde Pendiente con justificación.
 *  - Desde el día de llegada; llegada tardía permitida. Llegada anticipada: se permite con alerta
 *    si el apartamento está libre; si config('rsv.hospedaje.anticipado_requiere_autorizacion')
 *    está activo, exige autorización de un administrador. Si no está libre, no se permite.
 *  - Ocupantes presentes (titular + acompañantes + agregados) ≤ capacidad del apartamento.
 */
class CheckInService
{
    public function __construct(private ReservaEstadoService $estados, private HospedajeService $hospedaje)
    {
    }

    /**
     * @param array $datos  documento, ingreso_at, presentes[] (ids de huéspedes), nuevos[] ({nombre,
     *                      apellidos, tipo_documento, numero_documento, parentesco}), checklist[],
     *                      observacion, fotos[] (UploadedFile), excepcional (bool), justificacion
     * @return array{estadia: Estadia, alertas: string[]}
     * @throws TransicionNoPermitida
     */
    public function registrar(Reserva $reserva, array $datos, User $user, bool $puedeAutorizar): array
    {
        $alertas = [];
        $rol = $puedeAutorizar ? 'administrador' : 'hospedador';
        $excepcional = $puedeAutorizar && !empty($datos['excepcional']);
        $justificacion = trim((string) ($datos['justificacion'] ?? ''));
        if ($excepcional && $justificacion === '') {
            throw new TransicionNoPermitida('El ingreso excepcional requiere una justificación.');
        }

        $estado = $this->estados->clave($reserva);
        if ($estado !== ReservaEstadoService::CONFIRMADA) {
            $pago = $this->hospedaje->resumenPago($reserva);
            if (!($excepcional && $estado === ReservaEstadoService::PENDIENTE)) {
                throw new TransicionNoPermitida('No se puede registrar el ingreso: la reserva está «'
                    . (optional($reserva->status)->name ?: 'sin estado') . '». Estado del pago: ' . $pago['etiqueta'] . '.'
                    . ($estado === ReservaEstadoService::PENDIENTE ? ' Un administrador puede autorizar un ingreso excepcional con justificación.' : ''));
            }
            $alertas[] = 'Ingreso excepcional autorizado sin pago confirmado (' . $pago['etiqueta'] . ').';
        }

        $ingreso = !empty($datos['ingreso_at']) ? Carbon::parse($datos['ingreso_at']) : now();
        if ($ingreso->gt(now()->addMinute())) {
            throw new TransicionNoPermitida('La fecha y hora de ingreso no puede ser futura.');
        }
        $llegada = Carbon::parse($reserva->fecha_inicio)->startOfDay();
        $salida = Carbon::parse($reserva->fecha_fin)->startOfDay();
        if ($ingreso->copy()->startOfDay()->gte($salida)) {
            throw new TransicionNoPermitida('La fecha de ingreso es igual o posterior a la salida reservada ('
                . $salida->format('d/m/Y') . ').');
        }

        $anticipado = $ingreso->copy()->startOfDay()->lt($llegada);
        if ($anticipado) {
            if (!$this->hospedaje->disponibleParaIngresoAnticipado($reserva, $ingreso)) {
                throw new TransicionNoPermitida('Llegada anticipada no permitida: el apartamento no está libre antes del '
                    . $llegada->format('d/m/Y') . ' (otra reserva, alistamiento o bloqueo).');
            }
            if (config('rsv.hospedaje.anticipado_requiere_autorizacion') && !$excepcional) {
                throw new TransicionNoPermitida('Llegada anticipada (reservada para el ' . $llegada->format('d/m/Y')
                    . '): requiere autorización de un administrador.');
            }
            $alertas[] = 'Llegada anticipada: la reserva empieza el ' . $llegada->format('d/m/Y') . '.';
        }

        // Identidad del titular
        $documento = HospedajeService::normalizarDocumento($datos['documento'] ?? '');
        if ($documento === '') {
            throw new TransicionNoPermitida('Confirma el documento del asociado titular.');
        }
        if (!HospedajeService::documentoCoincide($reserva, $documento)) {
            throw new TransicionNoPermitida('El documento ingresado no coincide con el del asociado titular de la reserva.');
        }

        // Ocupantes y capacidad
        $huespedes = $reserva->huespedes()->get();
        $presentes = collect($datos['presentes'] ?? [])->map(fn ($v) => (int) $v)->all();
        $nuevos = collect($datos['nuevos'] ?? [])->filter(fn ($n) => trim((string) ($n['nombre'] ?? '')) !== '')->values();
        $titularRegistrado = $huespedes->firstWhere('es_titular', true);
        $cuenta = $huespedes->filter(fn ($h) => $h->es_titular || in_array((int) $h->id, $presentes, true))->count()
            + ($titularRegistrado ? 0 : 1) + $nuevos->count();
        $capacidad = (int) (optional($reserva->inmueble)->capacidad_maxima ?: 0);
        if ($capacidad > 0 && $cuenta > $capacidad) {
            throw new TransicionNoPermitida("Ingresan {$cuenta} personas y la capacidad del apartamento es {$capacidad}.");
        }

        $fotos = $this->hospedaje->guardarFotos($datos['fotos'] ?? [], 'rsv_hospedaje/' . $reserva->id . '/ingreso');

        $estadia = DB::transaction(function () use ($reserva, $datos, $user, $rol, $ingreso, $anticipado, $excepcional,
            $justificacion, $documento, $huespedes, $presentes, $nuevos, $fotos, $alertas) {
            $reserva = Reserva::with('status')->whereKey($reserva->id)->lockForUpdate()->firstOrFail();

            foreach ($huespedes as $h) {
                $h->update(['asistio' => $h->es_titular || in_array((int) $h->id, $presentes, true)]);
            }
            foreach ($nuevos as $n) {
                ReservaHuesped::create([
                    'id_rsv_reservas' => $reserva->id,
                    'id_user_registrador' => $user->id,
                    'nombre' => trim((string) $n['nombre']),
                    'apellidos' => trim((string) ($n['apellidos'] ?? '')),
                    'tipo_documento' => $n['tipo_documento'] ?? 'CC',
                    'numero_documento' => trim((string) ($n['numero_documento'] ?? '')),
                    'parentesco' => $n['parentesco'] ?? null,
                    'es_titular' => false,
                    'asistio' => true,
                    'agregado_en_ingreso' => true,
                ]);
            }

            $checklist = Estadia::checklistDesdeFormulario((array) ($datos['checklist'] ?? []));

            $estadia = Estadia::updateOrCreate(['id_rsv_reservas' => $reserva->id], [
                'ingreso_at' => $ingreso,
                'ingreso_user_id' => $user->id,
                'documento_verificado' => $documento,
                'checklist_entrega' => $checklist,
                'observacion_ingreso' => $datos['observacion'] ?? null,
                'fotos_ingreso' => $fotos ?: null,
                'ingreso_anticipado' => $anticipado,
                'ingreso_excepcional' => $excepcional,
                'justificacion_excepcion' => $excepcional ? $justificacion : null,
                'autorizado_por' => $excepcional ? $user->id : null,
            ]);

            $comentario = 'Ingreso registrado ' . $ingreso->format('d/m/Y H:i')
                . ($alertas ? ' · ' . implode(' ', $alertas) : '')
                . ($excepcional ? ' Justificación: ' . $justificacion : '')
                . (!empty($datos['observacion']) ? ' · Obs.: ' . $datos['observacion'] : '');
            $this->estados->transicionar($reserva, ReservaEstadoService::HOSPEDADO, $user, $rol, $comentario);

            return $estadia;
        });

        return ['estadia' => $estadia, 'alertas' => $alertas];
    }
}
