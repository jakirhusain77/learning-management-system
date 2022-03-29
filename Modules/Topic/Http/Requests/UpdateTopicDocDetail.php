<?php

namespace Modules\Topic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTopicDocDetail extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'topic_id' => ['nullable', 'exists:topics,id'],
            'title' => 'nullable|string|max:255',
            'link' => 'nullable|url',
            'note' => 'nullable|string'
        ];
    }

    public function validated(): array
    {
        return array_merge(parent::validated(), [
            'updated_by' => auth()->user()->id
        ]);
    }
}
