<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\CanDirect;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Gestión de Usuarios → Tipo de usuario (Asociado / Empleado): UserController@cambiarTipo. */
class CambiarTipoUsuarioTest extends TestCase
{
    use DatabaseTransactions;

    private function cambiar(User $admin, User $user, string $tipo)
    {
        return $this->withoutMiddleware(CanDirect::class)->actingAs($admin)
            ->post(route('admin.users.cambiar-tipo', $user->id), ['tipo' => $tipo]);
    }

    public function test_empleado_con_cedula_pasa_a_asociado_y_vuelve(): void
    {
        $admin = User::factory()->create();
        $user = User::factory()->create(['type' => null, 'nid' => '99' . random_int(100000, 999999)]);

        $this->cambiar($admin, $user, 'asociado')->assertRedirect(route('admin.users.edit', $user->id));
        $this->assertSame('ASOCIADO', $user->fresh()->type);

        $this->cambiar($admin, $user, 'empleado')->assertRedirect();
        $this->assertNull($user->fresh()->type);
    }

    public function test_sin_cedula_no_pasa_a_asociado(): void
    {
        $user = User::factory()->create(['type' => null, 'nid' => null]);
        $this->cambiar(User::factory()->create(), $user, 'asociado')->assertSessionHas('error');
        $this->assertNull($user->fresh()->type);
    }

    public function test_no_cambia_su_propia_cuenta(): void
    {
        $admin = User::factory()->create(['type' => null, 'nid' => '98' . random_int(100000, 999999)]);
        $this->cambiar($admin, $admin, 'asociado')->assertSessionHas('error');
        $this->assertNull($admin->fresh()->type);
    }
}
