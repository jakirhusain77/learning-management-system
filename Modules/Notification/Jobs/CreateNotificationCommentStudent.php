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
use Modules\Notification\Entities\NotificationComment;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\NotificationUser;
use Modules\Notification\Entities\PackageNotification;
use Modules\Notification\Mail\CreateNotificationCommentMail;
use Modules\Student\Entities\Student;

class CreateNotificationCommentStudent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;


    public $result; // notification id
    public $data; // requested data
    public $user; // logged in suer

    public function __construct($result, array $data, Student $user)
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
                // $notification_comment = new NotificationComment();
                // $notification_comment->notification_id = $this->result;
                // $notification_comment->parent_id = $this->data['parent_id'] ? $this->data['parent_id'] : null;
                // $notification_comment->comment = $this->data['comment'];
                // $notification_comment->created_by = $this->user->id;
                // $notification_comment->user_type = NotificationComment::USER_TYPE_2;
                // $notification_comment->save();

                // send mail to the correspond users
                // $users = NotificationComment::where('notification_id', $this->result)->where('user_type', NotificationComment::USER_TYPE_2)->groupBy('created_by')->get();
                $users = NotificationUser::where('notification_id', $this->result)->whereNotIn('user_id', [$this->user->id])->get();
                
                if(count($users)>0){
                    foreach($users as $val){
                        $email = Student::where('id', $val->user_id)->first();
                        $data['title'] = "New Comment Added";
                        $data['content'] = $this->data['comment'];
                        $data['user_name'] = $this->user->full_name;
                        $data['student'] = $email;
                        Mail::to($email->email)->cc(env('ADMIN_EMAIL_ID'))->queue(new CreateNotificationCommentMail($data));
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
