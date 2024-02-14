<?php

namespace Modules\StudentDashboardManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


class StoreJourneyStepRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'steps' => 'required|array',
            'steps.*.title' => 'required|string',
            'steps.*.step_id' => 'required|integer',
            'steps.*.sequence_id' => 'required|integer',
            'steps.*.type' => 'required|string',
            'steps.*.category_id' => 'required_if:steps.*.type,course|integer',
        ];


    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }
}
