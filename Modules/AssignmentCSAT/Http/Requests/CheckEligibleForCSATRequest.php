<?php

namespace Modules\AssignmentCSAT\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckEligibleForCSATRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'student_id' => ['required',"exists:students,id"],
            'assignment_id' => ['required', "exists:assignments,id"],
            'enrollment_id' => ['required',"exists:enrollments,id"]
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
