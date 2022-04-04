<?php

namespace Modules\CourseFaq\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'question' => 'nullable|string',
            'answer' => 'nullable|string',
            'status' => 'nullable|boolean'
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
