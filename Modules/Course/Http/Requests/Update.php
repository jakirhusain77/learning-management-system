<?php

namespace Modules\Course\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        $nullableCheck = 'nullable|exists:users,id';
        return [
            'course_id' => ['required', 'exists:courses,id'],
            'course_name' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('courses')->ignore($this->course_id)
            ],
            'status' => 'nullable|boolean',
            'duration_days' => 'nullable|integer',
            'course_category_id' => 'nullable|exists:course_categories,id',
            'default_evaluator_id' => 'required|exists:users,id',
            'default_written_evaluator_id' => 'required|exists:users,id',
            'student_coach_id' => $nullableCheck,
            'student_writing_coach_id' => $nullableCheck,
            'freelance_id' => $nullableCheck,
            'placement_id' => $nullableCheck,
            'evaluators' => 'nullable|array',
            'evaluators.*' => 'integer|exists:users,id',
            'mentors' => 'nullable|array',
            'mentors.*' => 'integer|exists:users,id',
            'remove_evaluators' => 'nullable|in:1',
            'remove_mentors' => 'nullable|in:1'
        ];
    }
}
