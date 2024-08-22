<?php

namespace Modules\Assignment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssignmentRequest extends FormRequest
{
    public function rules(): array
    {
        $maxStringLength = 'max:255';
        return [
            'course_id' => 'required|exists:courses,id',
            'assignment_download_file' => 'nullable|url',
            'assignment_topic' => 'required|string|max:255',
            'number_of_exercises' => ['required', 'numeric', 'min:1', 'max:10'],
            'assignment_type' => ['required', 'integer', 'in:0,1'],
            'plagiarism' => 'required|boolean',
            'word_count' => 'required|integer',
            'ref_assignment_no' => 'nullable|integer',
            'status' => 'required|boolean',
            'package_id' => 'nullable|exists:packages,id',
            'topic_content' => 'nullable|array',
            'topic_content.*.title' => [
                Rule::requiredIf($this->has('topic_content')),
                'string',
                $maxStringLength
            ],
            'topic_content.*.link' => [
                Rule::requiredIf($this->has('topic_content')),
                'url',
                $maxStringLength
            ],
            'topic_content.*.note' => [
                Rule::requiredIf($this->has('topic_content')),
                'string'
            ],
            'tags' => 'nullable|array',
            'tags.*.key' => [Rule::requiredIf($this->has('tags')), 'integer'],
            'tags.*.value' => [
                Rule::requiredIf($this->has('tags')),
                'string',
                $maxStringLength
            ]
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
