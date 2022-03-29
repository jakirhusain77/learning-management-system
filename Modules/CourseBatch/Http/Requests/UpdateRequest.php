<?php

namespace Modules\CourseBatch\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'batch_id' => 'required|integer|exists:course_batches,id',
            'batch_date' => [
                'required',
                Rule::unique('course_batches', 'batch_date')->ignore(
                    $this->input('batch_id')
                ),
                'string',
                'max:255'
            ],
            'status' => 'required|boolean',
            'start_date' => 'nullable|date|date_format:Y-m-d|after:yesterday',
            'date_of_compilation' =>
                'nullable|date|date_format:Y-m-d|after:start_date'
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
