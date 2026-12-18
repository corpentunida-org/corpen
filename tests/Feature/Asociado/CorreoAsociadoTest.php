<?php

namespace Tests\Feature\Asociado;

use App\Http\Middleware\CanDirect;
use App\Models\Asociado\MaeAsociado;
use App\Models\Maestras\MaeTerceros;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * El correo del asociado debe quedar igual en el expediente (Gestión de asociados), en Terceros y en
 * su cuenta de la app (con la que inicia sesión), sin importar por dónde se cambie.
 */
class CorreoAsociadoTest extends TestCase
{
    use DatabaseTransactions;

    private string $cedula;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cedula = '97' . random_int(10000000, 99999999);
    }

    private function expediente(?string $correo): MaeAsociado
    {
        return MaeAsociado::create([
            'cedula' => $this->cedula, 'nombre1' => 'PRUEBA', 'apellido1' => 'CORREO',
            'correo_pastor' => $correo, 'estado' => 'Activo',
        ]);
    }

    private function cuenta(string $correo, ?string $tipo = 'ASOCIADO'): User
    {
        return User::factory()->create(['type' => $tipo, 'nid' => $this->cedula, 'email' => $correo]);
    }

    private function editarExpediente(MaeAsociado $a, array $cambios)
    {
        return $this->actingAs(User::factory()->create())->put(route('asociados.maestro.update', $a->id), array_merge([
            'cedula' => $a->cedula, 'nombre1' => $a->nombre1, 'apellido1' => $a->apellido1,
            'correo_pastor' => $a->correo_pastor, 'estado' => $a->estado,
        ], $cambios));
    }

    public function test_cambiar_correo_en_expediente_cambia_el_de_inicio_de_sesion(): void
    {
        $a = $this->expediente('viejo-' . $this->cedula . '@prueba.test');
        $u = $this->cuenta('viejo-' . $this->cedula . '@prueba.test');
        $nuevo = 'nuevo-' . $this->cedula . '@prueba.test';

        $this->editarExpediente($a, ['correo_pastor' => ' ' . strtoupper($nuevo) . ' '])
            ->assertRedirect(route('asociados.maestro.index'))
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'inicia sesión'));

        $this->assertSame($nuevo, $u->fresh()->email);
        $this->assertSame($nuevo, mb_strtolower(trim(MaeTerceros::where('cod_ter', $this->cedula)->value('email'))));
    }

    public function test_editar_otro_dato_no_pisa_el_correo_de_la_cuenta(): void
    {
        // El expediente quedó con un correo viejo; el asociado ya entra con otro.
        $a = $this->expediente('viejo-' . $this->cedula . '@prueba.test');
        $u = $this->cuenta('actual-' . $this->cedula . '@prueba.test');

        $this->editarExpediente($a, ['celular_pastor' => '3001234567'])->assertRedirect(route('asociados.maestro.index'));

        $this->assertSame('actual-' . $this->cedula . '@prueba.test', $u->fresh()->email);
    }

    public function test_correo_de_otra_cuenta_se_rechaza_sin_cambiar_nada(): void
    {
        $a = $this->expediente('viejo-' . $this->cedula . '@prueba.test');
        $u = $this->cuenta('viejo-' . $this->cedula . '@prueba.test');
        $otro = User::factory()->create(['email' => 'ocupado-' . $this->cedula . '@prueba.test']);

        $this->editarExpediente($a, ['correo_pastor' => $otro->email])->assertSessionHasErrors('correo_pastor');

        $this->assertSame('viejo-' . $this->cedula . '@prueba.test', $u->fresh()->email);
        $this->assertSame('viejo-' . $this->cedula . '@prueba.test', $a->fresh()->correo_pastor);
    }

    public function test_no_toca_la_cuenta_de_un_empleado_con_la_misma_cedula(): void
    {
        $a = $this->expediente('viejo-' . $this->cedula . '@prueba.test');
        $u = $this->cuenta('empleado-' . $this->cedula . '@prueba.test', null);

        $this->editarExpediente($a, ['correo_pastor' => 'nuevo-' . $this->cedula . '@prueba.test'])->assertRedirect();

        $this->assertSame('empleado-' . $this->cedula . '@prueba.test', $u->fresh()->email);
        $this->assertSame('nuevo-' . $this->cedula . '@prueba.test', $a->fresh()->correo_pastor);
    }

    public function test_cambiar_correo_en_usuarios_actualiza_expediente_y_terceros(): void
    {
        $a = $this->expediente('viejo-' . $this->cedula . '@prueba.test');
        $u = $this->cuenta('viejo-' . $this->cedula . '@prueba.test');
        $nuevo = 'nuevo-' . $this->cedula . '@prueba.test';

        $this->withoutMiddleware(CanDirect::class)->actingAs(User::factory()->create())
            ->put(route('admin.users.update', $u->id), ['name' => 'Prueba Correo', 'email' => $nuevo])
            ->assertRedirect(route('admin.users.edit', $u->id));

        $this->assertSame($nuevo, $u->fresh()->email);
        $this->assertSame($nuevo, $a->fresh()->correo_pastor);
        $this->assertSame($nuevo, MaeTerceros::where('cod_ter', $this->cedula)->value('email'));
    }
}
