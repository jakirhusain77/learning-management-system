<?php

namespace Modules\CourseCriteria\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBootcampCourseCriteriaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'no_writing_assignments' => 'nullable|integer|min:0',
            'writing_assignments_marks' => 'nullable|integer|min:0',
            'pass_marks_needed_percent' => 'nullable|integer|min:0',
            'pass_marks_needed' => 'nullable|integer|min:0',
            'total_marks' => 'nullable|integer|min:0'
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
