<?php

namespace App\Http\Requests\Calidad;

use App\Services\Calidad\CatalogoService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Crear o editar un elemento de un catálogo (tipos, series o estados). */
class GuardarCatalogoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // el middleware calidad.autorizacion exige calidad.catalogos.gestionar
    }

    public function rules(): array
    {
        $catalogo = (string) $this->route('catalogo');
        $id = $this->route('id');
        $unico = fn (string $tabla, string $campo) => Rule::unique($tabla, $campo)->ignore($id);

        return match ($catalogo) {
            'tipos' => [
                'nombre' => ['required', 'string', 'max:100', $unico('cal_tipos_documentales', 'nombre')],
                'codigo' => ['required', 'string', 'regex:/^[A-Za-z0-9]{2,10}$/', $unico('cal_tipos_documentales', 'codigo')],
                'activo' => ['nullable', 'boolean'],
            ],
            'series' => [
                'nombre'          => ['required', 'string', 'max:150'],
                'codigo'          => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9._-]+$/', $unico('cal_series', 'codigo')],
                // Solo una serie principal (sin padre) puede tener subseries, y nunca ella misma.
                'parent_id'       => ['nullable', 'integer', Rule::exists('cal_series', 'id')->whereNull('parent_id'), Rule::notIn([(int) $id])],
                'retencion_anios' => ['nullable', 'integer', 'min:0', 'max:100'],
                'corr_trd_id'     => ['nullable', 'integer', Rule::exists('corr_trd', 'id_trd')],
                'activo'          => ['nullable', 'boolean'],
            ],
            'estados' => array_filter([
                'nombre'     => ['required', 'string', 'max:60', $unico('cal_estados_documento', 'nombre')],
                // El código solo se fija al crear (es interno y no cambia).
                'codigo'     => $id ? null : ['required', 'string', 'regex:/^[a-z0-9_]{2,20}$/', $unico('cal_estados_documento', 'codigo')],
                'color'      => ['required', Rule::in(array_keys(CatalogoService::COLORES))],
                'es_vigente' => ['nullable', 'boolean'],
                'orden'      => ['nullable', 'integer', 'min:0', 'max:999'],
                'activo'     => ['nullable', 'boolean'],
            ]),
            default => abort(404),
        };
    }

    public function messages(): array
    {
        return [
            'nombre.required'     => 'Escribe el nombre.',
            'nombre.unique'       => 'Ya existe un elemento con ese nombre.',
            'nombre.max'          => 'El nombre es demasiado largo.',
            'codigo.required'     => 'Escribe el código.',
            'codigo.unique'       => 'Ese código ya está en uso.',
            'codigo.regex'        => match ((string) $this->route('catalogo')) {
                'tipos'   => 'El código del tipo debe tener de 2 a 10 letras o números, sin espacios (entra en el radicado).',
                'estados' => 'El código del estado debe tener de 2 a 20 letras minúsculas, números o guion bajo.',
                default   => 'El código solo admite letras, números, punto, guion y guion bajo.',
            },
            'parent_id.exists'    => 'La serie padre debe ser una serie principal (no una subserie).',
            'parent_id.not_in'    => 'Una serie no puede ser subserie de sí misma.',
            'retencion_anios.*'   => 'La retención debe ser un número de años entre 0 y 100.',
            'corr_trd_id.exists'  => 'La TRD seleccionada no existe.',
            'color.*'             => 'Selecciona un color válido.',
            'orden.*'             => 'El orden debe ser un número entre 0 y 999.',
        ];
    }

    /** Si la validación falla, vuelve a la pestaña del catálogo (la vista reabre el modal con old('_form')). */
    protected function getRedirectUrl(): string
    {
        return route('calidad.catalogos.index', ['catalogo' => $this->route('catalogo')]);
    }
}
