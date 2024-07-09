<?php

namespace Modules\StudentBookACall\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class CancelBookingEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $booking;
    public $instructor;
    public $student;
    public $startTime;
    public $endTime;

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
        $this->startTime = $booking->start_time;
        $this->endTime = $booking->end_time;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('studentbookacall::emails.cancel-booking')
            ->with([
                  'booking' => $this->booking,
                'instructor_name' => $this->instructor->first_name,
                'student_name' => $this->student->first_name,
                'start_time' => $this->startTime,
                'end_time' => $this->endTime,
            ]);
    }
}


