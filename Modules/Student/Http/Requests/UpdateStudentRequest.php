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
            'full_name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                Rule::unique('students', 'email')->ignore(
                    $this->input('student_id')
                )
            ],
            'phone' => ['required', 'string'],
            'status' => [
                'required',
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
