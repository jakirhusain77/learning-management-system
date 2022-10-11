<?php

namespace Modules\StudentAssignment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Assignment\Entities\Assignment;

class BypassLargeDataSetRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'component' => ['required'],
            'comment' => ['required']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
