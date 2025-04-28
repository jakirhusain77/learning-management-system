<?php

namespace Modules\Enrollment\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Entities\Student;

class BootcampEnrollmentCreated extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(private $bootcamp_name, private Student $student)
    {
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return  $this->subject('New Bootcamp Added')
        ->markdown('emails.enrollment.bootcamp.created', [
            'bootcamp_name' => $this->bootcamp_name,
            'student'       => $this->student
        ]);
    }
}
