<?php

namespace Modules\Enrollment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Enrollment\Entities\Enrollment;

class StorePackageEnrollmentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'package_id' => ['required', 'exists:packages,id'],
            'student_id' => ['required', 'exists:students,id']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
