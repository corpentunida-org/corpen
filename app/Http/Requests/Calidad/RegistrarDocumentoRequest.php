<?php

namespace App\Http\Requests\Calidad;

use App\Models\Calidad\Carpeta;
use App\Services\Calidad\CalidadAcceso;
use App\Services\Calidad\PdfInspector;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Formulario de registro documental (obligatorio al subir un PDF). El documento no se guarda
 * hasta que todo sea válido. ActualizarDocumentoRequest reutiliza estas reglas sin el archivo,
 * el área ni el tipo (que forman parte del radicado).
 */
class RegistrarDocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // middleware + validación de área abajo + DocumentoPolicy en el controlador
    }

    public function rules(): array
    {
        $maxKb = (int) config('documentos.tamano_maximo_mb', 20) * 1024;

        return array_merge([
            'archivo'             => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', "max:$maxKb"],
            'area_id'             => ['required', 'integer', Rule::exists('sgrh_areas', 'id')->where('activo', true)],
            'tipo_documental_id'  => ['required', 'integer', Rule::exists('cal_tipos_documentales', 'id')->where('activo', true)],
            'confirmar_duplicado' => ['nullable', 'boolean'],
        ], self::reglasMetadatos());
    }

    /** Reglas de los metadatos (compartidas con la edición). */
    public static function reglasMetadatos(): array
    {
        $hoy = now()->toDateString();

        return [
            'titulo'              => ['required', 'string', 'max:255'],
            'asunto'              => ['required', 'string', 'max:255'],
            'descripcion'         => ['nullable', 'string', 'max:5000'],
            'carpeta_id'          => ['required', 'integer', Rule::exists('cal_carpetas', 'id')->whereNull('deleted_at')],
            'confirmar_permisos'  => ['nullable', 'boolean'],
            'serie_id'            => ['nullable', 'integer', Rule::exists('cal_series', 'id')->where('activo', true)],
            'estado_id'           => ['required', 'integer', Rule::exists('cal_estados_documento', 'id')->where('activo', true)],
            'etiquetas'           => ['required', 'array', 'min:' . (int) config('documentos.minimo_etiquetas', 2)],
            'etiquetas.*'         => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'fecha_documento'     => ['required', 'date', "before_or_equal:$hoy"],
            'emisor'              => ['nullable', 'string', 'max:200'],
            'destinatario'        => ['nullable', 'string', 'max:200'],
            'tercero'             => ['nullable', 'string', 'max:200'],
            'referencia_externa'  => ['nullable', 'string', 'max:100'],
            'fecha_vencimiento'   => ['nullable', 'date', 'after_or_equal:fecha_documento'],
            'retencion_anios'     => ['nullable', 'integer', 'min:0', 'max:100'],
            'observaciones'       => ['nullable', 'string', 'max:2000'],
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

            $areaId = (int) $this->input('area_id');
            $user = $this->user();
            if ($areaId && !$v->errors()->has('area_id')
                && !CalidadAcceso::esAdministrador($user) && !CalidadAcceso::editaEnArea($user, $areaId)) {
                $v->errors()->add('area_id', 'Solo puedes registrar documentos a nombre de un área donde seas editor o responsable.');
            }
            self::validarCarpetaDestino($v, $this);
        }];
    }

    /** La carpeta destino exige «editar» en ella (el documento heredará sus permisos). */
    public static function validarCarpetaDestino(Validator $v, FormRequest $request): void
    {
        $carpeta = $request->filled('carpeta_id') && !$v->errors()->has('carpeta_id')
            ? Carpeta::find((int) $request->input('carpeta_id')) : null;
        if ($carpeta && !$request->user()->can('registrarEn', $carpeta)) {
            $v->errors()->add('carpeta_id', 'No tienes permiso de edición en la carpeta «' . $carpeta->nombre . '». Elige otra carpeta.');
        }
    }

    public function messages(): array
    {
        return self::mensajes() + [
            'archivo.required'   => 'Selecciona el archivo PDF.',
            'archivo.file'       => 'El archivo no se pudo subir. Intenta de nuevo.',
            'archivo.mimes'      => 'Solo se permiten archivos PDF.',
            'archivo.mimetypes'  => 'El contenido del archivo no es un PDF.',
            'archivo.max'        => 'El PDF supera el tamaño máximo de ' . config('documentos.tamano_maximo_mb', 20) . ' MB.',
            'archivo.uploaded'   => 'El archivo no se pudo subir (puede superar el límite del servidor).',
            'area_id.required'   => 'Selecciona el área propietaria.',
            'area_id.exists'     => 'El área seleccionada no existe o está inactiva.',
            'tipo_documental_id.required' => 'Selecciona el tipo documental.',
            'tipo_documental_id.exists'   => 'El tipo documental no existe o está inactivo.',
        ];
    }

    public static function mensajes(): array
    {
        $min = (int) config('documentos.minimo_etiquetas', 2);

        return [
            'titulo.required'             => 'Escribe el título del documento.',
            'titulo.max'                  => 'El título admite máximo 255 caracteres.',
            'asunto.required'             => 'Escribe el asunto.',
            'asunto.max'                  => 'El asunto admite máximo 255 caracteres.',
            'carpeta_id.required'         => 'Elige la carpeta: el documento heredará sus permisos.',
            'carpeta_id.exists'           => 'La carpeta no existe o fue eliminada.',
            'serie_id.exists'             => 'La serie documental no existe o está inactiva.',
            'estado_id.required'          => 'Selecciona el estado del documento.',
            'estado_id.exists'            => 'El estado no existe o está inactivo.',
            'etiquetas.required'          => "Agrega al menos $min palabras clave.",
            'etiquetas.min'               => "Agrega al menos $min palabras clave.",
            'etiquetas.*.max'             => 'Cada palabra clave admite máximo 60 caracteres.',
            'etiquetas.*.distinct'        => 'Hay palabras clave repetidas.',
            'fecha_documento.required'    => 'Indica la fecha del documento (fecha de emisión).',
            'fecha_documento.date'        => 'La fecha del documento no es válida.',
            'fecha_documento.before_or_equal' => 'La fecha del documento no puede ser futura.',
            'fecha_vencimiento.date'      => 'La fecha de vencimiento no es válida.',
            'fecha_vencimiento.after_or_equal' => 'La fecha de vencimiento no puede ser anterior a la fecha del documento.',
            'retencion_anios.integer'     => 'El tiempo de retención debe ser un número de años.',
            'retencion_anios.max'         => 'El tiempo de retención admite máximo 100 años.',
            'observaciones.max'           => 'Las observaciones admiten máximo 2000 caracteres.',
        ];
    }
}
