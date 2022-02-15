<?php

namespace Modules\Assignment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssignmentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'course_id' => 'required|exists:courses,id',
            'assignment_download_file' => 'nullable|url',
            'assignment_topic' => 'required|string|max:255',
            'plagiarism' => 'required|boolean',
            'word_count' => 'nullable|integer',
            'ref_assignment_no' => 'nullable|integer',
            'status' => 'required|boolean',
            'package_id' => 'required|exists:packages,id',
            'topic_content' => 'nullable|array',
            'topic_content.*.title' => 'required|string|max:255',
            'topic_content.*.link' => 'nullable|url',
            'topic_content.*.note' => 'nullable|string'
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
