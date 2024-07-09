<?php

namespace Modules\StudentBookACall\Emails;

use Carbon\Carbon;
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
        // Assuming $this->booking['start_time'] and $this->booking['end_time'] are already in a format that Carbon can parse
        $startTimeFormatted = Carbon::parse($this->booking['start_time'])->format('F j, Y g:i A');
        $endTimeFormatted = Carbon::parse($this->booking['end_time'])->format('F j, Y g:i A');

        return $this->view('studentbookacall::emails.reschedule-booking')
            ->with([
                'instructor_name' => $this->instructor->full_name,
                'student_name' => $this->student->full_name,
                'start_time' => $startTimeFormatted,
                'end_time' => $endTimeFormatted,
            ]);
    }
}

