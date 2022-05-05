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
    private $comment;
    
    public function __construct($comment)
    {
        $this->comment = $comment;
    }

    
    public function build()
    {
        return $this->markdown('emails.notification.test', [
            'comment' => $this->comment,
        ]);
    }
}
