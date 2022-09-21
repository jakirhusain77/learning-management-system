<?php

namespace Modules\Forum\Http\Requests\Discussion\Comments;

use Illuminate\Foundation\Http\FormRequest;

class NewStoreDraftCommentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'comment' => ['required'],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
