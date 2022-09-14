<?php

namespace Modules\ProjectManagement\Http\Requests\Tasks;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaskCommentStudentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'comment' => ['required', 'string'],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
