<?php

namespace Modules\Enrollment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Modules\Enrollment\Entities\Enrollment;

class StoreEnrollmentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'course_id' => ['required', 'exists:courses,id'],
            'reference_package' => ['nullable', 'exists:packages,id'],
            'status' => [
                'required',
                Rule::in([Enrollment::PENDING, Enrollment::ACTIVE])
            ],
            'email' => ['required', 'email'],
            'phone' => ['required', 'string'],
            'name' => ['required', 'string', 'max:255'],
            'bootcamp_name' => ['nullable', 'string', 'max:255']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
