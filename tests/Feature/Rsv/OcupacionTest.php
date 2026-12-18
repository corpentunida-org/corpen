<?php

namespace Tests\Feature\Rsv;

use App\Models\Rsv\BloqueoCalendario;
use App\Models\Rsv\CatalogoInmueble;
use App\Models\Rsv\InmuebleHospedador;
use App\Models\Rsv\Propiedad;
use App\Models\Rsv\Reserva;
use App\Models\Rsv\Status;
use App\Models\Rsv\TransaccionFinanciera;
use App\Models\User;
use App\Services\Rsv\Ocupacion\OcupacionService;
use App\Services\Rsv\RsvAcceso;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** Informe de ocupación: noches por mes, estados, bloqueos, huéspedes, ingresos, año anterior y alcance. */
class OcupacionTest extends TestCase
{
    use DatabaseTransactions;

    private OcupacionService $s;
    private array $est = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->s = app(OcupacionService::class);
        foreach (['Pendiente' => false, 'Confirmada' => false, 'Completada' => false, 'Cancelada' => true, 'Incumplida' => true] as $n => $libera) {
            $s = Status::whereRaw('LOWER(name) = ?', [mb_strtolower($n)])->first()
                ?? Status::create(['name' => $n, 'color_hex' => '#64748b', 'libera_fechas' => $libera]);
            $s->update(['libera_fechas' => $libera]);
            $this->est[$n] = (int) $s->id;
        }
        Status::olvidarCache();
        foreach ([RsvAcceso::OCUPACION_VER, RsvAcceso::HOSPEDAJE_OPERAR, RsvAcceso::HOSPEDAJE_AUTORIZAR, RsvAcceso::PANEL] as $p) {
            Permission::findOrCreate($p, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function inmueble(bool $activo = true, ?int $propiedad = null, string $ciudad = 'Ciudad Test'): CatalogoInmueble
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            return CatalogoInmueble::create(['name' => 'TEST Apto ' . uniqid(), 'city' => $ciudad, 'ubicacion' => 'x', 'active' => $activo,
                'capacidad_maxima' => 4, 'tipo_inmueble_id' => 999999, 'id_rsv_propiedad' => $propiedad]);
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function reserva(CatalogoInmueble $inm, string $estado, string $llega, string $sale): Reserva
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            return Reserva::create([
                'codigo_reserva' => 'RSV-TEST-' . uniqid(), 'id_rsv_catalogo_inmueble' => $inm->id, 'id_user' => User::factory()->create()->id,
                'id_rsv_statuses' => $this->est[$estado], 'fecha_inicio' => $llega . ' 00:00:00', 'fecha_fin' => $sale . ' 00:00:00',
                'monto_total' => 400000, 'id_rsv_origen_reservas' => 999999,
            ]);
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function pago(Reserva $r, float $monto, string $estado): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            TransaccionFinanciera::create(['id_rsv_reservas' => $r->id, 'monto' => $monto, 'moneda' => 'COP', 'id_rsv_pasarela' => 999999,
                'metodo_pago' => 'Transferencia', 'estado_pago' => $estado]);
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function huesped(Reserva $r, ?bool $asistio, bool $titular = false): void
    {
        DB::table('rsv_reserva_huespedes')->insert(['id_rsv_reservas' => $r->id, 'id_user_registrador' => $r->id_user, 'nombre' => 'H',
            'apellidos' => 'T', 'tipo_documento' => 'CC', 'numero_documento' => (string) random_int(1000, 999999), 'es_titular' => $titular,
            'asistio' => $asistio, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function calcular(array $ids, string $desde, string $hasta, array $extra = [], bool $ingresos = true): array
    {
        return $this->s->construir(['desde' => $desde, 'hasta' => $hasta] + $extra, $ids, $ingresos);
    }

    private function dar(User $u, string $permiso): void
    {
        $rol = \Spatie\Permission\Models\Role::findOrCreate('test.' . $permiso, 'web');
        $rol->givePermissionTo($permiso);
        $u->roles()->syncWithoutDetaching([$rol->id]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $u->unsetRelation('roles')->unsetRelation('permissions');
    }

    public function test_reparte_noches_entre_meses_y_deja_aparte_las_canceladas(): void
    {
        $a = $this->inmueble();
        $this->reserva($a, 'Confirmada', '2026-07-30', '2026-08-03'); // 2 noches en julio, 2 en agosto
        $this->reserva($a, 'Cancelada', '2026-07-10', '2026-07-15');  // 5 noches liberadas

        $d = $this->calcular([$a->id], '2026-07-01', '2026-08-31')['actual'];

        $this->assertSame([2, 2], array_column($d['por_mes'], 'noches'));
        $this->assertSame([2, 2], array_column($d['por_inmueble_mes'][$a->id], 'noches'), 'mes a mes por apartamento');
        $this->assertSame([6.5, 6.5], array_column($d['por_inmueble_mes'][$a->id], 'pct'));
        $this->assertSame(4, $d['totales']['noches']);
        $this->assertSame(62, $d['totales']['disponibles']);
        $this->assertSame(6.5, $d['totales']['pct']);
        $this->assertSame(1, $d['totales']['reservas'], 'la reserva que cruza meses se cuenta una vez');
        $this->assertSame(1, $d['liberadas']['reservas']);
        $this->assertSame(5, $d['liberadas']['noches']);
        $cancel = collect($d['por_estado'])->firstWhere('id', $this->est['Cancelada']);
        $this->assertFalse($cancel['ocupa']);
        $this->assertSame(5, $cancel['noches']);
    }

    public function test_solo_cuenta_noches_dentro_del_rango(): void
    {
        $a = $this->inmueble();
        $this->reserva($a, 'Completada', '2026-07-28', '2026-08-05');
        $d = $this->calcular([$a->id], '2026-07-31', '2026-08-01')['actual']['totales'];
        $this->assertSame(2, $d['noches']);
        $this->assertSame(2, $d['disponibles']);
        $this->assertSame(100.0, $d['pct']);
        $this->assertSame(0, $d['llegadas'], 'llegó antes del rango');
    }

    public function test_pendiente_e_incumplida_son_estados_independientes(): void
    {
        $a = $this->inmueble();
        $this->reserva($a, 'Pendiente', '2026-07-01', '2026-07-03');
        $this->reserva($a, 'Incumplida', '2026-07-10', '2026-07-12');
        $d = $this->calcular([$a->id], '2026-07-01', '2026-07-31')['actual'];
        $porEst = collect($d['por_estado'])->keyBy('id');
        $this->assertSame(2, $porEst[$this->est['Pendiente']]['noches']);
        $this->assertSame(2, $porEst[$this->est['Incumplida']]['noches']);
        // Pendiente ocupa el calendario (libera_fechas = 0); Incumplida lo libera
        $this->assertSame(2, $d['totales']['noches']);

        // Filtro de estado: solo Incumplida → 0 noches de ocupación
        $f = $this->calcular([$a->id], '2026-07-01', '2026-07-31', ['estados' => [$this->est['Incumplida']]])['actual'];
        $this->assertSame(0, $f['totales']['noches']);
        $this->assertSame(1, $f['liberadas']['reservas']);
    }

    public function test_bloqueos_restan_noches_disponibles(): void
    {
        $a = $this->inmueble();
        BloqueoCalendario::create(['id_rsv_catalogo_inmueble' => $a->id, 'fecha_inicio' => '2026-07-20', 'fecha_fin' => '2026-07-25', 'motivo' => 'Mantenimiento']);
        BloqueoCalendario::create(['id_rsv_catalogo_inmueble' => $a->id, 'fecha_inicio' => '2026-07-22', 'fecha_fin' => '2026-07-26', 'motivo' => 'Cruzado']);
        $this->reserva($a, 'Confirmada', '2026-07-01', '2026-07-14');
        $t = $this->calcular([$a->id], '2026-07-01', '2026-07-31')['actual']['totales'];
        $this->assertSame(6, $t['bloqueadas'], 'días 20 a 25 sin contar dos veces el cruce');
        $this->assertSame(25, $t['disponibles']);
        $this->assertSame(52.0, $t['pct']);
    }

    public function test_inactivos_solo_si_se_piden(): void
    {
        $a = $this->inmueble();
        $b = $this->inmueble(false);
        $this->reserva($b, 'Completada', '2026-07-01', '2026-07-04');
        $sin = $this->calcular([$a->id, $b->id], '2026-07-01', '2026-07-31');
        $con = $this->calcular([$a->id, $b->id], '2026-07-01', '2026-07-31', ['inactivos' => true]);
        $this->assertSame([$a->id], array_column($sin['inmuebles'], 'id'));
        $this->assertSame(0, $sin['actual']['totales']['noches']);
        $this->assertCount(2, $con['inmuebles']);
        $this->assertSame(3, $con['actual']['totales']['noches']);
        $this->assertSame(62, $con['actual']['totales']['disponibles']);
    }

    public function test_huespedes_estancia_y_noches_huesped(): void
    {
        $a = $this->inmueble();
        $r1 = $this->reserva($a, 'Completada', '2026-07-01', '2026-07-05'); // 4 noches, 3 registrados sin marcar asistencia
        $this->huesped($r1, null, true);
        $this->huesped($r1, null);
        $this->huesped($r1, null);
        $r2 = $this->reserva($a, 'Completada', '2026-07-10', '2026-07-12'); // 2 noches, asistieron 2 de 3
        $this->huesped($r2, true, true);
        $this->huesped($r2, true);
        $this->huesped($r2, false);
        $this->reserva($a, 'Confirmada', '2026-07-20', '2026-07-23');       // 3 noches, sin huéspedes → el titular

        $t = $this->calcular([$a->id], '2026-07-01', '2026-07-31')['actual']['totales'];
        $this->assertSame(6, $t['huespedes']);
        $this->assertSame(3 * 4 + 2 * 2 + 1 * 3, $t['noches_huesped']);
        $this->assertSame(3, $t['llegadas']);
        $this->assertSame(3.0, $t['estancia']);
    }

    public function test_ingresos_confirmados_y_pendientes_repartidos_por_noches(): void
    {
        $a = $this->inmueble();
        $r = $this->reserva($a, 'Confirmada', '2026-07-30', '2026-08-03');
        $this->pago($r, 400000, 'Aprobado');
        $this->pago($r, 100000, 'Pendiente');
        $this->pago($r, 50000, 'Anulado');
        $d = $this->calcular([$a->id], '2026-07-01', '2026-08-31')['actual'];
        $this->assertEquals([200000, 200000], array_map('round', array_column($d['por_mes'], 'ingreso_confirmado')));
        $this->assertEquals([50000, 50000], array_map('round', array_column($d['por_mes'], 'ingreso_pendiente')));
        $this->assertEquals(100000, $d['totales']['adr']);

        // Sin ingresos (hospedador): no queda ningún valor en dinero
        $sin = $this->calcular([$a->id], '2026-07-01', '2026-08-31', [], false);
        $this->assertStringNotContainsString('ingreso_', json_encode($sin));
        $this->assertStringNotContainsString('"adr"', json_encode($sin));
    }

    public function test_comparativo_con_el_anio_anterior(): void
    {
        $a = $this->inmueble();
        $this->reserva($a, 'Completada', '2025-07-10', '2025-07-12');
        $this->reserva($a, 'Completada', '2026-07-10', '2026-07-14');
        $d = $this->calcular([$a->id], '2026-07-01', '2026-07-31');
        $this->assertSame(2, $d['anterior']['totales']['noches']);
        $this->assertSame(4, $d['actual']['totales']['noches']);
        $this->assertSame(100.0, $d['variacion']['noches']);
        $this->assertEquals(6.5, $d['variacion']['pct_puntos']);
    }

    public function test_propiedad_agrupa_apartamentos_y_filtra(): void
    {
        $p1 = Propiedad::resolver('Edificio Uno Test', 'Ciudad Test');
        $this->assertSame($p1, Propiedad::resolver('  edificio   uno TEST ', 'ciudad test'), 'no duplica por mayúsculas o espacios');
        $p2 = Propiedad::resolver('Edificio Dos Test', 'Ciudad Test');
        $a = $this->inmueble(true, $p1);
        $b = $this->inmueble(true, $p1);
        $c = $this->inmueble(true, $p2);
        $sinProp = $this->inmueble();

        $d = $this->calcular([$a->id, $b->id, $c->id, $sinProp->id], '2026-07-01', '2026-07-31')['actual'];
        $grupos = collect($d['por_grupo'])->keyBy('grupo');
        $this->assertSame(2, $grupos['p:' . $p1]['inmuebles']);
        $this->assertSame(1, $grupos['p:' . $p2]['inmuebles']);
        $this->assertSame(1, $grupos['c:Ciudad Test']['inmuebles']);

        $f = $this->calcular([$a->id, $b->id, $c->id, $sinProp->id], '2026-07-01', '2026-07-31', ['propiedades' => ['p:' . $p2]]);
        $this->assertSame([$c->id], array_column($f['inmuebles'], 'id'));
    }

    public function test_hospedador_ve_solo_sus_inmuebles_y_sin_ingresos(): void
    {
        $a = $this->inmueble();
        $b = $this->inmueble();
        $r = $this->reserva($a, 'Confirmada', '2026-07-01', '2026-07-03');
        $this->pago($r, 400000, 'Aprobado');
        $this->reserva($b, 'Confirmada', '2026-07-01', '2026-07-06');
        $u = User::factory()->create();
        $this->dar($u, RsvAcceso::HOSPEDAJE_OPERAR);
        InmuebleHospedador::create(['id_rsv_catalogo_inmueble' => $a->id, 'id_user' => $u->id, 'desde' => today()->subDay()]);

        $res = $this->actingAs($u)->get(route('rsv.ocupacion.index', ['desde' => '2026-07-01', 'hasta' => '2026-07-31']));
        $res->assertOk()->assertDontSee('Ingresos confirmados');
        $this->assertSame([$a->id], array_column($res->viewData('inmuebles'), 'id'));
        $this->assertFalse($res->viewData('con_ingresos'));
        $this->assertSame(2, $res->viewData('actual')['totales']['noches']);

        // Pedir un inmueble ajeno por la URL no muestra nada
        $ajeno = $this->actingAs($u)->get(route('rsv.ocupacion.index', ['desde' => '2026-07-01', 'hasta' => '2026-07-31', 'inmuebles' => [$b->id]]));
        $this->assertSame([], $ajeno->viewData('inmuebles'));

        $this->actingAs($u)->get(route('rsv.ocupacion.excel', ['desde' => '2026-07-01', 'hasta' => '2026-07-31']))->assertOk();
        $this->actingAs($u)->get(route('rsv.ocupacion.pdf', ['desde' => '2026-07-01', 'hasta' => '2026-07-31']))->assertOk();
    }

    public function test_administrador_ve_ingresos_y_exporta(): void
    {
        $a = $this->inmueble();
        $r = $this->reserva($a, 'Completada', '2026-07-01', '2026-07-03');
        $this->pago($r, 400000, 'Aprobado');
        $u = User::factory()->create();
        $this->dar($u, RsvAcceso::OCUPACION_VER);
        $q = ['desde' => '2026-07-01', 'hasta' => '2026-07-31', 'inmuebles' => [$a->id]];

        $res = $this->actingAs($u)->get(route('rsv.ocupacion.index', $q));
        $res->assertOk()->assertSee('Ingresos confirmados');
        $this->assertTrue($res->viewData('con_ingresos'));
        $this->assertEquals(400000, round($res->viewData('actual')['totales']['ingreso_confirmado']));

        $xls = $this->actingAs($u)->get(route('rsv.ocupacion.excel', $q));
        $xls->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $xls->headers->get('content-disposition'));
        $pdf = $this->actingAs($u)->get(route('rsv.ocupacion.pdf', $q));
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_sin_permiso_no_entra(): void
    {
        $this->actingAs(User::factory()->create())->get(route('rsv.ocupacion.index'))->assertForbidden();
    }
}
