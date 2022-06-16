<?php

namespace Modules\LawSikho\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCVRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'cv' => ['required', 'mimes:doc,docx,pdf', 'max:10240']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
