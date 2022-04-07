<?php

namespace Modules\Course\Http\Requests;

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
            'course_name' => 'required|string|max:255',
            'status' => 'required|boolean',
            'duration_days' => 'required|integer',
            'course_category_id' => 'nullable|exists:course_categories,id',
            'default_evaluator_id' => 'nullable|exists:users,id',
            'default_written_evaluator_id' => 'nullable|exists:users,id',
            'student_coach_id' => 'nullable|exists:users,id',
            'student_writing_coach_id' => 'nullable|exists:users,id',
            'freelance_id' => 'nullable|exists:users,id',
            'placement_id' => 'nullable|exists:users,id',
            'evaluators' => 'nullable|array',
            'evaluators.*' => 'integer|exists:users,id',
            'mentors' => 'nullable|array',
            'mentors.*' => 'integer|exists:users,id'
        ];
    }
}
