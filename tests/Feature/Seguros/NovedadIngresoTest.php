<?php

namespace Tests\Feature\Seguros;

use App\Models\Seguros\SegNovedades;
use App\Models\Seguros\SegPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Seguros · Novedades → Ingreso: el rechazo del formulario PDF ya no es silencioso. */
class NovedadIngresoTest extends TestCase
{
    use DatabaseTransactions;

    private const CED = '900000000401';

    private function datos(array $extra = []): array
    {
        $plan = SegPlan::create(['name' => 'Plan prueba', 'valor' => 10000000, 'prima_aseguradora' => 30000, 'seg_convenio_id' => 20250001, 'vigente' => 1]);

        return array_merge([
            'tipoNovedad' => '2', 'asegurado' => self::CED, 'terapl1' => 'ynfante', 'terapl2' => 'infante',
            'ternom1' => 'yerinson', 'ternom2' => 'enrique', 'fechaNacimiento' => '1995-09-02', 'tergenero' => 'V',
            'tertelefono' => '3233035691', 'terdistrito' => '1', 'planid' => $plan->id, 'extra_prima' => 0,
            'estitular' => '1', 'valorpagaraseguradora' => 0, 'primacorpen' => 52000, 'observaciones' => 'ministro de musico',
        ], $extra);
    }

    public function test_pdf_de_mas_de_10_mb_no_guarda_y_vuelve_con_el_error_y_lo_digitado(): void
    {
        Storage::fake('s3');
        $this->actingAs(User::factory()->create())
            ->from(route('seguros.novedades.create'))
            ->post(route('seguros.novedades.store'), $this->datos([
                'formulario_nov' => UploadedFile::fake()->create('ingreso.pdf', 11 * 1024, 'application/pdf'),
            ]))
            ->assertRedirect(route('seguros.novedades.create'))
            ->assertSessionHasErrors(['formulario_nov' => 'El formulario no puede pesar más de 10 MB.'])
            ->assertSessionHasInput('tipoNovedad', '2')
            ->assertSessionHasInput('terapl1', 'ynfante');

        $this->assertFalse(SegNovedades::where('id_asegurado', self::CED)->exists());
        $this->assertFalse(DB::table('MaeTerceros')->where('cod_ter', self::CED)->exists());
    }

    public function test_pdf_de_3_mb_ahora_si_se_acepta(): void
    {
        Storage::fake('s3');
        $this->actingAs(User::factory()->create())
            ->post(route('seguros.novedades.store'), $this->datos([
                'formulario_nov' => UploadedFile::fake()->create('ingreso.pdf', 3 * 1024, 'application/pdf'),
            ]))
            ->assertRedirect(route('seguros.novedades.index'))
            ->assertSessionHas('success');

        $novedad = SegNovedades::where('id_asegurado', self::CED)->sole();
        $this->assertNotNull($novedad->formulario);
        Storage::disk('s3')->assertExists($novedad->formulario);
        $this->assertSame('YNFANTE INFANTE YERINSON ENRIQUE', DB::table('MaeTerceros')->where('cod_ter', self::CED)->value('nom_ter'));
    }
}
