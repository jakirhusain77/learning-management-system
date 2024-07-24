<?php

namespace Modules\StudentBookACall\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class UserRegisteredInSchedulingApp extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $url;

    public function __construct($user, $url)
    {
        $this->user = $user;
        $this->url = $url;
    }

    public function build()
    {
        $subject = "You're Invited: Register Now for Our Scheduling App";

        return $this->view('studentbookacall::emails.user-registered')
                    ->with([
                        'name' => $this->user->first_name,
                        'url' => $this->url
                    ])->subject($subject);
    }
}
