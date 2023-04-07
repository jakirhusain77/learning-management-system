<?php

namespace Modules\PerformanceCoach\Emails;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PerformanceCoachStudentReAllocationEmail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(protected User $pc, protected User $oldPc)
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
        return $this->view('emails.pc.student_re_allocation', [
            'pc' => $this->pc,
            'oldPc' => $this->oldPc
        ])->subject(
            'You have been reallocated to ' .
                $this->pc->full_name .
                ' from your earlier performance coach ' .
                $this->oldPc->full_name
        );
    }
}
