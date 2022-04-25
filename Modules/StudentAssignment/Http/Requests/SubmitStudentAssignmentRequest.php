<?php

namespace Modules\StudentAssignment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitStudentAssignmentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'submitted_file' => ['required', 'mimes:pdf,doc,docx', 'max:10240']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
