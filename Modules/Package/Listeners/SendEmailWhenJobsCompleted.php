<?php

namespace Modules\Package\Listeners;

use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;
use Modules\Package\Events\PackageUpdateStudentCompleted;
use Modules\Package\Events\PackageEnrollmentStudentAssignmentsCompleted;
use Modules\Package\Emails\CourseAndAssignmentsToStudentForPackageUpdate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;



class SendEmailWhenJobsCompleted
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  object  $event
     * @return void
     */
    public function handle(PackageUpdateStudentCompleted $packageUpdateEvent, PackageEnrollmentStudentAssignmentsCompleted $packageEnrollmentEvent)
    {
        $user = auth()->user();

        // Check if both events are completed
        if ($packageUpdateEvent->isCompleted()) {
            // Send an email to the authenticated user
            log::info('event is in listner');
            Mail::to($user->email)->send(new CourseAndAssignmentsToStudentForPackageUpdate());
        }
    }
}
