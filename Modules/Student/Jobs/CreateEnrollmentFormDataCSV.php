<?php

namespace Modules\Student\Jobs;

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
use Maatwebsite\Excel\Excel;
use Modules\Notification\Entities\BatchNotification;
use Modules\Notification\Entities\ChannelNotification;
use Modules\Notification\Entities\CourseNotification;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationCategory;
use Modules\Notification\Entities\NotificationChannel;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\NotificationUser;
use Modules\Notification\Entities\PackageNotification;
use Modules\Student\Emails\EnrollmentFormDataMail;
use Modules\Student\Entities\Student;
use Modules\Student\Exports\StudentExportWithEnrollmentForm;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;

class CreateEnrollmentFormDataCSV implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $data; // requested data
    public $user; // logged in suer

    public function __construct($data, User $user)
    {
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

            Mail::to($this->user->email)->queue(new EnrollmentFormDataMail($this->data));

            
            // $attachemntFile = asset('storage/uploads/enrollment-form-data/'.$filename);

            // $data["email"] = "aatmaninfotech@gmail.com";
            // $data["title"] = "From ItSolutionStuff.com";
            // $data["body"] = "This is Demo";

            // Mail::to('fahimsultan@gmail.com')->send(new EnrollmentFormDataMail($this->data));
            // Mail::to($data["email"])->queue(new EnrollmentFormDataMail($this->data));
            
                

                // $recipient = 'fahimsultan4@gmail.com';
                // Mail::to($recipient)->send(new CreateNotificationMail());
                // Log::info('Emailed order ');

        }, function () {
            // Could not obtain lock; this job will be re-queued
            return $this->release(2);
        });
    }
}
