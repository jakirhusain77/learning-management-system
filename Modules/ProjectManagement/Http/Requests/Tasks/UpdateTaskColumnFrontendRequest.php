<?php

namespace Modules\ProjectManagement\Http\Requests\Tasks;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskColumnFrontendRequest extends FormRequest
{
    public function rules(): array
    {
        return ['columnId' => ['required', 'integer', 'min:1']];
    }

    public function authorize(): bool
    {
        return true;
    }
}
