<?php

namespace Modules\Notification\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Modules\Student\Entities\Student;

class StoreNotificationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title'         => ['required', 'string', 'max:255'],
            'content'       => ['required'],
            'category_id'   => ['required'],
            'tag_id'        => ['required'],
            'channel_id'    => ['required'],
            'radio'         => ['required'],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
