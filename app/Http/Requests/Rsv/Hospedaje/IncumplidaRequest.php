<?php

namespace App\Http\Requests\Rsv\Hospedaje;

use Illuminate\Foundation\Http\FormRequest;

/** Marcar «Incumplida» (el asociado no llegó). Observación obligatoria. */
class IncumplidaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['observacion' => 'required|string|max:2000'];
    }

    public function messages(): array
    {
        return ['observacion.required' => 'Indica la observación: por qué se marca como Incumplida.'];
    }
}
