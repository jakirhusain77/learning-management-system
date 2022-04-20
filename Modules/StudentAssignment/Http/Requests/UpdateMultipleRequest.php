<?php

namespace Modules\StudentAssignment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Assignment\Entities\Assignment;

class UpdateMultipleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'exists:student_assignments,id'],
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
}
