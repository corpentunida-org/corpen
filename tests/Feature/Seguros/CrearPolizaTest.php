<?php

namespace Tests\Feature\Seguros;

use App\Http\Controllers\Exequial\ComaeTerController;
use App\Models\Seguros\SegPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** Seguros · crear póliza: el tercero se valida en la Maestra de Terceros (no solo pastores de Siasoft). */
class CrearPolizaTest extends TestCase
{
    use DatabaseTransactions;

    private const CED_MUSICO = '900000000301';
    private const CED_DESCONOCIDO = '900000000399';

    private function usuario(): User
    {
        $user = User::factory()->create();
        $p = Permission::findOrCreate('seguros.poliza.index', 'web');
        DB::table('model_has_permissions')->insert(['permission_id' => $p->id, 'model_type' => User::class, 'model_id' => $user->id]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    private function datos(string $cedula, int $plan): array
    {
        return [
            'tercedula' => $cedula, 'ternombre' => 'Músico de prueba', 'fechaNacimiento' => '1985-08-05',
            'tergenero' => 'V', 'tertelefono' => '3145278765', 'terdistrito' => 'Medellín',
            'selectPlanes' => $plan, 'extra_prima' => 0, 'desval' => 0, 'despor' => 0,
            'estitular' => '1', 'valorpagaraseguradora' => 30000, 'valorindividual' => 30000,
        ];
    }

    private function plan(): int
    {
        return SegPlan::create(['name' => 'Plan prueba', 'valor' => 10000000, 'prima_aseguradora' => 30000, 'seg_convenio_id' => 20250001, 'vigente' => 1])->id;
    }

    public function test_tercero_de_la_maestra_que_no_es_pastor_puede_tener_poliza(): void
    {
        DB::table('MaeTerceros')->insert(['cod_ter' => self::CED_MUSICO]);
        // No debe consultar Siasoft: el tercero ya está en la Maestra.
        $this->mock(ComaeTerController::class)->shouldNotReceive('show');

        $this->actingAs($this->usuario())
            ->post(route('seguros.poliza.store'), $this->datos(self::CED_MUSICO, $this->plan()))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('SEG_terceros', ['cedula' => self::CED_MUSICO]);
        $this->assertDatabaseHas('SEG_asegurados', ['cedula' => self::CED_MUSICO, 'parentesco' => 'AF']);
        $this->assertDatabaseHas('SEG_polizas', ['seg_asegurado_id' => self::CED_MUSICO, 'active' => 1]);
    }

    private function siasoft(int $codigo, ?string $nombre = null): void
    {
        $this->mock(ComaeTerController::class)->shouldReceive('show')
            ->andReturn(response()->json($codigo === 200 ? ['name' => $nombre] : ['error' => 'x'], $codigo));
    }

    public function test_pastor_que_esta_en_siasoft_pero_no_en_la_maestra_se_crea_sin_preguntar(): void
    {
        $this->siasoft(200, 'CANDELO HURTADO JOSUE');

        $this->actingAs($this->usuario())->getJson(route('seguros.poliza.tercero', self::CED_DESCONOCIDO))
            ->assertJson(['existe' => true, 'origen' => 'siasoft', 'nombre' => 'CANDELO HURTADO JOSUE']);

        $this->actingAs($this->usuario())
            ->post(route('seguros.poliza.store'), $this->datos(self::CED_DESCONOCIDO, $this->plan()))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('SEG_polizas', ['seg_asegurado_id' => self::CED_DESCONOCIDO]);
    }

    public function test_sin_conexion_a_siasoft_lo_dice_y_ofrece_agregarlo(): void
    {
        $this->siasoft(503);

        $this->actingAs($this->usuario())->getJson(route('seguros.poliza.tercero', self::CED_DESCONOCIDO))
            ->assertJson(['existe' => false, 'siasoft' => 'sin_conexion']);
        $this->actingAs($this->usuario())
            ->post(route('seguros.poliza.store'), $this->datos(self::CED_DESCONOCIDO, $this->plan()))
            ->assertSessionHas('tercero_inexistente', true)
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'no se pudo consultar Siasoft'));
    }

    public function test_tercero_inexistente_avisa_y_no_graba_si_no_se_elige_agregarlo(): void
    {
        $this->siasoft(404);

        $this->actingAs($this->usuario())
            ->post(route('seguros.poliza.store'), $this->datos(self::CED_DESCONOCIDO, $this->plan()))
            ->assertRedirect(route('seguros.poliza.create'))
            ->assertSessionHas('error', fn ($m) => str_starts_with($m, 'Tercero inexistente') && str_contains($m, 'ni como pastor o músico en Siasoft'))
            ->assertSessionHas('tercero_inexistente', true)
            ->assertSessionHasInput('ternombre', 'Músico de prueba');

        $this->assertDatabaseMissing('MaeTerceros', ['cod_ter' => self::CED_DESCONOCIDO]);
        $this->assertDatabaseMissing('SEG_terceros', ['cedula' => self::CED_DESCONOCIDO]);
    }

    public function test_tercero_inexistente_se_agrega_a_la_maestra_si_se_elige(): void
    {
        $datos = $this->datos(self::CED_DESCONOCIDO, $this->plan()) + [
            'agregar_tercero' => '1', 'ter_nom1' => 'hugo', 'ter_nom2' => 'josé', 'ter_apl1' => 'deciles', 'ter_apl2' => 'montes',
        ];
        $this->siasoft(404);

        // Sin primer apellido no se agrega
        $this->actingAs($this->usuario())->post(route('seguros.poliza.store'), ['ter_apl1' => ''] + $datos)
            ->assertSessionHasErrors('ter_apl1');
        $this->assertDatabaseMissing('MaeTerceros', ['cod_ter' => self::CED_DESCONOCIDO]);

        $this->actingAs($this->usuario())->post(route('seguros.poliza.store'), $datos)->assertSessionHas('success');

        $this->assertDatabaseHas('MaeTerceros', ['cod_ter' => self::CED_DESCONOCIDO, 'nom_ter' => 'DECILES MONTES HUGO JOSÉ', 'nom1' => 'HUGO', 'apl1' => 'DECILES', 'tel1' => '3145278765']);
        $this->assertDatabaseHas('SEG_polizas', ['seg_asegurado_id' => self::CED_DESCONOCIDO]);

        $this->actingAs($this->usuario())->getJson(route('seguros.poliza.tercero', self::CED_DESCONOCIDO))
            ->assertOk()->assertJson(['existe' => true, 'en_seguros' => true]);
    }
}
