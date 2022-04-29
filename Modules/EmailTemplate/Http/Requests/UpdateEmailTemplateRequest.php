<?php

namespace Modules\EmailTemplate\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEmailTemplateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'mail_template' => 'required'
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
