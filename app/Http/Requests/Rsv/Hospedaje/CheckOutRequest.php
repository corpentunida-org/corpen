<?php

namespace App\Http\Requests\Rsv\Hospedaje;

use Illuminate\Foundation\Http\FormRequest;

/** Cierre de la estadía (check-out). Observación obligatoria. */
class CheckOutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $kb = (int) config('rsv.hospedaje.max_foto_kb', 5120);
        $mimes = (string) config('rsv.hospedaje.foto_mimes', 'jpg,jpeg,png,webp');
        return [
            'salida_at'          => 'nullable|date',
            'checklist'          => 'nullable|array',
            'estado_apartamento' => 'nullable|in:bueno,regular,con_novedad',
            'observacion'        => 'required|string|max:2000',
            'hay_danos'          => 'nullable|boolean',
            'danos_descripcion'  => 'nullable|required_if:hay_danos,1|string|max:2000',
            'danos_valor'        => 'nullable|numeric|min:0|max:999999999',
            'fotos_danos'        => 'nullable|array|max:' . (int) config('rsv.hospedaje.max_fotos', 10),
            'fotos_danos.*'      => "file|mimes:{$mimes}|max:{$kb}",
        ];
    }

    public function messages(): array
    {
        return [
            'observacion.required'          => 'La observación de cierre es obligatoria.',
            'danos_descripcion.required_if' => 'Describe las novedades o daños encontrados.',
        ];
    }
}
