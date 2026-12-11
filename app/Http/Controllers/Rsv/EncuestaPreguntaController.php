<?php

namespace App\Http\Controllers\Rsv;

use App\Http\Controllers\Controller;
use App\Models\Rsv\EncuestaPregunta;
use App\Services\Rsv\EncuestaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Panel admin · Encuestas → Preguntas: crear, modificar y retirar preguntas del cuestionario.
 * Permiso: RsvAutorizacion (rsv.encuestas.* → escribir con rsv.encuestas.configurar).
 * El versionado (las respuestas ya dadas no cambian) lo resuelve EncuestaService.
 */
class EncuestaPreguntaController extends Controller
{
    public function __construct(private EncuestaService $encuestas)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $this->validar($request);
        $this->encuestas->agregarPregunta($datos);
        return response()->json(['ok' => true, 'message' => 'Pregunta agregada. Las encuestas nuevas y las pendientes ya la incluyen.']);
    }

    public function update(Request $request, EncuestaPregunta $pregunta): JsonResponse
    {
        $this->exigirVigente($pregunta);
        $datos = $this->validar($request, $pregunta);
        $conRespuestas = $pregunta->respuestas()->exists();
        $this->encuestas->modificarPregunta($pregunta, $datos);
        return response()->json(['ok' => true, 'message' => $conRespuestas
            ? 'Pregunta actualizada. Las encuestas ya respondidas conservan la versión anterior.'
            : 'Pregunta actualizada.']);
    }

    public function retirar(EncuestaPregunta $pregunta): JsonResponse
    {
        $this->exigirVigente($pregunta);
        if ($pregunta->aspecto === EncuestaPregunta::ASPECTO_GENERAL) {
            throw ValidationException::withMessages(['pregunta' =>
                'La calificación general no se puede retirar: de ella salen las reseñas y los promedios. Puedes editar su texto.']);
        }
        $this->encuestas->cerrarPregunta($pregunta);
        return response()->json(['ok' => true, 'message' => 'Pregunta retirada. Las respuestas ya dadas se conservan.']);
    }

    private function validar(Request $request, ?EncuestaPregunta $actual = null): array
    {
        $datos = $request->validate([
            'texto'       => ['required', 'string', 'min:3', 'max:255'],
            'tipo'        => ['required', Rule::in(EncuestaPregunta::TIPOS)],
            'aspecto'     => ['nullable', Rule::in(array_keys(EncuestaPregunta::aspectosNombre()))],
            'obligatoria' => ['nullable', 'boolean'],
            'detalle_si'  => ['nullable', 'boolean'],
            'orden'       => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'texto.required' => 'Escribe el texto de la pregunta.',
            'texto.min'      => 'El texto de la pregunta es muy corto.',
            'tipo.in'        => 'Tipo de respuesta no válido.',
            'aspecto.in'     => 'Aspecto no válido.',
        ]);

        $datos['aspecto']     = ($datos['aspecto'] ?? '') !== '' ? $datos['aspecto'] : null;
        $datos['obligatoria'] = (bool) ($datos['obligatoria'] ?? false);
        $datos['detalle_si']  = $datos['tipo'] === EncuestaPregunta::TIPO_SI_NO && (bool) ($datos['detalle_si'] ?? false);
        $datos['orden']       = (int) ($datos['orden'] ?? ((int) EncuestaPregunta::vigentes()->max('orden') + 10));

        $asp = $datos['aspecto'];
        if ($asp && isset(EncuestaPregunta::TIPO_DE_ASPECTO[$asp]) && EncuestaPregunta::TIPO_DE_ASPECTO[$asp] !== $datos['tipo']) {
            throw ValidationException::withMessages(['tipo' => 'El aspecto "' . EncuestaPregunta::aspectosNombre()[$asp]
                . '" requiere el tipo ' . EncuestaPregunta::TIPOS_NOMBRE[EncuestaPregunta::TIPO_DE_ASPECTO[$asp]] . '.']);
        }
        if ($asp && isset(EncuestaPregunta::ASPECTOS_CALIFICABLES[$asp]) && $datos['tipo'] !== EncuestaPregunta::TIPO_ESTRELLAS) {
            throw ValidationException::withMessages(['tipo' => 'Los aspectos calificables se responden con estrellas.']);
        }
        if ($asp) {
            $repetida = EncuestaPregunta::vigentes()->where('aspecto', $asp)
                ->when($actual, fn ($q) => $q->where('id', '!=', $actual->id))->exists();
            if ($repetida) {
                throw ValidationException::withMessages(['aspecto' => 'Ya hay una pregunta vigente con el aspecto "'
                    . EncuestaPregunta::aspectosNombre()[$asp] . '". Edítala o retírala primero.']);
            }
        }
        if ($actual && $actual->aspecto === EncuestaPregunta::ASPECTO_GENERAL && $asp !== EncuestaPregunta::ASPECTO_GENERAL) {
            throw ValidationException::withMessages(['aspecto' => 'La calificación general debe conservar su aspecto.']);
        }

        return $datos;
    }

    private function exigirVigente(EncuestaPregunta $pregunta): void
    {
        if ($pregunta->version_hasta !== null) {
            throw ValidationException::withMessages(['pregunta' => 'Esta pregunta ya fue retirada del cuestionario.']);
        }
    }
}
