<?php

namespace Modules\CourseCriteria\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class Store extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'course_id' =>
                'required|exists:courses,id|unique:course_criterias,course_id',
            'minimum_exercises' => 'required_unless:course_id,!=,1|integer|min:0',
            'each_exercises_marks' => 'required_unless:course_id,!=,1|integer|min:0',
            'min_attempt_exercises_percent' => 'nullable|integer|min:0',
            'no_writing_assignments' => 'nullable|integer|min:0',
            'writing_assignments_marks' => 'nullable|integer|min:0',
            'lms_mcq' => 'nullable|boolean',
            'pass_marks_needed_percent' => 'required|integer|min:0',
            'pass_marks_needed' => 'required|integer|min:0',
            'total_marks' => 'required|integer|min:0'
        ];
    }
}
