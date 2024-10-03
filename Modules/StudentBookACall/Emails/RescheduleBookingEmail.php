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
    public $startTimeFormatted;
    public $endTimeFormatted;
    public $recipientName;
    public $timeZone;
    public $timeDifference;
    public $meeting_link;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($booking, $instructor, $student, $startTime, $endTime, $recipientName, $timeZone, $meeting_link, $timeDifference)
    {
        $this->booking = $booking;
        $this->instructor = $instructor;
        $this->student = $student;
        $this->recipientName = $recipientName;
        $this->timeZone = $timeZone;
        $this->meeting_link = $meeting_link;
        $this->timeDifference = $timeDifference;

        // Handle undefined keys
        $this->startTimeFormatted = $startTime ?? 'N/A';
        $this->endTimeFormatted = $endTime ?? 'N/A';
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
         $subject = "Your Meeting Has Been Rescheduled – New Time Inside!";

        return $this->view('studentbookacall::emails.reschedule-booking')
            ->with([
                'booking' => $this->booking,
                'instructor' => $this->instructor,
                'student' => $this->student,
                'startTime' => $this->startTimeFormatted,
                'endTime' => $this->endTimeFormatted,
                'recipientName' => $this->recipientName,
                'timeZone' => $this->timeZone,
                'meeting_link' => $this->meeting_link,
                'timeDifference' => $this->timeDifference,
            ])->subject($subject);
    }
}

