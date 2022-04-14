<?php

namespace Modules\NPS\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreNPSRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:255'],
            'enrollId' => ['required'],
            'student_id' => ['required'],
            'courseId' => ['required'],
            'batchId' => ['required'],
            'reason'=> ['required'],
            'surveyType' => ['required']       
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }
}
