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
    public function __construct(private $batchName, private $courseName, private $studentCount)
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
        return $this->view('emails.enrollment.studentcountinbatch', [
            'batchName' => (string) $this->batchName,
            'courseName' => (string) $this->courseName,
            'studentCount' => $this->studentCount
        ])->subject('Student count in course batch');
    }
}
