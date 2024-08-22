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
        $reqInt = 'required|integer|min:0';
        $nullInt = 'nullable|integer|min:0';

        return [
            'course_id' =>
                'required|exists:courses,id|unique:course_criterias,course_id',
            'minimum_exercises' => 'required_unless:course_id,!=,1|integer|min:0',
            'each_exercises_marks' => 'required_unless:course_id,!=,1|integer|min:0',
            'min_attempt_exercises_percent' => $nullInt,
            'no_writing_assignments' => $nullInt,
            'writing_assignments_marks' => $nullInt,
            'lms_mcq' => 'nullable|boolean',
            'pass_marks_needed_percent' => $reqInt,
            'pass_marks_needed' => $reqInt,
            'total_marks' => $reqInt
        ];
    }
}
