<?php

namespace Modules\Student\Emails;

use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class UpdateRevenueError extends Mailable
{
    use Queueable, SerializesModels;

    public $exception;

    /**
     * Create a new message instance.
     *
     * @param  Exception  $exception
     * @return void
     */
    public function __construct(private $email)
    {
        $this->email = $email;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->markdown('emails.students.update_revenue', [
            'email'=>$this->email
        ])->subject('Student Profile Update in revenue System');
    }
}
