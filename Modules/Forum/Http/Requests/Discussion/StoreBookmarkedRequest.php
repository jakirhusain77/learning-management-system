<?php

namespace Modules\Forum\Http\Requests\Discussion;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookmarkedRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'integer'],
            'bookmarked' => ['required','string']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
