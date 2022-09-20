<?php

namespace Modules\Forum\Http\Requests\Discussion;

use Illuminate\Foundation\Http\FormRequest;

class NewStoreDraftDiscussionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required'],
            'categoryId' => ['required'],
            'tag' => ['nullable', 'array'],
            'tag.*' => ['required_with:tag']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
