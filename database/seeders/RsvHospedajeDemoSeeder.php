<?php

namespace Database\Seeders;

use App\Models\Rsv\CatalogoInmueble;
use App\Models\Rsv\InmuebleHospedador;
use App\Models\Rsv\Pasarela;
use App\Models\Rsv\Reserva;
use App\Models\Rsv\ReservaHuesped;
use App\Models\Rsv\TipoInmueble;
use App\Models\Rsv\TransaccionFinanciera;
use App\Models\User;
use App\Services\Rsv\Hospedaje\ReservaEstadoService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * DATOS DE EJEMPLO del módulo Hospedador — SOLO desarrollo / testing.
 *
 *   php artisan db:seed --class=RsvHospedajeDemoSeeder
 *
 * Crea (idempotente, todo con prefijo DEMO): 3 apartamentos, 3 hospedadores (uno por
 * apartamento), 1 funcionario de Contabilidad, 1 asociado y reservas en distintos estados
 * alrededor de hoy. NUNCA corre en producción: aborta si la base no es de desarrollo o testing.
 *
 * Credenciales de prueba (solo dev): correo *@demo-rsv.test · contraseña DemoRsv2026!
 */
class RsvHospedajeDemoSeeder extends Seeder
{
    private const BASES_PERMITIDAS = ['desarrolloappcorpen', 'testing'];
    private const CLAVE = 'DemoRsv2026!';

    public function run(): void
    {
        $base = DB::connection()->getDatabaseName();
        if (!in_array($base, self::BASES_PERMITIDAS, true) || app()->environment('production')) {
            throw new \RuntimeException("RsvHospedajeDemoSeeder solo corre en desarrollo/testing (base actual: {$base}).");
        }

        $this->call(RsvPermissionsSeeder::class);

        $usuario = fn (string $correo, string $nombre, string $nid) => User::firstOrCreate(
            ['email' => $correo],
            ['name' => $nombre, 'password' => Hash::make(self::CLAVE), 'nid' => $nid]
        );

        $tipo = TipoInmueble::query()->value('id');
        $apartamentos = collect(['DEMO Apto Cartagena', 'DEMO Apto Medellín', 'DEMO Apto Villa de Leyva'])
            ->map(fn ($n, $i) => CatalogoInmueble::firstOrCreate(['name' => $n], [
                'city' => explode(' ', $n, 3)[2], 'ubicacion' => 'Dirección de prueba', 'active' => true,
                'capacidad_maxima' => 4 + $i, 'tipo_inmueble_id' => $tipo,
            ]));

        $rolHosp = Role::findByName('rsv.hospedador', 'web');
        foreach ($apartamentos as $i => $apto) {
            $h = $usuario('hospedador' . ($i + 1) . '@demo-rsv.test', 'DEMO Hospedador ' . ($i + 1), '9000000' . ($i + 1));
            $h->roles()->syncWithoutDetaching([$rolHosp->id]);
            InmuebleHospedador::firstOrCreate(
                ['id_rsv_catalogo_inmueble' => $apto->id, 'id_user' => $h->id, 'hasta' => null],
                ['desde' => today()->subMonth()]
            );
        }

        $conta = $usuario('contabilidad@demo-rsv.test', 'DEMO Contabilidad', '90000010');
        $conta->roles()->syncWithoutDetaching([Role::findByName('rsv.contabilidad', 'web')->id]);
        // Hospedador de un apartamento real (Santa Marta) para probar con sus reservas reales (solo dev)
        $santaMarta = CatalogoInmueble::where('name', 'Santa Marta')->first();
        if ($santaMarta) {
            $hsm = $usuario('hospedadorsantamarta@demo-rsv.test', 'Hospedador Santa Marta', '90000030');
            $hsm->roles()->syncWithoutDetaching([$rolHosp->id]);
            InmuebleHospedador::firstOrCreate(
                ['id_rsv_catalogo_inmueble' => $santaMarta->id, 'id_user' => $hsm->id, 'hasta' => null],
                ['desde' => today()]
            );
        }

        // El menú lateral lee model_has_permissions (reflejo de los perfiles): se recalcula como en la Matriz.
        app(\App\Services\Admin\PermisosPorRolService::class)->sincronizarUsuarios(
            User::whereIn('email', ['hospedador1@demo-rsv.test', 'hospedador2@demo-rsv.test', 'hospedador3@demo-rsv.test',
                'hospedadorsantamarta@demo-rsv.test', 'contabilidad@demo-rsv.test'])->pluck('id')->all()
        );
        $asociado = $usuario('asociado@demo-rsv.test', 'DEMO Asociado Titular', '90000020');
        $asociado->forceFill(['telefono' => '3000000000'])->save();

        $est = app(ReservaEstadoService::class);
        $hoy = today();
        // [apartamento, código, estado, llega (días desde hoy), noches, ¿pago en validación?]
        $casos = [
            [0, 'DEMO-LLEGA-HOY',   ReservaEstadoService::CONFIRMADA, 0, 3, false],
            [0, 'DEMO-SIN-PAGO',    ReservaEstadoService::PENDIENTE, 2, 2, true],
            [1, 'DEMO-HOSPEDADO',   ReservaEstadoService::HOSPEDADO, -2, 2, false],
            [1, 'DEMO-NO-LLEGO',    ReservaEstadoService::CONFIRMADA, -1, 4, false],
            [2, 'DEMO-COMPLETADA',  ReservaEstadoService::COMPLETADA, -10, 3, false],
            [2, 'DEMO-PROXIMA',     ReservaEstadoService::CONFIRMADA, 5, 2, false],
        ];
        $pasarela = Pasarela::query()->value('id');

        foreach ($casos as [$a, $codigo, $estado, $dias, $noches, $validacion]) {
            $reserva = Reserva::firstOrCreate(['codigo_reserva' => $codigo], [
                'id_rsv_catalogo_inmueble' => $apartamentos[$a]->id,
                'id_user' => $asociado->id,
                'id_rsv_statuses' => $est->idEstado($estado),
                'fecha_inicio' => $hoy->copy()->addDays($dias)->setTime(15, 0),
                'fecha_fin' => $hoy->copy()->addDays($dias + $noches)->setTime(12, 0),
                'monto_total' => 200000 * $noches,
            ]);
            if (!$reserva->wasRecentlyCreated) {
                continue;
            }
            ReservaHuesped::create(['id_rsv_reservas' => $reserva->id, 'id_user_registrador' => $asociado->id,
                'nombre' => 'DEMO Asociado', 'apellidos' => 'Titular', 'tipo_documento' => 'CC',
                'numero_documento' => '90000020', 'es_titular' => true]);
            ReservaHuesped::create(['id_rsv_reservas' => $reserva->id, 'id_user_registrador' => $asociado->id,
                'nombre' => 'DEMO Acompañante', 'apellidos' => 'Uno', 'tipo_documento' => 'CC',
                'numero_documento' => '90000021', 'parentesco' => 'Cónyuge', 'es_titular' => false]);
            if ($pasarela) {
                TransaccionFinanciera::create([
                    'id_rsv_reservas' => $reserva->id, 'monto' => $reserva->monto_total, 'moneda' => 'COP',
                    'id_rsv_pasarela' => $pasarela, 'metodo_pago' => 'Transferencia', 'referencia_externa' => 'DEMO',
                    'estado_pago' => $validacion ? 'Pendiente' : 'Aprobado',
                    'soporte_pago' => 'soportes_pagos/demo.png',
                ]);
            }
        }

        $this->command?->info('Datos DEMO del módulo Hospedador listos en ' . $base . '. Contraseña: ' . self::CLAVE);
    }
}
