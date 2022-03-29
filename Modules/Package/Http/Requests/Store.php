<?php

namespace Modules\Package\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class Store extends FormRequest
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
    public function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'duration_days' => 'required|integer',
            'courses' => 'nullable|array',
            'courses.*' => 'integer|exists:courses,id'
        ];
    }

    public function messages()
    {
        return [
            'courses.*.exists' => 'Course id does not exist in the database'
        ];
    }
}
