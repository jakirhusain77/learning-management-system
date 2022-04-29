<?php

namespace Modules\Notification\Jobs;

use App\Models\User;
use Modules\Notification\Mail\CreateNotificationMail;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Log;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationCategory;
use Modules\Notification\Entities\NotificationUser;
use Modules\Student\Entities\Student;

class CreateNotificationForAll implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;


    public $result;
    public $data;
    public $user;

    public function __construct($result, array $data, User $user)
    {
        $this->result = $result;
        $this->data = $data;
        $this->user = $user;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
            Redis::throttle('any_key')->allow(2)->every(1)->then(function () {
                $notification = new Notification();
                $notification->title = $this->data['title'];
                $notification->content = $this->data['content'];
                $notification->category_id = $this->data['category_id'];
                $notification->created_by = $this->user->id;
                $notification->save();

                $notification_id = $notification->id;
                for($i=0;$i<count($this->result);$i++){
                    $notification_user = new NotificationUser();
                    $notification_user->notification_id = $notification_id;
                    $notification_user->user_id = $this->result[$i]->id;
                    $notification_user->save();
                }
                    

                    // $recipient = 'fahimsultan4@gmail.com';
                    // Mail::to($recipient)->send(new CreateNotificationMail());
                    // Log::info('Emailed order ');

            }, function () {
                // Could not obtain lock; this job will be re-queued
                return $this->release(2);
            });
    }
}
