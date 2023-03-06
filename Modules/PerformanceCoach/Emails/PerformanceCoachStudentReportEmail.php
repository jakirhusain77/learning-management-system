<?php

namespace Modules\PerformanceCoach\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\Student\Entities\Student;

class PerformanceCoachStudentReportEmail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(
        protected Student $student,
        protected string $comment
    ) {
        //
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.pc.pc_not_allocated', [
            'student' => $this->student,
            'studentComment' => $this->comment
        ])->subject(
            'ALERT!! ' .
                $this->student->full_name .
                ' has reported that he/she is not yet allocated a Performance Coach'
        );
    }
}
