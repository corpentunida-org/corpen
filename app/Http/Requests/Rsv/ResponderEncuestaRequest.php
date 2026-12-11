<?php

namespace App\Http\Requests\Rsv;

use App\Models\Rsv\EncuestaPregunta;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validación de la encuesta. Las reglas salen de las preguntas de la VERSIÓN de la encuesta
 * (no de las vigentes), así un cambio de preguntas no rompe una encuesta ya enviada.
 *
 * Campos: r[ID_PREGUNTA] (valor), detalle[ID_PREGUNTA] (texto cuando un sí/no "con detalle" es Sí),
 * fotos[] (daños, máx. 3 × 5 MB), comentario_publico (máx. 500), publicar_como (nombre|asociado).
 */
class ResponderEncuestaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('responder', $this->route('encuesta')) ?? false;
    }

    public function rules(): array
    {
        $rules = [
            'r'                  => ['array'],
            'detalle'            => ['array'],
            'fotos'              => ['nullable', 'array', 'max:' . (int) config('rsv.encuestas.max_fotos', 3)],
            'fotos.*'            => ['image', 'mimes:jpg,jpeg,png,webp', 'max:' . (int) config('rsv.encuestas.max_foto_kb', 5120)],
            'comentario_publico' => ['nullable', 'string', 'max:500'],
            'publicar_como'      => ['nullable', 'in:nombre,asociado'],
        ];

        foreach ($this->route('encuesta')->preguntas() as $p) {
            $req = $p->obligatoria ? 'required' : 'nullable';
            $campo = 'r.' . $p->id;
            $rules[$campo] = match ($p->tipo) {
                EncuestaPregunta::TIPO_ESTRELLAS => [$req, 'integer', 'between:1,5'],
                EncuestaPregunta::TIPO_ESCALA    => [$req, 'integer', 'between:0,10'],
                EncuestaPregunta::TIPO_SI_NO     => [$req, 'in:0,1'],
                default                          => [$req, 'string', 'max:2000'],
            };
            if ($p->tipo === EncuestaPregunta::TIPO_SI_NO && $p->detalle_si) {
                $rules['detalle.' . $p->id] = ['nullable', 'required_if:' . $campo . ',1', 'string', 'max:2000'];
            }
        }
        // Regla de la calificación: si algún aspecto queda con menos de 4 estrellas, «¿Qué deberíamos
        // mejorar?» (pregunta de texto con aspecto "mejora") pasa a ser obligatoria.
        $mejora = $this->route('encuesta')->preguntas()
            ->first(fn ($p) => $p->tipo === EncuestaPregunta::TIPO_TEXTO && $p->aspecto === 'mejora');
        if ($mejora && $this->algunaEstrellaBaja()) {
            $rules['r.' . $mejora->id] = ['required', 'string', 'max:2000'];
        }

        return $rules;
    }

    /** ¿Alguna pregunta de estrellas respondida con 1, 2 o 3? */
    private function algunaEstrellaBaja(): bool
    {
        $r = (array) $this->input('r', []);
        foreach ($this->route('encuesta')->preguntas() as $p) {
            if ($p->tipo === EncuestaPregunta::TIPO_ESTRELLAS && isset($r[$p->id]) && is_numeric($r[$p->id])
                && (int) $r[$p->id] >= 1 && (int) $r[$p->id] < 4) {
                return true;
            }
        }
        return false;
    }

    public function messages(): array
    {
        return [
            'r.*.required'          => 'Responde esta pregunta.',
            'r.*.between'           => 'Elige un valor válido.',
            'detalle.*.required_if' => 'Cuéntanos qué encontraste.',
            'fotos.max'             => 'Puedes adjuntar máximo :max fotos.',
            'fotos.*.image'         => 'Cada archivo debe ser una imagen.',
            'fotos.*.max'           => 'Cada foto puede pesar máximo 5 MB.',
            'comentario_publico.max' => 'El comentario público puede tener máximo 500 caracteres.',
        ];
    }
}
