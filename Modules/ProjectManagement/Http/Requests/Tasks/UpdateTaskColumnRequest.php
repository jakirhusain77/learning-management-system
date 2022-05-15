<?php

namespace Modules\ProjectManagement\Http\Requests\Tasks;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskColumnRequest extends FormRequest
{
    public function rules(): array
    {
        return ['column_id' => ['required', 'integer', 'min:1']];
    }

    public function authorize(): bool
    {
        return true;
    }
}
