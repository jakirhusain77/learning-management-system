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
        $nullInt = 'nullable|integer|min:0';

        return [
            'minimum_exercises' => $nullInt,
            'each_exercises_marks' => $nullInt,
            'min_attempt_exercises_percent' => $nullInt,
            'no_writing_assignments' => $nullInt,
            'writing_assignments_marks' => $nullInt,
            'lms_mcq' => 'nullable|boolean',
            'pass_marks_needed_percent' => $nullInt,
            'pass_marks_needed' => $nullInt,
            'total_marks' => $nullInt
        ];
    }
}
