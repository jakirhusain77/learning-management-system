<?php

namespace Modules\Student\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class StudentPasswordGeneration extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(private $data)
    {
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->markdown('emails.students.password-generated', [
            'full_name' => $this->data['full_name'],
            'email' => $this->data['email'],
            'password' => $this->data['password']
        ])->subject(' Student Password Generation. V1');
    }
}
