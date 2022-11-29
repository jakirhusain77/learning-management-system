<?php

namespace Modules\Enrollment\Http\Requests;

use App\Models\DeactivatingComment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Enrollment\Entities\Enrollment;

class UpdateEnrollmentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in([Enrollment::PENDING, Enrollment::ACTIVE])
            ],
            'comment' => 'required|max:200'
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
