<?php

namespace Modules\Enrollment\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EnrollmentUpdated extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(private $status,private $enrollment)    {
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $status = $this->status ? 'Activated' : 'Deactivated';
        return $this->subject(' Batch ' . $status . ' for ' . $this->enrollment->course->course_name .
            (isset($this->enrollment->batch) ? ' & ' . $this->enrollment->batch->batch_date : ''))
            ->markdown('emails.enrollment.updated', [
                'status' => $status,
                'enrollment' => $this->enrollment
            ]);
    }
}
