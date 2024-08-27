<?php

namespace Modules\Enrollment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBatchRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'enrollment_ids' => ['required', 'array'],
            'enrollment_ids.*' => ['required', 'exists:enrollments,id'],
            'batch_title' => ['required'],
            'status' => ['required']

        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
