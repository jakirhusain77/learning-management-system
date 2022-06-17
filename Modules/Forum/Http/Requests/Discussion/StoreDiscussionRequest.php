<?php

namespace Modules\Forum\Http\Requests\Discussion;

use Illuminate\Foundation\Http\FormRequest;

class StoreDiscussionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'desc' => ['required'],
            'category' => ['required'],
            'tag' => ['nullable', 'array'],
            'tag.*' => ['required_with:tag', 'integer']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
