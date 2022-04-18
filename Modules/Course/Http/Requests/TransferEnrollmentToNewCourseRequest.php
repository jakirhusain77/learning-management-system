<?php

namespace Modules\Course\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferEnrollmentToNewCourseRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'current_id' => ['required', 'exists:courses,id'],
            'new_id' => ['required', 'exists:courses,id']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
