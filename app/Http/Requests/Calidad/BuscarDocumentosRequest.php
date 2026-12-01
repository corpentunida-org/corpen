<?php

namespace App\Http\Requests\Calidad;

use App\Models\Calidad\Documento;
use App\Services\Calidad\Busqueda\CriteriosBusqueda;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Búsqueda rápida y avanzada (GET). Todos los campos son opcionales. */
class BuscarDocumentosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // el middleware calidad.autorizacion exige calidad.acceder
    }

    /** El formulario envía las palabras clave como texto separado por comas («etiquetas_txt»). */
    protected function prepareForValidation(): void
    {
        if ($this->filled('etiquetas_txt') && !$this->has('etiquetas')) {
            $this->merge(['etiquetas' => array_values(array_filter(array_map('trim', explode(',', (string) $this->input('etiquetas_txt')))))]);
        }
    }

    public function rules(): array
    {
        return [
            'q'                  => ['nullable', 'string', 'max:200'],
            'area_id'            => ['nullable', 'integer'],
            'tipo_documental_id' => ['nullable', 'integer'],
            'serie_id'           => ['nullable', 'integer'],
            'estado_id'          => ['nullable', 'integer'],
            'fecha_desde'        => ['nullable', 'date'],
            'fecha_hasta'        => ['nullable', 'date', 'after_or_equal:fecha_desde'],
            'carga_desde'        => ['nullable', 'date'],
            'carga_hasta'        => ['nullable', 'date', 'after_or_equal:carga_desde'],
            'emisor'             => ['nullable', 'string', 'max:150'],
            'destinatario'       => ['nullable', 'string', 'max:150'],
            'tercero'            => ['nullable', 'string', 'max:150'],
            'etiquetas'          => ['nullable', 'array', 'max:10'],
            'etiquetas.*'        => ['string', 'max:60'],
            'subido_por'         => ['nullable', 'integer'],
            'carpeta_id'         => ['nullable', 'integer'],
            'subcarpetas'        => ['nullable', 'boolean'],
            'por_vencer'         => ['nullable', 'boolean'],
            'orden'              => ['nullable', Rule::in(array_keys(CriteriosBusqueda::ORDENES))],
            'page'               => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'q.max'                      => 'La búsqueda admite máximo 200 caracteres.',
            'fecha_hasta.after_or_equal' => 'La fecha final del documento debe ser igual o posterior a la inicial.',
            'carga_hasta.after_or_equal' => 'La fecha final de carga debe ser igual o posterior a la inicial.',
            '*.date'                     => 'Escribe una fecha válida.',
        ];
    }

    public function criterios(): CriteriosBusqueda
    {
        return CriteriosBusqueda::desde($this->validated());
    }
}
