<?php

namespace Modules\Enrollment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Enrollment\Entities\Enrollment;

class UpdateEnrollmentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'package_id' => ['required', 'exists:packages,id'],
            'status' => [
                'required',
                Rule::in([Enrollment::PENDING, Enrollment::ACTIVE])
            ]
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
