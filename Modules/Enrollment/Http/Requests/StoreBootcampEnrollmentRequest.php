<?php

namespace Modules\Enrollment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBootcampEnrollmentRequest extends FormRequest
{
    public function rules(): array
    {
        $maxLength = 'max:255';
        return [
            'bootcamp_id' => ['required', 'exists:bootcamps,id'],
            'student_name' => ['required', 'string', $maxLength],
            'student_email' => ['required', 'email', $maxLength],
            'student_phone' => ['required', 'string', $maxLength],
            'country_id'=>['required', "exists:countries,id"]
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
