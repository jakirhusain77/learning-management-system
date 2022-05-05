<?php

namespace Modules\Class\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClassRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'course_id' => 'array|required|exists:courses,id',
            'batch_id' => 'array|required|exists:course_batches,id',
            'package_id' => 'nullable|exists:packages,id',
            'type' => 'required|array',
            'topic' => 'required|array',
            'class_name' => 'required| max:150',
            'class_start' => 'required',
            'expert_name' =>'required|array',
            'expert_email' =>'required|array',
            'expert_linkedin' =>'required|array',
            'host_name' =>'required|array',
            'host_email' =>'required|array',
            'host_linkedin' =>'required|array',
            'reading' => 'required',
            'duration' =>'required',
            'password' => 'required',

            'zoom_account_id' => 'required|integer',
            'host_video' => 'nullable|integer',
            'mute_upon_entry' => 'nullable|integer',
            'auto_recording' => 'nullable|in:local,cloud',
            'class_type' => 'required|in:8,2',

            'reccurence_type' => 'nullable|in:1,2,3',
            'repeat_interval' =>'nullable|integer',
            'weekly_days' => 'nullable|in:1,2,3,4,5,6,7',
            'monthly_days' => 'nullable|integer',
            'monthly_week' => 'nullable|in:1,2,3,4,-1',
            'monthly_week_day' => 'nullable|in:1,2,3,4,5,6,7',
            'class_end' => 'required_without:end_times',
            'end_times' => 'required_without:class_end|integer'

        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
