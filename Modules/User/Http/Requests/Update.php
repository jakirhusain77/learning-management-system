<?php

namespace Modules\User\Http\Requests;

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
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'first_name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9 ]*$/'
            ],
            'last_name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9 ]*$/'
            ],
            'email' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users')->ignore($this->input('user_id'))
            ],
            'country_code' => ['nullable', 'alpha_num'],
            'phone' => [
                'nullable',
                'unique:users',
                'string',
                'regex:/(9[976]\d|8[987530]\d|6[987]\d|5[90]\d|42\d|3[875]\d|2[98654321]\d|9[8543210]|8[6421]|6[6543210]|5[87654321]|4[987654310]|3[9643210]|2[70]|7|1)\d{1,14}$/'
            ],
            'kanboard_id' => ['nullable', 'integer'],
            'forum_text' => ['nullable', 'string'],
            'forum_token_time' => ['nullable', 'string'],
            'status' => ['required', 'in:0,1,2,3'],
            'role' => ['required', 'exists:roles,name']
        ];
    }
}
