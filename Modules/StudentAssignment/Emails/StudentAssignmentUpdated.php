<?php

namespace Modules\StudentAssignment\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\StudentAssignment\Entities\StudentAssignment;

class StudentAssignmentUpdated extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(private StudentAssignment $studentAssignment, private string $studentName, private string $course_name, private string $topic_name)
    {
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->markdown('emails.student-assignments.updated', [
            'studentAssignment' => $this->studentAssignment,
            'studentName' => $this->studentName,
            'course_name' => $this->course_name,
            'topic_name' => $this->topic_name
        ])->subject('Assignment Updated');
    }
}
