<?php

namespace Modules\CourseCriteria\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class Update extends FormRequest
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
            'course_id' => 'required|exists:courses,id',
            'minimum_exercises' => 'required',
            'each_exercises_marks' => 'required',
            'min_attempt_exercises_percent' => 'required',
            'no_writing_assignments' => 'required',
            'writing_assignments_marks' => 'required',
            'lms_mcq' => 'required',
            'pass_marks_needed_percent' => 'required',
            'pass_marks_needed' => 'required',
            'total_marks' => 'required'
        ];
    }
}
