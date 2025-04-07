<?php

namespace Modules\Student\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class StudentAvailabilityRequest extends FormRequest
{
    public function rules()
    {
        return [
            'availabilities' => 'required|array',
            'availabilities.*' => 'array',
            'availabilities.*.*.start_time' => 'required|date_format:H:i',
            'availabilities.*.*.end_time' => 'required|date_format:H:i|after:availabilities.*.*.start_time',
            'timezone' => 'required|string|timezone',
        ];
    }
}
