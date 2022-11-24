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
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:255', 'unique:books,sku'],
            // 'is_send_able' => [
            //     'required',
            //     Rule::in([Book::SEND_ABLE, Book::NOT_SEND_ABLE])
            // ],
            'course_id' => 'required|array',
            'course_id.*.key' => [Rule::requiredIf($this->has('course_id')), 'integer'],
            'course_id.*.value' => [
                Rule::requiredIf($this->has('course_id')),
                'integer',
                'exists:courses,id'
            ],
            'delivery_start_date' => 'required|array',
            'delivery_start_date.*.key' => [Rule::requiredIf($this->has('delivery_start_date')), 'integer'],
            'delivery_start_date.*.value' => [
                Rule::requiredIf($this->has('delivery_start_date')),
                'date',
                'date_format:Y-m-d'
            ]
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
