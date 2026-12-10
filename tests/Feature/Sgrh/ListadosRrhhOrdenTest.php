<?php

namespace Tests\Feature\Sgrh;

use App\Models\Sgrh\Area;
use App\Models\Sgrh\Cargo;
use App\Models\Sgrh\Contrato;
use App\Models\Sgrh\Empleado;
use App\Models\Sgrh\TipoContrato;
use App\Models\Sgrh\VacacionPolitica;
use App\Models\Sgrh\VacacionSolicitud;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Listados de RRHH (Colaboradores, Contratos, Alertas de contratos, Aprobaciones de vacaciones):
 * nombre como «APELLIDOS, NOMBRES», orden por columna y búsqueda por varias palabras.
 */
class ListadosRrhhOrdenTest extends TestCase
{
    use DatabaseTransactions;

    private const ZAPATA = 'ZAPATA RÍOS, ANA MARÍA';
    private const ALVAREZ = 'ÁLVAREZ GÓMEZ, BETO';
    private const MENDEZ = 'MÉNDEZ, CARO';

    private User $rrhh;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rrhh = $this->usuario([
            'sgrh.empleado.index', 'sgrh.contrato.index',
            'sgrh.vacacion.solicitud.index', 'sgrh.vacacion.saldo.index',   // saldo.index = ve todas las solicitudes
            'sgrh.contrato.store', 'sgrh.vacacion.colectiva.store', 'sgrh.vacacion.alertas.index',
        ]);
        VacacionPolitica::forceCreate([
            'dias_por_anio' => 15, 'tipo_dias' => 'habiles', 'max_dias_acumulables' => null,
            'permite_adelanto' => false, 'activa' => true, 'vigente_desde' => now()->addDay()->toDateString(),
            'user_id' => $this->rrhh->id,
        ]);

        $fijo = TipoContrato::create(['nombre' => 'A término fijo (prueba)', 'activo' => true]);
        $obra = TipoContrato::create(['nombre' => 'Obra o labor (prueba)', 'activo' => true]);
        $area = Area::create(['nombre' => 'ÁREA PRUEBA LISTADOS', 'activo' => true]);
        $analista = Cargo::create(['nombre' => 'Analista Prueba', 'sgrh_area_id' => $area->id, 'activo' => true]);
        $contador = Cargo::create(['nombre' => 'Contador Prueba', 'sgrh_area_id' => $area->id, 'activo' => true]);

