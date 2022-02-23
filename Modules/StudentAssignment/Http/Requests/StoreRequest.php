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
            'enrollment_id' => ['required', 'exists:enrollments,id'],
            'submission_last_date' => ['required', 'date', 'date_format:Y-m-d'],
            'number_of_exercises' => ['required', 'numeric', 'min:1', 'max:10'],
            'course_id' => 'required|exists:courses,id',
            'package_id' => 'required|exists:packages,id',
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
            'word_count' => 'required|integer'
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
