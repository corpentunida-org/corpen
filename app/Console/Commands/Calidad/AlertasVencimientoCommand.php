<?php

namespace App\Console\Commands\Calidad;

use App\Events\Calidad\DocumentoPorVencer;
use App\Mail\Calidad\DocumentosPorVencerMail;
use App\Models\Calidad\Auditoria;
use App\Services\Calidad\AlertasVencimiento;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Avisa por correo los documentos de Calidad que alcanzaron un hito de vencimiento (30, 7 y 0 días
 * por defecto). Un correo resumen por persona; cada hito se avisa una sola vez por documento.
 * Programado en routes/console.php; idempotente: correrlo dos veces el mismo día no repite nada.
 */
class AlertasVencimientoCommand extends Command
{
    protected $signature = 'calidad:alertas-vencimiento
        {--dry-run : Solo mostrar qué se avisaría y a quién, sin enviar ni registrar nada}
        {--fecha= : Calcular como si hoy fuera esta fecha (AAAA-MM-DD), para pruebas}';

    protected $description = 'Calidad: avisa por correo a las áreas los documentos por vencer o vencidos';

    public function handle(AlertasVencimiento $alertas): int
    {
        Log::info('Scheduler calidad:alertas-vencimiento ejecutado');
        $dryRun = (bool) $this->option('dry-run');

        try {
            $hoy = $this->option('fecha') ? Carbon::createFromFormat('Y-m-d', $this->option('fecha'))->startOfDay() : now()->startOfDay();
        } catch (\Throwable) {
            $this->error('La fecha debe tener el formato AAAA-MM-DD.');

            return self::INVALID;
        }

        $pendientes = $alertas->pendientes($hoy);
        if ($pendientes->isEmpty()) {
            $this->info('No hay documentos que avisar hoy (' . $hoy->format('Y-m-d') . ').');

            return self::SUCCESS;
        }

        // Agrupa por destinatario: [userId => ['usuario' => User, 'avisos' => [...]]].
        $porUsuario = [];
        $destinatariosDe = [];
        foreach ($pendientes as $i => $aviso) {
            $usuarios = $alertas->destinatarios($aviso['documento']);
            $destinatariosDe[$i] = $usuarios->modelKeys();
            foreach ($usuarios as $u) {
                $porUsuario[$u->id] ??= ['usuario' => $u, 'avisos' => collect()];
                $porUsuario[$u->id]['avisos']->push($aviso + ['indice' => $i]);
            }
            if ($usuarios->isEmpty()) {
                $this->warn("Sin destinatarios para {$aviso['documento']->radicado}: el área no tiene responsables ni editores, y no hay Administrador documental con correo.");
            }
        }

        if ($dryRun) {
            foreach ($pendientes as $i => $aviso) {
                $this->line(sprintf('[dry-run] %s · hito %d días · %s · %d destinatario(s)',
                    $aviso['documento']->radicado, $aviso['hito'], AlertasVencimiento::plazo($aviso['dias']), count($destinatariosDe[$i])));
            }
            foreach ($porUsuario as $p) {
                $this->line("[dry-run] {$p['usuario']->name} <{$p['usuario']->email}> — {$p['avisos']->count()} documento(s)");
            }
            $this->info("Se avisarían {$pendientes->count()} documento(s) a " . count($porUsuario) . ' persona(s).');

            return self::SUCCESS;
        }

        // Envía y anota qué avisos llegaron al menos a una persona.
        $entregados = [];
        $fallidos = 0;
        foreach ($porUsuario as $p) {
            try {
                Mail::to($p['usuario']->email)->send(new DocumentosPorVencerMail($p['usuario'], $p['avisos']));
                foreach ($p['avisos'] as $a) {
                    $entregados[$a['indice']][] = $p['usuario']->id;
                }
            } catch (\Throwable $e) {
                $fallidos++;
                Log::error("calidad:alertas-vencimiento: no se pudo enviar a {$p['usuario']->email}: {$e->getMessage()}");
                $this->error("No se pudo enviar a {$p['usuario']->email}: {$e->getMessage()}");
            }
        }

        // Un aviso queda registrado si llegó a alguien, o si no tenía a quién enviarse (para no
        // repetir la advertencia cada día). Si todos sus envíos fallaron, se reintenta mañana.
        $registrados = 0;
        foreach ($pendientes as $i => $aviso) {
            if (empty($entregados[$i]) && !empty($destinatariosDe[$i])) {
                continue;
            }
            $avisados = $entregados[$i] ?? [];
            $alertas->marcarEnviado($aviso['documento'], $aviso['hito'], $avisados);
            Auditoria::registrar('documento.alerta_vencimiento', documento: $aviso['documento'], detalle: [
                'hito' => $aviso['hito'], 'dias' => $aviso['dias'],
                'fecha_vencimiento' => $aviso['documento']->fecha_vencimiento->toDateString(),
                'destinatarios' => $avisados,
            ], userId: null);
            DocumentoPorVencer::dispatch($aviso['documento'], $aviso['hito'], $aviso['dias'], $avisados);
            $registrados++;
        }

        $this->info("Avisos de vencimiento: {$registrados} documento(s), " . (count($porUsuario) - $fallidos) . ' correo(s) enviado(s)'
            . ($fallidos ? ", {$fallidos} con error (se reintentan mañana)" : '') . '.');

        return $fallidos ? self::FAILURE : self::SUCCESS;
    }
}
