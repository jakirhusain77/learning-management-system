<?php

namespace Modules\Forum\Http\Requests\Discussion;

use Illuminate\Foundation\Http\FormRequest;

class StoreDiscussionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required'],
            'category_id' => ['required'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['required_with:tags', 'integer']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
