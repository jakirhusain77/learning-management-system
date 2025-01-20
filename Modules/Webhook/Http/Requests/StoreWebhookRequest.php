<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWebhookRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'webhook_event_id' => 'required|integer|exists:webhook_events,id', // Ensure the event exists
            'url' => 'required|url', // Validate the URL format
            'status' => 'required|boolean', // Ensure the status is either 0 or 1
            'secret' => 'required|string|min:32|max:64', // Ensure the secret is a valid string
        ];
    }

      /**
     * Customize the error messages.
     */
    public function messages(): array
    {
        return [
            'webhook_event_id.required' => 'The event field is required.',
            'webhook_event_id.exists' => 'The selected event is invalid.',
            'url.required' => 'The URL field is required.',
            'url.url' => 'The URL must be a valid URL format.',
            'status.required' => 'The status field is required.',
            'status.boolean' => 'The status must be either active (1) or inactive (0).',
            'secret.required' => 'The webhook secret is required.',
            'secret.string' => 'The webhook secret must be a valid string.',
            'secret.min' => 'The webhook secret must be at least 32 characters long.',
            'secret.max' => 'The webhook secret must not exceed 64 characters.',
        ];
    }
}
