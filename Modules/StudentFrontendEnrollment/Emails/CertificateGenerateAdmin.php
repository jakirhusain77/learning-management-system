<?php

namespace Modules\StudentFrontendEnrollment\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\CourseBatch\Entities\CourseBatch;

class CertificateGenerateAdmin extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    // private $data;
    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(private $course_name,private $batch,private $email,private $phone_no,private $name)
    {
        
    
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
       

        return $this->markdown('emails.student_frontend.certificategenerateadmin', [
            'course_name' => $this->course_name,
            'batch' => $this->batch,
            'email' => $this->email,
            'phone_no' => $this->phone_no,
            'name'  => $this->name
        ])->
        cc("k.jothiswari@lawsikho.in")->subject('Your Request Has Been Accepted For Certificate Generation');
    }
}