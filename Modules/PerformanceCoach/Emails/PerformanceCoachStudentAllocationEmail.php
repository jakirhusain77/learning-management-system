<?php

namespace Modules\PerformanceCoach\Emails;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class PerformanceCoachStudentAllocationEmail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(protected User $pc)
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
        return $this->view('emails.pc.student_allocation', [
            'pc' => $this->pc
        ])->subject(
            'You have been assigned ' .
                $this->pc->full_name .
                ' as your Performance coach'
        );
    }
}
