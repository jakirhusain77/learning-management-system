<?php

namespace Modules\User\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;

class OtherAppMeetingIdUpdate implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected $email, protected $meetingId, protected $meetingStatus = null)
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $httpUrl = env('OTHER_APP_URL', 'https://skillarbitra-portal-api-development.lawsikho.dev');

        if($this->meetingStatus !== null){
            $dataForPush = [
                'user_email' => $this->email,
                'meeting_id' => $this->meetingId,
                'meeting_status' => $this->meetingStatus
            ];
        } else {
            $dataForPush =[
                'user_email' => $this->email,
                'meeting_id' => $this->meetingId
            ];
        }

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $httpUrl . '/api/v1/users/meeting-id-update-from-other-app',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $dataForPush,
        ));

        $response = curl_exec($curl);
        $err = curl_error($curl);

        curl_close($curl);

        if ($err) {
            Log::info([
                'message' => $err,
                'dir' => __CLASS__,
            ]);
        } else {
            Log::info([
                'message' => $response,
                'dir' => __CLASS__,
            ]);
        }
    }
}
