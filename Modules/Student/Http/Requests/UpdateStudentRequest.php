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
            'student_id' => 'required|exists:students,id',
            'full_name' => ['nullable', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                Rule::unique('students', 'email')->ignore(
                    $this->input('student_id')
                )
            ],
            'phone' => ['nullable', 'string'],
            'status' => [
                'nullable',
                'integer',
                Rule::in([Student::PENDING, Student::ACTIVE, Student::DISABLED])
            ]
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
