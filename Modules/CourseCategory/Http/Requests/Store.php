<?php

namespace Modules\CourseCategory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'parent_id' => ['nullable', 'integer'],
            'category_name' => [
                'required',
                'string',
                Rule::unique('course_categories', 'category_name')->ignore(
                    $this->input('category_id')
                ),
                'max:255'
            ],
            'status' => ['required', 'boolean'],
            'minimum_exercises' => [
                Rule::requiredIf(
                    $this->has('each_exercises_marks') ||
                        $this->has('pass_marks_needed_percent') ||
                        $this->has('pass_marks_needed') ||
                        $this->has('total_marks')
                ),
                'integer',
                'min:0'
            ],
            'each_exercises_marks' => [
                Rule::requiredIf(
                    $this->has('minimum_exercises') ||
                        $this->has('pass_marks_needed_percent') ||
                        $this->has('pass_marks_needed') ||
                        $this->has('total_marks')
                ),
                'integer',
                'min:0'
            ],
            'min_attempt_exercises_percent' => 'nullable|integer|min:0',
            'no_writing_assignments' => 'nullable|integer|min:0',
            'writing_assignments_marks' => 'nullable|integer|min:0',
            'lms_mcq' => 'nullable|boolean',
            'pass_marks_needed_percent' => [
                Rule::requiredIf(
                    $this->has('minimum_exercises') ||
                        $this->has('each_exercises_marks') ||
                        $this->has('pass_marks_needed') ||
                        $this->has('total_marks')
                ),
                'integer',
                'min:0'
            ],
            'pass_marks_needed' => [
                Rule::requiredIf(
                    $this->has('minimum_exercises') ||
                        $this->has('each_exercises_marks') ||
                        $this->has('pass_marks_needed_percent') ||
                        $this->has('total_marks')
                ),
                'integer',
                'min:0'
            ],
            'total_marks' => [
                Rule::requiredIf(
                    $this->has('minimum_exercises') ||
                        $this->has('each_exercises_marks') ||
                        $this->has('pass_marks_needed_percent') ||
                        $this->has('pass_marks_needed')
                ),
                'integer',
                'min:0'
            ]
        ];
    }
}
