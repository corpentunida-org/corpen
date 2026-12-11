<?php

namespace Tests\Feature\Rsv;

use App\Models\Rsv\Encuesta;
use App\Models\Rsv\Reserva;
use App\Models\Rsv\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * «Calificar» (Mis Reservas / Pagos → Reseñas) usa la MISMA encuesta del correo:
 * EncuestaController@abrir crea o reutiliza la encuesta de la reserva y redirige a ella.
 * También: reabrir una reserva cerrada (cancelada/incumplida/…) es solo del administrador.
 */
class CalificarConEncuestaTest extends TestCase
{
    use DatabaseTransactions;

    private function estado(string $nombre, bool $libera = false): int
    {
        $id = Status::where('name', $nombre)->value('id')
            ?? Status::create(['name' => $nombre, 'color_hex' => '#64748b', 'libera_fechas' => $libera])->id;
        Status::olvidarCache();
        return (int) $id;
    }

    private function reserva(User $user, int $idEstado, string $fin): Reserva
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            return Reserva::create([
                'codigo_reserva' => 'RSV-TEST-' . uniqid(),
                'id_rsv_catalogo_inmueble' => 999999,
                'id_user' => $user->id,
                'id_rsv_statuses' => $idEstado,
                'fecha_inicio' => \Carbon\Carbon::parse($fin)->subDays(3),
                'fecha_fin' => $fin,
                'monto_total' => 200000,
            ]);
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function abrir(User $user, Reserva $r)
    {
        return $this->actingAs($user)->get(route('rsv.cliente.encuesta.abrir', $r->id));
    }

    public function test_estadia_terminada_crea_la_encuesta_y_la_abre(): void
    {
        $user = User::factory()->create();
        $r = $this->reserva($user, $this->estado('Completada'), now()->subDays(40)->toDateString());

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            $resp = $this->abrir($user, $r);
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        $enc = Encuesta::where('id_rsv_reservas', $r->id)->first();
        $this->assertNotNull($enc, 'Debe crear la encuesta aunque la estadía tenga más de 15 días');
        $this->assertSame(Encuesta::PENDIENTE, $enc->estado);
        $this->assertNotNull($enc->enviada_at);
        $resp->assertRedirect(route('rsv.cliente.encuesta.mostrar', $enc));

        // Segunda vez: la misma encuesta, sin duplicar
        $this->abrir($user, $r)->assertRedirect(route('rsv.cliente.encuesta.mostrar', $enc));
        $this->assertSame(1, Encuesta::where('id_rsv_reservas', $r->id)->count());
    }

    public function test_estadia_no_terminada_o_cancelada_no_crea_encuesta(): void
    {
        $user = User::factory()->create();
        $futura = $this->reserva($user, $this->estado('Confirmada'), now()->addDays(10)->toDateString());
        $cancelada = $this->reserva($user, $this->estado('Cancelada', true), now()->subDays(5)->toDateString());

        $this->abrir($user, $futura)->assertRedirect()->assertSessionHas('error');
        $this->abrir($user, $cancelada)->assertRedirect()->assertSessionHas('error');
        $this->assertSame(0, Encuesta::whereIn('id_rsv_reservas', [$futura->id, $cancelada->id])->count());
    }

    public function test_solo_el_titular(): void
    {
        $r = $this->reserva(User::factory()->create(), $this->estado('Completada'), now()->subDays(3)->toDateString());
        $this->abrir(User::factory()->create(), $r)->assertForbidden();
    }

    public function test_reserva_incumplida_solo_la_reabre_un_administrador(): void
    {
        $user = User::factory()->create();
        $r = $this->reserva($user, $this->estado('Incumplida', true), now()->subDays(3)->toDateString());
        $conf = $this->estado('Confirmada');

        // Sin rsv.config.gestionar (se omite el middleware de la ruta, no la regla del controlador)
        $this->withoutMiddleware(\App\Http\Middleware\RsvAutorizacion::class)
            ->actingAs(User::factory()->create())
            ->patchJson(route('rsv.reservas.cambiar_estado', $r->id), ['id_rsv_statuses' => $conf])
            ->assertStatus(403);
        $this->assertNotSame($conf, (int) $r->fresh()->id_rsv_statuses);
    }
}
