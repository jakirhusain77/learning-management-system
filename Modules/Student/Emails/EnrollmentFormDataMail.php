<?php

namespace Modules\Student\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EnrollmentFormDataMail extends Mailable
{
    use Queueable, SerializesModels;

    public $attachemntFile;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($attachemntFile)
    {
        $this->attachemntFile = $attachemntFile;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->from('example@example.com', 'Example')
                ->view('emails.students.enrollment_form_data')
                ->attach($this->attachemntFile->getRealPath());
                // ->attach($this->attachemntFile);
        // return $this->view('view.name');
    }
}
