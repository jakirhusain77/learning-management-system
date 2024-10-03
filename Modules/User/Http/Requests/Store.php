<?php

namespace Modules\User\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Request;
use Illuminate\Validation\Rule;
use Modules\User\Rules\PrimaryEmailCheck;

class Store extends FormRequest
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
            'title' => ['nullable', 'max:10', 'in:Mr.,Mrs.,Ms.,Miss.,Other'],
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
                //                'email:rfc',
                'max:255',
                'unique:users'
            ],
            
            'alternativeEmail' => [
                'email',
                'unique:user_emails,email',
            ],

            'meeting_email' => [
                'nullable',
                'email',
                'unique:user_emails,email',
                new PrimaryEmailCheck(Request::input('email'),Request::input('is_instructor'))
            ],
            
           'calendly_link' => [
                'nullable',
                'url',
                // 'unique:users,calendly_link'
            ],
            'country_id' => ['required', 'exists:countries,id'],
            'phone' => [
                'required',
                // 'unique:users',
                'string',
                'regex:/(9[976]\d|8[987530]\d|6[987]\d|5[90]\d|42\d|3[875]\d|2[98654321]\d|9[8543210]|8[6421]|6[6543210]|5[87654321]|4[987654310]|3[9643210]|2[70]|7|1)\d{1,14}$/'
            ],
            'password' => ['required', 'string', 'max:255', 'confirmed'],
            'created_by' => ['nullable', 'integer', 'exists:users,id'],
            'updated_by' => ['nullable', 'integer', 'exists:users,id'],
            'kanboard_id' => ['nullable', 'integer', 'max:255'],
            'forum_text' => ['nullable', 'string', 'max:255'],
            'forum_token_time' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:0,1,2,3'],
            'role' => ['required', 'exists:roles,name'],
            'job_roles' => ['nullable', 'array'],
            'job_roles.*' => [
                Rule::requiredIf($this->has('job_roles')),
                'exists:job_roles,id'
            ]
        ];
    }

    public function messages()
    {
        return [
            'alternativeEmail.unique' => 'The Alternative Email is already in use with another Account use different one.',
            'meeting_email.unique' => 'The Connect Email is already mapped with another Account, use different one.'
        ];
    }
}
