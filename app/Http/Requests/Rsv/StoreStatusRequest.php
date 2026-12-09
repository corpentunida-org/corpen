<?php

namespace App\Http\Requests\Rsv;

use Illuminate\Foundation\Http\FormRequest;

class StoreStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'      => 'required|string|max:255|unique:rsv_statuses,name',
            'color_hex' => 'nullable|string|max:7',
            // Si sus reservas dejan libres las fechas del inmueble (regla única de disponibilidad)
            'libera_fechas' => 'sometimes|boolean',
        ];
    }
}
