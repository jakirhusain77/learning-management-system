<?php

namespace Modules\ProjectManagement\Http\Requests\Tasks;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectTaskRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'time_estimate' => ['required', 'integer', 'min:1'],
            'category_id' => ['nullable', 'integer'],
            'description' => ['nullable', 'string'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,docx', 'max:10480']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
