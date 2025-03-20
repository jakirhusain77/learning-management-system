<?php

namespace Modules\Auth\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncUserWithLMS implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private $user) {}

    public function handle()
    {
        try {
            $loginLms = $this->lmsCurl(1, [
                'JSONString' => '{ "username": "subhadeep@lawsikho.in", "password": "9804053550", "persistent_login": true }'
            ]);
            
            if (isset($loginLms['code']) && $loginLms['code'] == 200 && isset($loginLms['user'])) {
                $getUser = $this->lmsCurl(
                    2,
                    ['apikey:' . $loginLms['user']['apikey'], 'ORGID: 792'],
                    $this->user->email
                );
                
                if (isset($getUser['tutors'][0]['user_id'])) {
                    $this->user->update(['edmingle_id' => $getUser['tutors'][0]['user_id']]);
                }
            }
        } catch (\Exception $e) {
            if (app()->bound('sentry')) {
                app('sentry')->captureException($e);
            }
        }
    }

    private function lmsCurl($type, $data, $params = '')
    {
        $curl = curl_init();
        if ($type == 1) {
            curl_setopt_array($curl, [
                CURLOPT_URL => 'https://lawsikho.edmingle.com/nuSource/api/v1/tutor/login',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => $data
            ]);
        } else {
            curl_setopt_array($curl, [
                CURLOPT_URL =>
                'https://lawsikho.edmingle.com/nuSource/api/v1/organization/tutors?search=' .
                    $params,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'GET',
                CURLOPT_HTTPHEADER => $data
            ]);
        }
        $response = curl_exec($curl);

        curl_close($curl);
        return json_decode($response, true);
    }
} 