<?php

namespace Modules\Result\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class ResultSendMail extends Mailable
{
    use Queueable, SerializesModels;

    private $data;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject(' Assignment Score & Feedback for ' . $this->data['courseName'] . ' | ' . $this->data['batchName'])->view('emails.result.student_mail')->with(   
            'data',
            $this->data
        );
    }
}
