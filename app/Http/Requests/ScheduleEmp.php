<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScheduleEmp extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    protected function prepareForValidation()
    {
        $merge = [];

        if (is_string($this->time_in) && strlen($this->time_in) >= 5) {
            $merge['time_in'] = substr($this->time_in, 0, 5);
        }

        if (is_string($this->time_out) && strlen($this->time_out) >= 5) {
            $merge['time_out'] = substr($this->time_out, 0, 5);
        }

        if ($merge) {
            $this->merge($merge);
        }
    }

    public function rules()
    {
        $schedule = $this->route('schedule');

        return [
            'slug' => [
                'required',
                'string',
                'min:2',
                'max:32',
                'alpha_dash',
                Rule::unique('schedules', 'slug')->ignore($schedule),
            ],
            'time_in' => 'required|date_format:H:i|different:time_out',
            'time_out' => 'required|date_format:H:i',
            'grace_minutes' => 'nullable|integer|min:0|max:120',
        ];
    }
}
