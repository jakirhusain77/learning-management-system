<?php

namespace Modules\Package\Listeners;

use Modules\Package\Events\PackageUpdateStudentCompleted;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Package\Emails\CourseAndAssignmentsToStudentForPackageUpdate;
use Illuminate\Support\Facades\Auth;





class SendPackageUpdateEmailNotification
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
     * @param PackageUpdateStudentCompleted $event
     * @return void
     */
    public function handle(PackageUpdateStudentCompleted $event)
    {
        $userEmail = $event->userEmail;
        // Check if both events are completed
        // if ($packageUpdateEvent->isCompleted()) {
            // Send an email to the authenticated user
            log::info('event is in listner');
            log::info($userEmail);
            Mail::to($userEmail)->send(new CourseAndAssignmentsToStudentForPackageUpdate());
        // }
    }
}
