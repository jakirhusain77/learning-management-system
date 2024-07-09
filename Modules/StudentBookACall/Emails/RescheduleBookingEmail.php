<?php

namespace Modules\StudentBookACall\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class RescheduleBookingEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $booking;
    public $instructor;
    public $student;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($booking, $instructor, $student)
    {
        $this->booking = $booking;
        $this->instructor = $instructor;
        $this->student = $student;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('studentbookacall::emails.reschedule-booking')
            ->with([
                'instructor_name' => $this->instructor->full_name,
                'student_name' => $this->student->full_name,
                'start_time' => $this->booking['start_time'],
                'end_time' => $this->booking['end_time'],
            ]);
    }
}

