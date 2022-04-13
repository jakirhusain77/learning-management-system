<?php

namespace Modules\StudentAssignment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Assignment\Entities\Assignment;

class StoreRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'enrollment_ids' => ['required', 'array'],
            'enrollment_ids.*' => ['required', 'exists:enrollments,id'],
            'submission_last_date' => ['required', 'date', 'date_format:Y-m-d'],
            'number_of_exercises' => ['required', 'numeric', 'min:1', 'max:10'],
            'assignment_download_file' => 'nullable|url',
            'assignment_topic' => 'required|string|max:255',
            'assignment_type' => [
                'required',
                'integer',
                Rule::in([
                    Assignment::TYPE_SUBJECTIVE,
                    Assignment::TYPE_WRITTEN
                ])
            ],
            'plagiarism' => 'required|boolean',
            'word_count' => 'required|integer',
            'tags' => 'nullable|array',
            'tags.*.key' => [Rule::requiredIf($this->has('tags')), 'integer'],
            'tags.*.value' => [
                Rule::requiredIf($this->has('tags')),
                'string',
                'max:255'
            ]
        ];
    }

    public function authorize(): bool
    {
        return true;
    }

    public function messages()
    {
        return [
            'enrollment_ids.required' => 'Enrollment IDs must be provided',
            'enrollment_ids.array' => 'Enrollment IDs must be an array',
            'enrollment_ids.*.required' => 'Enrollment IDs must be provided',
            'enrollment_ids.*.exists' =>
                'Enrollment IDs should exist in enrollments table'
        ];
    }
}
