<?php

namespace Modules\Enrollment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EnrollmentCsvImportRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'file' => 'required|file|mimes:csv,xlsx,xls,txt'
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
