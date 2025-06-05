<?php

namespace Modules\Enrollment\Jobs;

use Illuminate\Bus\Queueable;
use Modules\Enrollment\Emails\EnrollmentUpdated;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class EnrollmentDeactivationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected Collection $enrollments)
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $this->enrollments->each(function ($enrollment) {
            Mail::to($enrollment->student->email)->cc(env('ADMIN_EMAIL_ID'))->send(
                new EnrollmentUpdated($enrollment->status, $enrollment)
                        );
        });
    }
}

