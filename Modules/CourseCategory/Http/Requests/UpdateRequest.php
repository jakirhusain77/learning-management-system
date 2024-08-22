<?php

namespace Modules\CourseCategory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRequest extends FormRequest
{
    public function rules(): array
    {

        $reqIf = 'required_if:add_or_not,1|integer|min:0';
        $nullInt = 'nullable|integer|min:0';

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
            'minimum_exercises' => $reqIf,
            'each_exercises_marks' => $reqIf,
            'min_attempt_exercises_percent' => $nullInt,
            'no_writing_assignments' => $nullInt,
            'writing_assignments_marks' => $nullInt,
            'lms_mcq' => $nullInt,
            'pass_marks_needed_percent' =>
                $reqIf,
            'pass_marks_needed' => $reqIf,
            'total_marks' => $reqIf
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
