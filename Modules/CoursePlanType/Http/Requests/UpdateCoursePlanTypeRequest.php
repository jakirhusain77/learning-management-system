<?php

namespace Modules\CoursePlanType\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCoursePlanTypeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'course_plan_type_id' => 'required|exists:course_plan_types,id',
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('course_plan_types', 'name')->ignore(
                    $this->input('course_plan_type_id')
                )
            ]
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
