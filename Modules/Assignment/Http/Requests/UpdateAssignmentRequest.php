<?php

namespace Modules\Assignment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssignmentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'assignment_download_file' => 'nullable|url',
            'assignment_topic' => 'required|string|max:255',
            'assignment_type' => ['required', 'integer', 'in:0,1'],
            'plagiarism' => 'required|boolean',
            'word_count' => 'required|integer',
            'ref_assignment_no' => 'nullable|integer',
            'status' => 'required|boolean',
            'topic_content' => 'nullable|array',
            'topic_content.*.title' => [
                'string',
                'max:255',
                Rule::requiredIf($this->has('topic_content'))
            ],
            'topic_content.*.link' => [
                Rule::requiredIf($this->has('topic_content')),
                'url'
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
                'max:255'
            ]
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
