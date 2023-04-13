<?php

namespace Modules\PerformanceCoach\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\Student\Entities\Student;

class PerformanceCoachStudentRequestForResumeEmail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(protected Student $student)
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
            'emails.pc.performance_coach_student_request_for_resume_email',
            [
                'student' => $this->student
            ]
        )->subject(
            'ALERT!! ' .
                $this->student->full_name .
                ' has requested to resume their performance coaching.'
        );
    }
}
