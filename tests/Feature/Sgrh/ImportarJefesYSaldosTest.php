<?php

namespace Tests\Feature\Sgrh;

use App\Models\Sgrh\Area;
use App\Models\Sgrh\Cargo;
use App\Models\Sgrh\Contrato;
use App\Models\Sgrh\Empleado;
use App\Models\Sgrh\TipoContrato;
use App\Models\Sgrh\VacacionPolitica;
use App\Models\Sgrh\VacacionSaldoAjuste;
use App\Models\Sgrh\VacacionSolicitud;
use App\Models\User;
use App\Services\Sgrh\VacacionSaldoCalculador;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** SGRH · Importar jefes inmediatos por cargo y saldo inicial de vacaciones. */
class ImportarJefesYSaldosTest extends TestCase
{
    use DatabaseTransactions;

    private const CED_ANA = '900000000401';    // Analista, 2 años
    private const CED_JEFA = '900000000402';   // Jefa, 1 año

    private Cargo $analista;
    private Cargo $jefe;
    private Cargo $gerente;
    private Empleado $ana;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        VacacionPolitica::forceCreate([
            'dias_por_anio' => 15, 'tipo_dias' => 'habiles', 'max_dias_acumulables' => null,
            'permite_adelanto' => true, 'activa' => true, 'vigente_desde' => now()->addDay()->toDateString(),
            'user_id' => User::factory()->create()->id,
        ]);
        $tipo = TipoContrato::firstOrCreate(['nombre' => 'Indefinido'], ['activo' => true]);
        $area = Area::create(['nombre' => 'ÁREA PRUEBA JEFES', 'activo' => true]);
        $this->gerente = Cargo::create(['nombre' => 'Gerente Prueba Jefes', 'sgrh_area_id' => $area->id, 'activo' => true]);
        $this->jefe = Cargo::create(['nombre' => 'Jefe Prueba Jefes', 'sgrh_area_id' => $area->id, 'activo' => true]);
        $this->analista = Cargo::create(['nombre' => 'Analista Prueba Jefes', 'sgrh_area_id' => $area->id, 'activo' => true, 'jefe_inmediato_id' => $this->gerente->id]);

        foreach ([[self::CED_ANA, 'ANA', $this->analista, 2], [self::CED_JEFA, 'JULIA', $this->jefe, 1]] as [$ced, $nom, $cargo, $anios]) {
            DB::table('MaeTerceros')->insert(['cod_ter' => $ced, 'nom1' => $nom, 'apl1' => 'PRUEBA']);
            $emp = Empleado::create(['cod_ter' => $ced, 'estado' => 'activo', 'correo_corporativo' => "{$ced}@prueba.corpentunida.org.co"]);
            Contrato::create([
                'empleado_id' => $emp->id, 'tipo_contrato_id' => $tipo->id, 'cargo_id' => $cargo->id,
                'fecha_creacion_contrato' => now()->subYears($anios)->toDateString(),
                'fecha_inicio' => now()->subYears($anios)->toDateString(), 'estado' => 'Activo',
            ]);
        }
        $this->ana = Empleado::where('cod_ter', self::CED_ANA)->first();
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

