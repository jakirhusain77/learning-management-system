<?php

namespace Modules\ProjectManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('projects', 'name')->ignoreModel($this->project)
            ],
            'mentors' => ['nullable', 'array'],
            'mentors.*' => ['nullable', 'integer', 'exists:users,id']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
