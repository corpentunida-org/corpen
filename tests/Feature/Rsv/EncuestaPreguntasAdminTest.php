<?php

namespace Tests\Feature\Rsv;

use App\Http\Middleware\RsvAutorizacion;
use App\Models\Rsv\EncuestaPregunta;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Panel admin · Encuestas → Preguntas (EncuestaPreguntaController): versionado del cuestionario
 * y reglas de aspectos. El permiso (rsv.encuestas.configurar) se prueba aparte.
 */
class EncuestaPreguntasAdminTest extends TestCase
{
    use DatabaseTransactions;

    private function admin()
    {
        return $this->withoutMiddleware(RsvAutorizacion::class)->actingAs(User::factory()->create());
    }

    public function test_sin_permiso_no_puede_crear(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('rsv.encuestas.preguntas.store'), ['texto' => 'Algo', 'tipo' => 'texto'])
            ->assertForbidden();
    }

    public function test_crear_abre_version_nueva(): void
    {
        $antes = EncuestaPregunta::versionVigente();
        $this->admin()->postJson(route('rsv.encuestas.preguntas.store'), [
            'texto' => '¿Cómo te pareció el wifi?', 'tipo' => 'estrellas', 'obligatoria' => '0',
        ])->assertOk()->assertJson(['ok' => true]);

        $p = EncuestaPregunta::where('texto', '¿Cómo te pareció el wifi?')->firstOrFail();
        $this->assertSame($antes + 1, $p->version_desde);
        $this->assertNull($p->version_hasta);
        $this->assertFalse($p->obligatoria);
        $this->assertSame($antes + 1, EncuestaPregunta::versionVigente());
    }

    public function test_editar_con_respuestas_cierra_y_crea_copia(): void
    {
        $p = EncuestaPregunta::create(['texto' => 'Pregunta vieja', 'tipo' => 'texto', 'orden' => 900,
            'version_desde' => EncuestaPregunta::versionVigente()]);
        // Respuesta simulada: testing no tiene reservas/encuestas, así que se omiten las FK
        // solo para este insert (la transacción de la prueba lo deshace).
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            DB::table('rsv_encuesta_respuestas')->insert(['id_rsv_encuesta' => 999999999, 'id_rsv_encuesta_pregunta' => $p->id,
                'pregunta_texto' => $p->texto, 'valor_texto' => 'x', 'created_at' => now(), 'updated_at' => now()]);
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        $this->admin()->postJson(route('rsv.encuestas.preguntas.update', $p), ['texto' => 'Pregunta nueva', 'tipo' => 'texto', 'orden' => 900])
            ->assertOk();

        $this->assertNotNull($p->fresh()->version_hasta);
        $this->assertSame('Pregunta vieja', $p->fresh()->texto);
        $this->assertTrue(EncuestaPregunta::vigentes()->where('texto', 'Pregunta nueva')->exists());
    }

    public function test_editar_sin_respuestas_es_en_su_lugar(): void
    {
        $v = EncuestaPregunta::versionVigente();
        $p = EncuestaPregunta::create(['texto' => 'Sin respuestas', 'tipo' => 'texto', 'orden' => 901, 'version_desde' => $v]);
        $this->admin()->postJson(route('rsv.encuestas.preguntas.update', $p), ['texto' => 'Sin respuestas (editada)', 'tipo' => 'texto'])
            ->assertOk();
        $this->assertSame('Sin respuestas (editada)', $p->fresh()->texto);
        $this->assertNull($p->fresh()->version_hasta);
        $this->assertSame($v, EncuestaPregunta::versionVigente());
    }

    public function test_aspecto_con_tipo_fijo_y_unico(): void
    {
        // nps exige escala 0-10
        $this->admin()->postJson(route('rsv.encuestas.preguntas.store'), ['texto' => 'Recomendarías', 'tipo' => 'estrellas', 'aspecto' => 'nps'])
            ->assertStatus(422)->assertJsonValidationErrors(['tipo']);

        // general ya existe vigente → no se repite
        if (EncuestaPregunta::vigentes()->where('aspecto', 'general')->exists()) {
            $this->admin()->postJson(route('rsv.encuestas.preguntas.store'), ['texto' => 'Otra general', 'tipo' => 'estrellas', 'aspecto' => 'general'])
                ->assertStatus(422)->assertJsonValidationErrors(['aspecto']);
        }
    }

    public function test_retirar_y_general_no_se_retira(): void
    {
        $p = EncuestaPregunta::create(['texto' => 'Para retirar', 'tipo' => 'texto', 'orden' => 902,
            'version_desde' => EncuestaPregunta::versionVigente()]);
        $this->admin()->postJson(route('rsv.encuestas.preguntas.retirar', $p))->assertOk();
        $this->assertNotNull($p->fresh()->version_hasta);
        $this->assertFalse(EncuestaPregunta::vigentes()->whereKey($p->id)->exists());

        $g = EncuestaPregunta::vigentes()->where('aspecto', 'general')->first();
        if ($g) {
            $this->admin()->postJson(route('rsv.encuestas.preguntas.retirar', $g))->assertStatus(422);
            $this->assertNull($g->fresh()->version_hasta);
        }
    }
}
