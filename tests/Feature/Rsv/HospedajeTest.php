<?php

namespace Tests\Feature\Rsv;

use App\Models\Rsv\CatalogoInmueble;
use App\Models\Rsv\Estadia;
use App\Models\Rsv\HistorialEstado;
use App\Models\Rsv\InmuebleHospedador;
use App\Models\Rsv\Reserva;
use App\Models\Rsv\ReservaHuesped;
use App\Models\Rsv\Status;
use App\Models\Rsv\TransaccionFinanciera;
use App\Models\User;
use App\Services\Rsv\Hospedaje\ReservaEstadoService;
use App\Services\Rsv\Hospedaje\TransicionNoPermitida;
use App\Services\Rsv\RsvAcceso;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Módulo Hospedador: alcance por inmueble, pagos solo lectura, transiciones por rol, ingreso y
 * salida. Pasa por los middlewares reales (auth + rsv.autorizacion) y por ReservaPolicy.
 */
class HospedajeTest extends TestCase
{
    use DatabaseTransactions;

    private ReservaEstadoService $est;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();
        $this->est = app(ReservaEstadoService::class);
        foreach (['Pendiente' => false, 'Confirmada' => false, 'Hospedado / En Curso' => false, 'Completada' => false,
                  'Cancelada' => true, 'Incumplida' => true] as $nombre => $libera) {
            if (!ReservaEstadoService::claveDeNombre($nombre) || !Status::whereRaw('LOWER(name) = ?', [mb_strtolower($nombre)])->exists()) {
                Status::create(['name' => $nombre, 'color_hex' => '#64748b', 'libera_fechas' => $libera]);
            }
        }
        Status::olvidarCache();
        foreach ([RsvAcceso::HOSPEDAJE_OPERAR, RsvAcceso::HOSPEDAJE_AUTORIZAR, RsvAcceso::PAGOS_VALIDAR] as $p) {
            Permission::findOrCreate($p, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function inmueble(): CatalogoInmueble
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            return CatalogoInmueble::create(['name' => 'TEST Apto ' . uniqid(), 'city' => 'Test', 'ubicacion' => 'x',
                'active' => true, 'capacidad_maxima' => 4, 'tipo_inmueble_id' => 999999]);
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    /** Otorga el permiso como en producción: rol (role_has_permissions) asignado vía la tabla actions. */
    private function dar(User $u, string $permiso): void
    {
        $rol = \Spatie\Permission\Models\Role::findOrCreate('test.' . $permiso, 'web');
        $rol->givePermissionTo($permiso);
        $u->roles()->syncWithoutDetaching([$rol->id]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $u->unsetRelation('roles')->unsetRelation('permissions');
    }

    private function hospedador(CatalogoInmueble ...$inmuebles): User
    {
        $u = User::factory()->create();
        $this->dar($u, RsvAcceso::HOSPEDAJE_OPERAR);
        foreach ($inmuebles as $i) {
            InmuebleHospedador::create(['id_rsv_catalogo_inmueble' => $i->id, 'id_user' => $u->id, 'desde' => today()->subDay()]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        return $u;
    }

    private function reserva(CatalogoInmueble $inm, string $estado, int $llegaEnDias = 0, int $noches = 3): Reserva
    {
        $asociado = User::factory()->create(['nid' => '123456' . random_int(100, 999)]);
        $r = Reserva::create([
            'codigo_reserva' => 'RSV-TEST-' . uniqid(),
            'id_rsv_catalogo_inmueble' => $inm->id,
            'id_user' => $asociado->id,
            'id_rsv_statuses' => $this->est->idEstado($estado),
            'fecha_inicio' => today()->addDays($llegaEnDias)->setTime(15, 0),
            'fecha_fin' => today()->addDays($llegaEnDias + $noches)->setTime(12, 0),
            'monto_total' => 600000,
        ]);
        ReservaHuesped::create(['id_rsv_reservas' => $r->id, 'id_user_registrador' => $asociado->id, 'nombre' => 'Titular',
            'apellidos' => 'Test', 'tipo_documento' => 'CC', 'numero_documento' => $asociado->nid, 'es_titular' => true]);
        return $r->fresh(['user', 'status']);
    }

    private function clave(Reserva $r): ?string
    {
        return $this->est->clave($r->fresh('status'));
    }

    // ── Alcance por inmueble ──────────────────────────────────────────────────

    public function test_hospedador_no_ve_ni_opera_reservas_de_otro_inmueble(): void
    {
        $mio = $this->inmueble();
        $otro = $this->inmueble();
        $h = $this->hospedador($mio);
        $ajena = $this->reserva($otro, ReservaEstadoService::CONFIRMADA);
        $propia = $this->reserva($mio, ReservaEstadoService::CONFIRMADA);

        $this->actingAs($h)->get(route('rsv.hospedaje.show', $ajena))->assertForbidden();
        $this->actingAs($h)->post(route('rsv.hospedaje.ingreso', $ajena), ['documento' => $ajena->user->nid])->assertForbidden();
        $this->actingAs($h)->post(route('rsv.hospedaje.nota', $ajena), ['nota' => 'x'])->assertForbidden();
        $this->assertSame(ReservaEstadoService::CONFIRMADA, $this->clave($ajena));

        $this->actingAs($h)->get(route('rsv.hospedaje.show', $propia))->assertOk();
        $this->actingAs($h)->get(route('rsv.hospedaje.index'))->assertOk()
            ->assertSee($propia->codigo_reserva)->assertDontSee($ajena->codigo_reserva);
    }

    public function test_hospedador_retirado_pierde_el_acceso(): void
    {
        $inm = $this->inmueble();
        $h = $this->hospedador($inm);
        $r = $this->reserva($inm, ReservaEstadoService::CONFIRMADA);
        InmuebleHospedador::where('id_user', $h->id)->update(['hasta' => today()]);

        $this->actingAs($h)->get(route('rsv.hospedaje.show', $r))->assertForbidden();
    }

    public function test_usuario_sin_rol_no_entra_al_modulo(): void
    {
        $this->actingAs(User::factory()->create())->get(route('rsv.hospedaje.index'))->assertForbidden();
    }

    // ── Pagos: solo lectura ───────────────────────────────────────────────────

    public function test_hospedador_no_puede_confirmar_ni_rechazar_pagos(): void
    {
        $inm = $this->inmueble();
        $h = $this->hospedador($inm);
        $r = $this->reserva($inm, ReservaEstadoService::PENDIENTE);
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        $tx = TransaccionFinanciera::create(['id_rsv_reservas' => $r->id, 'monto' => 600000, 'moneda' => 'COP',
            'id_rsv_pasarela' => 999999, 'metodo_pago' => 'Transferencia', 'estado_pago' => 'Pendiente',
            'soporte_pago' => 'soportes_pagos/test.png']);
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        foreach (['confirmar', 'rechazar'] as $accion) {
            $this->actingAs($h)->postJson(route('rsv.transacciones.verificar', $tx->id), ['accion' => $accion, 'observacion' => 'x'])
                ->assertForbidden();
        }
        $this->assertSame('Pendiente', $tx->fresh()->estado_pago);
        $this->assertSame(ReservaEstadoService::PENDIENTE, $this->clave($r));
    }

    // ── Ingreso ───────────────────────────────────────────────────────────────

    public function test_ingreso_solo_desde_confirmada(): void
    {
        $inm = $this->inmueble();
        $h = $this->hospedador($inm);
        $pend = $this->reserva($inm, ReservaEstadoService::PENDIENTE);

        $this->actingAs($h)->post(route('rsv.hospedaje.ingreso', $pend), ['documento' => $pend->user->nid])
            ->assertSessionHas('error');
        $this->assertSame(ReservaEstadoService::PENDIENTE, $this->clave($pend));
        $this->assertNull(Estadia::where('id_rsv_reservas', $pend->id)->first());

        $conf = $this->reserva($inm, ReservaEstadoService::CONFIRMADA, 0, 3);
        $this->actingAs($h)->post(route('rsv.hospedaje.ingreso', $conf), [
            'documento' => $conf->user->nid, 'checklist' => ['llaves' => ['entregado' => 1, 'cantidad' => 1]], 'observacion' => 'Todo en orden',
        ])->assertSessionHas('success');

        $this->assertSame(ReservaEstadoService::HOSPEDADO, $this->clave($conf));
        $estadia = Estadia::where('id_rsv_reservas', $conf->id)->firstOrFail();
        $this->assertNotNull($estadia->ingreso_at);
        $this->assertTrue($estadia->checklist_entrega['llaves']['entregado']);
        $this->assertSame('hospedador', HistorialEstado::where('id_rsv_reservas', $conf->id)->latest('id')->value('rol'));
        // Las fechas reservadas no se tocan
        $this->assertEquals($conf->fecha_inicio, $conf->fresh()->fecha_inicio);
    }

    public function test_ingreso_rechaza_documento_que_no_es_del_titular(): void
    {
        $inm = $this->inmueble();
        $h = $this->hospedador($inm);
        $r = $this->reserva($inm, ReservaEstadoService::CONFIRMADA);

        $this->actingAs($h)->post(route('rsv.hospedaje.ingreso', $r), ['documento' => '1'])->assertSessionHas('error');
        $this->assertSame(ReservaEstadoService::CONFIRMADA, $this->clave($r));
    }

    public function test_llegada_anticipada_se_permite_con_alerta_o_exige_autorizacion_segun_config(): void
    {
        $inm = $this->inmueble();
        $h = $this->hospedador($inm);

        $r = $this->reserva($inm, ReservaEstadoService::CONFIRMADA, 2, 3);
        config(['rsv.hospedaje.anticipado_requiere_autorizacion' => true]);
        $this->actingAs($h)->post(route('rsv.hospedaje.ingreso', $r), ['documento' => $r->user->nid])->assertSessionHas('error');
        $this->assertSame(ReservaEstadoService::CONFIRMADA, $this->clave($r));

        config(['rsv.hospedaje.anticipado_requiere_autorizacion' => false]);
        $this->actingAs($h)->post(route('rsv.hospedaje.ingreso', $r), ['documento' => $r->user->nid])->assertSessionHas('success');
        $this->assertSame(ReservaEstadoService::HOSPEDADO, $this->clave($r));
        $this->assertTrue(Estadia::where('id_rsv_reservas', $r->id)->value('ingreso_anticipado'));
    }

    public function test_admin_autoriza_ingreso_excepcional_con_justificacion(): void
    {
        $inm = $this->inmueble();
        $admin = User::factory()->create();
        $this->dar($admin, RsvAcceso::HOSPEDAJE_AUTORIZAR);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $r = $this->reserva($inm, ReservaEstadoService::PENDIENTE);

        $this->actingAs($admin)->post(route('rsv.hospedaje.ingreso', $r), ['documento' => $r->user->nid, 'excepcional' => 1])
            ->assertSessionHasErrors('justificacion');
        $this->actingAs($admin)->post(route('rsv.hospedaje.ingreso', $r), [
            'documento' => $r->user->nid, 'excepcional' => 1, 'justificacion' => 'Pago verificado por teléfono con tesorería',
        ])->assertSessionHas('success');

        $this->assertSame(ReservaEstadoService::HOSPEDADO, $this->clave($r));
        $this->assertTrue(Estadia::where('id_rsv_reservas', $r->id)->value('ingreso_excepcional'));
    }

    // ── Salida e incumplida ───────────────────────────────────────────────────

    public function test_salida_solo_desde_hospedado_y_con_observacion(): void
    {
        $inm = $this->inmueble();
        $h = $this->hospedador($inm);

        $conf = $this->reserva($inm, ReservaEstadoService::CONFIRMADA);
        $this->actingAs($h)->post(route('rsv.hospedaje.salida', $conf), ['observacion' => 'x'])->assertSessionHas('error');
        $this->assertSame(ReservaEstadoService::CONFIRMADA, $this->clave($conf));

        $hosp = $this->reserva($inm, ReservaEstadoService::HOSPEDADO, -2, 2);
        $this->actingAs($h)->post(route('rsv.hospedaje.salida', $hosp), [])->assertSessionHasErrors('observacion');
        $this->assertSame(ReservaEstadoService::HOSPEDADO, $this->clave($hosp));

        $this->actingAs($h)->post(route('rsv.hospedaje.salida', $hosp), [
            'observacion' => 'Entregó llaves, todo bien', 'hay_danos' => 1, 'danos_descripcion' => 'Vaso roto', 'danos_valor' => 15000,
        ])->assertSessionHas('success');
        $this->assertSame(ReservaEstadoService::COMPLETADA, $this->clave($hosp));
        $this->assertSame('por_limpiar', $inm->fresh()->estado_operativo);
        $this->assertDatabaseHas('rsv_novedades', ['id_rsv_reservas' => $hosp->id, 'tipo' => 'dano', 'origen' => 'hospedador']);
    }

    public function test_incumplida_exige_observacion_y_solo_desde_confirmada(): void
    {
        $inm = $this->inmueble();
        $h = $this->hospedador($inm);
        $r = $this->reserva($inm, ReservaEstadoService::CONFIRMADA, -1, 3);

        $this->actingAs($h)->post(route('rsv.hospedaje.incumplida', $r), [])->assertSessionHasErrors('observacion');
        $this->assertSame(ReservaEstadoService::CONFIRMADA, $this->clave($r));

        $futura = $this->reserva($inm, ReservaEstadoService::CONFIRMADA, 3, 2);
        $this->actingAs($h)->post(route('rsv.hospedaje.incumplida', $futura), ['observacion' => 'No llegó'])->assertSessionHas('error');
        $this->assertSame(ReservaEstadoService::CONFIRMADA, $this->clave($futura));

        $this->actingAs($h)->post(route('rsv.hospedaje.incumplida', $r), ['observacion' => 'No llegó ni contestó'])->assertSessionHas('success');
        $this->assertSame(ReservaEstadoService::INCUMPLIDA, $this->clave($r));

        $hosp = $this->reserva($inm, ReservaEstadoService::HOSPEDADO, -1, 3);
        $this->actingAs($h)->post(route('rsv.hospedaje.incumplida', $hosp), ['observacion' => 'x'])->assertSessionHas('error');
        $this->assertSame(ReservaEstadoService::HOSPEDADO, $this->clave($hosp));
    }

    // ── Transiciones por rol (servicio central) ───────────────────────────────

    public function test_transiciones_no_permitidas_para_el_hospedador_fallan(): void
    {
        $inm = $this->inmueble();
        $h = $this->hospedador($inm);
        $prohibidas = [
            [ReservaEstadoService::PENDIENTE, ReservaEstadoService::CONFIRMADA],   // pago: Contabilidad
            [ReservaEstadoService::CONFIRMADA, ReservaEstadoService::CANCELADA],   // administración
            [ReservaEstadoService::PENDIENTE, ReservaEstadoService::HOSPEDADO],    // solo excepcional (admin)
            [ReservaEstadoService::COMPLETADA, ReservaEstadoService::HOSPEDADO],
        ];
        foreach ($prohibidas as [$desde, $hacia]) {
            $this->assertFalse($this->est->permitida('hospedador', $desde, $hacia), "$desde → $hacia");
            $r = $this->reserva($inm, $desde);
            try {
                DB::transaction(fn () => $this->est->transicionar($r, $hacia, $h, 'hospedador', 'prueba'));
                $this->fail("Debió fallar $desde → $hacia");
            } catch (TransicionNoPermitida $e) {
                $this->assertStringContainsString('No se puede pasar', $e->getMessage());
            }
            $this->assertSame($desde, $this->clave($r));
        }
        $this->assertTrue($this->est->permitida('hospedador', ReservaEstadoService::CONFIRMADA, ReservaEstadoService::HOSPEDADO));
    }
    // ── Mejoras del formulario del hospedador ─────────────────────────────────

    public function test_incumplida_antes_de_la_hora_limite_falla(): void
    {
        $inm = $this->inmueble();
        $h = $this->hospedador($inm);
        config(['rsv.hospedaje.hora_limite_llegada' => '23:59']);
        $r = $this->reserva($inm, ReservaEstadoService::CONFIRMADA, 0, 3);   // llega hoy

        try {
            \Illuminate\Support\Carbon::setTestNow(today()->setTime(10, 0));
            $this->actingAs($h)->post(route('rsv.hospedaje.incumplida', $r), ['observacion' => 'No llegó'])
                ->assertSessionHas('error');
            $this->assertSame(ReservaEstadoService::CONFIRMADA, $this->clave($r));
            // La ficha muestra el botón deshabilitado con la hora desde la que se habilita
            $this->actingAs($h)->get(route('rsv.hospedaje.show', $r))->assertOk()
                ->assertSee('Disponible a partir de ' . today()->format('d/m/Y') . ' 23:59');

            \Illuminate\Support\Carbon::setTestNow(today()->setTime(23, 59, 30));
            $this->actingAs($h)->post(route('rsv.hospedaje.incumplida', $r), ['observacion' => 'No llegó ni contestó'])
                ->assertSessionHas('success');
            $this->assertSame(ReservaEstadoService::INCUMPLIDA, $this->clave($r));
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
    }

    public function test_verificacion_en_vivo_del_documento_no_expone_el_documento(): void
    {
        $inm = $this->inmueble();
        $h = $this->hospedador($inm);
        $r = $this->reserva($inm, ReservaEstadoService::CONFIRMADA);
        $nid = $r->user->nid;
        $conPuntos = number_format((int) $nid, 0, '', '.');

        $this->actingAs($h)->postJson(route('rsv.hospedaje.verificar-documento', $r), ['documento' => $conPuntos])
            ->assertOk()->assertExactJson(['coincide' => true]);
        $this->actingAs($h)->postJson(route('rsv.hospedaje.verificar-documento', $r), ['documento' => '999'])
            ->assertOk()->assertExactJson(['coincide' => false]);
        // La ficha no muestra el documento completo del titular
        $this->actingAs($h)->get(route('rsv.hospedaje.show', $r))->assertOk()->assertDontSee($nid);
        // Otro hospedador no puede consultar
        $otro = $this->hospedador($this->inmueble());
        $this->actingAs($otro)->postJson(route('rsv.hospedaje.verificar-documento', $r), ['documento' => $nid])->assertForbidden();
    }

    public function test_ingreso_con_documento_que_no_coincide_falla(): void
    {
        $inm = $this->inmueble();
        $h = $this->hospedador($inm);
        $r = $this->reserva($inm, ReservaEstadoService::CONFIRMADA);

        $this->actingAs($h)->post(route('rsv.hospedaje.ingreso', $r), ['documento' => $r->user->nid . '9'])
            ->assertSessionHas('error', 'El documento ingresado no coincide con el del asociado titular de la reserva.');
        $this->assertSame(ReservaEstadoService::CONFIRMADA, $this->clave($r));
        // Con separadores (puntos, espacios, guiones) sí coincide
        $doc = implode('-', str_split($r->user->nid, 3));
        $this->actingAs($h)->post(route('rsv.hospedaje.ingreso', $r), ['documento' => ' ' . $doc . ' '])->assertSessionHas('success');
    }

    public function test_ingreso_que_supera_la_capacidad_falla(): void
    {
        $inm = $this->inmueble();   // capacidad 4
        $h = $this->hospedador($inm);
        $r = $this->reserva($inm, ReservaEstadoService::CONFIRMADA);
        $nuevos = collect(range(1, 4))->map(fn ($i) => ['nombre' => "Acompañante $i", 'apellidos' => 'Prueba', 'parentesco' => 'Hijo/a'])->all();

        $this->actingAs($h)->post(route('rsv.hospedaje.ingreso', $r), ['documento' => $r->user->nid, 'nuevos' => $nuevos])
            ->assertSessionHas('error', 'Ingresan 5 personas y la capacidad del apartamento es 4.');
        $this->assertSame(ReservaEstadoService::CONFIRMADA, $this->clave($r));
        $this->assertSame(1, ReservaHuesped::where('id_rsv_reservas', $r->id)->count());

        // Fila agregada sin nombre: error de validación (no se ignora en silencio)
        $this->actingAs($h)->post(route('rsv.hospedaje.ingreso', $r), ['documento' => $r->user->nid, 'nuevos' => [['apellidos' => 'X']]])
            ->assertSessionHasErrors('nuevos.0.nombre');

        array_pop($nuevos);   // titular + 3 = 4: cabe
        $this->actingAs($h)->post(route('rsv.hospedaje.ingreso', $r), ['documento' => $r->user->nid, 'nuevos' => $nuevos])
            ->assertSessionHas('success');
        $this->assertSame(3, ReservaHuesped::where('id_rsv_reservas', $r->id)->where('agregado_en_ingreso', true)->count());
    }

    public function test_fecha_de_ingreso_futura_falla(): void
    {
        $inm = $this->inmueble();
        $h = $this->hospedador($inm);
        $r = $this->reserva($inm, ReservaEstadoService::CONFIRMADA);

        $this->actingAs($h)->post(route('rsv.hospedaje.ingreso', $r), [
            'documento' => $r->user->nid, 'ingreso_at' => now()->addHours(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('ingreso_at');
        $this->assertSame(ReservaEstadoService::CONFIRMADA, $this->clave($r));
    }

    public function test_checklist_guarda_cantidades_y_placa(): void
    {
        $inm = $this->inmueble();
        $h = $this->hospedador($inm);
        $r = $this->reserva($inm, ReservaEstadoService::CONFIRMADA);

        // Placa inválida o faltante → error de validación
        $this->actingAs($h)->post(route('rsv.hospedaje.ingreso', $r), ['documento' => $r->user->nid,
            'checklist' => ['parqueadero' => ['entregado' => 1, 'placa' => '12-ABC']]])->assertSessionHasErrors('checklist.parqueadero.placa');
        $this->actingAs($h)->post(route('rsv.hospedaje.ingreso', $r), ['documento' => $r->user->nid,
            'checklist' => ['parqueadero' => ['entregado' => 1]]])->assertSessionHasErrors('checklist.parqueadero.placa');
        $this->actingAs($h)->post(route('rsv.hospedaje.ingreso', $r), ['documento' => $r->user->nid,
            'checklist' => ['llaves' => ['entregado' => 1, 'cantidad' => 0]]])->assertSessionHasErrors('checklist.llaves.cantidad');

        $this->actingAs($h)->post(route('rsv.hospedaje.ingreso', $r), [
            'documento' => $r->user->nid,
            'checklist' => [
                'llaves'      => ['entregado' => 1, 'cantidad' => 2],
                'tarjetas'    => ['entregado' => 1, 'cantidad' => 1, 'numero' => 'T-778'],
                'controles'   => ['cantidad' => 3],                                  // no marcado: no se guarda detalle
                'parqueadero' => ['entregado' => 1, 'placa' => 'abc-12d', 'numero' => '12'],
            ],
        ])->assertSessionHas('success');

        $lista = Estadia::where('id_rsv_reservas', $r->id)->value('checklist_entrega');
        $lista = is_array($lista) ? $lista : json_decode($lista, true);
        $this->assertEquals(['entregado' => true, 'cantidad' => 2], $lista['llaves']);
        $this->assertEquals(['entregado' => true, 'cantidad' => 1, 'numero' => 'T-778'], $lista['tarjetas']);
        $this->assertEquals(['entregado' => false], $lista['controles']);
        $this->assertEquals(['entregado' => true, 'placa' => 'ABC12D', 'numero' => '12'], $lista['parqueadero']);
        $this->assertSame('Llaves ×2, Tarjetas de acceso ×1 (n.º T-778), Parqueadero / tarjeta de parqueo (placa ABC12D, n.º 12)',
            Estadia::describirChecklist($lista));
    }

    public function test_novedad_exige_tipo(): void
    {
        $inm = $this->inmueble();
        $h = $this->hospedador($inm);
        $r = $this->reserva($inm, ReservaEstadoService::HOSPEDADO);

        $this->actingAs($h)->post(route('rsv.hospedaje.novedad'), [
            'id_rsv_catalogo_inmueble' => $inm->id, 'id_rsv_reservas' => $r->id, 'descripcion' => 'Fuga en el baño',
        ])->assertSessionHasErrors('tipo');
    }

    public function test_chips_de_estado_parten_pendiente_segun_el_soporte_de_pago(): void
    {
        $inm = $this->inmueble();
        $h = $this->hospedador($inm);
        $sinSoporte = $this->reserva($inm, ReservaEstadoService::PENDIENTE, 2);
        $enValidacion = $this->reserva($inm, ReservaEstadoService::PENDIENTE, 3);
        $confirmada = $this->reserva($inm, ReservaEstadoService::CONFIRMADA, 4);
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            TransaccionFinanciera::create(['id_rsv_reservas' => $enValidacion->id, 'monto' => 300000, 'moneda' => 'COP',
                'id_rsv_pasarela' => 999999, 'metodo_pago' => 'Transferencia', 'referencia_externa' => 'REF-TEST',
                'estado_pago' => 'Pendiente', 'soporte_pago' => 'soportes_pagos/prueba.png']);
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
        $params = ['inmueble' => $inm->id, 'desde' => today()->toDateString(), 'hasta' => today()->addDays(10)->toDateString()];

        $res = $this->actingAs($h)->get(route('rsv.hospedaje.index', $params))->assertOk()
            ->assertSee('Pendiente subir pago')->assertSee('Pendiente validación pago');
        $chips = collect($res->viewData('chipsEstado'))->keyBy('clave');
        $this->assertSame(1, $chips['pendiente_subir']['cantidad']);
        $this->assertSame(1, $chips['pendiente_valida']['cantidad']);
        $this->assertSame(1, $chips['confirmada']['cantidad']);
        $this->assertFalse($chips->has('pendiente'));   // «(pago aprobado)» solo si hay alguna
        $this->assertSame(3, $res->viewData('totalSinEstado'));

        $ids = fn ($estado) => $this->actingAs($h)->get(route('rsv.hospedaje.index', $params + ['estado' => $estado]))
            ->viewData('reservas')->pluck('id')->all();
        $this->assertSame([$sinSoporte->id], $ids('pendiente_subir'));
        $this->assertSame([$enValidacion->id], $ids('pendiente_valida'));
        $this->assertSame([$confirmada->id], $ids('confirmada'));
    }

    public function test_admin_configura_el_hospedador_desde_la_propiedad_y_este_ve_su_apartamento_fijo(): void
    {
        $inm = $this->inmueble();
        $otro = $this->inmueble();
        $admin = User::factory()->create();
        $this->dar($admin, RsvAcceso::HOSPEDAJE_AUTORIZAR);
        $h = User::factory()->create();
        $this->dar($h, RsvAcceso::HOSPEDAJE_OPERAR);
        $r = $this->reserva($inm, ReservaEstadoService::CONFIRMADA, 1, 2);
        $this->reserva($otro, ReservaEstadoService::CONFIRMADA, 1, 2);

        // Bloque «Hospedador» de la tarjeta de la propiedad (catálogo)
        $html = view('rsv.admin.partials.inmuebles._hospedadores', [
            'prop' => $inm, 'hospAsignados' => collect(), 'hospCandidatos' => collect([$h]),
        ])->render();
        $this->assertStringContainsString('Sin asignar', $html);
        $this->assertStringContainsString(route('rsv.hospedaje.asignar'), $html);
        $this->assertStringContainsString('value="' . $inm->id . '"', $html);

        // Asignar desde la propiedad (mismo formulario)
        $this->actingAs($admin)->from('/rsv/admin')->post(route('rsv.hospedaje.asignar'), [
            'id_rsv_catalogo_inmueble' => $inm->id, 'id_user' => $h->id,
        ])->assertRedirect('/rsv/admin')->assertSessionHas('success', 'Hospedador asignado.');

        // El hospedador ve su apartamento fijo (sin selector) y solo sus reservas
        $res = $this->actingAs($h)->get(route('rsv.hospedaje.index', [
            'desde' => today()->toDateString(), 'hasta' => today()->addDays(5)->toDateString(),
        ]))->assertOk()->assertDontSee('id="sel-inmueble"', false);
        $this->assertSame($inm->id, $res->viewData('inmId'));
        $this->assertSame([$r->id], $res->viewData('reservas')->pluck('id')->all());

        // Un hospedador no puede asignarse inmuebles
        $this->actingAs($h)->post(route('rsv.hospedaje.asignar'), ['id_rsv_catalogo_inmueble' => $otro->id, 'id_user' => $h->id])
            ->assertForbidden();
    }

    public function test_selector_de_inmueble_acota_el_panel_y_se_recuerda(): void
    {
        $a = $this->inmueble();
        $b = $this->inmueble();
        $ajeno = $this->inmueble();
        $h = $this->hospedador($a, $b);
        $ra = $this->reserva($a, ReservaEstadoService::CONFIRMADA, 0, 2);   // llega hoy
        $rb = $this->reserva($b, ReservaEstadoService::CONFIRMADA, 1, 2);
        $this->reserva($ajeno, ReservaEstadoService::CONFIRMADA, 0, 2);
        $rango = ['desde' => today()->toDateString(), 'hasta' => today()->addDays(5)->toDateString()];
        $ids = fn ($res) => $res->viewData('reservas')->pluck('id')->sort()->values()->all();

        // Todos (sus dos inmuebles, nunca el ajeno)
        $res = $this->actingAs($h)->get(route('rsv.hospedaje.index', $rango + ['inmueble' => 0]))->assertOk();
        $this->assertSame(collect([$ra->id, $rb->id])->sort()->values()->all(), $ids($res));

        // Inmueble B: listado, tarjetas y conteos solo de B
        $res = $this->actingAs($h)->get(route('rsv.hospedaje.index', $rango + ['inmueble' => $b->id]))->assertOk();
        $this->assertSame([$rb->id], $ids($res));
        $this->assertSame(0, $res->viewData('resumen')['llegadas_hoy']);
        $this->assertSame(1, $res->viewData('totalSinEstado'));

        // Se recuerda al volver al panel sin parámetro
        $this->assertSame([$rb->id], $ids($this->actingAs($h)->get(route('rsv.hospedaje.index', $rango))));

        // Un inmueble no asignado no se puede seleccionar: vuelve a «todos los suyos»
        $res = $this->actingAs($h)->get(route('rsv.hospedaje.index', $rango + ['inmueble' => $ajeno->id]));
        $this->assertSame(0, $res->viewData('inmId'));
        $this->assertSame(collect([$ra->id, $rb->id])->sort()->values()->all(), $ids($res));
    }
}
