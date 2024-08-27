<?php

namespace Modules\Course\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Course\Entities\Course;

class Store extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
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
            'course_name' =>
                'required|string|max:255|unique:courses,course_name',
            'status' => [
                'required',
                Rule::in([Course::STATUS_ACTIVE, Course::STATUS_PENDING])
            ],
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

    /**
     * @return array
     */
    public function validated(): array
    {
        return array_merge(parent::validated(), [
            'created_by' => auth()->user()->id
        ]);
    }
}
