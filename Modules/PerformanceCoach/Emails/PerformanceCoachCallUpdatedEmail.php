<?php

namespace Modules\PerformanceCoach\Emails;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\Student\Entities\Student;

class PerformanceCoachCallUpdatedEmail extends Mailable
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
        protected string $dateTime,
        protected int $slotsCountBeforeUpdate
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
        return $this->view('emails.pc.call_updated', [
            'pc' => $this->pc,
            'student' => $this->student,
            'dateTime' => $this->dateTime,
            'slotsCountBeforeUpdate' => $this->slotsCountBeforeUpdate
        ])->subject('Call schedule is assigned a new date time');
    }
}
