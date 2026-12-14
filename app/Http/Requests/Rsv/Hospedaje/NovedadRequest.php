<?php

namespace App\Http\Requests\Rsv\Hospedaje;

use App\Models\Rsv\Novedad;
use Illuminate\Foundation\Http\FormRequest;

/** Reporte de daño o mantenimiento de un apartamento (con o sin reserva). */
class NovedadRequest extends FormRequest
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
            'id_rsv_catalogo_inmueble' => 'required|integer|exists:rsv_catalogo_inmueble,id',
            'id_rsv_reservas'          => 'nullable|integer|exists:rsv_reservas,id',
            'tipo'                     => 'required|in:' . implode(',', array_keys(Novedad::TIPOS)),
            'descripcion'              => 'required|string|max:2000',
            'valor_estimado'           => 'nullable|numeric|min:0|max:999999999',
            'fotos'                    => 'nullable|array|max:' . (int) config('rsv.hospedaje.max_fotos', 10),
            'fotos.*'                  => "file|mimes:{$mimes}|max:{$kb}",
        ];
    }

    public function messages(): array
    {
        return [
            'tipo.required'   => 'Selecciona el tipo de novedad.',
            'fotos.max'       => 'Máximo :max fotos.',
            'fotos.*.mimes'   => 'Las fotos deben ser JPG, PNG, WEBP o HEIC.',
            'fotos.*.max'     => 'Cada foto puede pesar máximo 5 MB.',
        ];
    }
}
