<?php

namespace Modules\ProjectManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjectRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:projects,name'],
            'course_id' => ['required', 'exists:courses,id'],
            'batch_id' => ['required', 'exists:course_batches,id'],
            'mentors' => ['nullable', 'array'],
            'mentors.*' => [
                'required_with:mentors',
                'integer',
                'exists:users,id'
            ]
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
