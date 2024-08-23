<?php

namespace Modules\CourseCriteria\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBootcampCourseCriteriaRequest extends FormRequest
{
    public function rules(): array
    {
        $nullInt = 'nullable|integer|min:0';

        return [
            'no_writing_assignments' => $nullInt,
            'writing_assignments_marks' => $nullInt,
            'pass_marks_needed_percent' => $nullInt,
            'pass_marks_needed' => $nullInt,
            'total_marks' => $nullInt
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
