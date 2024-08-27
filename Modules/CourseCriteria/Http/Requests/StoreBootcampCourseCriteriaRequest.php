<?php

namespace Modules\CourseCriteria\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBootcampCourseCriteriaRequest extends FormRequest
{
    public function rules(): array
    {

        $reqInt = 'required|integer|min:0';

        return [
            'course_id' =>
                'required|exists:courses,id|unique:course_criterias,course_id',
            'no_writing_assignments' => $reqInt,
            'writing_assignments_marks' => $reqInt,
            'pass_marks_needed_percent' => $reqInt,
            'pass_marks_needed' => $reqInt,
            'total_marks' => $reqInt
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
