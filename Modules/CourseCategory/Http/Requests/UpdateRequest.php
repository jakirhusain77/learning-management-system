<?php

namespace Modules\CourseCategory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'integer'],
            'course_category_id' => ['required', 'exists:course_categories,id'],
            'category_name' => [
                'nullable',
                'string',
                Rule::unique('course_categories', 'category_name')->ignore(
                    $this->input('course_category_id')
                ),
                'max:255'
            ],
            'add_or_not' => ['required', 'boolean'],
            'status' => ['nullable', 'boolean'],
            'minimum_exercises' => 'required_if:add_or_not,1|integer|min:0',
            'each_exercises_marks' => 'required_if:add_or_not,1|integer|min:0',
            'min_attempt_exercises_percent' => 'nullable|integer|min:0',
            'no_writing_assignments' => 'nullable|integer|min:0',
            'writing_assignments_marks' => 'nullable|integer|min:0',
            'lms_mcq' => 'nullable|integer|min:0',
            'pass_marks_needed_percent' =>
                'required_if:add_or_not,1|integer|min:0',
            'pass_marks_needed' => 'required_if:add_or_not,1|integer|min:0',
            'total_marks' => 'required_if:add_or_not,1|integer|min:0'
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
