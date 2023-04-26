<?php

namespace Modules\Notification\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreNotificationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'category_id' => ['required', 'exists:notification_category,id'],
            'tag_id' => ['required', 'exists:notification_tags,id'],
            'channel_id' => ['required', 'exists:notification_channel,id'],
            'radio' => ['required']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
