<?php

namespace App\Http\Requests\Calidad;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Edición de metadatos (sin archivo; área y tipo no cambian porque forman el radicado). */
class ActualizarDocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Antes de validar: sin permiso responde 403 sin revelar errores de validación.
        // (El controlador vuelve a comprobarlo con Gate::authorize.)
        return (bool) $this->user()?->can('update', $this->route('documento'));
    }

    /**
     * Mismas reglas del registro, pero la serie y el estado ACTUALES del documento se aceptan
     * aunque se hayan desactivado en el catálogo (desactivar no obliga a cambiarlos al editar).
     */
    public function rules(): array
    {
        $doc = $this->route('documento');
        $activoOActual = fn (?int $actual) => fn ($q) => $q->where(fn ($w) => $w->where('activo', true)->orWhere('id', $actual ?? 0));

        return array_merge(RegistrarDocumentoRequest::reglasMetadatos(), [
            'serie_id'  => ['nullable', 'integer', Rule::exists('cal_series', 'id')->where($activoOActual($doc?->serie_id))],
            'estado_id' => ['required', 'integer', Rule::exists('cal_estados_documento', 'id')->where($activoOActual($doc?->estado_id))],
        ]);
    }

    /** Si cambia de carpeta, la nueva exige «editar» (el impacto en permisos lo confirma el servicio). */
    public function after(): array
    {
        return [function (Validator $v) {
            if ((int) $this->input('carpeta_id') !== (int) $this->route('documento')->carpeta_id) {
                RegistrarDocumentoRequest::validarCarpetaDestino($v, $this);
            }
        }];
    }

    public function messages(): array
    {
        return RegistrarDocumentoRequest::mensajes();
    }
}
