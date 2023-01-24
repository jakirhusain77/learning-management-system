<?php

namespace Modules\StudentProfile\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AddressUpdated extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(private $changedAddress, private $student)
    {
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.students.address_updated', [
            'changedAddress'    => $this->changedAddress,
            'student'           => $this->student
        ]);
    }
}
