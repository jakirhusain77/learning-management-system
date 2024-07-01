<?php

namespace Modules\StudentBookACall\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class InviteTeamMember extends Mailable
{
    use Queueable, SerializesModels;

    public $team;
    public $acceptUrl;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($team, $acceptUrl)
    {
        $this->team = $team;
        $this->acceptUrl = $acceptUrl;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('studentbookacall::emails.team-member-invitation')
                    ->with([
                        'team' => $this->team,
                        'acceptUrl' => $this->acceptUrl,
                    ]);
    }
}
