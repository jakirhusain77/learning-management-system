<?php

namespace Modules\Role\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferToNewRoleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'current_id' => ['required', 'exists:roles,id'],
            'new_id' => ['required', 'exists:roles,id']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
