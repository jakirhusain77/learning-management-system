<?php

namespace Modules\CoursePlanType\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCoursePlanTypeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255|unique:course_plan_types,name'
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
