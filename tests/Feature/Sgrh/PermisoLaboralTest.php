<?php

namespace Tests\Feature\Sgrh;

use App\Mail\PermisoLaboralMail;
use App\Models\Sgrh\Area;
use App\Models\Sgrh\Cargo;
use App\Models\Sgrh\Contrato;
use App\Models\Sgrh\Empleado;
use App\Models\Sgrh\PermisoSolicitud;
use App\Models\Sgrh\PermisoTipo;
use App\Models\Sgrh\TipoContrato;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** SGRH · Permisos laborales: colaborador → jefe inmediato → Talento Humano. */
class PermisoLaboralTest extends TestCase
{
    use DatabaseTransactions;

    private const BASICOS = ['sgrh.permiso.solicitud.index', 'sgrh.permiso.solicitud.store'];

    private Empleado $ana;      // analista, reporta al gerente
    private Empleado $julia;    // gerente (jefa de Ana)
    private Empleado $pedro;    // cargo sin jefe
    private User $uAna;
    private User $uJulia;
    private User $uPedro;
    private User $th;
    private User $adminTh;
    private PermisoTipo $cita;     // exige soporte
    private PermisoTipo $casa;     // no exige soporte

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15 08:00:00');
        config(['filesystems.disks.s3.bucket' => null]);
        Storage::fake('local');
        Mail::fake();

        $tipo = TipoContrato::firstOrCreate(['nombre' => 'Indefinido'], ['activo' => true]);
        $area = Area::create(['nombre' => 'ÁREA PRUEBA PERMISOS', 'activo' => true]);
        $gerente = Cargo::create(['nombre' => 'Gerente Prueba Permisos', 'sgrh_area_id' => $area->id, 'activo' => true]);
        $analista = Cargo::create(['nombre' => 'Analista Prueba Permisos', 'sgrh_area_id' => $area->id, 'activo' => true, 'jefe_inmediato_id' => $gerente->id]);
        $suelto = Cargo::create(['nombre' => 'Suelto Prueba Permisos', 'sgrh_area_id' => $area->id, 'activo' => true]);

        $crear = function (string $ced, string $nom, Cargo $cargo) use ($tipo): Empleado {
            DB::table('MaeTerceros')->insert(['cod_ter' => $ced, 'nom1' => $nom, 'apl1' => 'PRUEBA']);
            $emp = Empleado::create(['cod_ter' => $ced, 'estado' => 'activo', 'correo_corporativo' => "{$ced}@prueba.corpentunida.org.co"]);
            Contrato::create([
                'empleado_id' => $emp->id, 'tipo_contrato_id' => $tipo->id, 'cargo_id' => $cargo->id,
                'fecha_creacion_contrato' => '2024-01-01', 'fecha_inicio' => '2024-01-01', 'estado' => 'Activo',
            ]);

            return $emp;
        };
        $this->ana = $crear('900000000501', 'ANA', $analista);
        $this->julia = $crear('900000000502', 'JULIA', $gerente);
        $this->pedro = $crear('900000000503', 'PEDRO', $suelto);

        $this->uAna = $this->usuario(self::BASICOS, $this->ana->correo_corporativo);
        $this->uJulia = $this->usuario([...self::BASICOS, 'sgrh.permiso.solicitud.resolver'], $this->julia->correo_corporativo);
        $this->uPedro = $this->usuario(self::BASICOS, $this->pedro->correo_corporativo);
        $this->th = $this->usuario(['sgrh.permiso.th', 'sgrh.permiso.th.correo', 'sgrh.permiso.solicitud.store']);
        // Administrador con la bandeja de Talento Humano pero sin el permiso de correo.
        $this->adminTh = $this->usuario(['sgrh.permiso.th']);

