<?php

namespace Modules\StudentProfile\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'profileImage' => [
                Rule::requiredIf($this->user()->image == null),
                'mimes:png,jpg,jpeg',
                'max: 10240'
            ],
            'cv' => [
                Rule::requiredIf($this->user()->cv_title == null),
                'mimes:png,jpg,jpeg,pdf,doc,docx',
                'max:10240'
            ],
            'id_proof' => [
                Rule::requiredIf($this->user()->id_image == null),
                'mimes:png,jpg,jpeg',
                'max:10240'
            ],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
