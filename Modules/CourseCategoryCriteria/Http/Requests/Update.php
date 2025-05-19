<?php

namespace Modules\CourseCategoryCriteria\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class Update extends FormRequest
{

        private $nullable = 'nullable|integer|min:0';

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
            'minimum_exercises' => $this->nullable,
            'each_exercises_marks' => $this->nullable,
            'min_attempt_exercises_percent' => $this->nullable,
            'no_writing_assignments' => $this->nullable,
            'writing_assignments_marks' => $this->nullable,
            'lms_mcq' => 'nullable|boolean',
            'pass_marks_needed_percent' => $this->nullable,
            'pass_marks_needed' => $this->nullable,
            'total_marks' => $this->nullable
        ];
    }
}
