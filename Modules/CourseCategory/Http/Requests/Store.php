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
        $minValue = 'min:0';
        $nullableMinZero = 'nullable|integer|min:0';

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
                'required_with:each_exercises_marks,
                pass_marks_needed_percent,
                pass_marks_needed,
                total_marks,',
                'integer',
                $minValue
            ],
            'each_exercises_marks' => [
                'required_with:minimum_exercises,
                pass_marks_needed_percent,
                pass_marks_needed,
                total_marks,',
                'integer',
                $minValue
            ],
            'min_attempt_exercises_percent' => $nullableMinZero,
            'no_writing_assignments' => $nullableMinZero,
            'writing_assignments_marks' => $nullableMinZero,
            'lms_mcq' => 'nullable|boolean',
            'pass_marks_needed_percent' => [
                'required_with:minimum_exercises,
                each_exercises_marks,
                pass_marks_needed,
                total_marks',
                'integer',
                $minValue
            ],
            'pass_marks_needed' => [
                'required_with:minimum_exercises,
                each_exercises_marks,
                pass_marks_needed_percent,
                total_marks,',
                'integer',
                $minValue
            ],
            'total_marks' => [
                'required_with:minimum_exercises,
                each_exercises_marks,
                pass_marks_needed_percent,
                pass_marks_needed,',
                'integer',
                $minValue
            ]
        ];
    }
}
