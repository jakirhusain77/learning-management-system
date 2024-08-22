<?php

namespace Modules\Class\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClassRequest extends FormRequest
{
    public function rules(): array
    {
        $requiredArray = 'required|array';
        $nullableInt = 'nullable|integer';

        return [
            'data' => ['required_without:package_id', 'array'],
            'data.*.course_arr' => ['required_with:data', 'exists:courses,id'],
            'data.*.batch_arr' => ['array','required_with:data', 'exists:course_batches,id'],
            'package_id' => ['nullable', 'array', 'exists:packages,id'],
            'type' => $requiredArray,
            'topic' => $requiredArray,
            'class_name' => 'required| max:150',
            'class_start' => 'required',
            'expert_name' =>$requiredArray,
            'expert_email' =>$requiredArray,
            'expert_linkedin' =>'array',
            'host_name' =>'array|required',
            'host_email' =>'array|required',
            'host_linkedin' =>'array',
            'reading' => 'required',
            'duration' =>'required',
            'password' => 'required',

            'zoom_account_id' => 'required|integer',
            'host_video' => $nullableInt,
            'mute_upon_entry' => $nullableInt,
            'auto_recording' => 'nullable|in:local,cloud',
            'class_type' => 'required|in:8,2',

            'reccurence_type' => 'nullable|in:1,2,3',
            'repeat_interval' =>$nullableInt,
            'weekly_days' => 'nullable',
            'monthly_day' => $nullableInt,
            'monthly_week' => 'nullable|in:1,2,3,4,-1',
            'monthly_week_day' => 'nullable',
            'class_end' => 'required_without:end_times',
            'end_times' => 'required_without:class_end|integer'

        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
