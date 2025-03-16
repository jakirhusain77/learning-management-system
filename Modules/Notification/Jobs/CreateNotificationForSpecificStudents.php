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
use Modules\Enrollment\Entities\Enrollment;
use Modules\Notification\Entities\BatchNotification;
use Modules\Notification\Entities\ChannelNotification;
use Modules\Notification\Entities\CourseNotification;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\NotificationUser;
use Modules\Notification\Entities\PackageNotification;
use Modules\Notification\Mail\CreateNotificationMail;
use Modules\Student\Entities\Student;
use Throwable;

class CreateNotificationForSpecificStudents implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        protected array $requestData,
        protected User $user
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
        $students = Student::query()
            ->courseBatchAndPackageFilterForNotifications($this->requestData)
            ->when(!empty($this->requestData['student_id']), function ($query) {
                $query->whereIn('id', $this->requestData['student_id']);
            })
            ->searchForListing($this->requestData)
            ->isActive()
            ->select(['id', 'full_name', 'email'])
            ->with(['enrollments'])
            ->get();

        // check if the students count is 0
        if ($students->count() != 0) {
            DB::transaction(function () use ($students) {
                $notification = new Notification();
                $notification->title = $this->requestData['title'];
                $notification->content = $this->requestData['content'];
                $notification->category_id = $this->requestData['category_id'];
                $notification->created_by = $this->user->id;
                if ($this->requestData['radio'] == 'now') {
                    $notification->sent_at = now();
                    $notification->scheduled_time = now();
                } else {
                    $notification->sent_at = now();
                    $notification->scheduled_time = date(
                        'Y-m-d H:i:s',
                        strtotime($this->requestData['scheduled_time'])
                    );
                }
                $notification->save();

                $notification_id = $notification->id;

                // table => 'notification_tag'
                $notification_tag = new NotificationTag();
                $notification_tag->notification_id = $notification_id;
                $notification_tag->tag_id = $this->requestData['tag_id'];
                $notification_tag->save();

                // table => 'channel_notification'
                $notification_channel = new ChannelNotification();
                $notification_channel->notification_id = $notification_id;
                $notification_channel->channel_id =
                    $this->requestData['channel_id'];
                $notification_channel->save();

                foreach ($students as $student) {
                    $notification_user = new NotificationUser();
                    $notification_user->notification_id = $notification_id;
                    $notification_user->user_id = $student->id;
                    $notification_user->save();

                    Mail::to($student->email)->cc(env('ADMIN_EMAIL_ID'))->send(
                        new CreateNotificationMail(
                            data: [
                                'title' => $this->requestData['title'],
                                'content' => $this->requestData['content'],
                                'user_name' => $student->full_name
                            ]
                        )
                    );
                }

                if (isset($this->requestData['course_id'])) {
                    foreach ($this->requestData['course_id'] as $course) {
                        $course_notification = new CourseNotification();
                        $course_notification->notification_id = $notification_id;
                        $course_notification->course_id = $course;
                        $course_notification->save();
                    }
                }

                if (isset($this->requestData['batch_id'])) {
                    foreach ($this->requestData['batch_id'] as $batch) {
                        // table => 'batch_notification'
                        $batch_notification = new BatchNotification();
                        $batch_notification->notification_id = $notification_id;
                        $batch_notification->batch_id = $batch;
                        $batch_notification->save();
                    }
                }

                if (isset($this->requestData['package_id'])) {
                    foreach ($this->requestData['package_id'] as $package) {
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
}
