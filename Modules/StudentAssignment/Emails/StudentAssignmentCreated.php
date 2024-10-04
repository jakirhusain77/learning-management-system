<?php

namespace Modules\StudentAssignment\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\StudentAssignment\Entities\StudentAssignment;

class StudentAssignmentCreated extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(private StudentAssignment $studentAssignment,private $studentName,private $course_name)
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
        return $this->markdown('emails.student-assignments.created', [
            'studentAssignment' => $this->studentAssignment,
            'student_name' => $this->studentName,
            'course_name' => $this->course_name
        ]);
    }
}
