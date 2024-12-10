<?php

namespace Modules\Enrollment\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendMailForStudentsCountInBatch extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(private $batchName, private $courseName, private $userName)
    {
        //
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->markdown('emails.enrollment.studentcountinbatch', [
            'batch_name' => $this->batchName,
            'course_name' => $this->courseName,
            'student_name' => $this->userName
        ])->subject('Student count in course batch');
    }
}