        // Zapata: Analista, ingresó hace 2 años, contrato de obra vence en 10 días, pide 3 días en 5 días.
        // Álvarez: Contador, ingresó hace 1 año, contrato fijo vence en 40 días, pide 8 días en 20 días.
        // Méndez: sin contrato (sin cargo ni fecha de ingreso).
        $personas = [
            ['900000000401', 'ANA', 'MARÍA', 'ZAPATA', 'RÍOS', 'activo', [$analista, $obra, 2, 10], [5, 3]],
            ['900000000402', 'BETO', '', 'ÁLVAREZ', 'GÓMEZ', 'activo', [$contador, $fijo, 1, 40], [20, 8]],
            ['900000000403', 'CARO', '', 'MÉNDEZ', '', 'inactivo', null, null],
        ];
        foreach ($personas as [$ced, $n1, $n2, $a1, $a2, $estado, $contrato, $solicitud]) {
            DB::table('MaeTerceros')->insert(['cod_ter' => $ced, 'nom1' => $n1, 'nom2' => $n2, 'apl1' => $a1, 'apl2' => $a2]);
            $emp = Empleado::create(['cod_ter' => $ced, 'estado' => $estado, 'correo_corporativo' => "{$ced}@prueba.corpentunida.org.co"]);
            if ($contrato) {
                [$cargo, $tipo, $anios, $venceEnDias] = $contrato;
                Contrato::create([
                    'empleado_id' => $emp->id, 'tipo_contrato_id' => $tipo->id, 'cargo_id' => $cargo->id,
                    'fecha_creacion_contrato' => now()->subYears($anios)->toDateString(),
                    'fecha_inicio' => now()->subYears($anios)->toDateString(),
                    'fecha_vencimiento' => now()->addDays($venceEnDias)->toDateString(), 'estado' => 'Activo',
                ]);
            }
            if ($solicitud) {
                [$enDias, $dias] = $solicitud;
                VacacionSolicitud::create([
                    'empleado_id' => $emp->id, 'fecha_inicio' => now()->addDays($enDias)->toDateString(),
                    'fecha_fin' => now()->addDays($enDias + $dias)->toDateString(), 'dias_habiles' => $dias,
                    'tipo' => 'individual', 'estado' => 'pendiente',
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

    private function ver(string $ruta, array $params = [])
    {
        return $this->actingAs($this->rrhh)->get(route($ruta, $params))->assertOk();
    }

    // ── Colaboradores ───────────────────────────────────────────────────────────

    public function test_colaboradores_por_apellido_por_defecto_y_en_ambos_sentidos(): void
    {
        $this->ver('sgrh.empleado.index')->assertSeeInOrder([self::ALVAREZ, self::MENDEZ, self::ZAPATA]);
        $this->ver('sgrh.empleado.index', ['orden' => 'nombre', 'dir' => 'desc'])->assertSeeInOrder([self::ZAPATA, self::MENDEZ, self::ALVAREZ]);
    }

    public function test_colaboradores_por_cargo_e_ingreso_con_vacios_al_final(): void
    {
        $this->ver('sgrh.empleado.index', ['orden' => 'cargo'])
            ->assertSee('Analista Prueba')
            ->assertSeeInOrder([self::ZAPATA, self::ALVAREZ, self::MENDEZ]);
        $this->ver('sgrh.empleado.index', ['orden' => 'cargo', 'dir' => 'desc'])->assertSeeInOrder([self::ALVAREZ, self::ZAPATA, self::MENDEZ]);
        $this->ver('sgrh.empleado.index', ['orden' => 'ingreso'])->assertSeeInOrder([self::ZAPATA, self::ALVAREZ, self::MENDEZ]);
        $this->ver('sgrh.empleado.index', ['orden' => 'ingreso', 'dir' => 'desc'])->assertSeeInOrder([self::ALVAREZ, self::ZAPATA, self::MENDEZ]);
    }

    public function test_colaboradores_busca_por_varias_palabras_o_por_codigo(): void
    {
        $this->ver('sgrh.empleado.index', ['search' => 'ana zapata'])->assertSee(self::ZAPATA)->assertDontSee(self::ALVAREZ);
        $this->ver('sgrh.empleado.index', ['search' => '900000000402'])->assertSee(self::ALVAREZ)->assertDontSee(self::ZAPATA);
    }

    // ── Contratos ───────────────────────────────────────────────────────────────

    public function test_contratos_por_apellido_por_defecto_y_por_vencimiento(): void
    {
        $this->ver('sgrh.contrato.index')->assertSeeInOrder([self::ALVAREZ, self::ZAPATA]);
        $this->ver('sgrh.contrato.index', ['orden' => 'vencimiento'])->assertSeeInOrder([self::ZAPATA, self::ALVAREZ]);
        $this->ver('sgrh.contrato.index', ['orden' => 'tipo'])->assertSeeInOrder([self::ALVAREZ, self::ZAPATA]);   // «A término…» antes que «Obra…»
        $this->ver('sgrh.contrato.index', ['search' => 'gomez alvarez'])->assertSee(self::ALVAREZ)->assertDontSee(self::ZAPATA);
    }

    public function test_alertas_de_contratos_por_vencimiento_por_defecto_y_por_apellido(): void
    {
        $this->ver('sgrh.contrato.alertas', ['dias' => 60])->assertSeeInOrder([self::ZAPATA, self::ALVAREZ]);
        $this->ver('sgrh.contrato.alertas', ['dias' => 60, 'orden' => 'nombre'])->assertSeeInOrder([self::ALVAREZ, self::ZAPATA]);
    }

    // ── Aprobaciones de vacaciones ──────────────────────────────────────────────

    public function test_aprobaciones_por_fecha_reciente_por_defecto_y_por_apellido_o_dias(): void
    {
        $this->ver('sgrh.vacacion.solicitud.aprobaciones')->assertSeeInOrder([self::ALVAREZ, self::ZAPATA]);      // fecha más lejana primero
        $this->ver('sgrh.vacacion.solicitud.aprobaciones', ['orden' => 'nombre'])->assertSeeInOrder([self::ALVAREZ, self::ZAPATA]);
        $this->ver('sgrh.vacacion.solicitud.aprobaciones', ['orden' => 'nombre', 'dir' => 'desc'])->assertSeeInOrder([self::ZAPATA, self::ALVAREZ]);
        $this->ver('sgrh.vacacion.solicitud.aprobaciones', ['orden' => 'dias'])->assertSeeInOrder([self::ZAPATA, self::ALVAREZ]);
    }

    // ── Selectores de colaborador y alertas de vacaciones ───────────────────────

    public function test_selectores_de_colaborador_por_apellido(): void
    {
        $this->ver('sgrh.contrato.create')->assertSeeInOrder([self::ALVAREZ, self::MENDEZ, self::ZAPATA]);
        // Vacaciones colectivas solo ofrece activos (Méndez está inactivo).
        $this->ver('sgrh.vacacion.colectiva.create')->assertSeeInOrder([self::ALVAREZ, self::ZAPATA])->assertDontSee(self::MENDEZ);
    }

    public function test_alertas_de_vacaciones_muestran_apellidos_primero(): void
    {
        VacacionSolicitud::whereHas('empleado', fn ($q) => $q->where('cod_ter', 'like', '9000000004%'))
            ->update(['created_at' => now()->subDays(10)]);   // represadas: pendientes hace > 5 días

        $this->ver('sgrh.vacacion.alertas.index')->assertSee(self::ZAPATA)->assertSee(self::ALVAREZ);
    }
}
