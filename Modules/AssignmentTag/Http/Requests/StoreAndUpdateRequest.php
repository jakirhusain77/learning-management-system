<?php

namespace Modules\AssignmentTag\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAndUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => 'required|in:both,written,subjective',
            'name' => 'required|string|max:255',
            'status' => 'required|boolean'
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
