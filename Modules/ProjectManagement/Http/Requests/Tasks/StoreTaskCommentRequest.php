<?php

namespace Modules\ProjectManagement\Http\Requests\Tasks;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaskCommentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer'],
            'content' => ['required', 'string']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
