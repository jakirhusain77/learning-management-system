<?php

namespace Modules\CourseCriteria\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBootcampCourseCriteriaRequest extends FormRequest
{
     private $required = 'required|integer|min:0';
    public function rules(): array
    {
        return [
            'course_id' =>
                'required|exists:courses,id|unique:course_criterias,course_id',
            'no_writing_assignments' => $this->required,
            'writing_assignments_marks' => $this->required,
            'pass_marks_needed_percent' => $this->required,
            'pass_marks_needed' => $this->required,
            'total_marks' => $this->required
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
