<?php

namespace Modules\StudentProfile\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PersonalInformationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'phone' => ['required'],
            'address' => ['required', 'string'],
            'city' => ['required', 'string'],
            'country' => ['required', 'string'],
            'pincode' => ['required', 'integer'],
            'status' => ['nullable', 'string'],
            'profileImage' => ['nullable', 'mimes:png,jpg,jpeg', 'max:10240'],
            'cv' => ['nullable', 'mimes:png,jpg,jpeg,pdf,doc,docs', 'max:10240'],
            'id_proof' => ['nullable', 'mimes:png,jpg,jpeg', 'max:10240'],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
