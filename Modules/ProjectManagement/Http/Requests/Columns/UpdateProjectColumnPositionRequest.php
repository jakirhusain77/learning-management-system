<?php

namespace Modules\ProjectManagement\Http\Requests\Columns;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectColumnPositionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'position' => ['required', 'integer', 'min:1']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
