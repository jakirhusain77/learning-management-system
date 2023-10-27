<?php

namespace Modules\StudentFrontendEnrollment\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CertificateGenerate extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    // private $data;
    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(private $course_name)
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
       

        return $this->markdown('emails.student_frontend.certificategenerate', [
            'course_name' => $this->course_name
        ])->subject('Your Request Has Been Accepted For Certificate Generation');
    }
}