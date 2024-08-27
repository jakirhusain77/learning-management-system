<?php

namespace Modules\CourseCriteria\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBootcampCourseCriteriaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'course_id' =>
                'required|exists:courses,id|unique:course_criterias,course_id',
            'no_writing_assignments' => 'required|integer|min:0',
            'writing_assignments_marks' => 'required|integer|min:0',
            'pass_marks_needed_percent' => 'required|integer|min:0',
            'pass_marks_needed' => 'required|integer|min:0',
            'total_marks' => 'required|integer|min:0'
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
