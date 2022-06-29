<?php

namespace Modules\Notification\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\Student\Entities\Student;

class CreateNotificationCommentMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    // private $comment;
    private $data;

    
    public function __construct($data)
    {
        $this->data = $data;
    }

    
    // public function build()
    // {
    //     return $this->markdown('emails.notification.test', [
    //         'comment' => $this->comment,
    //     ]);
    // }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject($this->data['title'])->view('emails.notification.comment')->with('data', $this->data);;
    }
}
