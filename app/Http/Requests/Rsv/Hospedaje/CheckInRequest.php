<?php

namespace App\Http\Requests\Rsv\Hospedaje;

use App\Models\Rsv\Estadia;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Registro de ingreso (check-in). La autorización por inmueble la valida ReservaPolicy en el
 * controlador; documento del titular, capacidad y estado los valida CheckInService.
 */
class CheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** La placa se guarda sin espacios ni guiones y en mayúsculas: se normaliza antes de validar. */
    protected function prepareForValidation(): void
    {
        $checklist = $this->input('checklist');
        if (is_array($checklist) && isset($checklist['parqueadero']['placa'])) {
            $checklist['parqueadero']['placa'] = Estadia::normalizarPlaca($checklist['parqueadero']['placa']);
            $this->merge(['checklist' => $checklist]);
        }
    }

    public function rules(): array
    {
        $kb = (int) config('rsv.hospedaje.max_foto_kb', 5120);
        $mimes = (string) config('rsv.hospedaje.foto_mimes', 'jpg,jpeg,png,webp');
        return [
            'documento'                 => 'required|string|max:30',
            'ingreso_at'                => 'nullable|date|before_or_equal:now',
            'presentes'                 => 'nullable|array',
            'presentes.*'               => 'integer',
            'nuevos'                    => 'nullable|array|max:20',
            'nuevos.*.nombre'           => 'required|string|max:150',
            'nuevos.*.apellidos'        => 'nullable|string|max:150',
            'nuevos.*.tipo_documento'   => 'nullable|string|max:20',
            'nuevos.*.numero_documento' => 'nullable|string|max:50',
            'nuevos.*.parentesco'       => 'nullable|string|max:50',
            'checklist'                         => 'nullable|array',
            'checklist.*.entregado'             => 'nullable|boolean',
            'checklist.llaves.cantidad'         => 'nullable|required_if:checklist.llaves.entregado,1|integer|min:1|max:50',
            'checklist.tarjetas.cantidad'       => 'nullable|required_if:checklist.tarjetas.entregado,1|integer|min:1|max:50',
            'checklist.tarjetas.numero'         => 'nullable|string|max:60',
            'checklist.controles.cantidad'      => 'nullable|required_if:checklist.controles.entregado,1|integer|min:1|max:50',
            'checklist.parqueadero.placa'       => ['nullable', 'required_if:checklist.parqueadero.entregado,1', 'string', 'regex:' . Estadia::PLACA_REGEX],
            'checklist.parqueadero.numero'      => 'nullable|string|max:30',
            'observacion'               => 'nullable|string|max:2000',
            'fotos'                     => 'nullable|array|max:' . (int) config('rsv.hospedaje.max_fotos', 10),
            'fotos.*'                   => "file|mimes:{$mimes}|max:{$kb}",
            'excepcional'               => 'nullable|boolean',
            'justificacion'             => 'nullable|required_if:excepcional,1|string|max:2000',
        ];
    }

    public function messages(): array
    {
        $mb = round((int) config('rsv.hospedaje.max_foto_kb', 5120) / 1024);
        return [
            'documento.required'                    => 'Confirma el documento del asociado titular.',
            'ingreso_at.before_or_equal'            => 'La fecha y hora de ingreso no puede ser futura.',
            'nuevos.*.nombre.required'              => 'Escribe el nombre de cada acompañante agregado (o quita la fila).',
            'checklist.*.cantidad.required_if'      => 'Indica la cantidad entregada.',
            'checklist.*.cantidad.min'              => 'La cantidad debe ser al menos 1.',
            'checklist.parqueadero.placa.required_if' => 'Indica la placa del vehículo para el parqueadero.',
            'checklist.parqueadero.placa.regex'     => 'La placa no tiene un formato válido (p. ej. ABC123 o ABC12D).',
            'justificacion.required_if'             => 'El ingreso excepcional requiere una justificación.',
            'fotos.max'                             => 'Máximo :max fotos.',
            'fotos.*.mimes'                         => 'Las fotos deben ser JPG, PNG, WEBP o HEIC.',
            'fotos.*.max'                           => "Cada foto puede pesar máximo {$mb} MB.",
        ];
    }
}
