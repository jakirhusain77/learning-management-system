<?php

namespace Modules\CourseBatch\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'batch_date' =>
                'required|string|max:255|unique:course_batches,batch_date',
            'status' => 'required|boolean',
            'start_date' => 'nullable|date|date_format:Y-m-d|after:yesterday',
            'date_of_compilation' =>
                'nullable|date|date_format:Y-m-d|after:start_date'
        ];
    }
}
