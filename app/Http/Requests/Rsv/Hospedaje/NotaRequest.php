<?php

namespace App\Http\Requests\Rsv\Hospedaje;

use Illuminate\Foundation\Http\FormRequest;

class NotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['nota' => 'required|string|max:2000'];
    }
}
