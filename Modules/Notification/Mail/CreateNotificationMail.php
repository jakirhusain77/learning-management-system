<?php

namespace Modules\Notification\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\Student\Entities\Student;

class CreateNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    
    public function __construct(Student $student)
    {
        $this->student = $student;
    }

    
    public function build()
    {
        return $this->markdown('emails.notification.test');
    }
}
