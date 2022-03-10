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
                Rule::unique('course_batches')->ignore(
                    $this->input('batch_id')
                ),
                'string',
                'max:255'
            ],
            'status' => 'required|boolean'
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
