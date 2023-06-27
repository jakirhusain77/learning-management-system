<?php

namespace Modules\Enrollment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBootcampEnrollmentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'bootcamp_id' => ['required', 'exists:bootcamps,id'],
            'student_name' => ['required', 'string', 'max:255'],
            'student_email' => ['required', 'email', 'max:255'],
            'student_phone' => ['required', 'string', 'max:255'],
            'country_id'=>['required', "exists:countries,id"]
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
