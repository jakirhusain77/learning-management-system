<?php

namespace Modules\Enrollment\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class AssignPreviouseAssignments extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(private $studentAssignments,private $studentName,private $courseName)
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
        return $this->view(
            'emails.student-assignments.created',[
                'studentAssignment'=> $this->studentAssignments,
                'studentName'=> $this->studentName,
                'course_name'=> $this->courseName
            ]
        )->subject('Your Assignments are created');
    }
}
