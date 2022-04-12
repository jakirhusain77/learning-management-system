<?php

namespace Modules\AssignmentTag\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\AssignmentTag\Entities\Tag;

class StoreAndUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => [
                'required',
                Rule::in([Tag::ASSIGNMENT_TAG, Tag::USER_TAG, Tag::STUDENT_TAG])
            ],
            'name' => 'required|string|max:255',
            'status' => 'required|boolean'
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
