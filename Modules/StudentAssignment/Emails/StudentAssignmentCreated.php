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
    protected StudentAssignment $studentAssignment;
    protected string $studentName;
    protected string $course_name;

/**
 * Create a new message instance.
 *
 * @return void
 */
public function __construct(StudentAssignment $studentAssignment, string $studentName, string $course_name)
{
    $this->studentAssignment = $studentAssignment;
    $this->studentName = $studentName;
    $this->course_name = $course_name;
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
            'studentName' => $this->studentName,
            'course_name' => $this->course_name
        ]);
    }
}
