<?php

namespace Modules\StudentDashboardManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreJourneyStepRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'type' => 'required|string',
            'is_draft' => 'required|integer',
            'steps' => 'required|array',
            'steps.*.title' => 'required|string',
            'steps.*.stepId' => 'required|integer', 

            'steps.*.subSteps' => 'required|array',
            'steps.*.subSteps.*.title' => 'required|string',
            // 'steps.*.subSteps.*.sequenceId' => 'required|integer',
            // 'steps.*.subSteps.*.image' => 'sometimes|',
            'steps.*.subSteps.*.imageFile' => 'nullable|image|mimes:png,jpg,jpeg,gif|max:2048', // Add this line if imageFile is allowed to be null
            'steps.*.subSteps.*.isVisible' => 'required|boolean', // Add this line if isVisited is expected to be boolean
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
