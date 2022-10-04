<?php

namespace Modules\StudentProfile\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PersonalInformationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required'],
            'phone' => ['required'],
            'address' => ['required'],
            'city' => ['required'],
            'country' => ['required'],
            'pincode' => ['required'],
            'profileImage' => ['required', 'mimes:png,jpg,jpeg', 'max:10240']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
