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
            'course_id' => 'required|exists:courses,id',
            'minimum_exercises' => 'required|integer|min:0|max:255',
            'each_exercises_marks' => 'required|integer|min:0|max:255',
            'min_attempt_exercises_percent' => 'required|integer|min:0|max:255',
            'no_writing_assignments' => 'required|integer|min:0|max:255',
            'writing_assignments_marks' => 'required|integer|min:0|max:255',
            'lms_mcq' => 'required|integer|min:0|max:255',
            'pass_marks_needed_percent' => 'required|integer|min:0|max:255',
            'pass_marks_needed' => 'required|integer|min:0|max:255',
            'total_marks' => 'required|integer|min:0|max:255'
        ];
    }
}
