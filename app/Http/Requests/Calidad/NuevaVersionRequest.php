<?php

namespace App\Http\Requests\Calidad;

use App\Services\Calidad\PdfInspector;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Subir una nueva versión del PDF de un documento existente. */
class NuevaVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Antes de validar: sin permiso responde 403 sin que el servidor llegue a analizar el PDF.
        // (El controlador vuelve a comprobarlo con Gate::authorize.)
        return (bool) $this->user()?->can('newVersion', $this->route('documento'));
    }

    public function rules(): array
    {
        $maxKb = (int) config('documentos.tamano_maximo_mb', 20) * 1024;

        return [
            'archivo' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', "max:$maxKb"],
            'nota'    => ['nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            $archivo = $this->file('archivo');
            if ($archivo && $archivo->isValid() && !$v->errors()->has('archivo')
                && !app(PdfInspector::class)->esPdf($archivo->getRealPath())) {
                $v->errors()->add('archivo', 'El archivo no es un PDF válido.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'archivo.required'  => 'Selecciona el nuevo PDF.',
            'archivo.mimes'     => 'Solo se permiten archivos PDF.',
            'archivo.mimetypes' => 'El contenido del archivo no es un PDF.',
            'archivo.max'       => 'El PDF supera el tamaño máximo de ' . config('documentos.tamano_maximo_mb', 20) . ' MB.',
            'nota.max'          => 'La nota admite máximo 255 caracteres.',
        ];
    }
}
