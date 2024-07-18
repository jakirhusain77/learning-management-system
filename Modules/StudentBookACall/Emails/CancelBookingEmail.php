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
    {// Assuming $this->startTime and $this->endTime are Carbon instances or can be parsed into Carbon instances
        $subject = "We're Sorry, Your Meeting Has Been Canceled";
        return $this->view('studentbookacall::emails.cancel-booking')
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


