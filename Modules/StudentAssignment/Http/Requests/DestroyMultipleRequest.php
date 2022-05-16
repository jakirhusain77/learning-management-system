<?php

namespace Modules\StudentAssignment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DestroyMultipleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array'],
            'ids.*' => ['required_with:ids', 'exists:student_assignments,id']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
