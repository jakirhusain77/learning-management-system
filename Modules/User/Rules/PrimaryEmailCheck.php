<?php

namespace Modules\User\Rules;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Facades\Http;

class PrimaryEmailCheck implements Rule
{

    protected $apiUrl;
    protected $apiKey;
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->apiUrl = env('MEETING_API_BASE_URL');
        $this->apiKey = env('API_KEY');
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        $apiUrl = $this->apiUrl . 'email-users';

        $response = Http::post($apiUrl, [
            'email' => $value
        ]);
        if ($response->successful()) {

            $data = $response->json();

            if (isset($data['data']) && $data['data'] > 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'The given Connect Email is already registered in Scheduling App, please use different one.';
    }
}
