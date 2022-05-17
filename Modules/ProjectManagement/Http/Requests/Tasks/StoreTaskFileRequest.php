<?php

namespace Modules\ProjectManagement\Http\Requests\Tasks;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaskFileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:pdf,docx']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
