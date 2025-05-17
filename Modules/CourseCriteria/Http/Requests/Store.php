<?php

namespace Modules\CourseCriteria\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class Store extends FormRequest
{
     private $nullable = 'nullable|integer|min:0';
    private $required = 'required|integer|min:0';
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
            'min_attempt_exercises_percent' =>  $this->nullable,
            'no_writing_assignments' =>  $this->nullable,
            'writing_assignments_marks' =>  $this->nullable,
            'lms_mcq' => 'nullable|boolean',
            'pass_marks_needed_percent' =>  $this->required,
            'pass_marks_needed' =>  $this->required,
            'total_marks' =>  $this->required
        ];
    }
}
