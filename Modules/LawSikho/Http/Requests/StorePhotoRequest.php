<?php

namespace Modules\LawSikho\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePhotoRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'photo' => ['required', 'mimes:jpg,jpeg,png', 'max:10240']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
