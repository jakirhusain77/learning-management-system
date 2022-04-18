<?php

namespace Modules\InternalNotes\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\InternalNotes\Entities\StudentInternalNotes;

class StoreStudentInternalNotesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'student_id' => ['required','integer'],
            'notes' => ['required', 'string', 'max:255'],
            
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
