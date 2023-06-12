<?php

namespace Modules\PerformanceCoach\Emails;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\Student\Entities\Student;

class PerformanceCoachStudentReportForIssue extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(
        protected Student $student,
        protected string $reason,
        protected string $comment,
        protected PerformanceCoachCallSchedule $call,
        protected User $performanceCoach,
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

        return $this->view('emails.pc.student_report_an_issue', [
            'student' => $this->student,
            'comment' => $this->comment,
            'reason' => $this->reason,
            'call' => $this->call,
            'pc' => $this->performanceCoach->full_name,
            'pc_phone'=> $this->performanceCoach->phone
        ])->subject(
            'ALERT!! ' .
                $this->student->full_name .
                ' has reported an issue.'
        );
    }
}
