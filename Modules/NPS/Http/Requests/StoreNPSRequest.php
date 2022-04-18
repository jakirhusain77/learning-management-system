<?php

namespace Modules\NPS\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\NPS\Entities\NPSForm;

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
            'enrollment_id' => ['required',"exists:enrollments,id"],
            'student_id' => ['required',"exists:students,id"],
            'course_id' => ['required',"exists:courses,id"],
            'batch_id' => ['required',"exists:course_batches,id"],
            'reasons'=> ['required','array'],
            'reasons.*' => ['exists:nps_form_reason,id'],
            'survey_type' => ['required',Rule::in([NPSForm::SURVEY_TYPE_1, NPSForm::SURVEY_TYPE_2])]       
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
