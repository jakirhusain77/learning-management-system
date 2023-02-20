<?php

namespace Modules\PerformanceCoachCSAT\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePerformanceCoachCSATRequest extends FormRequest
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
            'result_id' => ['required', 'exists:results,id'],
            'evaluator_id' => ['required', 'exists:users,id'],
            'rating' => ['required', 'integer'],
            'details' => ['required', 'string'],
            'reason' => ['required', 'array'],
            'reason.*' => ['exists:evaluator_csat_form_reason,id']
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
