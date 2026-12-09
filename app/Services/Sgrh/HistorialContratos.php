<?php

namespace App\Services\Sgrh;

use App\Http\Controllers\AuditoriaController;
use App\Models\Sgrh\Contrato;
use App\Models\Sgrh\ContratoModificacion;
use App\Models\Sgrh\Empleado;
use Illuminate\Support\Facades\Auth;

/**
 * SGRH · piezas comunes del registro de contratos, compartidas por ContratoController (registro
 * manual) y la importación desde Excel, para que ambos dejen el mismo rastro:
 * foto del contrato, evento en el historial y estado del colaborador.
 */
class HistorialContratos
{
    /**
     * Foto del contrato en su estado actual — nombres ya resueltos (no solo los IDs), para que
     * el snapshot siga siendo correcto aunque después se renombre el cargo o el tipo de
     * contrato: lo que se ve al imprimir es lo que era cierto en ese momento.
     */
    public function snapshot(Contrato $contrato): array
    {
        // 'load' (no 'loadMissing'): si el cargo/tipo acaba de cambiar en este mismo request,
        // una relación ya cacheada en memoria seguiría apuntando al valor anterior.
        $contrato->load('tipoContrato', 'cargo.area', 'empleado.tercero');

        return [
            'tipo_contrato' => $contrato->tipoContrato->nombre,
            'cargo' => $contrato->cargo->nombre,
            'area' => $contrato->cargo->area->nombre ?? null,
            'fecha_creacion_contrato' => $contrato->fecha_creacion_contrato?->format('Y-m-d'),
            'fecha_inicio' => $contrato->fecha_inicio?->format('Y-m-d'),
            'fecha_vencimiento' => $contrato->fecha_vencimiento?->format('Y-m-d'),
            'estado' => $contrato->estado,
            'salario_contrato' => $contrato->salario_contrato,
            'documento_url' => $contrato->documento_url,
            'empleado_nombre' => $contrato->empleado->nombre_completo,
            'empleado_documento' => $contrato->empleado->tercero->cod_ter ?? null,
        ];
    }

    public function registrarModificacion(Contrato $contrato, string $causal, ?string $observacion, ?array $snapshot = null): void
    {
        ContratoModificacion::create([
            'contrato_id' => $contrato->id,
            'causal' => $causal,
            'observacion' => $observacion,
            'snapshot' => $snapshot,
            'user_id' => Auth::id(),
        ]);
    }

    /**
     * El estado del colaborador sale de sus contratos: con contrato activo → 'activo' (y se
     * limpia fecha_retiro, por si venía de 'retirado'); sin contrato activo y estando 'activo'
     * → 'inactivo'. No toca 'retirado' cuando ya no tiene contrato.
     */
    public function sincronizarEstadoColaborador(Empleado $empleado): void
    {
        $tieneContratoActivo = $empleado->contratoActivo()->exists();

        if ($tieneContratoActivo && $empleado->estado !== 'activo') {
            $empleado->update(['estado' => 'activo', 'fecha_retiro' => null]);
            $this->auditoria('Colaborador ' . AuditoriaController::refColaborador($empleado->id) . ' reactivado automáticamente (tiene un contrato activo)');
        } elseif (!$tieneContratoActivo && $empleado->estado === 'activo') {
            $empleado->update(['estado' => 'inactivo']);
            $this->auditoria('Colaborador ' . AuditoriaController::refColaborador($empleado->id) . ' inactivado automáticamente (sin contrato activo)');
        }
    }

    public function auditoria(string $accion): void
    {
        app(AuditoriaController::class)->create($accion, 'SGRH');
    }
}
