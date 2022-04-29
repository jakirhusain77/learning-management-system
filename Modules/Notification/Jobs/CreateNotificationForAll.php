<?php

namespace Modules\Notification\Jobs;

use Modules\Notification\Mail\CreateNotificationMail;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Log;
use Modules\Notification\Repositories\Interfaces\NotificationRepositoryInterface;
use Modules\Student\Entities\Student;

class CreateNotificationForAll implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;


    public $student;

    public function __construct(Student $student)
    {
        $this->student = $student;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        // $results = $this->notificationRepo->resultsForZipDownload();

        // Allow only 2 emails every 1 second
        Redis::throttle('any_key')->allow(2)->every(1)->then(function () {

            $recipient = 'fahimsultan4@gmail.com';
            Mail::to($recipient)->send(new CreateNotificationMail($this->student));
            Log::info('Emailed order '. $this->student->id);

        }, function () {
            // Could not obtain lock; this job will be re-queued
            return $this->release(2);
        });
    }
}
