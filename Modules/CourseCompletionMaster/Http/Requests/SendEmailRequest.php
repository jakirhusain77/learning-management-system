<?php

namespace Modules\CourseCompletionMaster\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendEmailRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'mail_body' => ['required']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
