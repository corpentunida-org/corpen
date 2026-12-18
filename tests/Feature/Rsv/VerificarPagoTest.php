<?php

namespace Tests\Feature\Rsv;

use App\Http\Middleware\RsvAutorizacion;
use App\Models\Rsv\HistorialEstado;
use App\Models\Rsv\Reserva;
use App\Models\Rsv\Status;
use App\Models\Rsv\TransaccionFinanciera;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * «Verificación de Pago» → TransaccionFinancieraController@verificar: confirmar (pago Aprobado +
 * reserva Pendiente → Confirmada + historial) o rechazar soporte (pago Rechazado). El permiso lo
 * pone RsvAutorizacion (rsv.pagos.validar) y aquí se omite.
 */
class VerificarPagoTest extends TestCase
{
    use DatabaseTransactions;

    private function estado(string $like): int
    {
        $id = Status::whereRaw('LOWER(name) LIKE ?', ['%' . $like . '%'])->value('id');
        if (!$id) {
            // La base de pruebas no trae el catálogo: se crea dentro de la transacción del test
            $nombres = ['pendien' => 'Pendiente', 'confirm' => 'Confirmada', 'cancel' => 'Cancelada'];
            $id = Status::create(['name' => $nombres[$like], 'color_hex' => '#64748b', 'libera_fechas' => $like === 'cancel'])->id;
            Status::olvidarCache();
        }
        return (int) $id;
    }

