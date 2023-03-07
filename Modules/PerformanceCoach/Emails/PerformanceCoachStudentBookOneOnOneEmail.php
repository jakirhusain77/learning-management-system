<?php

namespace Modules\PerformanceCoach\Emails;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\Student\Entities\Student;

class PerformanceCoachStudentBookOneOnOneEmail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(
        protected User $pc,
        protected Student $student,
        protected string $dateTime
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
        return $this->view('emails.pc.student_book_one_on_one_call', [
            'pc' => $this->pc,
            'student' => $this->student,
            'dateTime' => $this->dateTime
        ])->subject(
            '1 on 1 call booked / Call schedule is assigned a new date time'
        );
    }
}
