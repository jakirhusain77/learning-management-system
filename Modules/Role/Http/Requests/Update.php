<?php

namespace Modules\Role\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class Update extends FormRequest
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
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'name' => [
                'required',
                'string',
                Rule::unique('roles')->ignore($this->input('role_id'))
            ],
            'status' => ['required', 'in:0,1'],
            'permissions' => ['required', 'array']
        ];
    }
}
