<?php

namespace Modules\StudentAssignment\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AssignmentResubmit extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    // private $data;
    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(private $assignmentCode,private $studentName,private $courseName)    {
        
        // $this->data = $data;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
       

        return $this->markdown('emails.student-assignments.resubmit', [
            'assignmentCode' => $this->assignmentCode,
            'studentName' => $this->studentName,
            'courseName' => $this->courseName
        ])->subject('Resubmit the Assignment');
    }
}