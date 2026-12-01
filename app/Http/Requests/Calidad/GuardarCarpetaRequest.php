<?php

namespace App\Http\Requests\Calidad;

use App\Models\Calidad\Carpeta;
use App\Services\Calidad\CarpetaService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Crear o renombrar una carpeta (el nombre se sanea y se valida único en CarpetaService). */
class GuardarCarpetaRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Antes de validar (sin permiso: 403, no errores de validación). El controlador lo repite.
        $user = $this->user();
        if ($carpeta = $this->route('carpeta')) {
            return (bool) $user?->can('update', $carpeta);
        }
        $padre = $this->filled('parent_id') ? Carpeta::find($this->integer('parent_id')) : null;

        return $padre ? (bool) $user?->can('crearEn', $padre) : (bool) $user?->can('crearRaiz', Carpeta::class);
    }

    public function rules(): array
    {
        $esRaiz = $this->isMethod('post') && !$this->filled('parent_id');

        return [
            'nombre'    => ['required', 'string', 'max:' . CarpetaService::LARGO_MAXIMO],
            'parent_id' => ['nullable', 'integer', Rule::exists('cal_carpetas', 'id')->whereNull('deleted_at')],
            // Una carpeta raíz nace con permisos propios: el área dueña recibe «administrar».
            'area_id'   => [$esRaiz ? 'required' : 'nullable', 'integer', Rule::exists('sgrh_areas', 'id')->where('activo', true)],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required'  => 'Escribe el nombre de la carpeta.',
            'nombre.max'       => 'El nombre admite máximo ' . CarpetaService::LARGO_MAXIMO . ' caracteres.',
            'parent_id.exists' => 'La carpeta padre no existe o fue eliminada.',
            'area_id.required' => 'Elige el área dueña de la carpeta raíz: recibirá el permiso «Administrar».',
            'area_id.exists'   => 'El área no existe o está inactiva.',
        ];
    }
}
