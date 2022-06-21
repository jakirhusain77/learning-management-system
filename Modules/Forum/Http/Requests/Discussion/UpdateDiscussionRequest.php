<?php

namespace Modules\Forum\Http\Requests\Discussion;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDiscussionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'desc' => ['required'],
            'discussionID' => ['required'],
            'tag' => ['nullable', 'array'],
            'tag.*' => ['required_with:tag']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
