<?php

namespace App\Services\Rsv\Hospedaje;

use App\Models\Rsv\CatalogoInmueble;
use App\Models\Rsv\Estadia;
use App\Models\Rsv\Novedad;
use App\Models\Rsv\Reserva;
use App\Models\User;
use App\Services\Rsv\EncuestaService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Cierre de la estadía (check-out): Hospedado / En Curso → Completada.
 * Observación obligatoria; salida anticipada si sale antes de la fecha reservada (motivo en la
 * observación). Daños con valor → novedad para administración (el hospedador no cobra).
 * El apartamento queda «por limpiar» y se envía la encuesta de satisfacción al titular.
 */
class CheckOutService
{
    public function __construct(
        private ReservaEstadoService $estados,
        private HospedajeService $hospedaje,
        private EncuestaService $encuestas,
    ) {
    }

    /**
     * @param array $datos salida_at, checklist[], estado_apartamento, observacion (obligatoria),
     *                     hay_danos (bool), danos_descripcion, danos_valor, fotos_danos[]
     * @return array{estadia: Estadia, novedad: ?Novedad, encuesta_enviada: bool, alertas: string[]}
     * @throws TransicionNoPermitida
     */
    public function registrar(Reserva $reserva, array $datos, User $user, string $rol): array
    {
        $observacion = trim((string) ($datos['observacion'] ?? ''));
        if ($observacion === '') {
            throw new TransicionNoPermitida('La observación de cierre es obligatoria.');
        }
        if ($this->estados->clave($reserva) !== ReservaEstadoService::HOSPEDADO) {
            throw new TransicionNoPermitida('Solo se puede cerrar una reserva en «Hospedado / En Curso». Estado actual: «'
                . (optional($reserva->status)->name ?: 'sin estado') . '».');
        }
        $hayDanos = !empty($datos['hay_danos']);
        if ($hayDanos && trim((string) ($datos['danos_descripcion'] ?? '')) === '') {
            throw new TransicionNoPermitida('Describe las novedades o daños encontrados.');
        }

        $salida = isset($datos['salida_at']) ? Carbon::parse($datos['salida_at']) : now();
        $estadiaPrevia = $reserva->estadia;
        if ($estadiaPrevia && $estadiaPrevia->ingreso_at && $salida->lt($estadiaPrevia->ingreso_at)) {
            throw new TransicionNoPermitida('La salida no puede ser anterior al ingreso ('
                . $estadiaPrevia->ingreso_at->format('d/m/Y H:i') . ').');
        }
        $anticipada = $salida->copy()->startOfDay()->lt(Carbon::parse($reserva->fecha_fin)->startOfDay());
        $alertas = $anticipada ? ['Salida anticipada: la reserva terminaba el ' . Carbon::parse($reserva->fecha_fin)->format('d/m/Y') . '.'] : [];

        $fotosDanos = $hayDanos ? ($datos['fotos_danos'] ?? []) : [];

        [$estadia, $novedad] = DB::transaction(function () use ($reserva, $datos, $user, $rol, $salida, $anticipada,
            $observacion, $hayDanos, $fotosDanos, $alertas) {
            $reserva = Reserva::with('status')->whereKey($reserva->id)->lockForUpdate()->firstOrFail();

            $checklist = [];
            foreach (array_keys(Estadia::CHECKLIST) as $k) {
                $checklist[$k] = !empty($datos['checklist'][$k]);
            }
            $estadia = Estadia::updateOrCreate(['id_rsv_reservas' => $reserva->id], [
                'salida_at' => $salida,
                'salida_user_id' => $user->id,
                'checklist_recepcion' => $checklist,
                'estado_apartamento' => $hayDanos ? 'con_novedad' : ($datos['estado_apartamento'] ?? 'bueno'),
                'observacion_salida' => $observacion,
                'salida_anticipada' => $anticipada,
            ]);

            $novedad = null;
            if ($hayDanos) {
                $valor = isset($datos['danos_valor']) && $datos['danos_valor'] !== '' ? (float) $datos['danos_valor'] : null;
                $novedad = $this->hospedaje->reportarNovedad((int) $reserva->id_rsv_catalogo_inmueble, (int) $reserva->id,
                    $user, Novedad::TIPO_DANO, trim((string) $datos['danos_descripcion']), $valor, $fotosDanos);
            }

            CatalogoInmueble::whereKey($reserva->id_rsv_catalogo_inmueble)->update(['estado_operativo' => 'por_limpiar']);

            $this->estados->transicionar($reserva, ReservaEstadoService::COMPLETADA, $user, $rol,
                'Salida registrada ' . $salida->format('d/m/Y H:i') . ($alertas ? ' · ' . implode(' ', $alertas) : '')
                . ($novedad ? ' · Novedad #' . $novedad->id . ' reportada' : '') . ' · Obs.: ' . $observacion);

            return [$estadia, $novedad];
        });

        // Encuesta al cerrar (fuera de la transacción: si el correo falla el cierre queda hecho)
        $enviada = false;
        try {
            $reserva->refresh();
            if (!$reserva->encuesta()->exists()) {
                $this->encuestas->crearYEnviar($reserva);
                $enviada = true;
            }
        } catch (\Throwable $e) {
            Log::warning('Rsv hospedaje: no se pudo enviar la encuesta de la reserva ' . $reserva->id . ': ' . $e->getMessage());
        }

        return ['estadia' => $estadia, 'novedad' => $novedad, 'encuesta_enviada' => $enviada, 'alertas' => $alertas];
    }
}
