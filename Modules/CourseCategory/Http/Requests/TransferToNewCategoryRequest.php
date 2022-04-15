<?php

namespace Modules\CourseCategory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferToNewCategoryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'current_id' => ['required', 'exists:course_categories,id'],
            'new_id' => ['required', 'exists:course_categories,id']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
