<?php

namespace Modules\StudentBookACall\Emails;

use Carbon\Carbon;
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
    {// Assuming $this->startTime and $this->endTime are Carbon instances or can be parsed into Carbon instances
        $startTimeFormatted = Carbon::parse($this->startTime)->format('F j, Y g:i A');
        $endTimeFormatted = Carbon::parse($this->endTime)->format('F j, Y g:i A');

    return $this->view('studentbookacall::emails.cancel-booking')
        ->with([
            'booking' => $this->booking,
            'instructor_name' => $this->instructor->full_name,
            'student_name' => $this->student->full_name,
            'start_time' => $startTimeFormatted,
            'end_time' => $endTimeFormatted,
        ]);
    }
}


