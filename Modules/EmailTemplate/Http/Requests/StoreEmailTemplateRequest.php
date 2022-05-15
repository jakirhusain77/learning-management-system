<?php

namespace Modules\EmailTemplate\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\EmailTemplate\Entities\EmailTemplate;

class StoreEmailTemplateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'model_type' => [
                'required',
                Rule::in([
                    EmailTemplate::MODEL_TYPE_ADMIN,
                    EmailTemplate::MODEL_TYPE_STUDENT,
                    EmailTemplate::MODEL_TYPE_ROLE
                ])
            ],
            'model_id' => [
                'required',
                Rule::when(
                    $this->model_type === EmailTemplate::MODEL_TYPE_ADMIN,
                    ['exists:users,id']
                ),
                Rule::when(
                    $this->model_type === EmailTemplate::MODEL_TYPE_STUDENT,
                    ['exists:students,id']
                ),
                Rule::when(
                    $this->model_type === EmailTemplate::MODEL_TYPE_ROLE,
                    ['exists:roles,id']
                )
            ],
            'status' => [
                'required',
                Rule::in([
                    EmailTemplate::STATUS_ACTIVE,
                    EmailTemplate::STATUS_PENDING,
                    EmailTemplate::STATUS_DEACTIVE
                ])
            ],
            'type' => [
                'required',
                Rule::in([
                    EmailTemplate::TYPE_COURSE_COMPLETION,
                    EmailTemplate::TYPE_REGISTER
                ])
            ],
            'mail_template' => ['required']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
