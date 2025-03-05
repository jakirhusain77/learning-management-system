<?php

namespace Modules\Student\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class StudentPasswordGeneration extends Mailable implements ShouldQueue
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
        \Log::info("Message From Constructor.");
        \Log::info(json_encode($data));
        $this->data = $data;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        \Log::info("Message From Build");
        \Log::info(json_encode($this->data));

        return $this->markdown('emails.students.password-generated', [
            'full_name' => $this->data['full_name'],
            'email' => $this->data['email'],
            'password' => $this->data['password']
        ])->subject('Your Login Credentials for LawSikho Portal');
    }
}
