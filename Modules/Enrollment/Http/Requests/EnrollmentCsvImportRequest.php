<?php

namespace Modules\Enrollment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EnrollmentCsvImportRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'file' => 'required|file|mimetypes:text/csv,
            text/plain,
            application/csv,
            text/comma-separated-values,
            application/excel,
            application/vnd.ms-excel,
            application/vnd.msexcel,
            text/anytext,
            application/octet-stream,
            application/txt'
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
