<?php

namespace Modules\StudentAuth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginPasswordVerificationRequest extends FormRequest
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
            'token' => [
                'required',
                'string',
                'exists:students,tmp_verification_token'
            ],
            'password' => ['required', 'string']
        ];
    }

    /**
     * @return array
     */
    public function messages(): array
    {
        return [
            'token.exists' => 'Token invalid.'
        ];
    }
}
