<?php

namespace Modules\Forum\Http\Requests\Discussion;

use Illuminate\Foundation\Http\FormRequest;

class NewStoreDiscussionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required'],
            'categoryId' => ['required'],
            'tag' => ['nullable', 'array'],
            'tag.*.tag' => ['required_with:tag', 'string']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
