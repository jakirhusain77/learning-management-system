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
            'batch_id' => ['required', 'exists:course_batches,id']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
