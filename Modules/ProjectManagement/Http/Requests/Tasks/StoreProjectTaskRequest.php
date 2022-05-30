<?php

namespace Modules\ProjectManagement\Http\Requests\Tasks;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjectTaskRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date' => [
                'nullable',
                'before_or_equal:end_date',
                'date',
                'date_format:Y-m-d'
            ],
            'column_id' => ['required', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,docx', 'max:10480'],
            'end_date' => [
                'required',
                'date',
                'after_or_equal:today',
                'date_format:Y-m-d'
            ],
            'time_estimate' => ['required', 'integer', 'min:1'],
            'all_students' => ['nullable', 'in:1'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['required_with:student_ids', 'numeric']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
