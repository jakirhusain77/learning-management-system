<?php

namespace Modules\Result\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateResultRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'evaluator_id' => ['required', 'exists:users,id'],
            'plagiarism_result_file' => ['nullable', 'url'],
            'submitted_file' => ['required', 'file']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
