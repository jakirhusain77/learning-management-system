<?php

namespace Modules\StudentBookACall\Emails;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class CreateBookMail extends Mailable
{
    use Queueable, SerializesModels;

    public $booking;
    public $instructor;
    public $student;
    public $startTime;
    public $endTime;
    public $recipientName;
    public $startTimeFormatted;
    public $endTimeFormatted;
    public $timeZone;
    public $timeDifference;
    public  $meeting_link;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($booking, $instructor, $student, $startTime, $endTime, $recipientName,$timeZone,$meeting_link,$timeDifference)
    {
        $this->booking = $booking;
        $this->instructor = $instructor;
        $this->student = $student;
        $this->startTime = $startTime;
        $this->endTime = $endTime;
        $this->recipientName = $recipientName;
        $this->timeZone = $timeZone;
        $this->meeting_link = $meeting_link;
        $this->timeDifference = $timeDifference;

        $this->startTimeFormatted = Carbon::parse($this->startTime)->format('F j, Y g:i A');
        $this->endTimeFormatted = Carbon::parse($this->endTime)->format('F j, Y g:i A');
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $subject = "Exciting News! Your Meeting is Scheduled";

        return $this->view('studentbookacall::emails.create-booking')
                    ->with([
                        'booking' => $this->booking,
                        'instructor' => $this->instructor,
                        'student' => $this->student,
                        'startTime' => $this->startTimeFormatted,
                        'endTime' => $this->endTimeFormatted,
                        'recipientName' => $this->recipientName,
                        'timeZone' => $this->timeZone,
                        'meeting_link'=> $this->meeting_link,
                        'timeDifference' => $this->timeDifference,
                    ])
                    ->subject($subject); // Set the email subject here
    }
}
