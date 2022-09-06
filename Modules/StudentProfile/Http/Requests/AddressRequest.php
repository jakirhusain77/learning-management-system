<?php

namespace Modules\StudentProfile\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddressRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'address'   => ['required'],
            'city'      => ['required'],
            'country'   => ['required'],
            'pincode'   => ['required']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
