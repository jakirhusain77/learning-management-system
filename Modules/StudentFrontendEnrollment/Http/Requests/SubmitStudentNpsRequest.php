<?php

namespace Modules\StudentFrontendEnrollment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitStudentNpsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'min:1', 'max:10', 'integer'],
            'description' => ['required', 'string', 'max:255'],
            'reasons' => ['nullable', 'array'],
            'reasons.*' => [
                'required_with:reasons',
                'exists:nps_form_reason,id'
            ]
        ];
    }
}
