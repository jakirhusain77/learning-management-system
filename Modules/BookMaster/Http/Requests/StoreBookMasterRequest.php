<?php

namespace Modules\BookMaster\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\BookMaster\Entities\Book;
use Modules\BookMaster\Entities\BookMaster;
use Modules\Enrollment\Entities\Enrollment;

class StoreBookMasterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'book_name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:255'],
            'is_sent' => [
                'required',
                Rule::in([Book::SEND_ABLE, Book::NOT_SEND_ABLE])
            ],
            'course_id' => ['required', 'integer', 'exists:courses,id']
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
