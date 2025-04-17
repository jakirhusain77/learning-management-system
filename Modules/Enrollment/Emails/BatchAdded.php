<?php

namespace Modules\Enrollment\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BatchAdded extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    // private $data;
    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(private $batch_name, private $course_name, private $studentName)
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
       

        return $this->markdown('emails.enrollment.batchadd', [
            'batch_name' => $this->batch_name,
            'course_name' => $this->course_name,
            'student_name' => $this->studentName
            ])->subject(' You are Successfully Enrolled in new batch '.$this->batch_name);
    }
}