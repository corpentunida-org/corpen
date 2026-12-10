<?php

namespace Tests\Feature\Sgrh;

use App\Models\Sgrh\Area;
use App\Models\Sgrh\Cargo;
use App\Models\Sgrh\Contrato;
use App\Models\Sgrh\Empleado;
use App\Models\Sgrh\TipoContrato;
use App\Models\Sgrh\VacacionPolitica;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** SGRH · Vacaciones → Saldos: nombre por apellidos, orden por columna y búsqueda por palabras. */
class SaldosVacacionesListadoTest extends TestCase
{
    use DatabaseTransactions;

    private User $gestor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gestor = $this->usuario(['sgrh.vacacion.saldo.index']);

        // vigente_desde futuro: queda como la política «vigente» aunque la base ya tenga otras.
        VacacionPolitica::forceCreate([
            'dias_por_anio' => 15, 'tipo_dias' => 'habiles', 'max_dias_acumulables' => null,
            'permite_adelanto' => false, 'activa' => true, 'vigente_desde' => now()->addDay()->toDateString(),
            'user_id' => $this->gestor->id,
        ]);
        $tipo = TipoContrato::firstOrCreate(['nombre' => 'Indefinido'], ['activo' => true]);
        $area = Area::create(['nombre' => 'ÁREA PRUEBA SALDOS', 'activo' => true]);
        $analista = Cargo::create(['nombre' => 'Analista Prueba', 'sgrh_area_id' => $area->id, 'activo' => true]);
        $contador = Cargo::create(['nombre' => 'Contador Prueba', 'sgrh_area_id' => $area->id, 'activo' => true]);

        // [cédula, nom1, nom2, apl1, apl2, cargo, años de antigüedad]  → saldo = 15 × años
        $personas = [
            ['900000000301', 'ANA', 'MARÍA', 'ZAPATA', 'RÍOS', $analista, 2],      // 30 días
            ['900000000302', 'BETO', '', 'ÁLVAREZ', 'GÓMEZ', $contador, 1],       // 15 días
            ['900000000303', 'CARO', '', 'MÉNDEZ', '', null, null],               // sin contrato: sin cargo ni saldo
        ];
        foreach ($personas as [$ced, $n1, $n2, $a1, $a2, $cargo, $anios]) {
            DB::table('MaeTerceros')->insert(['cod_ter' => $ced, 'nom1' => $n1, 'nom2' => $n2, 'apl1' => $a1, 'apl2' => $a2]);
            $emp = Empleado::create(['cod_ter' => $ced, 'estado' => 'activo', 'correo_corporativo' => "{$ced}@prueba.corpentunida.org.co"]);
            if ($cargo) {
                Contrato::create([
                    'empleado_id' => $emp->id, 'tipo_contrato_id' => $tipo->id, 'cargo_id' => $cargo->id,
                    'fecha_creacion_contrato' => now()->subYears($anios)->toDateString(),
                    'fecha_inicio' => now()->subYears($anios)->toDateString(), 'estado' => 'Activo',
                ]);
            }
        }
    }

    private function usuario(array $permisos): User
    {
        $user = User::factory()->create();
        $rol = Role::create(['name' => 'prueba.sgrh.' . uniqid(), 'guard_name' => 'web']);
        foreach ($permisos as $p) {
            Permission::findOrCreate($p, 'web');
        }
        $rol->givePermissionTo($permisos);
        $fila = ['role_id' => $rol->id];
        if (Schema::hasColumn('actions', 'user_id')) {
            $fila['user_id'] = $user->id;
        }
        if (Schema::hasColumn('actions', 'user_email')) {
            $fila['user_email'] = $user->email;
        }
        DB::table('actions')->insert($fila + ['created_at' => now(), 'updated_at' => now()]);
        foreach (Permission::whereIn('name', $permisos)->pluck('id') as $pid) {
            DB::table('model_has_permissions')->insert(['permission_id' => $pid, 'model_type' => User::class, 'model_id' => $user->id]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    private function listado(array $params = [])
    {
        return $this->actingAs($this->gestor)->get(route('sgrh.vacacion.saldo.index', $params))->assertOk();
    }

    public function test_muestra_apellidos_primero_y_ordena_por_apellido_por_defecto(): void
    {
        $this->listado()
            ->assertSee('ZAPATA RÍOS, ANA MARÍA')
            ->assertSee('ÁLVAREZ GÓMEZ, BETO')
            ->assertSeeInOrder(['ÁLVAREZ GÓMEZ, BETO', 'MÉNDEZ, CARO', 'ZAPATA RÍOS, ANA MARÍA']);

        $this->listado(['orden' => 'nombre', 'dir' => 'desc'])
            ->assertSeeInOrder(['ZAPATA RÍOS, ANA MARÍA', 'MÉNDEZ, CARO', 'ÁLVAREZ GÓMEZ, BETO']);
    }

    public function test_ordena_por_cargo_con_los_sin_cargo_al_final(): void
    {
        $this->listado(['orden' => 'cargo'])
            ->assertSeeInOrder(['ZAPATA RÍOS, ANA MARÍA', 'ÁLVAREZ GÓMEZ, BETO', 'MÉNDEZ, CARO']);

        $this->listado(['orden' => 'cargo', 'dir' => 'desc'])
            ->assertSeeInOrder(['ÁLVAREZ GÓMEZ, BETO', 'ZAPATA RÍOS, ANA MARÍA', 'MÉNDEZ, CARO']);
    }

    public function test_ordena_por_saldo_con_los_sin_saldo_al_final(): void
    {
        $this->listado(['orden' => 'saldo'])
            ->assertSeeInOrder(['ÁLVAREZ GÓMEZ, BETO', '15 días', 'ZAPATA RÍOS, ANA MARÍA', '30 días', 'MÉNDEZ, CARO', 'Antigüedad no determinada']);

        $this->listado(['orden' => 'saldo', 'dir' => 'desc'])
            ->assertSeeInOrder(['ZAPATA RÍOS, ANA MARÍA', 'ÁLVAREZ GÓMEZ, BETO', 'MÉNDEZ, CARO']);
    }

    public function test_busca_por_varias_palabras_en_cualquier_orden(): void
    {
        $this->listado(['search' => 'zapata ana'])
            ->assertSee('ZAPATA RÍOS, ANA MARÍA')
            ->assertDontSee('ÁLVAREZ GÓMEZ, BETO')
            ->assertDontSee('MÉNDEZ, CARO');
    }

    public function test_orden_invalido_cae_en_apellidos(): void
    {
        $this->listado(['orden' => 'cualquier-cosa', 'dir' => 'x'])
            ->assertSeeInOrder(['ÁLVAREZ GÓMEZ, BETO', 'MÉNDEZ, CARO', 'ZAPATA RÍOS, ANA MARÍA']);
    }
}
