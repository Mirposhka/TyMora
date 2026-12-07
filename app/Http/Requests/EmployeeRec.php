<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRec extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $employee = $this->route('employee');

        return [
            'name' => 'required|string|min:2|max:64',
            'position' => 'required|string|min:2|max:64',
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('employees', 'email')->ignore($employee),
            ],
            'pin_code' => 'nullable|string|min:4|max:32',
            'allow_remote_punch' => 'nullable|boolean',
            'schedule' => 'required|exists:schedules,slug',
        ];
    }
}
