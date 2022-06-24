<?php

namespace Modules\Notification\Jobs;

use App\Models\User;
use DB;
use Modules\Notification\Mail\CreateNotificationMail;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Log;
use Modules\Notification\Entities\BatchNotification;
use Modules\Notification\Entities\ChannelNotification;
use Modules\Notification\Entities\CourseNotification;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationCategory;
use Modules\Notification\Entities\NotificationChannel;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\NotificationUser;
use Modules\Notification\Entities\PackageNotification;
use Modules\Student\Entities\Student;

class CreateNotificationForAll implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;


    public $result; // data from notification table
    public $data; // requested data
    public $user; // logged in suer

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

            DB::transaction(function () {
                // table => 'notification'
                $notification = new Notification();
                $notification->title = $this->data['title'];
                $notification->content = $this->data['content'];
                $notification->category_id = $this->data['category_id'];
                $notification->created_by = $this->user->id;
                if($this->data['radio'] == 'now'){
                    $notification->sent_at = now();
                    $notification->scheduled_time = now();
                } else{
                    $notification->scheduled_time = date('Y-m-d H:i:s',strtotime($this->data['scheduled_time']));
                }
                $notification->save();

                $notification_id = $notification->id;

                // table => 'notification_tag'
                $notification_tag = new NotificationTag();
                $notification_tag->notification_id = $notification_id;
                $notification_tag->tag_id = $this->data['tag_id'];
                $notification_tag->save();

                // table => 'channel_notification'
                $notification_channel = new ChannelNotification();
                $notification_channel->notification_id = $notification_id;
                $notification_channel->channel_id = $this->data['channel_id'];
                $notification_channel->save();

                for($i=0;$i<count($this->result);$i++){
                    // table => 'notification_user'
                    $notification_user = new NotificationUser();
                    $notification_user->notification_id = $notification_id;
                    $notification_user->user_id = $this->result[$i]->id;
                    $notification_user->save();
                    $data['title'] = $this->data['title'];
                    $data['content'] = $this->data['content'];
                    $data['user_name'] = $this->result[$i]->full_name;
                    Mail::to($this->result[$i]->email)->queue(new CreateNotificationMail(data: $data));
                }

                if(isset($this->data['course_id'])){
                    $course_id = explode(",",$this->data['course_id'][0]);
                    for($j=0;$j<count($course_id);$j++){
                        // table => 'course_notification'
                        $course_notification = new CourseNotification();
                        $course_notification->notification_id = $notification_id;
                        $course_notification->course_id = $course_id[$j];
                        $course_notification->save();
                    }
                }

                if(isset($this->data['batch_id'])){
                    $batch_id = explode(",",$this->data['batch_id'][0]);
                    for($j=0;$j<count($batch_id);$j++){
                        // table => 'batch_notification'
                        $batch_notification = new BatchNotification();
                        $batch_notification->notification_id = $notification_id;
                        $batch_notification->batch_id = $batch_id[$j];
                        $batch_notification->save();
                    }
                }

                if(isset($this->data['package_id'])){
                    $package_id = explode(",",$this->data['package_id'][0]);
                    for($j=0;$j<count($package_id);$j++){
                        // table => 'package_notification'
                        $package_notification = new PackageNotification();
                        $package_notification->notification_id = $notification_id;
                        $package_notification->package_id = $package_id[$j];
                        $package_notification->save();
                    }
                }
            });
            
                

                // $recipient = 'fahimsultan4@gmail.com';
                // Mail::to($recipient)->send(new CreateNotificationMail());
                // Log::info('Emailed order ');

        }, function () {
            // Could not obtain lock; this job will be re-queued
            return $this->release(2);
        });
    }
}