        $this->cita = PermisoTipo::create(['nombre' => 'Cita prueba ' . uniqid(), 'requiere_soporte' => true, 'remunerado_sugerido' => true, 'activo' => true]);
        $this->casa = PermisoTipo::create(['nombre' => 'Casa prueba ' . uniqid(), 'requiere_soporte' => false, 'remunerado_sugerido' => true, 'activo' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function usuario(array $permisos, ?string $email = null): User
    {
        $user = User::factory()->create($email ? ['email' => $email] : []);
        $rol = Role::create(['name' => 'prueba.permiso.' . uniqid(), 'guard_name' => 'web']);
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

    private function solicitar(User $user, array $datos)
    {
        return $this->actingAs($user)->post(route('sgrh.permiso.solicitud.store'), $datos + [
            'permiso_tipo_id' => $this->casa->id, 'modalidad' => 'dias', 'motivo' => 'Prueba',
        ]);
    }

    public function test_flujo_completo_jefe_y_talento_humano_no_remunerado(): void
    {
        $this->solicitar($this->uAna, [
            'permiso_tipo_id' => $this->cita->id, 'fecha_inicio' => '2027-02-03', 'fecha_fin' => '2027-02-05',
            'soporte' => UploadedFile::fake()->create('cita.pdf', 50, 'application/pdf'),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $s = PermisoSolicitud::where('empleado_id', $this->ana->id)->firstOrFail();
        $this->assertSame('pendiente_jefe', $s->estado);
        $this->assertEquals(3, (float) $s->dias_habiles);
        Storage::disk('local')->assertExists($s->soporte_ruta);
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->uJulia->email) && $m->paso === 'jefe');

        // Talento Humano no puede saltarse al jefe.
        $this->actingAs($this->th)->put(route('sgrh.permiso.solicitud.aprobar-th', $s), ['remunerado' => '1']);
        $this->assertSame('pendiente_jefe', $s->fresh()->estado);

        $this->actingAs($this->uJulia)->put(route('sgrh.permiso.solicitud.aprobar-jefe', $s), ['observacion' => 'Ok'])->assertSessionHas('success');
        $s->refresh();
        $this->assertSame('pendiente_th', $s->estado);
        $this->assertSame('jefe_inmediato', $s->jefe_rol);
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->th->email) && $m->paso === 'th');

        $this->actingAs($this->th)->put(route('sgrh.permiso.solicitud.aprobar-th', $s), ['remunerado' => '0', 'observacion' => 'Se descuenta'])->assertSessionHas('success');
        $s->refresh();
        $this->assertSame('aprobada', $s->estado);
        $this->assertFalse($s->remunerado);
        $this->assertSame('Se descuenta', $s->th_observacion);
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->uAna->email) && $m->paso === 'resuelta');
    }

    public function test_por_horas_calcula_horas_y_valida_rango(): void
    {
        $this->solicitar($this->uAna, ['modalidad' => 'horas', 'fecha_inicio' => '2027-02-03', 'hora_inicio' => '10:00', 'hora_fin' => '08:00'])
            ->assertSessionHasErrors('hora_fin');

        $this->solicitar($this->uAna, ['modalidad' => 'horas', 'fecha_inicio' => '2027-02-03', 'hora_inicio' => '08:00', 'hora_fin' => '10:30'])
            ->assertSessionHasNoErrors();
        $s = PermisoSolicitud::where('empleado_id', $this->ana->id)->firstOrFail();
        $this->assertTrue($s->por_horas);
        $this->assertEquals(2.5, (float) $s->horas);
        $this->assertNull($s->dias_habiles);
        $this->assertSame('2027-02-03', $s->fecha_fin->toDateString());

        // Otro permiso por horas el mismo día sin cruce: se permite; con cruce: no.
        $this->solicitar($this->uAna, ['modalidad' => 'horas', 'fecha_inicio' => '2027-02-03', 'hora_inicio' => '14:00', 'hora_fin' => '15:00'])->assertSessionHasNoErrors();
        $this->solicitar($this->uAna, ['modalidad' => 'horas', 'fecha_inicio' => '2027-02-03', 'hora_inicio' => '10:00', 'hora_fin' => '11:00'])->assertSessionHasErrors('fecha_inicio');
        // Un permiso por días ese mismo día también choca.
        $this->solicitar($this->uAna, ['fecha_inicio' => '2027-02-03'])->assertSessionHasErrors('fecha_inicio');
        $this->assertSame(2, PermisoSolicitud::where('empleado_id', $this->ana->id)->count());
    }

    public function test_rango_solo_fin_de_semana_y_fechas_viejas_se_rechazan(): void
    {
        $this->solicitar($this->uAna, ['fecha_inicio' => '2027-02-06', 'fecha_fin' => '2027-02-07'])->assertSessionHasErrors('fecha_inicio');
        $this->solicitar($this->uAna, ['fecha_inicio' => '2026-09-01'])->assertSessionHasErrors('fecha_inicio');
        $this->assertSame(0, PermisoSolicitud::where('empleado_id', $this->ana->id)->count());
    }

    public function test_sin_jefe_pasa_directo_a_talento_humano(): void
    {
        $this->solicitar($this->uPedro, ['fecha_inicio' => '2027-02-03'])->assertSessionHasNoErrors();
        $s = PermisoSolicitud::where('empleado_id', $this->pedro->id)->firstOrFail();
        $this->assertSame('pendiente_th', $s->estado);
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->th->email));
    }

    public function test_talento_humano_no_aprueba_sin_soporte_exigido_y_luego_si(): void
    {
        // Al enviar: si el tipo exige soporte, sin archivo no se crea la solicitud.
        $this->solicitar($this->uPedro, ['permiso_tipo_id' => $this->cita->id, 'fecha_inicio' => '2027-02-03'])
            ->assertSessionHasErrors(['soporte' => 'Adjunta el soporte: este tipo de permiso lo exige.']);
        $this->assertSame(0, PermisoSolicitud::where('empleado_id', $this->pedro->id)->count());
        // Tipo sin la marca (Trabajo en casa): se envía sin archivo.
        $this->solicitar($this->uPedro, ['fecha_inicio' => '2027-02-04'])->assertSessionHasNoErrors();

        // Candado de Talento Humano: una solicitud sin soporte (p. ej. de antes de la regla, o el tipo
        // se marcó después) no se aprueba hasta adjuntarlo.
        $s = $this->permiso($this->pedro, 'pendiente_th', '2027-02-03', '2027-02-03', ['permiso_tipo_id' => $this->cita->id]);

        $this->actingAs($this->th)->put(route('sgrh.permiso.solicitud.aprobar-th', $s), ['remunerado' => '1'])->assertSessionHasErrors('soporte');
        $this->assertSame('pendiente_th', $s->fresh()->estado);

        $this->actingAs($this->uPedro)->post(route('sgrh.permiso.solicitud.soporte.store', $s), [
            'soporte' => UploadedFile::fake()->create('soporte.jpg', 40, 'image/jpeg'),
        ])->assertSessionHas('success');
        $this->actingAs($this->th)->put(route('sgrh.permiso.solicitud.aprobar-th', $s), ['remunerado' => '1'])->assertSessionHas('success');
        $this->assertTrue($s->fresh()->remunerado);
    }

    public function test_visibilidad_y_quien_resuelve(): void
    {
        $this->solicitar($this->uAna, ['fecha_inicio' => '2027-02-03'])->assertSessionHasNoErrors();
        $s = PermisoSolicitud::where('empleado_id', $this->ana->id)->firstOrFail();

        $this->actingAs($this->uAna)->get(route('sgrh.permiso.solicitud.show', $s))->assertOk();
        $this->actingAs($this->uAna)->get(route('sgrh.permiso.solicitud.mis'))->assertOk()->assertSee($this->casa->nombre);
        $this->actingAs($this->uAna)->get(route('sgrh.permiso.solicitud.create'))->assertOk()->assertSee('Por horas')->assertDontSee('Yo mismo');
        $this->actingAs($this->th)->get(route('sgrh.permiso.solicitud.create'))->assertOk()->assertSee('ANA');
        $this->actingAs($this->uJulia)->get(route('sgrh.permiso.solicitud.show', $s))->assertOk()->assertSee('Aprobar (jefe)');
        $this->actingAs($this->th)->get(route('sgrh.permiso.solicitud.show', $s))->assertOk();
        $this->actingAs($this->uPedro)->get(route('sgrh.permiso.solicitud.show', $s))->assertForbidden();
        $this->actingAs($this->uPedro)->get(route('sgrh.permiso.solicitud.soporte', $s))->assertNotFound();

        // La bandeja del jefe muestra a su equipo; un colaborador sin permiso de aprobar no entra.
        $this->actingAs($this->uJulia)->get(route('sgrh.permiso.solicitud.bandeja'))->assertOk()->assertSee('ANA');
        $this->actingAs($this->uPedro)->get(route('sgrh.permiso.solicitud.bandeja'))->assertForbidden();

        // Pedro no es jefe de Ana: no puede rechazar.
        $this->actingAs($this->uPedro)->put(route('sgrh.permiso.solicitud.rechazar', $s), ['motivo_rechazo' => 'x'])->assertForbidden();
        // Rechazo del jefe exige motivo.
        $this->actingAs($this->uJulia)->put(route('sgrh.permiso.solicitud.rechazar', $s), [])->assertSessionHasErrors('motivo_rechazo');
        $this->actingAs($this->uJulia)->put(route('sgrh.permiso.solicitud.rechazar', $s), ['motivo_rechazo' => 'Cierre de mes'])->assertSessionHas('success');
        $s->refresh();
        $this->assertSame('rechazada', $s->estado);
        $this->assertSame('jefe', $s->rechazada_en);
    }

    public function test_el_colaborador_edita_mientras_nadie_lo_ha_firmado(): void
    {
        $this->solicitar($this->uAna, ['fecha_inicio' => '2027-02-03'])->assertSessionHasNoErrors();
        $s = PermisoSolicitud::where('empleado_id', $this->ana->id)->firstOrFail();
        $this->solicitar($this->uAna, ['fecha_inicio' => '2027-02-10'])->assertSessionHasNoErrors();

        $this->actingAs($this->uAna)->get(route('sgrh.permiso.solicitud.mis'))->assertOk()->assertSee(route('sgrh.permiso.solicitud.edit', $s));
        $this->actingAs($this->uAna)->get(route('sgrh.permiso.solicitud.show', $s))->assertOk()->assertSee('Editar');
        $this->actingAs($this->uAna)->get(route('sgrh.permiso.solicitud.edit', $s))->assertOk()
            ->assertSee('Editar permiso #' . $s->id)->assertSee('value="2027-02-03"', false)->assertSee('Guardar cambios');
        // Ni el jefe ni otro colaborador editan la solicitud de Ana.
        $this->actingAs($this->uJulia)->get(route('sgrh.permiso.solicitud.edit', $s))->assertForbidden();
        $this->actingAs($this->uPedro)->put(route('sgrh.permiso.solicitud.update', $s), ['fecha_inicio' => '2027-02-04'])->assertForbidden();

        $editar = fn (array $d) => $this->actingAs($this->uAna)->put(route('sgrh.permiso.solicitud.update', $s), $d + [
            'permiso_tipo_id' => $this->casa->id, 'modalidad' => 'dias', 'motivo' => 'Prueba',
        ]);
        // Mismas validaciones que al crear: no puede chocar con su otro permiso (pero sí consigo mismo).
        $editar(['fecha_inicio' => '2027-02-10'])->assertSessionHasErrors('fecha_inicio');
        $editar(['modalidad' => 'horas', 'fecha_inicio' => '2027-02-03', 'hora_inicio' => '08:00', 'hora_fin' => '10:30', 'motivo' => 'Solo la mañana'])
            ->assertRedirect(route('sgrh.permiso.solicitud.show', $s))->assertSessionHas('success');
        $s->refresh();
        $this->assertSame('pendiente_jefe', $s->estado);
        $this->assertTrue($s->por_horas);
        $this->assertEquals(2.5, (float) $s->horas);
        $this->assertNull($s->dias_habiles);
        $this->assertSame('Solo la mañana', $s->motivo);
        // Exige soporte si el tipo nuevo lo pide y no tiene uno.
        $editar(['permiso_tipo_id' => $this->cita->id, 'fecha_inicio' => '2027-02-03'])->assertSessionHasErrors('soporte');

        // Firmado por el jefe: ya no se edita (sí se puede cancelar).
        $this->actingAs($this->uJulia)->put(route('sgrh.permiso.solicitud.aprobar-jefe', $s))->assertSessionHas('success');
        $this->assertFalse($s->fresh()->esEditable());
        $this->actingAs($this->uAna)->get(route('sgrh.permiso.solicitud.edit', $s))->assertForbidden();
        $editar(['fecha_inicio' => '2027-02-04'])->assertForbidden();
        $this->actingAs($this->uAna)->get(route('sgrh.permiso.solicitud.mis'))->assertDontSee(route('sgrh.permiso.solicitud.edit', $s));
        $this->assertSame('2027-02-03', $s->fresh()->fecha_inicio->toDateString());
    }

    public function test_sin_jefe_se_edita_en_talento_humano_hasta_que_lo_resuelvan(): void
    {
        $this->solicitar($this->uPedro, ['fecha_inicio' => '2027-02-03'])->assertSessionHasNoErrors();
        $s = PermisoSolicitud::where('empleado_id', $this->pedro->id)->firstOrFail();
        $this->assertSame('pendiente_th', $s->estado);
        $this->assertTrue($s->esEditable());
        $this->actingAs($this->uPedro)->put(route('sgrh.permiso.solicitud.update', $s), [
            'permiso_tipo_id' => $this->casa->id, 'modalidad' => 'dias', 'fecha_inicio' => '2027-02-04', 'motivo' => 'Cambio',
        ])->assertSessionHas('success');
        $this->assertSame('2027-02-04', $s->fresh()->fecha_inicio->toDateString());

        $this->actingAs($this->th)->put(route('sgrh.permiso.solicitud.aprobar-th', $s), ['remunerado' => '1'])->assertSessionHas('success');
        $this->actingAs($this->uPedro)->get(route('sgrh.permiso.solicitud.edit', $s))->assertForbidden();
    }

    public function test_colaborador_cancela_mientras_esta_pendiente(): void
    {
        $this->solicitar($this->uAna, ['fecha_inicio' => '2027-02-03'])->assertSessionHasNoErrors();
        $s = PermisoSolicitud::where('empleado_id', $this->ana->id)->firstOrFail();
        $motivo = ['motivo_cancelacion' => 'Me movieron la cita'];
        $this->actingAs($this->uJulia)->put(route('sgrh.permiso.solicitud.cancelar', $s), $motivo)->assertForbidden();
        // El motivo es obligatorio.
        $this->actingAs($this->uAna)->put(route('sgrh.permiso.solicitud.cancelar', $s), [])->assertSessionHasErrors('motivo_cancelacion');
        $this->assertSame('pendiente_jefe', $s->fresh()->estado);

        $this->actingAs($this->uAna)->put(route('sgrh.permiso.solicitud.cancelar', $s), $motivo)->assertSessionHas('success');
        $s->refresh();
        $this->assertSame('cancelada', $s->estado);
        $this->assertSame('Me movieron la cita', $s->motivo_cancelacion);
        $this->assertNotNull($s->cancelada_fecha);
        $this->assertFalse($s->canceladaTrasAprobar());
        // Estaba en el paso del jefe: el aviso va solo al jefe.
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->uJulia->email) && $m->paso === 'cancelada');
        Mail::assertNotSent(PermisoLaboralMail::class, fn ($m) => $m->paso === 'cancelada' && ($m->hasTo($this->th->email) || $m->hasTo($this->uAna->email)));
        // Cancelado ya no bloquea las fechas.
        $this->solicitar($this->uAna, ['fecha_inicio' => '2027-02-03'])->assertSessionHasNoErrors();
    }

    public function test_colaborador_cancela_un_permiso_aprobado_antes_de_que_empiece(): void
    {
        // Reunión de colegio aprobada para el 20 de enero; luego la mueven.
        $this->solicitar($this->uAna, ['fecha_inicio' => '2027-01-20'])->assertSessionHasNoErrors();
        $s = PermisoSolicitud::where('empleado_id', $this->ana->id)->firstOrFail();
        $this->actingAs($this->uJulia)->put(route('sgrh.permiso.solicitud.aprobar-jefe', $s), [])->assertSessionHas('success');
        $this->actingAs($this->th)->put(route('sgrh.permiso.solicitud.aprobar-th', $s), ['remunerado' => '1'])->assertSessionHas('success');
        $this->assertSame('aprobada', $s->fresh()->estado);

        $svc = app(\App\Services\Sgrh\PermisoTableroService::class);
        $f = $svc->filtros(['mes' => '2027-01']);
        $this->assertSame(1.0, $svc->kpis(null, $f)['dias']);

        $this->actingAs($this->uAna)->get(route('sgrh.permiso.solicitud.show', $s))->assertOk()->assertSee('Cancelar mi permiso');
        $this->actingAs($this->uAna)->put(route('sgrh.permiso.solicitud.cancelar', $s), ['motivo_cancelacion' => 'La reunión del colegio se movió'])
            ->assertSessionHas('success');
        $s->refresh();
        $this->assertSame('cancelada', $s->estado);
        $this->assertTrue($s->canceladaTrasAprobar());

        // Aviso a Talento Humano y al jefe que aprobó; no al admin sin correo ni al propio colaborador.
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->th->email) && $m->paso === 'cancelada');
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->uJulia->email) && $m->paso === 'cancelada');
        Mail::assertNotSent(PermisoLaboralMail::class, fn ($m) => $m->paso === 'cancelada' && ($m->hasTo($this->adminTh->email) || $m->hasTo($this->uAna->email)));

        // Indicadores: deja de contar como ausencia y se distingue como cancelada tras aprobar.
        $k = $svc->kpis(null, $f);
        $this->assertSame([0, 1, 1, 0.0, 0], [$k['aprobadas'], $k['canceladas'], $k['canceladas_aprobadas'], $k['dias'], $k['personas']]);
        $ana = collect($svc->porPersona(null, $f)['filas'])->firstWhere('empleado_id', $this->ana->id);
        $this->assertSame([0, 0, 1, 0.0], [$ana['aprobadas'], $ana['rechazadas'], $ana['canceladas'], $ana['dias']]);
        $this->assertSame([], $svc->ausentes(null, null, Carbon::parse('2027-01-18'), Carbon::parse('2027-01-24'))['filas']);
        $this->actingAs($this->uAna)->get(route('sgrh.permiso.solicitud.show', $s))->assertOk()
            ->assertSee('después de aprobado')->assertSee('La reunión del colegio se movió');

        // Las fechas quedan libres para pedir el permiso en la nueva fecha.
        $this->solicitar($this->uAna, ['fecha_inicio' => '2027-01-20'])->assertSessionHasNoErrors();
    }

    public function test_al_aprobar_talento_humano_se_informa_al_jefe_y_al_director_que_ven_el_soporte(): void
    {
        // Director del cargo de Ana, distinto de su jefe inmediato.
        $cargoAna = Cargo::find($this->ana->cargo_id);
        $cargoDir = Cargo::create(['nombre' => 'Director Prueba Permisos', 'sgrh_area_id' => $cargoAna->sgrh_area_id, 'activo' => true]);
        $cargoAna->update(['director_id' => $cargoDir->id]);
        DB::table('MaeTerceros')->insert(['cod_ter' => '900000000504', 'nom1' => 'DIANA', 'apl1' => 'PRUEBA']);
        $dir = Empleado::create(['cod_ter' => '900000000504', 'estado' => 'activo', 'correo_corporativo' => '900000000504@prueba.corpentunida.org.co']);
        Contrato::create([
            'empleado_id' => $dir->id, 'tipo_contrato_id' => TipoContrato::where('nombre', 'Indefinido')->value('id'), 'cargo_id' => $cargoDir->id,
            'fecha_creacion_contrato' => '2024-01-01', 'fecha_inicio' => '2024-01-01', 'estado' => 'Activo',
        ]);
        $uDir = $this->usuario([...self::BASICOS, 'sgrh.permiso.solicitud.resolver'], $dir->correo_corporativo);

        $this->solicitar($this->uAna, [
            'permiso_tipo_id' => $this->cita->id, 'fecha_inicio' => '2027-02-03',
            'soporte' => UploadedFile::fake()->create('cita.pdf', 50, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $s = PermisoSolicitud::where('empleado_id', $this->ana->id)->firstOrFail();
        $this->assertSame('pendiente_jefe', $s->estado);

        // Paso 1: el director no puede saltarse la firma del jefe inmediato.
        $this->actingAs($uDir)->put(route('sgrh.permiso.solicitud.aprobar-jefe', $s), [])->assertForbidden();
        $this->actingAs($this->uJulia)->put(route('sgrh.permiso.solicitud.aprobar-jefe', $s), ['observacion' => 'Ok jefe'])->assertSessionHas('success');
        $this->assertSame('pendiente_director', $s->fresh()->estado);
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($uDir->email) && $m->paso === 'director');
        Mail::assertNotSent(PermisoLaboralMail::class, fn ($m) => $m->paso === 'th' || $m->paso === 'aprobada_jefe');

        // Paso 2: Talento Humano todavía no puede; el director ve el pendiente en su alerta y firma.
        $this->actingAs($this->th)->put(route('sgrh.permiso.solicitud.aprobar-th', $s), ['remunerado' => '1'])->assertSessionHas('error');
        $this->assertSame('pendiente_director', $s->fresh()->estado);
        $this->actingAs($uDir)->getJson(route('sgrh.permiso.alertas'))->assertOk()->assertJsonPath('ids', [$s->id]);
        $this->actingAs($uDir)->get(route('sgrh.permiso.solicitud.show', $s))->assertOk()->assertSee('Aprobar (director)');
        $this->actingAs($uDir)->put(route('sgrh.permiso.solicitud.aprobar-jefe', $s), ['observacion' => 'Ok director'])->assertSessionHas('success');
        $s->refresh();
        $this->assertSame(['pendiente_th', $uDir->id, 'Ok director'], [$s->estado, $s->director_user_id, $s->director_observacion]);
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->th->email) && $m->paso === 'th');

        // Paso 3: Talento Humano; quedan las tres firmas en el permiso.
        $this->actingAs($this->th)->put(route('sgrh.permiso.solicitud.aprobar-th', $s), ['remunerado' => '1'])->assertSessionHas('success');
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->uJulia->email) && $m->paso === 'aprobada_jefe');
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($uDir->email) && $m->paso === 'aprobada_jefe');
        Mail::assertNotSent(PermisoLaboralMail::class, fn ($m) => $m->paso === 'aprobada_jefe' && ($m->hasTo($this->uAna->email) || $m->hasTo($this->th->email)));

        // El director ve el permiso (con las tres firmas) y el soporte; alguien ajeno no.
        $this->actingAs($uDir)->get(route('sgrh.permiso.solicitud.show', $s))->assertOk()
            ->assertSeeInOrder(['1. Jefe inmediato', 'Aprobó', '2. Director', 'Aprobó', '3. Talento Humano', 'Aprobó']);
        $this->actingAs($uDir)->get(route('sgrh.permiso.solicitud.soporte', $s))->assertOk();
        $this->actingAs($this->uPedro)->get(route('sgrh.permiso.solicitud.soporte', $s))->assertNotFound();
    }

    public function test_el_director_rechaza_y_la_cancelacion_en_su_paso_avisa_a_quienes_firmaron(): void
    {
        $cargoAna = Cargo::find($this->ana->cargo_id);
        $cargoDir = Cargo::create(['nombre' => 'Director Prueba Permisos 2', 'sgrh_area_id' => $cargoAna->sgrh_area_id, 'activo' => true]);
        $cargoAna->update(['director_id' => $cargoDir->id]);
        DB::table('MaeTerceros')->insert(['cod_ter' => '900000000505', 'nom1' => 'DARIO', 'apl1' => 'PRUEBA']);
        $dir = Empleado::create(['cod_ter' => '900000000505', 'estado' => 'activo', 'correo_corporativo' => '900000000505@prueba.corpentunida.org.co']);
        Contrato::create([
            'empleado_id' => $dir->id, 'tipo_contrato_id' => TipoContrato::where('nombre', 'Indefinido')->value('id'), 'cargo_id' => $cargoDir->id,
            'fecha_creacion_contrato' => '2024-01-01', 'fecha_inicio' => '2024-01-01', 'estado' => 'Activo',
        ]);
        $uDir = $this->usuario([...self::BASICOS, 'sgrh.permiso.solicitud.resolver'], $dir->correo_corporativo);

        $rechazo = $this->permiso($this->ana, 'pendiente_director', '2027-03-01', '2027-03-01', ['jefe_user_id' => $this->uJulia->id, 'jefe_fecha' => now()]);
        $this->actingAs($this->uJulia)->put(route('sgrh.permiso.solicitud.rechazar', $rechazo), ['motivo_rechazo' => 'x'])->assertForbidden();
        $this->actingAs($uDir)->put(route('sgrh.permiso.solicitud.rechazar', $rechazo), ['motivo_rechazo' => 'Cierre de mes'])->assertSessionHas('success');
        $rechazo->refresh();
        $this->assertSame(['rechazada', 'director', $uDir->id], [$rechazo->estado, $rechazo->rechazada_en, $rechazo->director_user_id]);
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->uAna->email) && $m->paso === 'resuelta');
        $this->actingAs($this->uAna)->get(route('sgrh.permiso.solicitud.show', $rechazo))->assertOk()->assertSeeInOrder(['2. Director', 'Rechazó']);

        $cancela = $this->permiso($this->ana, 'pendiente_director', '2027-03-08', '2027-03-08', ['jefe_user_id' => $this->uJulia->id, 'jefe_fecha' => now()]);
        $this->actingAs($this->uAna)->put(route('sgrh.permiso.solicitud.cancelar', $cancela), ['motivo_cancelacion' => 'Se movió la cita'])->assertSessionHas('success');
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($uDir->email) && $m->paso === 'cancelada');
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->uJulia->email) && $m->paso === 'cancelada');
        Mail::assertNotSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->th->email) && $m->paso === 'cancelada');
    }

    public function test_el_administrador_de_consulta_ve_todos_los_permisos_sin_resolverlos(): void
    {
        $admin = $this->usuario(['sgrh.permiso.consulta']);
        $aprobado = $this->permiso($this->pedro, 'aprobada', '2027-04-05', '2027-04-05', ['th_user_id' => $this->th->id]);
        $pendiente = $this->permiso($this->ana, 'pendiente_jefe', '2027-04-12', '2027-04-12');
        $aprobado->update(['soporte_ruta' => 'sgrh_permisos/prueba/consulta.pdf', 'soporte_nombre' => 'consulta.pdf', 'soporte_disco' => 'local']);
        Storage::disk('local')->put('sgrh_permisos/prueba/consulta.pdf', '%PDF-1.4 prueba');

        // Bandeja: arranca en los aprobados y ve todos los colaboradores.
        $this->actingAs($admin)->get(route('sgrh.permiso.solicitud.bandeja'))->assertOk()
            ->assertSee('solo consulta')->assertSee(route('sgrh.permiso.solicitud.show', $aprobado))->assertDontSee(route('sgrh.permiso.solicitud.show', $pendiente));
        $this->actingAs($admin)->get(route('sgrh.permiso.solicitud.bandeja', ['estado' => 'todos']))->assertOk()
            ->assertSee(route('sgrh.permiso.solicitud.show', $pendiente));

        // Detalle y soporte sí; aprobar, rechazar o registrar a nombre de otro, no.
        $this->actingAs($admin)->get(route('sgrh.permiso.solicitud.show', $aprobado))->assertOk()
            ->assertDontSee('Aprobar (')->assertDontSee('modalRechazar');
        $this->actingAs($admin)->get(route('sgrh.permiso.solicitud.soporte', $aprobado))->assertOk();
        $this->actingAs($admin)->put(route('sgrh.permiso.solicitud.aprobar-jefe', $pendiente), [])->assertForbidden();
        $this->actingAs($admin)->put(route('sgrh.permiso.solicitud.rechazar', $pendiente), ['motivo_rechazo' => 'x'])->assertForbidden();
        $this->assertSame('pendiente_jefe', $pendiente->fresh()->estado);

        // Tablero con todos los colaboradores.
        $this->actingAs($admin)->get(route('sgrh.permiso.tablero', ['desde' => '2027-04-01', 'hasta' => '2027-04-30']))->assertOk()
            ->assertSee('Todos los colaboradores');
        Storage::disk('local')->deleteDirectory('sgrh_permisos/prueba');
    }

    public function test_permiso_aprobado_que_ya_empezo_no_se_cancela(): void
    {
        // Ahora: 2026-12-15 08:00.
        $hoy = $this->permiso($this->ana, 'aprobada', '2026-12-15', '2026-12-15', ['th_user_id' => $this->th->id]);
        $this->actingAs($this->uAna)->put(route('sgrh.permiso.solicitud.cancelar', $hoy), ['motivo_cancelacion' => 'x'])->assertSessionHas('error');
        $this->assertSame('aprobada', $hoy->fresh()->estado);
        $this->actingAs($this->uAna)->get(route('sgrh.permiso.solicitud.show', $hoy))->assertOk()->assertDontSee('Cancelar mi permiso');

        // Por horas hoy a las 10:00: todavía no empieza, sí se cancela.
        $horas = $this->permiso($this->ana, 'aprobada', '2026-12-16', '2026-12-16', ['th_user_id' => $this->th->id]);
        $horas->update(['fecha_inicio' => '2026-12-15', 'fecha_fin' => '2026-12-15', 'por_horas' => true, 'hora_inicio' => '10:00:00', 'hora_fin' => '11:00:00', 'dias_habiles' => null, 'horas' => 1]);
        $this->assertTrue($horas->fresh()->esCancelable());
        Carbon::setTestNow('2026-12-15 10:30:00');
        $this->assertFalse($horas->fresh()->esCancelable());
        Carbon::setTestNow('2026-12-15 08:00:00');
        $this->actingAs($this->uAna)->put(route('sgrh.permiso.solicitud.cancelar', $horas), ['motivo_cancelacion' => 'Ya no la necesito'])->assertSessionHas('success');
        $this->assertSame('cancelada', $horas->fresh()->estado);
    }

    public function test_talento_humano_registra_a_nombre_de_otro_y_colaborador_no(): void
    {
        $this->solicitar($this->th, ['empleado_id' => $this->ana->id, 'fecha_inicio' => '2027-02-03'])->assertSessionHasNoErrors();
        $s = PermisoSolicitud::where('empleado_id', $this->ana->id)->firstOrFail();
        $this->assertSame($this->th->id, $s->creado_por_user_id);

        // Pedro intenta a nombre de Ana: se ignora y queda a su propio nombre.
        $this->solicitar($this->uPedro, ['empleado_id' => $this->ana->id, 'fecha_inicio' => '2027-02-10'])->assertSessionHasNoErrors();
        $this->assertSame(1, PermisoSolicitud::where('empleado_id', $this->ana->id)->count());
        $this->assertSame(1, PermisoSolicitud::where('empleado_id', $this->pedro->id)->count());
    }

    public function test_correos_siguen_el_flujo_jefe_talento_humano_y_solicitante(): void
    {
        // Con jefe: al crear, correo al jefe y constancia al solicitante; nadie de Talento Humano todavía.
        $this->solicitar($this->uAna, ['fecha_inicio' => '2027-02-03'])->assertSessionHasNoErrors();
        $s = PermisoSolicitud::where('empleado_id', $this->ana->id)->firstOrFail();
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->uJulia->email) && $m->paso === 'jefe');
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->uAna->email) && $m->paso === 'recibida');
        Mail::assertNotSent(PermisoLaboralMail::class, fn ($m) => $m->paso === 'th');
        // Lleva el nombre y el logo de la empresa (asunto, encabezado y pie).
        Mail::assertSent(PermisoLaboralMail::class, function ($m) {
            if ($m->paso !== 'jefe') { return false; }
            $html = $m->render();
            return str_starts_with($m->envelope()->subject, 'Corpentunida · ')
                && str_contains($html, 'CORPENTUNIDA_LOGO_PRINCIPAL.png') && str_contains($html, 'CORPENTUNIDA · Talento Humano')
                && str_contains($html, 'Mensaje automático de la App Corpentunida (permisos laborales)');
        });

        // El jefe aprueba: correo solo a quien tiene el permiso de correo de Talento Humano, no al admin con bandeja.
        $this->actingAs($this->uJulia)->put(route('sgrh.permiso.solicitud.aprobar-jefe', $s), [])->assertSessionHas('success');
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->th->email) && $m->paso === 'th');
        Mail::assertNotSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->adminTh->email));

        // Talento Humano resuelve: correo al solicitante.
        $this->actingAs($this->th)->put(route('sgrh.permiso.solicitud.aprobar-th', $s), ['remunerado' => '1'])->assertSessionHas('success');
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->uAna->email) && $m->paso === 'resuelta');
        Mail::assertNotSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->adminTh->email));
    }

    public function test_sin_jefe_el_admin_con_bandeja_no_recibe_correo_y_el_solicitante_si(): void
    {
        $this->solicitar($this->uPedro, ['fecha_inicio' => '2027-02-03'])->assertSessionHasNoErrors();
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->th->email) && $m->paso === 'th');
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->uPedro->email) && $m->paso === 'recibida');
        Mail::assertNotSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->adminTh->email));

        // La bandeja del admin sigue mostrando la solicitud aunque no reciba el correo.
        $s = PermisoSolicitud::where('empleado_id', $this->pedro->id)->firstOrFail();
        $this->assertTrue(app(\App\Services\Sgrh\PermisoLaboralService::class)->puedeVer($this->adminTh, $s));
    }

    public function test_registrado_por_talento_humano_la_constancia_va_al_colaborador(): void
    {
        $this->solicitar($this->th, ['empleado_id' => $this->ana->id, 'fecha_inicio' => '2027-02-03'])->assertSessionHasNoErrors();
        Mail::assertSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->uAna->email) && $m->paso === 'recibida');
        Mail::assertNotSent(PermisoLaboralMail::class, fn ($m) => $m->hasTo($this->th->email) && $m->paso === 'recibida');
    }

    public function test_el_soporte_se_abre_desde_los_listados(): void
    {
        $this->solicitar($this->uAna, [
            'permiso_tipo_id' => $this->cita->id, 'fecha_inicio' => '2027-02-03',
            'soporte' => UploadedFile::fake()->create('cita.pdf', 50, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $s = PermisoSolicitud::where('empleado_id', $this->ana->id)->firstOrFail();
        $url = route('sgrh.permiso.solicitud.soporte', $s);

        $this->actingAs($this->uAna)->get(route('sgrh.permiso.solicitud.mis'))->assertOk()->assertSee($url, false);
        $this->actingAs($this->uJulia)->get(route('sgrh.permiso.solicitud.bandeja'))->assertOk()->assertSee($url, false);
        $this->actingAs($this->uAna)->get($url)->assertOk();
        $this->actingAs($this->uPedro)->get($url)->assertNotFound();   // ajeno: no lo ve
    }

    public function test_crud_de_tipos(): void
    {
        $this->actingAs($this->uAna)->get(route('sgrh.permiso.tipo.index'))->assertForbidden();

        $admin = $this->usuario(['sgrh.permiso.tipo.gestionar']);
        $this->actingAs($admin)->get(route('sgrh.permiso.tipo.index'))->assertOk()->assertSee($this->casa->nombre);

        $nombre = 'Tipo nuevo ' . uniqid();
        $this->actingAs($admin)->post(route('sgrh.permiso.tipo.store'), ['nombre' => $nombre, 'orden' => 5, 'activo' => '1'])->assertSessionHasNoErrors();
        $nuevo = PermisoTipo::where('nombre', $nombre)->firstOrFail();
        $this->assertFalse($nuevo->requiere_soporte);

        $this->actingAs($admin)->post(route('sgrh.permiso.tipo.store'), ['nombre' => $nombre])->assertSessionHasErrors('nombre');

        $this->actingAs($admin)->put(route('sgrh.permiso.tipo.update', $nuevo), ['nombre' => $nombre . ' editado', 'requiere_soporte' => '1', 'activo' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($nuevo->fresh()->requiere_soporte);

        $this->actingAs($admin)->delete(route('sgrh.permiso.tipo.destroy', $nuevo));
        $this->assertNull(PermisoTipo::find($nuevo->id));

        // Usado: se desactiva en vez de borrarse.
        $this->solicitar($this->uAna, ['fecha_inicio' => '2027-02-03'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->delete(route('sgrh.permiso.tipo.destroy', $this->casa));
        $this->assertFalse($this->casa->fresh()->activo);

        // Inactivo: ya no se puede solicitar.
        $this->solicitar($this->uAna, ['fecha_inicio' => '2027-02-10'])->assertSessionHasErrors('permiso_tipo_id');
    }

    // ---------------------------------------------------------------- Área guardada y tablero

    private function permiso(Empleado $e, string $estado, string $ini, string $fin, array $extra = []): PermisoSolicitud
    {
        return PermisoSolicitud::create($extra + [
            'empleado_id' => $e->id, 'permiso_tipo_id' => $this->casa->id, 'fecha_inicio' => $ini, 'fecha_fin' => $fin,
            'por_horas' => false, 'dias_habiles' => 1, 'motivo' => 'Prueba tablero', 'estado' => $estado,
        ]);
    }

    public function test_la_solicitud_guarda_el_area_y_no_cambia_si_la_persona_se_mueve(): void
    {
        $areaOriginal = Area::where('nombre', 'ÁREA PRUEBA PERMISOS')->value('id');
        $this->solicitar($this->uAna, ['fecha_inicio' => '2027-02-03'])->assertSessionHasNoErrors();
        $s = PermisoSolicitud::where('empleado_id', $this->ana->id)->firstOrFail();
        $this->assertSame($areaOriginal, $s->area_id);

        $otra = Area::create(['nombre' => 'ÁREA NUEVA PRUEBA PERMISOS', 'activo' => true]);
        Cargo::where('nombre', 'Analista Prueba Permisos')->update(['sgrh_area_id' => $otra->id]);
        $this->assertSame($areaOriginal, $s->fresh()->area_id);

        $vac = \App\Models\Sgrh\VacacionSolicitud::create([
            'empleado_id' => $this->ana->id, 'fecha_inicio' => '2027-03-01', 'fecha_fin' => '2027-03-05',
            'dias_habiles' => 5, 'tipo' => 'individual', 'estado' => 'pendiente',
        ]);
        $this->assertSame($otra->id, $vac->area_id);
    }

    public function test_tablero_cuenta_segun_quien_mira(): void
    {
        $otra = Area::create(['nombre' => 'ÁREA DOS PRUEBA PERMISOS', 'activo' => true]);
        Cargo::where('nombre', 'Suelto Prueba Permisos')->update(['sgrh_area_id' => $otra->id]);

        $this->permiso($this->ana, 'aprobada', '2026-12-01', '2026-12-03', ['dias_habiles' => 3, 'remunerado' => true]);
        $this->permiso($this->ana, 'aprobada', '2026-12-09', '2026-12-09', ['por_horas' => true, 'hora_inicio' => '08:00:00', 'hora_fin' => '10:30:00', 'horas' => 2.5, 'dias_habiles' => null, 'remunerado' => false]);
        $this->permiso($this->ana, 'pendiente_jefe', '2026-12-21', '2026-12-21');
        $this->permiso($this->ana, 'rechazada', '2026-11-10', '2026-11-10');           // fuera del mes
        $this->permiso($this->pedro, 'aprobada', '2026-12-02', '2026-12-03', ['dias_habiles' => 2]);
        \App\Models\Sgrh\VacacionSolicitud::create([
            'empleado_id' => $this->pedro->id, 'fecha_inicio' => '2026-12-10', 'fecha_fin' => '2026-12-11',
            'dias_habiles' => 2, 'tipo' => 'individual', 'estado' => 'aprobada',
        ]);

        $svc = app(\App\Services\Sgrh\PermisoTableroService::class);
        $f = $svc->filtros([]);   // mes en curso: diciembre 2026

        // Talento Humano: todo.
        $this->assertNull($svc->alcance($this->th));
        $k = $svc->kpis(null, $f);
        $this->assertSame([4, 1, 3, 0, 5.0, 2.5, 1, 1], [$k['total'], $k['pendiente_jefe'], $k['aprobadas'], $k['rechazadas'], $k['dias'], $k['horas'], $k['remunerados'], $k['no_remunerados']]);
        $this->assertArrayNotHasKey('dias_vacaciones', $k);   // las vacaciones tienen su propio tablero

        $areas = collect($svc->rankingAreas(null, $f))->keyBy('area');
        $this->assertEquals(2.0, $areas['ÁREA DOS PRUEBA PERMISOS']['dias']);   // solo permisos, sin las vacaciones
        $this->assertEquals(3.0, $areas['ÁREA PRUEBA PERMISOS']['dias']);
        $this->assertEquals(2.5, $areas['ÁREA PRUEBA PERMISOS']['horas']);

        $tend = $svc->tendencia(null, $f);
        $this->assertCount(12, $tend['meses']);
        $this->assertSame(3, $tend['series']['aprobada'][11]);
        $this->assertSame(1, $tend['series']['rechazada'][10]);

        $tipos = $svc->porTipo(null, $f);
        $this->assertSame(4, $tipos[0]['solicitudes']);

        // Jefa: su equipo (Ana) y lo suyo; no ve a Pedro.
        $alcJulia = $svc->alcance($this->uJulia);
        $this->assertEqualsCanonicalizing([$this->ana->id, $this->julia->id], $alcJulia);
        $this->assertSame(3, $svc->kpis($alcJulia, $f)['total']);

        // Colaborador: solo lo suyo.
        $this->assertSame([$this->pedro->id], $svc->alcance($this->uPedro));
        $this->assertSame(1, $svc->kpis([$this->pedro->id], $f)['total']);

        // Filtro por área.
        $this->assertSame(1, $svc->kpis(null, $svc->filtros(['area' => $otra->id]))['total']);
    }

    public function test_tablero_ausentes_de_la_semana_y_pantalla(): void
    {
        // Hoy es martes 15/12/2026: semana del 14 al 20.
        $this->permiso($this->ana, 'aprobada', '2026-12-15', '2026-12-15', ['por_horas' => true, 'hora_inicio' => '08:00:00', 'hora_fin' => '10:00:00', 'horas' => 2, 'dias_habiles' => null]);
        $this->permiso($this->ana, 'cancelada', '2026-12-16', '2026-12-16');
        \App\Models\Sgrh\VacacionSolicitud::create([
            'empleado_id' => $this->pedro->id, 'fecha_inicio' => '2026-12-17', 'fecha_fin' => '2026-12-24',
            'dias_habiles' => 5, 'tipo' => 'individual', 'estado' => 'pendiente',
        ]);

        $svc = app(\App\Services\Sgrh\PermisoTableroService::class);
        $filas = collect($svc->ausentes(null, null)['filas']);
        $this->assertCount(1, $filas);   // solo el permiso: ni el cancelado ni las vacaciones
        $this->assertTrue($filas[0]['hoy']);
        $this->assertSame('8:00 a. m. a 10:00 a. m.', $filas[0]['horario']);
        $this->assertCount(0, $svc->ausentes($svc->alcance($this->uPedro), null)['filas']);

        $this->actingAs($this->th)->get(route('sgrh.permiso.tablero'))->assertOk()
            ->assertSee('Tablero de permisos')->assertSee('Todos los colaboradores')->assertSee('graficaTendencia', false)
            ->assertSee('data-no-loading download', false);   // la descarga no deja pegado el indicador de carga
        $this->actingAs($this->uPedro)->get(route('sgrh.permiso.tablero', ['estado' => 'aprobada', 'area' => 999999]))->assertOk()->assertSee('Tus permisos');
        $sinPermiso = $this->usuario([]);
        $this->actingAs($sinPermiso)->get(route('sgrh.permiso.tablero'))->assertForbidden();
    }

    public function test_horas_fuera_del_horario_laboral_se_rechazan_y_se_muestran_en_12_horas(): void
    {
        $this->solicitar($this->uAna, ['modalidad' => 'horas', 'fecha_inicio' => '2027-02-03', 'hora_inicio' => '02:00', 'hora_fin' => '04:30'])
            ->assertSessionHasErrors('hora_inicio');
        $this->solicitar($this->uAna, ['modalidad' => 'horas', 'fecha_inicio' => '2027-02-03', 'hora_inicio' => '18:00', 'hora_fin' => '21:00'])
            ->assertSessionHasErrors('hora_inicio');
        $this->assertSame(0, PermisoSolicitud::where('empleado_id', $this->ana->id)->count());

        $this->solicitar($this->uAna, ['modalidad' => 'horas', 'fecha_inicio' => '2027-02-03', 'hora_inicio' => '14:00', 'hora_fin' => '16:30'])
            ->assertSessionHasNoErrors();
        $s = PermisoSolicitud::where('empleado_id', $this->ana->id)->firstOrFail();
        $this->assertSame('2:00 p. m. a 4:30 p. m.', $s->horario_texto);
        $this->assertSame('12:00 p. m.', PermisoSolicitud::horaTexto('12:00'));
        $this->assertSame('12:15 a. m.', PermisoSolicitud::horaTexto('00:15'));
        $this->actingAs($this->uAna)->get(route('sgrh.permiso.solicitud.show', $s))->assertSee('2:00 p. m. a 4:30 p. m.');
    }

    public function test_ausentes_por_mes_en_pantalla_pdf_y_excel(): void
    {
        $this->permiso($this->ana, 'aprobada', '2026-11-10', '2026-11-10');
        $this->permiso($this->pedro, 'pendiente_jefe', '2026-10-30', '2026-11-02', ['dias_habiles' => 2]);   // cruza el mes
        $this->permiso($this->ana, 'aprobada', '2026-12-02', '2026-12-02');

        $this->actingAs($this->th)->get(route('sgrh.permiso.tablero', ['ausentes_mes' => '2026-11']))->assertOk()
            ->assertSee('Con permiso en noviembre de 2026')->assertSee('01/11/2026 a 30/11/2026')
            ->assertSee('ausentes_mes=2026-11', false)->assertSee('Esta semana');
        $this->actingAs($this->th)->get(route('sgrh.permiso.tablero'))->assertOk()->assertSee('Con permiso esta semana');

        $resp = $this->actingAs($this->th)->get(route('sgrh.permiso.tablero.excel', ['ausentes_mes' => '2026-11']));
        $libro = \PhpOffice\PhpSpreadsheet\IOFactory::load($resp->baseResponse->getFile()->getPathname());
        $this->assertCount(3, $libro->getSheetByName('Ausentes 2026-11')->toArray());   // encabezado + 2 permisos de noviembre
        $this->actingAs($this->th)->get(route('sgrh.permiso.tablero.pdf', ['ausentes_mes' => '2026-11']))->assertOk()->assertHeader('content-type', 'application/pdf');

        \App\Models\Sgrh\VacacionSolicitud::create([
            'empleado_id' => $this->pedro->id, 'fecha_inicio' => '2026-11-17', 'fecha_fin' => '2026-11-20',
            'dias_habiles' => 4, 'tipo' => 'individual', 'estado' => 'aprobada',
        ]);
        $this->actingAs($this->usuario(['sgrh.vacacion.saldo.index']))->get(route('sgrh.vacacion.tablero', ['ausentes_mes' => '2026-11']))->assertOk()
            ->assertSee('De vacaciones en noviembre de 2026')->assertSee('17/11/2026 a 20/11/2026');

        $this->actingAs($this->th)->get(route('sgrh.permiso.tablero', ['ausentes_mes' => 'noviembre']))->assertSessionHasErrors('ausentes_mes');
    }

    public function test_exporta_tablero_a_excel_y_pdf_respetando_el_alcance(): void
    {
        $this->permiso($this->ana, 'aprobada', '2026-12-01', '2026-12-03', ['dias_habiles' => 3, 'remunerado' => true]);
        $this->permiso($this->pedro, 'pendiente_th', '2026-12-04', '2026-12-04');

        $resp = $this->actingAs($this->th)->get(route('sgrh.permiso.tablero.excel'));
        $resp->assertOk();
        $libro = \PhpOffice\PhpSpreadsheet\IOFactory::load($resp->baseResponse->getFile()->getPathname());
        $this->assertSame(['Resumen', 'Tendencia 12 meses', 'Por tipo', 'Áreas', 'Por persona', 'Ausentes semana', 'Detalle'], $libro->getSheetNames());
        $detalle = $libro->getSheetByName('Detalle')->toArray();
        $this->assertSame('Cédula', $detalle[0][1]);
        $this->assertCount(3, $detalle);                       // encabezado + 2 solicitudes
        $this->assertSame('900000000501', $detalle[1][1]);    // cédula como texto

        // La jefa solo exporta lo de su equipo y sin cédulas.
        $resp = $this->actingAs($this->uJulia)->get(route('sgrh.permiso.tablero.excel'));
        $detalle = \PhpOffice\PhpSpreadsheet\IOFactory::load($resp->baseResponse->getFile()->getPathname())->getSheetByName('Detalle')->toArray();
        $this->assertSame('Colaborador', $detalle[0][1]);
        $this->assertCount(2, $detalle);

        $pdf = $this->actingAs($this->th)->get(route('sgrh.permiso.tablero.pdf', ['estado' => 'aprobada']));
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('content-type'));

        $this->actingAs($this->usuario([]))->get(route('sgrh.permiso.tablero.excel'))->assertForbidden();
    }

    public function test_resumen_por_persona_por_area_y_por_mes(): void
    {
        $this->permiso($this->ana, 'aprobada', '2026-11-10', '2026-11-11', ['dias_habiles' => 2, 'remunerado' => true]);
        $this->permiso($this->ana, 'aprobada', '2026-12-01', '2026-12-03', ['dias_habiles' => 3, 'remunerado' => false]);
        $this->permiso($this->ana, 'pendiente_jefe', '2026-12-21', '2026-12-21');
        $this->permiso($this->pedro, 'rechazada', '2026-12-02', '2026-12-02');

        $svc = app(\App\Services\Sgrh\PermisoTableroService::class);

        // Un mes: sin columnas por mes; Ana con 2 solicitudes (1 aprobada, 1 pendiente) y 3 días.
        $p = $svc->porPersona(null, $svc->filtros(['mes' => '2026-12']));
        $this->assertSame([], $p['meses']);
        $ana = collect($p['filas'])->firstWhere('empleado_id', $this->ana->id);
        $this->assertSame([2, 1, 1, 0, 0, 1, 3.0], [$ana['solicitudes'], $ana['aprobadas'], $ana['pendientes'], $ana['rechazadas'], $ana['canceladas'], $ana['no_remunerados'], $ana['dias']]);
        $pedro = collect($p['filas'])->firstWhere('empleado_id', $this->pedro->id);
        $this->assertSame([1, 0], [$pedro['rechazadas'], $pedro['canceladas']]);

        // Varios meses: desglose por mes de los días aprobados.
        $p = $svc->porPersona(null, $svc->filtros(['desde' => '2026-11-01', 'hasta' => '2026-12-31']));
        $this->assertSame(['2026-11', '2026-12'], array_keys($p['meses']));
        $ana = collect($p['filas'])->firstWhere('empleado_id', $this->ana->id);
        $this->assertEquals([2.0, 3.0], [$ana['meses']['2026-11']['dias'], $ana['meses']['2026-12']['dias']]);

        // Filtro por colaborador y su alcance: la jefa no puede ver a Pedro aunque lo pida.
        $this->assertSame(1, $svc->kpis(null, $svc->filtros(['mes' => '2026-12', 'empleado' => $this->pedro->id]))['total']);
        $this->assertSame(0, $svc->kpis($svc->alcance($this->uJulia), $svc->filtros(['mes' => '2026-12', 'empleado' => $this->pedro->id]))['total']);
        $this->assertArrayHasKey($this->ana->id, $svc->colaboradores($svc->alcance($this->uJulia)));
        $this->assertArrayNotHasKey($this->pedro->id, $svc->colaboradores($svc->alcance($this->uJulia)));

        // Pantalla, resumen PDF (por área y por persona) y Excel con la hoja por persona.
        $this->actingAs($this->th)->get(route('sgrh.permiso.tablero', ['mes' => '2026-12']))->assertOk()
            ->assertSee('Resumen por persona')->assertSee('Resumen PDF');
        $pdf = $this->actingAs($this->th)->get(route('sgrh.permiso.tablero.pdf', ['mes' => '2026-12', 'resumen' => 1]));
        $pdf->assertOk();
        $this->assertStringContainsString('resumen-permisos-2026-12-01-a-2026-12-31.pdf', $pdf->headers->get('content-disposition'));
        $pdf = $this->actingAs($this->th)->get(route('sgrh.permiso.tablero.pdf', ['desde' => '2026-11-01', 'hasta' => '2026-12-31', 'empleado' => $this->ana->id, 'resumen' => 1]));
        $pdf->assertOk();
        $resp = $this->actingAs($this->th)->get(route('sgrh.permiso.tablero.excel', ['desde' => '2026-11-01', 'hasta' => '2026-12-31']));
        $hoja = \PhpOffice\PhpSpreadsheet\IOFactory::load($resp->baseResponse->getFile()->getPathname())->getSheetByName('Por persona')->toArray();
        $this->assertSame(['Área', 'Colaborador'], array_slice($hoja[0], 0, 2));
        $this->assertCount(10 + 4, $hoja[0]);                 // 10 columnas + días y horas de nov y dic
        $this->assertSame(['Rechazadas', 'Canceladas'], array_slice($hoja[0], 5, 2));
        $this->assertStringStartsWith('Días Nov', $hoja[0][10]);
    }

    public function test_el_tablero_refleja_de_inmediato_un_rechazo_de_talento_humano(): void
    {
        $s = $this->permiso($this->pedro, 'pendiente_th', '2026-12-22', '2026-12-22');
        $svc = app(\App\Services\Sgrh\PermisoTableroService::class);
        $f = $svc->filtros(['mes' => '2026-12']);
        $antes = $svc->resumen(null, $f)['kpis'];   // queda en caché

        $this->travel(1)->seconds();
        $this->actingAs($this->th)->put(route('sgrh.permiso.solicitud.rechazar', $s), ['motivo_rechazo' => 'Soporte inválido'])->assertSessionHas('success');

        $despues = $svc->resumen(null, $f)['kpis'];   // sin «Actualizar»: la caché ya no sirve
        $this->assertSame($antes['pendiente_th'] - 1, $despues['pendiente_th']);
        $this->assertSame($antes['rechazadas'] + 1, $despues['rechazadas']);
    }

    public function test_alerta_de_permisos_por_resolver_en_la_barra(): void
    {
        $this->permiso($this->ana, 'pendiente_jefe', '2026-12-21', '2026-12-21');
        $dePedro = $this->permiso($this->pedro, 'pendiente_th', '2026-12-22', '2026-12-22');
        $this->permiso($this->ana, 'aprobada', '2026-12-01', '2026-12-01');

        // Jefa: solo la de su equipo en su paso; acceso directo a esa solicitud.
        $j = $this->actingAs($this->uJulia)->getJson(route('sgrh.permiso.alertas'))->assertOk();
        $this->assertSame(1, $j->json('pendientes_count'));
        $this->assertSame('Pendiente del jefe', $j->json('pendientes.0.estado'));
        $this->assertNotNull($j->json('unica_url'));

        // Talento Humano (con correo): lo que espera su paso.
        $t = $this->actingAs($this->th)->getJson(route('sgrh.permiso.alertas'))->assertOk();
        $this->assertSame(1, $t->json('pendientes_count'));
        $this->assertStringContainsString('estado=pendiente_th', $t->json('bandeja_url'));
        $this->assertSame([$dePedro->id], $t->json('ids'));
        $this->assertSame($dePedro->id, $t->json('pendientes.0.id'));

        // Cada solicitud nueva que entra al paso de TH aparece en los ids (el navegador vuelve a avisar).
        $otra = $this->permiso($this->ana, 'pendiente_th', '2026-12-23', '2026-12-23');
        $t = $this->actingAs($this->th)->getJson(route('sgrh.permiso.alertas'))->assertOk();
        $this->assertSame([$dePedro->id, $otra->id], $t->json('ids'));
        $this->assertSame(2, $t->json('pendientes_count'));
        $otra->delete();

        // Admin con bandeja pero sin correo, y colaborador: sin alerta.
        $this->assertSame(0, $this->actingAs($this->adminTh)->getJson(route('sgrh.permiso.alertas'))->json('pendientes_count'));
        $this->assertSame(0, $this->actingAs($this->uPedro)->getJson(route('sgrh.permiso.alertas'))->json('pendientes_count'));

        // El ícono solo aparece en la barra de quien resuelve.
        $this->actingAs($this->uJulia)->get(route('sgrh.permiso.solicitud.mis'))->assertOk()->assertSee('alertaPermisosComponent', false);
        $this->actingAs($this->th)->get(route('sgrh.permiso.solicitud.bandeja'))->assertOk()
            ->assertSee('alertaPermisosComponent', false)->assertSee('pulso-atencion-permisos', false)->assertSee('permisos_alerta_ids_', false)
            ->assertSee('permisosMenuLista', false)->assertSee('Ver todos los pendientes');
        $this->actingAs($this->uPedro)->get(route('sgrh.permiso.solicitud.mis'))->assertOk()->assertDontSee('alertaPermisosComponent', false);
    }

    // ---------------------------------------------------------------- Tablero de vacaciones

    private function vacacion(Empleado $e, string $estado, string $ini, string $fin, float $dias, array $extra = []): \App\Models\Sgrh\VacacionSolicitud
    {
        return \App\Models\Sgrh\VacacionSolicitud::create($extra + [
            'empleado_id' => $e->id, 'fecha_inicio' => $ini, 'fecha_fin' => $fin,
            'dias_habiles' => $dias, 'tipo' => 'individual', 'estado' => $estado,
        ]);
    }

    public function test_tablero_de_vacaciones_cuenta_segun_quien_mira_y_no_mezcla_permisos(): void
    {
        $otra = Area::create(['nombre' => 'ÁREA VAC PRUEBA PERMISOS', 'activo' => true]);
        Cargo::where('nombre', 'Suelto Prueba Permisos')->update(['sgrh_area_id' => $otra->id]);

        $this->vacacion($this->ana, 'aprobada', '2026-03-02', '2026-03-13', 10);
        $this->vacacion($this->ana, 'aprobada', '2026-12-14', '2026-12-18', 5, ['es_adelantada' => true]);
        $this->vacacion($this->ana, 'pendiente', '2027-01-11', '2027-01-15', 5);          // fuera del año
        $this->vacacion($this->pedro, 'aprobada', '2026-12-24', '2027-01-05', 7, ['tipo' => 'colectiva_obligatoria']);
        $this->vacacion($this->pedro, 'rechazada', '2026-06-01', '2026-06-05', 5);
        $this->permiso($this->ana, 'aprobada', '2026-12-01', '2026-12-03', ['dias_habiles' => 3]);   // no debe contar

        $svc = app(\App\Services\Sgrh\VacacionTableroService::class);
        $f = $svc->filtros([]);   // año en curso
        $this->assertSame(['2026-01-01', '2026-12-31'], [$f['desde'], $f['hasta']]);

        $k = $svc->kpis(null, $f);
        $this->assertSame([4, 1, 3, 1, 22.0, 7.0, 1, 2], [$k['total'], $k['pendientes'], $k['aprobadas'], $k['rechazadas'], $k['dias'], $k['dias_colectivas'], $k['adelantadas'], $k['personas']]);

        $areas = collect($svc->rankingAreas(null, $f))->keyBy('area');
        $this->assertEquals(15.0, $areas['ÁREA PRUEBA PERMISOS']['dias']);
        $this->assertEquals(7.0, $areas['ÁREA VAC PRUEBA PERMISOS']['dias']);

        $tipos = collect($svc->porTipo(null, $f))->keyBy('nombre');
        $this->assertEquals(10.0, $tipos['Individual']['dias']);
        $this->assertEquals(5.0, $tipos['Individual adelantada']['dias']);
        $this->assertEquals(7.0, $tipos['Colectiva']['dias']);

        $this->assertSame(1, $svc->kpis(null, $svc->filtros(['tipo' => 'colectiva_obligatoria']))['total']);

        // De vacaciones esta semana (14 al 20/12): Ana, hoy.
        $filas = $svc->ausentes(null, null)['filas'];
        $this->assertCount(1, $filas);
        $this->assertTrue($filas[0]['hoy']);
        $this->assertSame('19/12/2026', $filas[0]['regresa']);

        // Alcance: RRHH (saldo.index) todo; la jefa, ella y Ana; Pedro, solo lo suyo.
        $rrhh = $this->usuario(['sgrh.vacacion.saldo.index']);
        $this->assertNull($svc->alcance($rrhh));
        $julia = $this->usuario(['sgrh.vacacion.solicitud.index'], 'otra.' . $this->julia->correo_corporativo);
        $this->julia->update(['correo_corporativo' => $julia->email]);
        $this->assertEqualsCanonicalizing([$this->ana->id, $this->julia->id], $svc->alcance($julia));
        $this->assertSame([$this->pedro->id], $svc->alcance($this->uPedro));

        // Pantalla, PDF y Excel.
        $this->actingAs($rrhh)->get(route('sgrh.vacacion.tablero'))->assertOk()->assertSee('Tablero de vacaciones')->assertSee('graficaTendencia', false)->assertSee('data-no-loading download', false);
        $this->actingAs($rrhh)->get(route('sgrh.vacacion.tablero.pdf'))->assertOk()->assertHeader('content-type', 'application/pdf');
        $resp = $this->actingAs($rrhh)->get(route('sgrh.vacacion.tablero.excel'));
        $libro = \PhpOffice\PhpSpreadsheet\IOFactory::load($resp->baseResponse->getFile()->getPathname());
        $this->assertSame(['Resumen', 'Tendencia 12 meses', 'Por tipo', 'Áreas', 'De vacaciones semana', 'Detalle'], $libro->getSheetNames());
        $detalle = $libro->getSheetByName('Detalle')->toArray();
        $this->assertSame('Cédula', $detalle[0][1]);
        $this->assertCount(5, $detalle);   // encabezado + 4 del año

        $this->actingAs($this->usuario([]))->get(route('sgrh.vacacion.tablero'))->assertForbidden();
    }
}
