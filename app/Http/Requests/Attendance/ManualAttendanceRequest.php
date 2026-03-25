<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;

class ManualAttendanceRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'exists:employees,id'],
            'type'        => ['required', 'in:in,out,absence'],
            'timestamp'   => ['required', 'date', 'before_or_equal:now'],
            'notes'       => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_id.required' => 'El empleado es obligatorio.',
            'employee_id.exists'   => 'El empleado no existe.',
            'type.required'        => 'El tipo de registro es obligatorio.',
            'type.in'              => 'El tipo debe ser: in, out o absence.',
            'timestamp.required'   => 'La fecha y hora son obligatorias.',
            'timestamp.before_or_equal' => 'No se puede registrar una fecha futura.',
        ];
    }
}