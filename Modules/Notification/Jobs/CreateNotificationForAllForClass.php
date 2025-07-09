<?php

namespace Modules\Notification\Jobs;

use App\Models\User;
use DB;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Modules\Notification\Entities\BatchNotification;
use Modules\Notification\Entities\ChannelNotification;
use Modules\Notification\Entities\CourseNotification;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\NotificationUser;
use Modules\Notification\Entities\PackageNotification;
use Modules\Notification\Mail\CreateNotificationMail;
use Throwable;

class CreateNotificationForAllForClass implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public $students,
        public array $data,
        public User $user
    ) {
    }

    /**
     * Execute the job.
     *
     * @return void
     * @throws Throwable
     */
    public function handle(): void
    {
        DB::transaction(function () {
            $notification = new Notification();
            $notification->title = $this->data['title'];
            $notification->content = $this->data['content'];
            $notification->category_id = $this->data['category_id'];
            $notification->created_by = $this->user->id;
            if ($this->data['radio'] == 'now') {
                $notification->sent_at = now();
                $notification->scheduled_time = now();
            } else {
                $notification->scheduled_time = date(
                    'Y-m-d H:i:s',
                    strtotime($this->data['scheduled_time'])
                );
            }
            $notification->status = 1; // 0 => pending, 1 => sent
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

            foreach ($this->students as $student) {
                $notification_user = new NotificationUser();
                $notification_user->notification_id = $notification_id;
                $notification_user->user_id = $student->id;
                $notification_user->save();

                Mail::to($student->email)->cc(env('ADMIN_EMAIL_ID'))->queue(
                    new CreateNotificationMail(
                        data: [
                            'title' => $this->data['title'],
                            'content' => $this->data['content'],
                            'user_name' => $student->full_name
                        ]
                    )
                );
            }

            if (isset($this->data['course_id'])) {
                foreach ($this->data['course_id'] as $course) {
                    $course_notification = new CourseNotification();
                    $course_notification->notification_id = $notification_id;
                    $course_notification->course_id = $course;
                    $course_notification->save();
                }
            }

            if (isset($this->data['batch_id'])) {
                foreach ($this->data['batch_id'] as $batch) {
                    // table => 'batch_notification'
                    $batch_notification = new BatchNotification();
                    $batch_notification->notification_id = $notification_id;
                    $batch_notification->batch_id = $batch;
                    $batch_notification->save();
                }
            }

            if (isset($this->data['package_id'])) {
                foreach ($this->data['package_id'] as $package) {
                    // table => 'package_notification'
                    $package_notification = new PackageNotification();
                    $package_notification->notification_id = $notification_id;
                    $package_notification->package_id = $package;
                    $package_notification->save();
                }
            }
        });
    }
}
