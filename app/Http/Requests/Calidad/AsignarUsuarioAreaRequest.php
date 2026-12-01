<?php

namespace App\Http\Requests\Calidad;

use App\Models\Calidad\AreaUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Asignar (o cambiar el rol de) un usuario en un área del módulo Calidad. */
class AsignarUsuarioAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // el middleware calidad.autorizacion ya exige calidad.areas.gestionar
    }

    public function rules(): array
    {
        return [
            'area_id' => ['required', 'integer', Rule::exists('sgrh_areas', 'id')],
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'rol'     => ['required', Rule::in(AreaUsuario::ROLES)],
        ];
    }

    public function messages(): array
    {
        return [
            'area_id.required' => 'Selecciona el área.',
            'area_id.exists'   => 'El área seleccionada no existe.',
            'user_id.required' => 'Selecciona el usuario.',
            'user_id.exists'   => 'El usuario seleccionado no existe.',
            'rol.required'     => 'Selecciona el rol dentro del área.',
            'rol.in'           => 'El rol debe ser consulta, editor o responsable.',
        ];
    }
}
