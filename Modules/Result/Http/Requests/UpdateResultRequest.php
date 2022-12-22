<?php

namespace Modules\Result\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateResultRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'scores' => ['nullable', 'array'],
            '_method' => ['required', 'in:PUT,PATCH'],
            'scores.*' => [Rule::requiredIf($this->has('scores')), 'array'],
            'scores.*.serial_number' => [
                Rule::requiredIf($this->has('scores')),
                'integer',
                'max:10',
                'min:1'
            ],
            'scores.*.obtain_marks' => [
                Rule::requiredIf($this->has('scores')),
                'numeric',
                'min:0',
                'between: 0,10.00'
            ],
            'feedback_file' => ['nullable', 'file'],
            'waive_marks' => ['nullable', 'boolean']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }

    public function messages()
    {
        return [
            'scores.*.required' =>
                'Single score array is required with serial_number and obtain marks',
            'scores.*.array' => 'Should be an array',
            'scores.*.serial_number.required' => 'Serial Number is required',
            'scores.*.obtain_marks.required' => 'Obtain Marks is required',
            'scores.*.obtain_marks.integer' => 'Obtain Marks must be a number'
        ];
    }
}
