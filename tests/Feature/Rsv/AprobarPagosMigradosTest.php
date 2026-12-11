<?php

namespace Tests\Feature\Rsv;

use App\Models\Rsv\HistorialEstado;
use App\Models\Rsv\Reserva;
use App\Models\Rsv\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * rsv:aprobar-pagos-migrados: los pagos "0" del sistema anterior de reservas confirmadas pasan a
 * Aprobado sin tocar updated_at; los de reservas canceladas no se tocan; --revertir los devuelve.
 */
class AprobarPagosMigradosTest extends TestCase
{
    use DatabaseTransactions;

    private function estado(string $nombre, bool $libera = false): int
    {
        $id = Status::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($nombre)])->value('id');
        if (!$id) {
            $id = Status::create(['name' => $nombre, 'color_hex' => '#64748b', 'libera_fechas' => $libera])->id;
            Status::olvidarCache();
        }
        return (int) $id;
    }

    /** Pago legado: estado "0", created_at vacío y la fecha real en updated_at. */
    private function pagoLegado(int $idEstado): int
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            $reserva = Reserva::create([
                'codigo_reserva' => 'RSV-MIG-' . uniqid(),
                'id_rsv_catalogo_inmueble' => 999999,
                'id_user' => User::factory()->create()->id,
                'id_rsv_statuses' => $idEstado,
                'fecha_inicio' => now()->subMonth(),
                'fecha_fin' => now()->subMonth()->addDays(3),
                'monto_total' => 200000,
            ]);
            return DB::table('rsv_transacciones_financieras')->insertGetId([
                'id_rsv_reservas' => $reserva->id,
                'monto' => 200000,
                'moneda' => 'COP',
                'id_rsv_pasarela' => 999999,
                'metodo_pago' => 'Transferencia',
                'referencia_externa' => 'LEGADO',
                'estado_pago' => '0',
                'created_at' => null,
                'updated_at' => '2025-03-15 10:20:30',
            ]);
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function tx(int $id): object
    {
        return DB::table('rsv_transacciones_financieras')->find($id);
    }

    public function test_simulacion_no_cambia_nada(): void
    {
        $id = $this->pagoLegado($this->estado('Confirmada'));
        $this->artisan('rsv:aprobar-pagos-migrados')->assertSuccessful();
        $this->assertSame('0', $this->tx($id)->estado_pago);
    }

    public function test_aprueba_confirmadas_respeta_canceladas_y_revierte(): void
    {
        Storage::fake('local');
        $conf = $this->pagoLegado($this->estado('Confirmada'));
        $comp = $this->pagoLegado($this->estado('Completada'));
        $canc = $this->pagoLegado($this->estado('Cancelada', true));

        $this->artisan('rsv:aprobar-pagos-migrados', ['--ejecutar' => true])->assertSuccessful();

        $this->assertSame('Aprobado', $this->tx($conf)->estado_pago);
        $this->assertSame('Aprobado', $this->tx($comp)->estado_pago);
        $this->assertSame('0', $this->tx($canc)->estado_pago);
        $this->assertSame('2025-03-15 10:20:30', (string) $this->tx($conf)->updated_at);
        $this->assertTrue(HistorialEstado::where('id_rsv_reservas', $this->tx($conf)->id_rsv_reservas)
            ->where('comentario', 'like', '%migración (TX #' . $conf . ',%')->exists());

        $archivo = collect(Storage::disk('local')->files('rsv-pagos-migrados'))->first();
        $this->assertNotNull($archivo);
        $this->assertContains($conf, json_decode(Storage::disk('local')->get($archivo), true)['ids']);

        $this->artisan('rsv:aprobar-pagos-migrados', ['--revertir' => $archivo, '--ejecutar' => true])->assertSuccessful();
        $this->assertSame('0', $this->tx($conf)->estado_pago);
        $this->assertSame('2025-03-15 10:20:30', (string) $this->tx($conf)->updated_at);
    }
}