    private function excel(string $hoja, array $filas): UploadedFile
    {
        $libro = new Spreadsheet();
        $libro->getActiveSheet()->setTitle($hoja)->fromArray($filas, null, 'A1', true);
        $ruta = tempnam(sys_get_temp_dir(), 'imp') . '.xlsx';
        (new Xlsx($libro))->save($ruta);

        return new UploadedFile($ruta, 'archivo.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    // ---------------------------------------------------------------- Jefes inmediatos

    public function test_jefes_exige_permiso_y_el_boton_solo_sale_con_permiso(): void
    {
        $sinPermiso = $this->usuario(['sgrh.empleado.index']);
        $this->actingAs($sinPermiso)->get(route('sgrh.cargo.importar-jefes'))->assertForbidden();

        $gestor = $this->usuario(['sgrh.catalogos.gestionar']);
        $this->actingAs($gestor)->get(route('sgrh.cargo.importar-jefes'))->assertOk()->assertSee('Jefes inmediatos por cargo');
        $this->actingAs($gestor)->get(route('sgrh.cargo.index'))->assertSee(route('sgrh.cargo.importar-jefes'));
    }

    public function test_catalogos_de_estructura_exigen_permiso_y_el_menu_los_oculta(): void
    {
        $sinPermiso = $this->usuario(['menu.sgrh', 'sgrh.empleado.index', 'sgrh.empleado.update']);
        foreach (['sgrh.area.index', 'sgrh.cargo.index', 'sgrh.tipo-contrato.index', 'sgrh.cargo.create'] as $ruta) {
            $this->actingAs($sinPermiso)->get(route($ruta))->assertForbidden();
        }
        $this->actingAs($sinPermiso)->put(route('sgrh.cargo.update', $this->analista), ['nombre' => 'Hackeado'])->assertForbidden();
        $this->actingAs($sinPermiso)->delete(route('sgrh.cargo.destroy', $this->analista))->assertForbidden();
        $this->assertSame('Analista Prueba Jefes', $this->analista->fresh()->nombre);

        $menu = $this->actingAs($sinPermiso)->get(route('sgrh.empleado.index'))->assertOk();
        $menu->assertSee('Recursos Humanos')->assertDontSee(route('sgrh.cargo.index'))->assertDontSee(route('sgrh.area.index'))->assertDontSee(route('sgrh.tipo-contrato.index'));

        $gestor = $this->usuario(['menu.sgrh', 'sgrh.catalogos.gestionar', 'sgrh.empleado.index']);
        foreach (['sgrh.area.index', 'sgrh.cargo.index', 'sgrh.tipo-contrato.index'] as $ruta) {
            $this->actingAs($gestor)->get(route($ruta))->assertOk();
        }
        $this->actingAs($gestor)->get(route('sgrh.empleado.index'))->assertSee(route('sgrh.cargo.index'));
    }

    public function test_plantilla_de_jefes_trae_los_cargos_con_su_jefe_actual(): void
    {
        $resp = $this->actingAs($this->usuario(['sgrh.catalogos.gestionar']))->get(route('sgrh.cargo.importar-jefes.plantilla'))->assertOk();
        $filas = IOFactory::load($resp->baseResponse->getFile()->getPathname())->getSheetByName('Jefes')->toArray();

        $fila = collect($filas)->first(fn ($f) => (int) $f[0] === $this->analista->id);
        $this->assertSame('Analista Prueba Jefes', $fila[1]);
        $this->assertStringContainsString('ANA', $fila[3]);
        $this->assertSame('Gerente Prueba Jefes', $fila[4]);
    }

    public function test_jefes_vista_previa_no_graba_y_confirmar_aplica_con_avisos(): void
    {
        $gestor = $this->usuario(['sgrh.catalogos.gestionar']);
        $archivo = $this->excel('Jefes', [
            ['id_cargo', 'cargo', 'area (referencia)', 'ocupantes (referencia)', 'jefe_inmediato', 'director (opcional)'],
            [$this->analista->id, 'Analista Prueba Jefes', null, null, 'jefe  prueba JEFES', 'Gerente Prueba Jefes'],
            [$this->jefe->id, 'Jefe Prueba Jefes', null, null, 'Jefe Prueba Jefes', null],          // él mismo
            [$this->gerente->id, 'Gerente Prueba Jefes', null, null, 'Cargo Que No Existe', null],  // inexistente
        ]);

        $this->actingAs($gestor)->post(route('sgrh.cargo.importar-jefes.analizar'), ['archivo' => $archivo])
            ->assertOk()->assertSee('Confirmar cambios')
            ->assertSee('no puede ser su propio jefe')
            ->assertSee('no hay un cargo activo llamado');
        $this->assertSame($this->gerente->id, $this->analista->fresh()->jefe_inmediato_id, 'la vista previa no debe grabar');

        $token = session('sgrh_importar_jefes');
        $this->actingAs($gestor)->post(route('sgrh.cargo.importar-jefes.confirmar'), ['token' => $token])
            ->assertRedirect(route('sgrh.cargo.index'))->assertSessionHas('success');

        $this->assertSame($this->jefe->id, $this->analista->fresh()->jefe_inmediato_id);
        $this->assertSame($this->gerente->id, $this->analista->fresh()->director_id);
        $this->assertNull($this->jefe->fresh()->jefe_inmediato_id);
        $this->assertNull($this->gerente->fresh()->jefe_inmediato_id);

        // El token es de un solo uso.
        $this->actingAs($gestor)->post(route('sgrh.cargo.importar-jefes.confirmar'), ['token' => $token])
            ->assertRedirect(route('sgrh.cargo.importar-jefes'));
    }

    public function test_jefes_rechaza_ciclos_y_vacio_quita_el_jefe(): void
    {
        $gestor = $this->usuario(['sgrh.catalogos.gestionar']);
        // Gerente → reporta a Analista, pero Analista ya reporta a Gerente: ciclo.
        $archivo = $this->excel('Jefes', [
            ['id_cargo', 'cargo', 'jefe_inmediato'],
            [$this->gerente->id, 'Gerente Prueba Jefes', 'Analista Prueba Jefes'],
        ]);
        $this->actingAs($gestor)->post(route('sgrh.cargo.importar-jefes.analizar'), ['archivo' => $archivo])
            ->assertOk()->assertSee('forma un ciclo')->assertSee('No hay nada que grabar');

        $archivo = $this->excel('Jefes', [
            ['id_cargo', 'cargo', 'jefe_inmediato'],
            [$this->analista->id, 'Analista Prueba Jefes', ''],
        ]);
        $this->actingAs($gestor)->post(route('sgrh.cargo.importar-jefes.analizar'), ['archivo' => $archivo])->assertOk();
        $this->actingAs($gestor)->post(route('sgrh.cargo.importar-jefes.confirmar'), ['token' => session('sgrh_importar_jefes')]);
        $this->assertNull($this->analista->fresh()->jefe_inmediato_id);
    }

    // ---------------------------------------------------------------- Saldo inicial

    public function test_saldos_exige_permiso_de_ajuste(): void
    {
        $this->actingAs($this->usuario(['sgrh.vacacion.saldo.index']))
            ->get(route('sgrh.vacacion.saldo.importar'))->assertForbidden();
        $this->actingAs($this->usuario(['sgrh.vacacion.saldo.index', 'sgrh.vacacion.ajuste.store']))
            ->get(route('sgrh.vacacion.saldo.importar'))->assertOk()->assertSee('Saldo inicial de vacaciones');
    }

    public function test_saldo_inicial_a_un_corte_pasado_y_reimportar_no_duplica(): void
    {
        $gestor = $this->usuario(['sgrh.vacacion.saldo.index', 'sgrh.vacacion.ajuste.store']);
        $calc = app(VacacionSaldoCalculador::class);
        $this->assertEquals(30, $calc->saldoActual($this->ana));   // 2 años × 15

        // Corte hace 6 meses (18 meses de antigüedad → 22 causados); tenía 5 días pendientes.
        // Desde el corte se causan 30 − 22 = 8 → saldo hoy = 13.
        $corte = now()->subMonths(6)->toDateString();
        $archivo = fn () => $this->excel('Saldos', [
            ['cod_ter', 'nombre (referencia)', 'cargo (referencia)', 'fecha_ingreso (referencia)', 'dias_al_corte', 'observacion (opcional)'],
            [self::CED_ANA, 'Ana', null, null, '5', 'según nómina'],
            [self::CED_JEFA, 'Julia', null, null, '', null],          // vacío: no se toca
            ['900000000499', 'Nadie', null, null, '3', null],         // no existe
        ]);

        $this->actingAs($gestor)->post(route('sgrh.vacacion.saldo.importar.analizar'), ['archivo' => $archivo(), 'corte' => $corte])
            ->assertOk()->assertSee('Confirmar saldos')->assertSee('no hay un colaborador con esa cédula');
        $this->assertSame(0, VacacionSaldoAjuste::where('empleado_id', $this->ana->id)->count(), 'la vista previa no debe grabar');

        $this->actingAs($gestor)->post(route('sgrh.vacacion.saldo.importar.confirmar'), ['token' => session('sgrh_importar_saldos')['token']])
            ->assertRedirect(route('sgrh.vacacion.saldo.index'))->assertSessionHas('success');

        $ajuste = VacacionSaldoAjuste::where('empleado_id', $this->ana->id)->sole();
        $this->assertEquals(-17, (float) $ajuste->dias);
        $this->assertStringContainsString('SALDO INICIAL AL CORTE', $ajuste->motivo);
        $this->assertStringContainsString('SEGÚN NÓMINA', $ajuste->motivo);
        $this->assertEquals(13, $calc->saldoActual($this->ana->fresh()));
        $this->assertSame(0, VacacionSaldoAjuste::where('empleado_id', Empleado::where('cod_ter', self::CED_JEFA)->value('id'))->count());

        // Reimportar el mismo valor no crea nada; cambiarlo crea solo la diferencia.
        $this->actingAs($gestor)->post(route('sgrh.vacacion.saldo.importar.analizar'), ['archivo' => $archivo(), 'corte' => $corte])
            ->assertOk()->assertSee('No hay nada que grabar');
    }

    public function test_saldo_inicial_no_descuenta_dos_veces_lo_aprobado_en_la_app(): void
    {
        $gestor = $this->usuario(['sgrh.vacacion.saldo.index', 'sgrh.vacacion.ajuste.store']);
        VacacionSolicitud::create([
            'empleado_id' => $this->ana->id, 'fecha_inicio' => now()->addDays(10)->toDateString(),
            'fecha_fin' => now()->addDays(12)->toDateString(), 'dias_habiles' => 3, 'tipo' => 'individual', 'estado' => 'aprobada',
        ]);

        $archivo = $this->excel('Saldos', [
            ['cod_ter', 'dias_al_corte'],
            [self::CED_ANA, '10'],
        ]);
        $this->actingAs($gestor)->post(route('sgrh.vacacion.saldo.importar.analizar'), ['archivo' => $archivo, 'corte' => now()->toDateString()])->assertOk();
        $this->actingAs($gestor)->post(route('sgrh.vacacion.saldo.importar.confirmar'), ['token' => session('sgrh_importar_saldos')['token']]);

        // 10 al corte (hoy) − 3 aprobados en la aplicación = 7.
        $this->assertEquals(7, app(VacacionSaldoCalculador::class)->saldoActual($this->ana->fresh()));
    }

    public function test_saldo_inicial_rechaza_corte_futuro(): void
    {
        $gestor = $this->usuario(['sgrh.vacacion.saldo.index', 'sgrh.vacacion.ajuste.store']);
        $archivo = $this->excel('Saldos', [['cod_ter', 'dias_al_corte'], [self::CED_ANA, '10']]);
        $this->actingAs($gestor)->post(route('sgrh.vacacion.saldo.importar.analizar'), ['archivo' => $archivo, 'corte' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors('corte');
    }
}
