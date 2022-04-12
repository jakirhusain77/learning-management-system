<?php

namespace Modules\Student\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Student\Entities\Student;

class UpdateStudentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'full_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string'],
            'status' => [
                'nullable',
                'integer',
                Rule::in([Student::PENDING, Student::ACTIVE, Student::DISABLED])
            ],
            'tags' => 'nullable|array',
            'tags.*.id' => ['required_with:tags', 'exists:tags,id'],
            'remove_tags' => ['nullable', 'boolean']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
