<?php

namespace Modules\Forum\Http\Requests\Discussion;

use Illuminate\Foundation\Http\FormRequest;

class StoreDraftDiscussionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'desc' => ['required'],
            'category' => ['required']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
