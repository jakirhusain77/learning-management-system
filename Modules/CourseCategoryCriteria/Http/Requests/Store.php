<?php

namespace Modules\CourseCategoryCriteria\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class Store extends FormRequest
{
    private $required = 'required|integer|min:0';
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
            'category_id' =>
                'required|exists:course_categories,id|unique:course_category_criterias,category_id',
            'minimum_exercises' => $this->required,
            'each_exercises_marks' => $this->required,
            'min_attempt_exercises_percent' => $this->nullable,
            'no_writing_assignments' => $this->nullable,
            'writing_assignments_marks' => $this->nullable,
            'lms_mcq' => 'nullable|boolean',
            'pass_marks_needed_percent' => $this->required,
            'pass_marks_needed' => $this->required,
            'total_marks' => $this->required
        ];
    }
}
