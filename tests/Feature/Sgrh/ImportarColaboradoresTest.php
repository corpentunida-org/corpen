<?php

namespace Tests\Feature\Sgrh;

use App\Models\Sgrh\Empleado;
use App\Models\Sgrh\Eps;
use App\Models\User;
use App\Services\Sgrh\ImportadorColaboradores;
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

/** SGRH · Colaboradores → Importar (vista previa + confirmación) y reglas del importador. */
class ImportarColaboradoresTest extends TestCase
{
    use DatabaseTransactions;

    private const CED_NUEVO = '900000000101';
    private const CED_EXISTE = '900000000102';
    private const CED_SIN_TERCERO = '900000000199';

    protected function setUp(): void
    {
        parent::setUp();
        // Disco falso: las pruebas corren como root y crearían storage/app/sgrh-importaciones
        // con permisos 700 de root, dejando al servidor web sin poder guardar ahí.
        \Illuminate\Support\Facades\Storage::fake('local');
        foreach ([self::CED_NUEVO, self::CED_EXISTE] as $c) {
            DB::table('MaeTerceros')->insert(['cod_ter' => $c]);
        }
        Eps::firstOrCreate(['nombre' => 'EPS Sanitas'], ['activo' => true]);
        Empleado::create(['cod_ter' => self::CED_EXISTE, 'estado' => 'activo', 'eps' => 'Otra EPS', 'tipo_sangre' => 'A+', 'observaciones' => 'Ninguna']);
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
        return $this->usuario(['sgrh.empleado.index', 'sgrh.empleado.store', 'sgrh.empleado.update']);
    }

    private function excel(array $filas): UploadedFile
    {
        $libro = new Spreadsheet();
        $hoja = $libro->getActiveSheet()->setTitle('Colaboradores');
        $hoja->fromArray(array_merge([ImportadorColaboradores::COLUMNAS], $filas), null, 'A1', true);
        $ruta = tempnam(sys_get_temp_dir(), 'imp') . '.xlsx';
        (new Xlsx($libro))->save($ruta);

        return new UploadedFile($ruta, 'colaboradores.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function fila(string $ced, array $extra = []): array
    {
        $f = array_fill_keys(ImportadorColaboradores::COLUMNAS, null);
        $f['cod_ter'] = $ced;
        $f['nombre'] = 'Persona ' . $ced;

        return array_values(array_merge($f, $extra));
    }

    public function test_sin_permisos_no_entra_y_el_boton_solo_sale_con_permiso(): void
    {
        $soloLectura = $this->usuario(['sgrh.empleado.index']);
        $this->actingAs($soloLectura)->get(route('sgrh.empleado.importar'))->assertForbidden();
        $this->actingAs($soloLectura)->get(route('sgrh.empleado.index'))->assertDontSee(route('sgrh.empleado.importar'));

        $this->actingAs($this->gestor())->get(route('sgrh.empleado.importar'))->assertOk()->assertSee('Importar colaboradores');
        $this->actingAs($this->gestor())->get(route('sgrh.empleado.index'))->assertSee(route('sgrh.empleado.importar'));
    }

    public function test_vista_previa_no_graba_y_confirmar_si(): void
    {
        $g = $this->gestor();
        $archivo = $this->excel([
            $this->fila(self::CED_NUEVO, ['eps' => 'SANITAS', 'tipo_sangre' => 'o+', 'correo_corporativo' => 'Prueba.Nueva@corpentunida.org.co', 'celular_corporativo' => '0']),
            $this->fila(self::CED_EXISTE, ['eps' => 'sanitas', 'tipo_sangre' => 'B+']),
            $this->fila(self::CED_SIN_TERCERO),
        ]);

        $this->actingAs($g)->post(route('sgrh.empleado.importar.analizar'), ['archivo' => $archivo])
            ->assertOk()
            ->assertSee('Confirmar importación')
            ->assertSee('no existe en Maestra de Terceros')
            ->assertSee('EPS Sanitas');
        $this->assertNull(Empleado::where('cod_ter', self::CED_NUEVO)->first(), 'la vista previa no debe grabar');

        $token = session('sgrh_importar_colaboradores');
        $this->actingAs($g)->post(route('sgrh.empleado.importar.confirmar'), ['token' => $token])
            ->assertRedirect(route('sgrh.empleado.index'))->assertSessionHas('success');

        $nuevo = Empleado::where('cod_ter', self::CED_NUEVO)->firstOrFail();
        $this->assertSame('inactivo', $nuevo->estado);
        $this->assertSame('EPS Sanitas', $nuevo->eps);
        $this->assertSame('O+', $nuevo->tipo_sangre);
        $this->assertSame('prueba.nueva@corpentunida.org.co', $nuevo->correo_corporativo);
        $this->assertNull($nuevo->celular_corporativo);

        // Existente: la plantilla manda (vacío borra), pero el estado no se toca
        $existe = Empleado::where('cod_ter', self::CED_EXISTE)->firstOrFail();
        $this->assertSame('activo', $existe->estado);
        $this->assertSame('B+', $existe->tipo_sangre);
        $this->assertSame('EPS Sanitas', $existe->eps);
        $this->assertNull($existe->observaciones);

        $this->assertFalse(Empleado::where('cod_ter', self::CED_SIN_TERCERO)->exists());

        // El token se usa una sola vez
        $this->actingAs($g)->post(route('sgrh.empleado.importar.confirmar'), ['token' => $token])
            ->assertRedirect(route('sgrh.empleado.importar'))->assertSessionHasErrors('archivo');
    }

    public function test_archivo_sin_la_hoja_correcta_se_rechaza(): void
    {
        $libro = new Spreadsheet();
        $libro->getActiveSheet()->setTitle('Otra')->setCellValue('A1', 'x');
        $ruta = tempnam(sys_get_temp_dir(), 'imp') . '.xlsx';
        (new Xlsx($libro))->save($ruta);
        $archivo = new UploadedFile($ruta, 'malo.xlsx', null, null, true);

        $this->actingAs($this->gestor())->from(route('sgrh.empleado.importar'))
            ->post(route('sgrh.empleado.importar.analizar'), ['archivo' => $archivo])
            ->assertRedirect(route('sgrh.empleado.importar'))
            ->assertSessionHasErrors(['archivo' => 'El archivo no tiene la hoja «Colaboradores». Usa la plantilla descargada desde esta pantalla.']);
    }

    public function test_descarga_la_plantilla(): void
    {
        $this->actingAs($this->gestor())->get(route('sgrh.empleado.importar.plantilla'))
            ->assertOk()->assertDownload('Plantilla_Colaboradores.xlsx');
    }
}
