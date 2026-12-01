<?php

namespace App\Services\Calidad;

use App\Models\Calidad\AlertaVencimiento;
use App\Models\Calidad\AreaUsuario;
use App\Models\Calidad\Documento;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Avisos de vencimiento de documentos (calidad:alertas-vencimiento).
 *
 * Reglas:
 *  - Solo documentos no eliminados, con fecha_vencimiento y en un estado «vigente» (es_vigente):
 *    un documento obsoleto o anulado no necesita renovarse.
 *  - Hitos (config documentos.alerta_vencimiento_hitos, por defecto 30, 7 y 0 días). Cada día se
 *    toma el hito MÁS URGENTE alcanzado; si ya se avisó (documento + hito + fecha), no se repite.
 *    Si el comando no corrió algún día (fin de semana, caída), al volver avisa el hito que toque,
 *    sin enviar los anteriores atrasados.
 *  - Destinatarios: responsables y editores del área dueña que pueden escribir (los que pueden
 *    actualizar el documento). Si el área no tiene ninguno, el Administrador documental.
 */
class AlertasVencimiento
{
    /** Hitos configurados, de menor a mayor (p. ej. [0, 7, 30]). */
    public function hitos(): array
    {
        $hitos = config('documentos.alerta_vencimiento_hitos') ?: [30, 7, 0];
        sort($hitos);

        return $hitos;
    }

    /** Hito alcanzado con $dias restantes (negativo = vencido), o null si aún falta para el primero. */
    public function hitoPara(int $dias): ?int
    {
        foreach ($this->hitos() as $hito) {
            if ($dias <= $hito) {
                return $hito;
            }
        }

        return null;
    }

    /**
     * Avisos pendientes para el día $hoy: colección de ['documento' => Documento, 'hito' => int, 'dias' => int],
     * ordenada por fecha de vencimiento.
     */
    public function pendientes(?CarbonInterface $hoy = null): Collection
    {
        $hoy = Carbon::parse($hoy ?? now())->startOfDay();
        $limite = $hoy->copy()->addDays(max($this->hitos()));

        $documentos = Documento::query()
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '<=', $limite->toDateString())
            ->whereHas('estado', fn ($q) => $q->where('es_vigente', true))
            ->with(['area:id,nombre,codigo', 'estado:id,nombre', 'tipoDocumental:id,nombre,codigo'])
            ->orderBy('fecha_vencimiento')->orderBy('id')
            ->get();

        if ($documentos->isEmpty()) {
            return collect();
        }

        // Avisos ya enviados de estos documentos: "documentoId|hito|fecha".
        $enviados = AlertaVencimiento::whereIn('documento_id', $documentos->modelKeys())
            ->get(['documento_id', 'hito', 'fecha_vencimiento'])
            ->map(fn ($a) => "{$a->documento_id}|{$a->hito}|{$a->fecha_vencimiento->toDateString()}")
            ->flip();

        return $documentos->map(function (Documento $doc) use ($hoy, $enviados) {
            $dias = (int) $hoy->diffInDays($doc->fecha_vencimiento->copy()->startOfDay(), false);
            $hito = $this->hitoPara($dias);
            if ($hito === null || $enviados->has("{$doc->id}|{$hito}|{$doc->fecha_vencimiento->toDateString()}")) {
                return null;
            }

            return ['documento' => $doc, 'hito' => $hito, 'dias' => $dias];
        })->filter()->values();
    }

    /** Usuarios a avisar por un documento (con correo). */
    public function destinatarios(Documento $documento): Collection
    {
        $delArea = User::query()
            ->whereIn('id', AreaUsuario::where('area_id', $documento->area_id)
                ->whereIn('rol', AreaUsuario::ROLES_EDICION)->select('user_id'))
            ->whereNotNull('email')->where('email', '<>', '')
            ->orderBy('name')->get()
            ->filter(fn (User $u) => CalidadAcceso::puede($u, CalidadAcceso::ACCEDER)
                && CalidadAcceso::editaEnArea($u, $documento->area_id))
            ->values();

        return $delArea->isNotEmpty() ? $delArea : $this->administradores();
    }

    /** Administradores documentales con correo (respaldo cuando el área no tiene quién reciba). */
    public function administradores(): Collection
    {
        // model_has_permissions es el reflejo de los perfiles (PermisosPorRolService): basta con él
        // para preseleccionar; la verificación final la hace can().
        $ids = DB::table('model_has_permissions as mp')
            ->join('permissions as p', 'p.id', '=', 'mp.permission_id')
            ->where('p.name', CalidadAcceso::DOCUMENTOS_TODOS)
            ->where('mp.model_type', User::class)
            ->pluck('mp.model_id');

        return User::whereIn('id', $ids)->whereNotNull('email')->where('email', '<>', '')
            ->orderBy('name')->get()
            ->filter(fn (User $u) => CalidadAcceso::esAdministrador($u))
            ->values();
    }

    /** Deja constancia de que el hito se avisó (no se repetirá). */
    public function marcarEnviado(Documento $documento, int $hito, array $destinatarios): void
    {
        AlertaVencimiento::firstOrCreate(
            ['documento_id' => $documento->id, 'hito' => $hito, 'fecha_vencimiento' => $documento->fecha_vencimiento->toDateString()],
            ['destinatarios' => array_values($destinatarios), 'enviado_en' => now()],
        );
    }

    /** Texto corto del plazo: «vence en 7 días», «vence hoy», «venció hace 3 días». */
    public static function plazo(int $dias): string
    {
        return match (true) {
            $dias > 1   => "vence en {$dias} días",
            $dias === 1 => 'vence mañana',
            $dias === 0 => 'vence hoy',
            $dias === -1 => 'venció ayer',
            default     => 'venció hace ' . abs($dias) . ' días',
        };
    }
}
