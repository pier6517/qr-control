<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $companyId = auth()->user()->company_id ?? $this->input('company_id');

        return [
            'company_id'  => ['sometimes', 'exists:companies,id'],
            'shift_id'    => ['nullable', 'exists:shifts,id'],
            'internal_id' => [
                'required', 'string', 'max:20',
                Rule::unique('employees')->where('company_id', $companyId),
            ],
            'dni'         => [
                'required', 'string', 'max:20',
                Rule::unique('employees')->where('company_id', $companyId),
            ],
            'full_name'   => ['required', 'string', 'max:150'],
            'area'        => ['nullable', 'string', 'max:80'],
            'position'    => ['nullable', 'string', 'max:100'],
            'email'       => ['nullable', 'email', 'max:150'],
            'phone'       => ['nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'internal_id.required' => 'El ID interno es obligatorio.',
            'internal_id.unique'   => 'Este ID interno ya existe en la empresa.',
            'dni.required'         => 'El DNI es obligatorio.',
            'dni.unique'           => 'Este DNI ya está registrado en la empresa.',
            'full_name.required'   => 'El nombre completo es obligatorio.',
        ];
    }
}