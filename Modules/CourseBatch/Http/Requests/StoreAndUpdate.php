<?php

namespace Modules\CourseBatch\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAndUpdate extends FormRequest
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
            'batch_date' => 'required|date',
            'status' => 'required|boolean'
        ];
    }
}
