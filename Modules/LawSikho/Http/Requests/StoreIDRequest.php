<?php

namespace Modules\LawSikho\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreIDRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'mimes:jpg,jpeg,png', 'max:10240']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
