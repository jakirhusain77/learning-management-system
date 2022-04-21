<?php

namespace Modules\Assignment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeactivateMultipleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array'],
            'ids.*' => ['required_with:ids', 'exists:assignments,id']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
