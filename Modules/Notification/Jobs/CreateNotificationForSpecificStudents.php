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
      //  protected User $user,
        protected int $notification_id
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
                

                foreach ($students as $student) {
                    $notification_user = new NotificationUser();
                    $notification_user->notification_id = $this->notification_id;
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

               
            });
        }
    }
}
