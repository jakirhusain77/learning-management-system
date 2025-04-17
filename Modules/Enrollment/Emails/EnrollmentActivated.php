<?php

namespace Modules\Enrollment\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\Enrollment\Entities\Enrollment;

class EnrollmentActivated extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(private $status,private Enrollment $enrollment)
    {
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject('Batch Activated for' . $this->enrollment->course->course_name . ' & ' . $this->enrollment->batch->batch_date)
        ->markdown('emails.enrollment.activated', [
            'status' => $this->status,
            'enrollment' => $this->enrollment
        ]);
    }
}
