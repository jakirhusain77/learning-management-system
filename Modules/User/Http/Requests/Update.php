<?php

namespace Modules\User\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Request;
use Illuminate\Validation\Rule;
use Modules\User\Rules\PrimaryEmailCheck;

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
            'title' => ['nullable', 'max:10', 'in:Mr.,Mrs.,Ms.,Miss.,Other'],
            'first_name' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9 ]*$/'
            ],
            'last_name' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9 ]*$/'
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->input('user_id'))
                
            ],

            'alternativeEmail' => [
                'email',
                Rule::unique('user_emails', 'email')->ignore($this->input('user_id'),'user_id')
            ],

            'meeting_email' => [
                'nullable',
                'email',
                Rule::unique('user_emails', 'email')->ignore($this->input('user_id'),'user_id'),
                new PrimaryEmailCheck(Request::input('email'),Request::input('is_instructor'))

            ],

            'calendly_link' => [
                'nullable',
                'url'
                // Rule::unique('users', 'calendly_link')->ignore(
                //     $this->input('user_id')
                // )
            ],
            'country_id' => ['nullable', 'exists:countries,id'],
            'phone' => [
                'nullable',
                'string',
                'regex:/(9[976]\d|8[987530]\d|6[987]\d|5[90]\d|42\d|3[875]\d|2[98654321]\d|9[8543210]|8[6421]|6[6543210]|5[87654321]|4[987654310]|3[9643210]|2[70]|7|1)\d{1,14}$/'
                // Rule::unique('users')->ignore($this->input('user_id'))
            ],
            'role' => ['nullable', 'exists:roles,name'],
            'kanboard_id' => ['nullable', 'integer', 'max:255'],
            'forum_text' => ['nullable', 'string', 'max:255'],
            'forum_token_time' => ['nullable', 'string', 'max:255'],
            'job_roles' => ['nullable', 'array'],
            'job_role.*' => ['required_with:job_roles', 'exists:job_roles,id']
        ];
    }

    
    public function messages()
    {
        return [
            'alternativeEmail.unique' => 'The Alternative Email is already in use with another Account use'.
                'different one.',
            'meeting_email.unique' => 'The Connect Email is already mapped with another Account, use different one.'
        ];
    }
}
