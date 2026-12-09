<?php

namespace Tests\Feature\Sgrh;

use App\Models\Sgrh\Area;
use App\Models\Sgrh\Cargo;
use App\Models\Sgrh\Contrato;
use App\Models\Sgrh\ContratoModificacion;
use App\Models\Sgrh\Empleado;
use App\Models\Sgrh\TipoContrato;
use App\Models\User;
use App\Services\Sgrh\ImportadorContratos;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** SGRH · Contratos → Importar (vista previa + confirmación) y reglas del importador. */
class ImportarContratosTest extends TestCase
{
    use DatabaseTransactions;

    private Empleado $ana;
    private Empleado $beto;
    private Empleado $caro;
    private TipoContrato $fijo;
    private TipoContrato $indefinido;

    protected function setUp(): void
    {
        parent::setUp();
        // Disco falso: las pruebas corren como root y crearían storage/app/sgrh-importaciones
        // con permisos 700 de root, dejando al servidor web sin poder guardar ahí.
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->fijo = TipoContrato::create(['nombre' => 'Término fijo (prueba)', 'activo' => true]);
        $this->indefinido = TipoContrato::firstOrCreate(['nombre' => 'Indefinido'], ['activo' => true]);

        $areaA = Area::create(['nombre' => 'ÁREA PRUEBA A', 'activo' => true]);
        $areaB = Area::create(['nombre' => 'ÁREA PRUEBA B', 'activo' => true]);
        Cargo::create(['nombre' => 'Analista  de Prueba', 'sgrh_area_id' => $areaA->id, 'activo' => true]);
        Cargo::create(['nombre' => 'Comodín Prueba', 'sgrh_area_id' => $areaA->id, 'activo' => true]);
        Cargo::create(['nombre' => 'Comodín Prueba', 'sgrh_area_id' => $areaB->id, 'activo' => true]);

        foreach (['ana' => '900000000201', 'beto' => '900000000202', 'caro' => '900000000203'] as $prop => $ced) {
            DB::table('MaeTerceros')->insert(['cod_ter' => $ced]);
            $this->$prop = Empleado::create(['cod_ter' => $ced, 'estado' => 'inactivo', 'correo_corporativo' => "{$prop}.prueba@corpentunida.org.co"]);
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

    private function gestor(): User
    {
        return $this->usuario(['sgrh.contrato.index', 'sgrh.contrato.store']);
    }

    private function excel(array $filas): UploadedFile
    {
        $libro = new Spreadsheet();
        $libro->getActiveSheet()->setTitle('Contratos')
            ->fromArray(array_merge([ImportadorContratos::COLUMNAS], $filas), null, 'A1', true);
        $ruta = tempnam(sys_get_temp_dir(), 'imp') . '.xlsx';
        (new Xlsx($libro))->save($ruta);

        return new UploadedFile($ruta, 'contratos.xlsx', null, null, true);
    }

    private function fila(Empleado|string $quien, array $extra = []): array
    {
        $f = array_fill_keys(ImportadorContratos::COLUMNAS, null);
        $f['cod_ter'] = $quien instanceof Empleado ? $quien->cod_ter : $quien;
        $f['tipo_contrato'] = 'término FIJO (prueba)';
        $f['cargo'] = 'analista de prueba';
        $f['fecha_inicio'] = today()->subMonth()->format('d/m/Y');
        $f['fecha_vencimiento'] = today()->addMonths(6)->format('d/m/Y');
        $f['salario'] = '$ 2.500.000';

        return array_values(array_merge($f, $extra));
    }

    public function test_permisos_y_boton(): void
    {
        $sinPermiso = $this->usuario(['sgrh.contrato.index']);
        $this->actingAs($sinPermiso)->get(route('sgrh.contrato.importar'))->assertForbidden();
        $this->actingAs($sinPermiso)->get(route('sgrh.contrato.index'))->assertDontSee(route('sgrh.contrato.importar'));

        $g = $this->gestor();
        $this->actingAs($g)->get(route('sgrh.contrato.importar'))->assertOk()->assertSee('Importar contratos');
        $this->actingAs($g)->get(route('sgrh.contrato.index'))->assertSee(route('sgrh.contrato.importar'));
    }

    public function test_vista_previa_no_graba_y_confirmar_crea_y_activa(): void
    {
        $g = $this->gestor();
        $usuarioAna = User::factory()->create(['email' => 'ana.prueba@corpentunida.org.co', 'bloqueado' => true]);

        $archivo = $this->excel([
            $this->fila($this->ana),
            $this->fila($this->beto, ['tipo_contrato' => 'Indefinido', 'fecha_inicio' => null, 'fecha_vencimiento' => null, 'salario' => 3000000]),
        ]);

        $this->actingAs($g)->post(route('sgrh.contrato.importar.analizar'), ['archivo' => $archivo])
            ->assertOk()->assertSee('Confirmar importación')->assertSee('quedarán habilitadas');
        $this->assertSame(0, Contrato::whereIn('empleado_id', [$this->ana->id, $this->beto->id])->count(), 'la vista previa no debe grabar');

        $this->actingAs($g)->post(route('sgrh.contrato.importar.confirmar'), ['token' => session('sgrh_importar_contratos')])
            ->assertRedirect(route('sgrh.contrato.index'))->assertSessionHas('success');

        $c = Contrato::where('empleado_id', $this->ana->id)->firstOrFail();
        $this->assertSame('Activo', $c->estado);
        $this->assertSame('2500000.00', (string) $c->salario_contrato);
        $this->assertSame($c->fecha_inicio->format('Y-m-d'), $c->fecha_creacion_contrato->format('Y-m-d'));
        $mod = ContratoModificacion::where('contrato_id', $c->id)->firstOrFail();
        $this->assertSame('Creación', $mod->causal);
        $this->assertSame('Analista  de Prueba', $mod->snapshot['cargo']);

        $this->assertSame('activo', $this->ana->fresh()->estado);
        $this->assertSame('activo', $this->beto->fresh()->estado);
        $this->assertNull(Contrato::where('empleado_id', $this->beto->id)->first()->fecha_inicio);
        $this->assertFalse((bool) $usuarioAna->fresh()->bloqueado, 'al activarse, su usuario se desbloquea (como en el registro manual)');
    }

    public function test_reglas_y_filas_omitidas(): void
    {
        $g = $this->gestor();
        $archivo = $this->excel([
            $this->fila('900000000299'),                                                       // no existe en SGRH
            $this->fila($this->ana, ['cargo' => 'Comodín prueba']),                            // cargo en dos áreas, sin área
            $this->fila($this->beto, ['cargo' => 'Comodín prueba', 'area' => 'área prueba b']), // desempata por área: OK
            $this->fila($this->beto, ['fecha_inicio' => today()->subMonths(2)->format('d/m/Y')]), // segundo Activo del mismo colaborador
            $this->fila($this->caro, ['fecha_inicio' => '01/01/2020', 'fecha_vencimiento' => '31/12/2020']), // activo vencido → Vencido
            $this->fila($this->caro, ['fecha_vencimiento' => 'mañana']),                       // fecha inválida
        ]);

        $resp = $this->actingAs($g)->post(route('sgrh.contrato.importar.analizar'), ['archivo' => $archivo])->assertOk();
        $resp->assertSee('el colaborador no existe en SGRH')
            ->assertSee('existe en varias áreas')
            ->assertSee('ya tiene otro contrato «Activo» en la fila 4', false)
            ->assertSee('se registra como «Vencido»', false)
            ->assertSee('no es una fecha válida');

        $this->actingAs($g)->post(route('sgrh.contrato.importar.confirmar'), ['token' => session('sgrh_importar_contratos')]);

        $this->assertSame(0, Contrato::where('empleado_id', $this->ana->id)->count());
        $this->assertSame(1, Contrato::where('empleado_id', $this->beto->id)->count());
        $this->assertSame('ÁREA PRUEBA B', Contrato::where('empleado_id', $this->beto->id)->first()->cargo->area->nombre);
        $caro = Contrato::where('empleado_id', $this->caro->id)->get();
        $this->assertCount(1, $caro);
        $this->assertSame('Vencido', $caro->first()->estado);
        $this->assertSame('inactivo', $this->caro->fresh()->estado, 'un contrato vencido no activa al colaborador');

        // Subir el mismo archivo otra vez: lo ya creado se reconoce como igual, sin error
        $this->actingAs($g)->post(route('sgrh.contrato.importar.analizar'), ['archivo' => $this->excel([
            $this->fila($this->beto, ['cargo' => 'Comodín prueba', 'area' => 'área prueba b']),
        ])])->assertSee('ya están iguales en el sistema')->assertDontSee('Confirmar importación');
    }

    public function test_contrato_existente_con_cambios_se_actualiza_solo_si_se_elige(): void
    {
        $g = $this->usuario(['sgrh.contrato.index', 'sgrh.contrato.store', 'sgrh.contrato.update']);
        $this->actingAs($g)->post(route('sgrh.contrato.importar.analizar'), ['archivo' => $this->excel([$this->fila($this->ana)])]);
        $this->actingAs($g)->post(route('sgrh.contrato.importar.confirmar'), ['token' => session('sgrh_importar_contratos')]);
        $contrato = Contrato::where('empleado_id', $this->ana->id)->sole();

        // Misma fila con otro salario y otro vencimiento
        $nuevoVenc = today()->addYear();
        $cambiada = [$this->fila($this->ana, ['salario' => 2800000, 'fecha_vencimiento' => $nuevoVenc->format('d/m/Y')])];

        $this->actingAs($g)->post(route('sgrh.contrato.importar.analizar'), ['archivo' => $this->excel($cambiada)])
            ->assertOk()->assertSee('Contratos que ya existen y traen cambios')->assertSee('$ 2.800.000')->assertSee('¿Deseas actualizarlos?', false);

        // Responder «No»: el contrato queda igual
        $this->actingAs($g)->post(route('sgrh.contrato.importar.confirmar'), ['token' => session('sgrh_importar_contratos'), 'actualizar' => '0']);
        $this->assertSame('2500000.00', (string) $contrato->fresh()->salario_contrato);

        // Sin permiso de edición no se puede responder «Sí»
        $soloCrea = $this->gestor();
        $this->actingAs($soloCrea)->post(route('sgrh.contrato.importar.analizar'), ['archivo' => $this->excel($cambiada)])
            ->assertSee('no tienes permiso para editar contratos')->assertDontSee('¿Deseas actualizarlos?', false);
        $this->actingAs($soloCrea)->post(route('sgrh.contrato.importar.confirmar'), ['token' => session('sgrh_importar_contratos'), 'actualizar' => '1'])
            ->assertSessionHasErrors('archivo');
        $this->assertSame('2500000.00', (string) $contrato->fresh()->salario_contrato);

        // Responder «Sí»: se actualiza y queda en el historial
        $this->actingAs($g)->post(route('sgrh.contrato.importar.analizar'), ['archivo' => $this->excel($cambiada)]);
        $this->actingAs($g)->post(route('sgrh.contrato.importar.confirmar'), ['token' => session('sgrh_importar_contratos'), 'actualizar' => '1'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '1 actualizados'));

        $contrato->refresh();
        $this->assertSame('2800000.00', (string) $contrato->salario_contrato);
        $this->assertSame($nuevoVenc->format('Y-m-d'), $contrato->fecha_vencimiento->format('Y-m-d'));
        $this->assertSame(1, Contrato::where('empleado_id', $this->ana->id)->count(), 'no crea un segundo contrato');
        $mod = ContratoModificacion::where('contrato_id', $contrato->id)->latest('id')->first();
        $this->assertSame('Cambio de salario', $mod->causal);
        $this->assertStringContainsString('Actualizado desde Excel', $mod->observacion);
        $this->assertSame('2800000.00', (string) $mod->snapshot['salario_contrato']);
    }

    public function test_cargos_que_no_existen_se_crean_solo_si_se_pide(): void
    {
        $g = $this->gestor();
        $filas = [$this->fila($this->ana, ['cargo' => 'COORDINADOR NUEVO DE PRUEBA', 'area' => 'área prueba a'])];

        // Sin la opción: la fila se omite y no se crea nada
        $this->actingAs($g)->post(route('sgrh.contrato.importar.analizar'), ['archivo' => $this->excel($filas)])
            ->assertOk()->assertDontSee('Cargos nuevos que se crearán');
        $this->assertFalse(Cargo::where('nombre', 'like', 'Coordinador Nuevo%')->exists());

        // Con la opción: se muestra en la vista previa y se crea al confirmar
        $this->actingAs($g)->post(route('sgrh.contrato.importar.analizar'), ['archivo' => $this->excel($filas), 'crear_cargos' => '1'])
            ->assertOk()->assertSee('Cargos nuevos que se crearán')->assertSee('ÁREA PRUEBA A');
        $this->assertFalse(Cargo::where('nombre', 'like', 'Coordinador Nuevo%')->exists(), 'la vista previa no crea cargos');

        $this->actingAs($g)->post(route('sgrh.contrato.importar.confirmar'), ['token' => session('sgrh_importar_contratos')])
            ->assertRedirect(route('sgrh.contrato.index'))->assertSessionHas('success');

        $cargo = Cargo::where('nombre', 'like', 'Coordinador Nuevo%')->sole();
        $this->assertSame('ÁREA PRUEBA A', $cargo->area->nombre);
        $this->assertSame($cargo->id, Contrato::where('empleado_id', $this->ana->id)->sole()->cargo_id);
    }

    public function test_plantilla_se_descarga_y_se_lee_vacia(): void
    {
        $this->actingAs($this->gestor())->get(route('sgrh.contrato.importar.plantilla'))
            ->assertOk()->assertDownload('Plantilla_Contratos.xlsx');

        $importador = app(ImportadorContratos::class);
        $r = $importador->analizar($importador->plantilla());
        $this->assertNull($r['error']);
        $this->assertSame(0, $r['nuevos']);
    }
}
