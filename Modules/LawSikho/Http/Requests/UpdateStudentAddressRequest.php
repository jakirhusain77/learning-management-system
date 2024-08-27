<?php

namespace Modules\LawSikho\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class UpdateStudentAddressRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'address' => ['required', 'max:255'],
            'city' => ['required', 'max:255'],
            'country' => ['required', 'max:255'],
            'zip_code' => ['required', 'max:255'],
            'batch_id' => ['nullable', 'integer', 'exists:course_batches,id'],
            'ap_course_id' => ['nullable', 'integer', 'exists:courses,id'],
           // 'countryCode' => ['required'],
           // 'phone' => ['required'],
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
