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
            'linked_in_link'=>['nullable','string','max:255'],
            'date_of_birth'=>['nullable','date'],
            'father_name'=>['nullable','string','max:255'],
            'gender'=>['nullable','string'],
            'lms_id'=>['nullable','integer'],
            // 'full_name' => ['nullable', 'string', 'max:255'],
            // 'phone' => ['nullable', 'string'],
            // 'status' => [
            //     'nullable',
            //     'integer',
            //     Rule::in([Student::PENDING, Student::ACTIVE, Student::DISABLED])
            // ],
            'tags' => 'nullable|array',
            'tags.*.key' => [Rule::requiredIf($this->has('tags')), 'integer'],
            'tags.*.value' => [
                Rule::requiredIf($this->has('tags')),
                'string',
                'max:255'
            ],
            'remove_tags' => ['nullable', 'boolean']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
