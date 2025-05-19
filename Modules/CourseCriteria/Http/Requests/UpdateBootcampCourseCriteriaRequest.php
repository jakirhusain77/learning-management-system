<?php

namespace Modules\CourseCriteria\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBootcampCourseCriteriaRequest extends FormRequest
{
    private $nullable = 'nullable|integer|min:0';

    public function rules(): array
    {
        return [
            'no_writing_assignments' => $this->nullable,
            'writing_assignments_marks' => $this->nullable,
            'pass_marks_needed_percent' => $this->nullable,
            'pass_marks_needed' => $this->nullable,
            'total_marks' => $this->nullable
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
