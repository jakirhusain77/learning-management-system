<?php

namespace Modules\Topic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTopicDocDetail extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'topic_id' => 'required|exists:topics,id',
            'title' => 'required|string|max:255',
            'link' => 'required|url',
            'note' => 'required|string'
        ];
    }

    /**
     * @return array
     */
    public function validated(): array
    {
        return array_merge(parent::validated(), [
            'created_by' => auth()->user()->id
        ]);
    }
}
