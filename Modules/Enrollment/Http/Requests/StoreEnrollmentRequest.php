<?php

namespace Modules\Enrollment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Enrollment\Entities\Enrollment;

class StoreEnrollmentRequest extends FormRequest
{
    public function rules(): array
    {
        $maxLength = 'max:255';
        return [
            'course_id' => ['required', 'exists:courses,id'],
            'reference_package' => ['nullable', 'exists:packages,id'],
            'status' => [
                'required',
                Rule::in([Enrollment::PENDING, Enrollment::ACTIVE])
            ],
            'email' => ['required', 'email'],
            'phone' => ['required', 'string'],
            'name' => ['required', 'string', $maxLength],
            'batch_id' => ['nullable', 'exists:course_batches,id'],
            'bootcamp_name' => ['nullable', 'string', $maxLength],
            'tags' => 'nullable|array',
            'tags.*.key' => [Rule::requiredIf($this->has('tags')), 'integer'],
            'tags.*.value' => [
                Rule::requiredIf($this->has('tags')),
                'string',
                $maxLength
            ]
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
