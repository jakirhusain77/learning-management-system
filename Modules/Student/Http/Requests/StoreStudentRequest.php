<?php

namespace Modules\Student\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Modules\Student\Entities\Student;

class StoreStudentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:students,email'],
            'phone' => ['required', 'string'],
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
            'status' => [
                'required',
                'integer',
                Rule::in([Student::PENDING, Student::ACTIVE, Student::DISABLED])
            ],
            'kanboard_id' => ['nullable', 'integer'],
            'forum_id' => ['nullable', 'integer'],
            'forum_pass' => ['nullable', 'string'],
            'forum_access_token' => ['nullable', 'string'],
            'forum_token_time' => ['nullable', 'string'],
            'tags' => 'nullable|array',
            'tags.*.key' => [Rule::requiredIf($this->has('tags')), 'integer'],
            'tags.*.value' => [
                Rule::requiredIf($this->has('tags')),
                'string',
                'max:255'
            ]
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
