<?php

namespace Modules\Result\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreResultRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'exists:students,id'],
            'assignment_id' => ['required', 'exists:student_assignments,id'],
            'plagiarism_result' => ['nullable', 'integer', 'min:1', 'max:100'],
            'plagiarism_result_file' => [
                'required_with:plagiarism_result',
                'url'
            ],
            'submitted_file' => ['required', 'url']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
