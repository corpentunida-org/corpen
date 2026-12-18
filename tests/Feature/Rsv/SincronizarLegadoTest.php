<?php

namespace Tests\Feature\Rsv;

use App\Models\Rsv\Status;
use App\Models\User;
use App\Services\Rsv\Legado\SincronizadorLegado;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * rsv:sincronizar-legado: trae las reservas del módulo anterior a Rsv, se puede repetir sin
 * duplicar, refleja los cambios posteriores, respeta lo editado en Rsv y se puede revertir.
 */
class SincronizarLegadoTest extends TestCase
{
    use DatabaseTransactions;

    private int $resInmueble;
    private int $rsvInmueble;
    private array $resEstado = [];
    private User $asociado;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-17 10:00:00');
        DB::statement("SET time_zone = '+00:00'");

        foreach (['Pendiente' => false, 'Confirmada' => false, 'Completada' => false, 'Cancelada' => true] as $n => $libera) {
            if (!Status::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($n)])->exists()) {
                Status::create(['name' => $n, 'color_hex' => '#64748b', 'libera_fechas' => $libera]);
            }
        }
        Status::olvidarCache();
        foreach (['Reservada', 'Confirmada', 'Cerrada', 'Cancelada'] as $n) {
            $this->resEstado[$n] = (int) (DB::table('res_statuses')->where('name', $n)->value('id')
                ?? DB::table('res_statuses')->insertGetId(['name' => $n]));
        }
        if (!DB::table('rsv_pasarelas')->exists()) {
            DB::table('rsv_pasarelas')->insert(['nombre' => 'Banco Prueba', 'icono' => 'bi-bank', 'color' => '#000000']);
        }

        $tipo = DB::table('rsv_tipo_inmueble')->min('id') ?? DB::table('rsv_tipo_inmueble')->insertGetId(['nombre' => 'Apartamento']);
        $this->rsvInmueble = DB::table('rsv_catalogo_inmueble')->insertGetId([
            'name' => 'Pruebalandia', 'city' => 'Pruebalandia', 'ubicacion' => '-', 'active' => 1,
            'capacidad_maxima' => 6, 'total_resenas' => 0, 'tipo_inmueble_id' => $tipo,
        ]);
        $this->resInmueble = DB::table('res_inmuebles')->insertGetId(['name' => 'Apto Pruebalandia', 'active' => 1]);
        DB::table('rsv_tarifas_temporadas')->insert([
            'id_rsv_catalogo_inmueble' => $this->rsvInmueble, 'nombre_temporada' => '2027', 'fecha_inicio' => '2027-01-01',
            'fecha_fin' => '2027-12-31', 'precio_noche' => 0, 'precio_fin_semana' => 0, 'precio_minimo_reserva' => 260000, 'active' => 1,
        ]);

        $this->asociado = User::factory()->create();
        DB::table('MaeTerceros')->insert(['cod_ter' => '99887766', 'nom1' => 'ANA', 'nom2' => 'MARIA', 'apl1' => 'PRUEBA', 'apl2' => 'LEGADO']);
    }

    private function legado(array $extra = []): int
    {
        return DB::table('res_reservas')->insertGetId($extra + [
            'res_inmueble_id' => $this->resInmueble, 'res_status_id' => $this->resEstado['Confirmada'],
            'user_id' => $this->asociado->id, 'nid' => '99887766', 'fecha_solicitud' => '2026-12-01',
            'fecha_inicio' => '2027-03-10', 'fecha_fin' => '2027-03-14', 'celular' => '3000000000',
            'soporte_pago' => 'corpentunida/reservas/x/soporte.png', 'puntuacion_admin' => 0,
            'created_at' => '2026-12-01 09:00:00', 'updated_at' => '2026-12-01 09:00:00',
        ]);
    }

    private function sync(int $res, bool $aplicar = true, bool $realinear = false): array
    {
        return app(SincronizadorLegado::class)->correr($aplicar, $realinear, $res);
    }

    private function rsv(int $res): ?object
    {
        $id = DB::table('rsv_legado_vinculos')->where('tipo', 'reserva')->where('legacy_id', $res)->value('rsv_id');
        return $id ? DB::table('rsv_reservas')->find($id) : null;
    }

    private function estado(object $rsv): string
    {
        return mb_strtolower(DB::table('rsv_statuses')->where('id', $rsv->id_rsv_statuses)->value('name'));
    }

    public function test_simulacion_no_deja_nada(): void
    {
        $res = $this->legado();
        $r = $this->sync($res, false);
        $this->assertCount(1, $r['creadas']);
        $this->assertNull($this->rsv($res));
        $this->assertFalse(DB::table('rsv_reservas')->where('codigo_reserva', 'LEG-' . $res)->exists());
    }

    public function test_crea_la_reserva_completa_y_no_duplica_al_repetir(): void
    {
        $res = $this->legado();
        DB::table('res_reserva_evidencias')->insert(['res_reserva_id' => $res, 'description' => 'confirma llegada', 'user_id' => $this->asociado->id, 'created_at' => '2026-12-05 10:00:00']);

        $this->sync($res);
        $v = $this->rsv($res);
        $this->assertSame('LEG-' . $res, $v->codigo_reserva);
        $this->assertSame('confirmada', $this->estado($v));
        $this->assertSame('2027-03-10 00:00:00', $v->fecha_inicio);
        $this->assertSame('260000.00', $v->monto_total);
        $titular = DB::table('rsv_reserva_huespedes')->where('id_rsv_reservas', $v->id)->first();
        $this->assertSame(['ANA MARIA', 'PRUEBA LEGADO', '99887766'], [$titular->nombre, $titular->apellidos, $titular->numero_documento]);
        $tx = DB::table('rsv_transacciones_financieras')->where('id_rsv_reservas', $v->id)->first();
        $this->assertSame(['Aprobado', 'corpentunida/reservas/x/soporte.png'], [$tx->estado_pago, $tx->soporte_pago]);
        $this->assertSame(1, DB::table('rsv_historial_estados')->where('id_rsv_reservas', $v->id)->count());
        $this->assertSame(2, DB::table('rsv_reserva_notas')->where('id_rsv_reservas', $v->id)->count()); // evidencia + celular

        $r = $this->sync($res);
        $this->assertSame([0, 1, 0], [count($r['creadas']), $r['sin_cambios'], $r['notas']]);
        $this->assertSame(1, DB::table('rsv_reservas')->where('codigo_reserva', 'LEG-' . $res)->count());
        $this->assertSame(1, DB::table('rsv_transacciones_financieras')->where('id_rsv_reservas', $v->id)->count());
    }

    public function test_un_cambio_en_el_sistema_anterior_se_refleja_en_rsv(): void
    {
        $res = $this->legado();
        $this->sync($res);
        DB::table('res_reservas')->where('id', $res)->update(['res_status_id' => $this->resEstado['Cancelada'], 'fecha_inicio' => '2027-03-11']);

        $r = $this->sync($res);
        $v = $this->rsv($res);
        $this->assertCount(1, $r['actualizadas']);
        $this->assertSame('cancelada', $this->estado($v));
        $this->assertSame('2027-03-11 00:00:00', $v->fecha_inicio);
        // Un pago ya aprobado no se anula solo: la devolución la decide contabilidad.
        $this->assertSame('Aprobado', DB::table('rsv_transacciones_financieras')->where('id_rsv_reservas', $v->id)->value('estado_pago'));
        $this->assertSame(2, DB::table('rsv_historial_estados')->where('id_rsv_reservas', $v->id)->count());
    }

    public function test_si_queda_cancelada_su_encuesta_pendiente_se_vence(): void
    {
        $res = $this->legado(['fecha_inicio' => '2026-11-01', 'fecha_fin' => '2026-11-04']);
        $this->sync($res);
        $v = $this->rsv($res);
        $encuesta = DB::table('rsv_encuestas')->insertGetId(['id_rsv_reservas' => $v->id, 'id_user' => $this->asociado->id,
            'id_rsv_catalogo_inmueble' => $this->rsvInmueble, 'version' => 1, 'estado' => 'pendiente']);
        DB::table('res_reservas')->where('id', $res)->update(['res_status_id' => $this->resEstado['Cancelada']]);

        $this->sync($res);
        $this->assertSame('vencida', DB::table('rsv_encuestas')->find($encuesta)->estado);
    }

    public function test_cancelada_anula_pagos_sin_comprobante_y_respeta_los_que_tienen(): void
    {
        $res = $this->legado(['res_status_id' => $this->resEstado['Cancelada'], 'soporte_pago' => null]);
        $this->sync($res);
        $v = $this->rsv($res);
        $vacio = DB::table('rsv_transacciones_financieras')->insertGetId(['id_rsv_reservas' => $v->id, 'monto' => 1, 'moneda' => 'COP',
            'estado_pago' => '0', 'id_rsv_pasarela' => DB::table('rsv_pasarelas')->min('id'), 'metodo_pago' => '2']);
        $conSoporte = DB::table('rsv_transacciones_financieras')->insertGetId(['id_rsv_reservas' => $v->id, 'monto' => 1, 'moneda' => 'COP',
            'estado_pago' => '0', 'id_rsv_pasarela' => DB::table('rsv_pasarelas')->min('id'), 'metodo_pago' => '2', 'soporte_pago' => 'a/b.png']);

        $this->sync($res);
        $this->assertSame('Anulado', DB::table('rsv_transacciones_financieras')->find($vacio)->estado_pago);
        $this->assertSame('0', DB::table('rsv_transacciones_financieras')->find($conSoporte)->estado_pago);
    }

    public function test_no_pisa_lo_editado_en_rsv_salvo_con_realinear(): void
    {
        $res = $this->legado();
        $this->sync($res);
        $v = $this->rsv($res);
        DB::table('rsv_reservas')->where('id', $v->id)->update(['comentario_reserva' => 'editado en Rsv', 'updated_at' => '2026-12-17 12:00:00']);
        DB::table('res_reservas')->where('id', $res)->update(['fecha_fin' => '2027-03-15']);

        $r = $this->sync($res);
        $this->assertCount(1, $r['conflictos']);
        $this->assertSame('2027-03-14 00:00:00', $this->rsv($res)->fecha_fin);

        $this->sync($res, true, true);
        $this->assertSame('2027-03-15 00:00:00', $this->rsv($res)->fecha_fin);
    }

    public function test_reglas_de_estado(): void
    {
        $pasadaConSoporte = $this->legado(['res_status_id' => $this->resEstado['Reservada'], 'fecha_inicio' => '2026-10-01', 'fecha_fin' => '2026-10-04']);
        $pasadaSinSoporte = $this->legado(['res_status_id' => $this->resEstado['Reservada'], 'fecha_inicio' => '2026-10-01', 'fecha_fin' => '2026-10-04', 'soporte_pago' => null]);
        $futura = $this->legado(['res_status_id' => $this->resEstado['Reservada'], 'soporte_pago' => null]);
        $confirmadaPasada = $this->legado(['fecha_inicio' => '2026-11-01', 'fecha_fin' => '2026-11-04']);
        $eliminada = $this->legado(['deleted_at' => '2026-12-02 10:00:00']);

        foreach ([$pasadaConSoporte, $pasadaSinSoporte, $futura, $confirmadaPasada, $eliminada] as $id) {
            $this->sync($id);
        }
        $this->assertSame('completada', $this->estado($this->rsv($pasadaConSoporte)));
        $this->assertSame('cancelada', $this->estado($this->rsv($pasadaSinSoporte)));
        $this->assertSame('pendiente', $this->estado($this->rsv($futura)));
        $this->assertSame('completada', $this->estado($this->rsv($confirmadaPasada)));
        $this->assertSame('cancelada', $this->estado($this->rsv($eliminada)));
    }

    public function test_revertir_y_volver_a_sincronizar_reusa_la_misma_reserva(): void
    {
        $res = $this->legado();
        $reporte = $this->sync($res);
        $id = $this->rsv($res)->id;

        app(SincronizadorLegado::class)->revertir($reporte);
        $this->assertNotNull(DB::table('rsv_reservas')->find($id)->deleted_at);
        $this->assertNotNull(DB::table('rsv_transacciones_financieras')->where('id_rsv_reservas', $id)->value('deleted_at'));

        $this->sync($res);
        $this->assertNull(DB::table('rsv_reservas')->find($id)->deleted_at);
        $this->assertNull(DB::table('rsv_transacciones_financieras')->where('id_rsv_reservas', $id)->value('deleted_at'));
        $this->assertSame(1, DB::table('rsv_legado_vinculos')->where('tipo', 'reserva')->where('legacy_id', $res)->count());
    }

    public function test_borrar_pruebas_elimina_lo_que_solo_existe_en_rsv_y_se_puede_revertir(): void
    {
        $prueba = DB::table('rsv_reservas')->insertGetId([
            'codigo_reserva' => 'RSV-PRUEBA-' . uniqid(), 'id_rsv_catalogo_inmueble' => $this->rsvInmueble, 'id_user' => $this->asociado->id,
            'id_rsv_statuses' => DB::table('rsv_statuses')->where('name', 'Confirmada')->value('id'),
            'fecha_inicio' => '2027-05-01 00:00:00', 'fecha_fin' => '2027-05-03 00:00:00', 'monto_total' => 1,
        ]);
        $encuesta = DB::table('rsv_encuestas')->insertGetId(['id_rsv_reservas' => $prueba, 'id_user' => $this->asociado->id,
            'id_rsv_catalogo_inmueble' => $this->rsvInmueble, 'version' => 1, 'estado' => 'pendiente']);
        $res = $this->legado();

        $reporte = app(SincronizadorLegado::class)->correr(true, false, null, true);
        $this->assertNotNull(DB::table('rsv_reservas')->find($prueba)->deleted_at);
        $this->assertSame('vencida', DB::table('rsv_encuestas')->find($encuesta)->estado);
        $this->assertNull($this->rsv($res)->deleted_at); // lo del sistema anterior no se toca

        app(SincronizadorLegado::class)->revertir($reporte);
        $this->assertNull(DB::table('rsv_reservas')->find($prueba)->deleted_at);
        $this->assertSame('pendiente', DB::table('rsv_encuestas')->find($encuesta)->estado);
    }

    public function test_el_comando_simula_por_defecto(): void
    {
        $res = $this->legado();
        $this->artisan('rsv:sincronizar-legado', ['--reserva' => $res])->assertSuccessful();
        $this->assertNull($this->rsv($res));
    }
}
