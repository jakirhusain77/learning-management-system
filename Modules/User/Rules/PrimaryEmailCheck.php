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
    public function __construct(protected $user_email, protected $is_instructor = null)
    {
        $this->apiUrl = env('MEETING_API_BASE_URL');
        $this->apiKey = env('API_KEY');
        $this->user_email = $user_email;
        $this->is_instructor = $is_instructor;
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

        if($this->user_email == $value){
            return true;
        }

        if($this->is_instructor != null && $this->is_instructor != 'false'){
            $response = Http::post($apiUrl, [
                'email' => $value
            ]);
            if ($response->successful()) {
    
                $data = $response->json();
    
                if (isset($data['data']) && $data['data'] > 0) {
                    return false;
                }
            }
        }

        $resp = Http::post($apiUrl, [
            'email' => $this->user_email
        ]);

        if ($resp->successful()) {

            $data1 = $resp->json();

            if (isset($data1['data']) && $data1['data'] > 0) {

                $response = Http::post($apiUrl, [
                    'email' => $value
                ]);
                if ($response->successful()) {
        
                    $data = $response->json();
        
                    if (isset($data['data']) && $data['data'] > 0) {
                        return false;
                    }
                }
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
