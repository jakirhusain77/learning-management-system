<?php

namespace Modules\PerformanceCoachCSAT\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckCSATEligibilityRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'exists:students,id'],
            'call_id' => ['required', 'exists:results,id']
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }
}
