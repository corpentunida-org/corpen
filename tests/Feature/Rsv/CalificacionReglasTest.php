<?php

namespace Tests\Feature\Rsv;

use App\Models\Rsv\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Calificación del asociado (pestaña «Calificar» / «Pagos y reseñas» → ReviewController@store):
 * estrellas opcionales; comentario obligatorio sin estrellas o con menos de 4; aspectos válidos.
 * Solo se prueba la validación (la reserva y la titularidad se cubren en el controlador).
 */
class CalificacionReglasTest extends TestCase
{
    use DatabaseTransactions;

    private function enviar(array $datos)
    {
        return $this->actingAs(User::factory()->create())
            ->postJson(route('rsv.reviews.store'), $datos + ['id_rsv_reservas' => 999999999, 'id_user' => 1]);
    }

    public function test_sin_estrellas_y_sin_comentario_exige_comentario(): void
    {
        $this->enviar([])->assertStatus(422)->assertJsonValidationErrors(['comentario'])
            ->assertJsonMissingValidationErrors(['calificacion']);
    }

    public function test_menos_de_cuatro_estrellas_exige_comentario(): void
    {
        foreach ([1, 2, 3] as $e) {
            $this->enviar(['calificacion' => $e])->assertStatus(422)->assertJsonValidationErrors(['comentario']);
        }
    }

    public function test_cuatro_o_cinco_estrellas_no_exigen_comentario(): void
    {
        foreach ([4, 5] as $e) {
            $this->enviar(['calificacion' => $e])->assertJsonMissingValidationErrors(['comentario', 'calificacion']);
        }
        // Si solo llega el radio «puntuacion» (sin el oculto), también se toma
        $this->enviar(['puntuacion' => 5])->assertJsonMissingValidationErrors(['comentario', 'calificacion']);
    }

    public function test_sin_estrellas_con_comentario_es_valido(): void
    {
        $this->enviar(['comentario' => 'Todo bien, pero el wifi falló'])
            ->assertJsonMissingValidationErrors(['comentario', 'calificacion']);
    }

    public function test_encuesta_completa_un_comentario(): void
    {
        $todas5 = array_fill_keys(array_keys(Review::ASPECTOS), 5);
        // Todo en 5: comentario opcional
        $this->enviar(['aspectos' => $todas5])->assertJsonMissingValidationErrors(['comentario', 'aspectos']);
        // Un solo aspecto con menos de 4: comentario obligatorio
        $this->enviar(['aspectos' => ['Limpieza' => 3] + $todas5])->assertStatus(422)->assertJsonValidationErrors(['comentario']);
        // Ningún aspecto con estrellas: comentario obligatorio
        $this->enviar(['aspectos' => ['General' => '', 'Inmueble' => '']])->assertStatus(422)->assertJsonValidationErrors(['comentario']);
    }

    public function test_aspectos_validos_y_soporte_ti_retirado(): void
    {
        $this->assertArrayNotHasKey('SoporteTI', Review::ASPECTOS);
        $this->enviar(['aspectos' => ['SoporteTI' => 5, 'General' => 5]])->assertStatus(422)->assertJsonValidationErrors(['aspectos']);
        $this->enviar(['calificacion' => 5, 'tipo_evaluacion' => 'general'])->assertJsonMissingValidationErrors(['aspectos']);
        $this->assertSame('Estadía general', (new Review(['tipo_evaluacion' => 'general']))->aspecto_nombre);
        $this->assertTrue((new Review(['tipo_evaluacion' => null]))->esGeneral());
    }
}