    /** Reserva + pago pendiente (sin FKs: la base de pruebas no tiene inmuebles). */
    private function crearPago(int $idEstado): TransaccionFinanciera
    {
        $user = User::factory()->create();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            $reserva = Reserva::create([
                'codigo_reserva' => 'RSV-TEST-' . uniqid(),
                'id_rsv_catalogo_inmueble' => 999999,
                'id_user' => $user->id,
                'id_rsv_statuses' => $idEstado,
                'fecha_inicio' => now()->addMonth(),
                'fecha_fin' => now()->addMonth()->addDays(3),
                'monto_total' => 300000,
            ]);
            return TransaccionFinanciera::create([
                'id_rsv_reservas' => $reserva->id,
                'monto' => 300000,
                'moneda' => 'COP',
                'id_rsv_pasarela' => 999999,
                'metodo_pago' => 'Transferencia',
                'referencia_externa' => 'REF-TEST',
                'estado_pago' => 'Pendiente',
                'soporte_pago' => 'soportes_pagos/prueba.png',
            ]);
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function verificar(TransaccionFinanciera $tx, array $datos)
    {
        return $this->withoutMiddleware(RsvAutorizacion::class)
            ->actingAs(User::factory()->create())
            ->postJson(route('rsv.transacciones.verificar', $tx->id), $datos);
    }

    public function test_observacion_es_obligatoria(): void
    {
        $tx = $this->crearPago($this->estado('pendien'));
        $this->verificar($tx, ['accion' => 'confirmar'])->assertStatus(422)->assertJsonValidationErrors(['observacion']);
        $this->assertSame('Pendiente', $tx->fresh()->estado_pago);
    }

    public function test_confirmar_aprueba_pago_y_confirma_reserva(): void
    {
        Mail::fake();
        $pend = $this->estado('pendien');
        $conf = $this->estado('confirm');
        $tx = $this->crearPago($pend);

        $this->verificar($tx, ['accion' => 'confirmar', 'observacion' => 'Verificado con el extracto', 'notificar' => 0])
            ->assertOk()->assertJson(['success' => true]);

        $this->assertSame('Aprobado', $tx->fresh()->estado_pago);
        $this->assertSame($conf, (int) $tx->reserva->fresh()->id_rsv_statuses);
        $h = HistorialEstado::where('id_rsv_reservas', $tx->id_rsv_reservas)->latest('id')->first();
        $this->assertNotNull($h);
        $this->assertSame($pend, (int) $h->id_rsv_statuses_anterior);
        $this->assertSame($conf, (int) $h->id_rsv_statuses_nuevo);
        $this->assertStringContainsString('Verificado con el extracto', $h->comentario);
    }

    /** Membresías/cortesías: confirma con reserva y pago en $0 (no suman ingresos); el valor original queda en el historial. */
    public function test_confirmar_con_valor_cero(): void
    {
        Mail::fake();
        $conf = $this->estado('confirm');
        $tx = $this->crearPago($this->estado('pendien'));

        $this->verificar($tx, ['accion' => 'confirmar_cero', 'observacion' => 'Membresía anual', 'notificar' => 1])
            ->assertOk()->assertJson(['success' => true]);

        $tx = $tx->fresh();
        $this->assertSame('Aprobado', $tx->estado_pago);
        $this->assertSame(0.0, (float) $tx->monto);
        $reserva = $tx->reserva->fresh();
        $this->assertSame($conf, (int) $reserva->id_rsv_statuses);
        $this->assertSame(0.0, (float) $reserva->monto_total);
        $h = (string) HistorialEstado::where('id_rsv_reservas', $reserva->id)->latest('id')->value('comentario');
        $this->assertStringContainsString('valor cero', $h);
        $this->assertStringContainsString('$300.000', $h);
        $this->assertStringContainsString('Membresía anual', $h);
        Mail::assertSent(\App\Mail\ReservaInmueble::class, 1);
    }

    public function test_valor_cero_se_niega_si_hay_otro_pago_aprobado_con_valor(): void
    {
        $tx = $this->crearPago($this->estado('pendien'));
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            TransaccionFinanciera::create([
                'id_rsv_reservas' => $tx->id_rsv_reservas, 'monto' => 100000, 'moneda' => 'COP', 'id_rsv_pasarela' => 999999,
                'metodo_pago' => 'Transferencia', 'estado_pago' => 'Aprobado',
            ]);
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        $this->verificar($tx, ['accion' => 'confirmar_cero', 'observacion' => 'x'])->assertStatus(422);
        $this->assertSame('Pendiente', $tx->fresh()->estado_pago);
        $this->assertSame(300000.0, (float) $tx->reserva->fresh()->monto_total);
    }

    public function test_rechazar_deja_reserva_pendiente(): void
    {
        Mail::fake();
        $pend = $this->estado('pendien');
        $tx = $this->crearPago($pend);

        $this->verificar($tx, ['accion' => 'rechazar', 'observacion' => 'El valor no coincide', 'notificar' => 0])
            ->assertOk()->assertJson(['success' => true]);

        $this->assertSame('Rechazado', $tx->fresh()->estado_pago);
        $this->assertSame($pend, (int) $tx->reserva->fresh()->id_rsv_statuses);
    }

    public function test_pedir_revision_una_sola_vez(): void
    {
        Mail::fake();
        $pend = $this->estado('pendien');
        $tx = $this->crearPago($pend);

        $this->verificar($tx, ['accion' => 'revision', 'observacion' => 'El comprobante dice $250.000'])
            ->assertOk()->assertJson(['success' => true]);

        // El pago y la reserva no cambian; queda la marca en el historial y sale el correo
        $this->assertSame('Pendiente', $tx->fresh()->estado_pago);
        $this->assertSame($pend, (int) $tx->reserva->fresh()->id_rsv_statuses);
        $this->assertNotNull(\App\Http\Controllers\Rsv\TransaccionFinancieraController::revisionSolicitada($tx->id_rsv_reservas));
        Mail::assertSent(\App\Mail\ReservaInmueble::class, 1);

        // Segunda vez: se rechaza
        $this->verificar($tx, ['accion' => 'revision', 'observacion' => 'otra vez'])->assertStatus(422);
        Mail::assertSent(\App\Mail\ReservaInmueble::class, 1);
    }

    public function test_pago_aprobado_no_se_elimina_se_anula_la_aprobacion(): void
    {
        $tx = $this->crearPago($this->estado('pendien'));
        $tx->update(['estado_pago' => 'Aprobado']);
        $admin = User::factory()->create();
        $sinMw = $this->withoutMiddleware(RsvAutorizacion::class)->actingAs($admin);

        // Eliminar (anular) un aprobado: bloqueado (contabilidad no anula pagos)
        $sinMw->deleteJson(route('rsv.transacciones.destroy', $tx->id), ['observacion' => 'x'])->assertStatus(403);
        // Editar no puede cambiarle el estado
        $sinMw->putJson(route('rsv.transacciones.update', $tx->id), ['estado_pago' => 'Rechazado'])->assertStatus(422);
        $this->assertSame('Aprobado', $tx->fresh()->estado_pago);

        // Anular aprobación: observación obligatoria; vuelve a Pendiente y queda en el historial
        $sinMw->postJson(route('rsv.transacciones.anular-aprobacion', $tx->id), [])
            ->assertStatus(422)->assertJsonValidationErrors(['observacion']);
        $sinMw->postJson(route('rsv.transacciones.anular-aprobacion', $tx->id), ['observacion' => 'Se aprobó por error'])
            ->assertOk()->assertJson(['success' => true]);
        $this->assertSame('Pendiente', $tx->fresh()->estado_pago);
        $this->assertNull($tx->fresh()->deleted_at);
        $this->assertStringContainsString('Se aprobó por error',
            (string) HistorialEstado::where('id_rsv_reservas', $tx->id_rsv_reservas)->latest('id')->value('comentario'));
    }

    /** Contabilidad no anula pagos (usa «Verificar»): sin permiso de configuración → 403. */
    public function test_contabilidad_no_anula_pagos(): void
    {
        $tx = $this->crearPago($this->estado('pendien'));
        $this->withoutMiddleware(RsvAutorizacion::class)->actingAs(User::factory()->create())
            ->deleteJson(route('rsv.transacciones.destroy', $tx->id), ['observacion' => 'Pago duplicado'])
            ->assertStatus(403);
        $this->assertSame('Pendiente', $tx->fresh()->estado_pago);
    }

    public function test_no_confirma_reserva_cancelada(): void
    {
        $tx = $this->crearPago($this->estado('cancel'));
        $this->verificar($tx, ['accion' => 'confirmar', 'observacion' => 'x'])->assertStatus(422);
        $this->assertSame('Pendiente', $tx->fresh()->estado_pago);
    }

    /** «Editar» no aprueba ni rechaza (eso va por «Verificar»); solo devuelve a Pendiente. */
    public function test_editar_no_aprueba_ni_rechaza(): void
    {
        $tx = $this->crearPago($this->estado('pendien'));
        $editar = fn (array $d) => $this->withoutMiddleware(RsvAutorizacion::class)
            ->actingAs(User::factory()->create())
            ->putJson(route('rsv.transacciones.update', $tx->id), $d);

        $editar(['estado_pago' => 'Aprobado'])->assertStatus(422);
        $editar(['estado_pago' => 'Rechazado'])->assertStatus(422);
        $this->assertSame('Pendiente', $tx->fresh()->estado_pago);

        $editar(['referencia_externa' => 'REF-CORREGIDA'])->assertOk();
        $this->assertSame('REF-CORREGIDA', $tx->fresh()->referencia_externa);

        $tx->update(['estado_pago' => 'Rechazado']);
        $editar(['estado_pago' => 'Pendiente'])->assertOk();
        $this->assertSame('Pendiente', $tx->fresh()->estado_pago);
    }
}
