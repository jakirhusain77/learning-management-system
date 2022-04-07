<?php

namespace Modules\Student\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Modules\Student\Entities\StudentInternalNotes;

class StoreStudentInternalNotesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'notes' => ['required', 'string', 'max:255'],
            
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
