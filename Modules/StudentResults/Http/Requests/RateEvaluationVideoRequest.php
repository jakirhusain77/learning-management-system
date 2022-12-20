<?php

namespace Modules\StudentResults\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RateEvaluationVideoRequest extends FormRequest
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
            'comment' => ['nullable', 'string', 'max:255']
        ];
    }
}
