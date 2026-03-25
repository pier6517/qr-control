<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $companyId  = auth()->user()->company_id ?? $this->input('company_id');
        $employeeId = $this->route('employee');

        return [
            'shift_id'    => ['nullable', 'exists:shifts,id'],
            'internal_id' => [
                'sometimes', 'string', 'max:20',
                Rule::unique('employees')
                    ->where('company_id', $companyId)
                    ->ignore($employeeId),
            ],
            'dni'         => [
                'sometimes', 'string', 'max:20',
                Rule::unique('employees')
                    ->where('company_id', $companyId)
                    ->ignore($employeeId),
            ],
            'full_name'   => ['sometimes', 'string', 'max:150'],
            'area'        => ['nullable', 'string', 'max:80'],
            'position'    => ['nullable', 'string', 'max:100'],
            'email'       => ['nullable', 'email', 'max:150'],
            'phone'       => ['nullable', 'string', 'max:20'],
            'active'      => ['sometimes', 'boolean'],
        ];
    }
}