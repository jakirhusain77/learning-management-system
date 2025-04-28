<?php

namespace Modules\Student\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class StatusActivated extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    // private $data;
    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(private $status,private $student,private $studentData)
    {
        
        // $this->data = $data;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
       

        return $this->markdown('emails.students.activated', [
            'status' => $this->status,
            'student' => $this->student,
            'studentData' => $this->studentData
        ])->subject(' Access Reactivated');
    }
}