<?php

namespace Modules\Student\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Student\Entities\Student;

class UpdateStudentRequest extends FormRequest
{
    private $max255 = 'max:255';
    public function rules(): array
    {
        return [
            'linked_in_link'=>['nullable','string',$this->max255],
            'date_of_birth'=>['nullable','date'],
            'father_name'=>['nullable','string',$this->max255],
            'gender'=>['nullable','string'],
            'lms_id'=>['nullable','integer'],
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
