<?php

namespace Modules\Forum\Http\Requests\Discussion\Comments;

use Illuminate\Foundation\Http\FormRequest;

class StoreDraftCommentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'comment' => ['required'],
            'discussionId' => ['required']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
