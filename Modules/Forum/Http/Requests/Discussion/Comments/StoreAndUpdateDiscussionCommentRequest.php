<?php

namespace Modules\Forum\Http\Requests\Discussion\Comments;

use Illuminate\Foundation\Http\FormRequest;

class StoreAndUpdateDiscussionCommentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'body' => ['required']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
