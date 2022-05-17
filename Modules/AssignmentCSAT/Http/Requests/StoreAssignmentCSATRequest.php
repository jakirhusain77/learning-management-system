<?php

namespace Modules\AssignmentCSAT\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssignmentCSATRequest extends FormRequest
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
            'enrollment_id' => ['required_without:package_id',"exists:enrollments,id"],
            'package_id' => ['required_without:enrollment_id',"exists:packages,id"],
            'course_id' => ['required',"exists:courses,id"],
            'batch_id' => ['required',"exists:course_batches,id"],
            'rating' => ['required', 'string', 'max:255'],
            'selectedOrderIds'=> ['required','array'],
            'selectedOrderIds.*' => ['exists:assignment_csat_form_reasons,id']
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
