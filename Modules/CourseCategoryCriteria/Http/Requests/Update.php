<?php

namespace Modules\CourseCategoryCriteria\Http\Requests;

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
            'category_id' => 'required|exists:course_categories,id',
            'minimum_exercises' => 'nullable|integer|min:0',
            'each_exercises_marks' => 'nullable|integer|min:0',
            'min_attempt_exercises_percent' => 'nullable|integer|min:0',
            'no_writing_assignments' => 'nullable|integer|min:0',
            'writing_assignments_marks' => 'nullable|integer|min:0',
            'lms_mcq' => 'nullable|integer|min:0',
            'pass_marks_needed_percent' => 'nullable|integer|min:0',
            'pass_marks_needed' => 'nullable|integer|min:0',
            'total_marks' => 'nullable|integer|min:0'
        ];
    }
}
