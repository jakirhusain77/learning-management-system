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
    public $name;
    public $url;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($team, $name, $url)
    {
        $this->team = $team;
        $this->name = $name;
        $this->url = $url;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('Studentbookacall::emails.team-member-invitation')
                    ->with([
                        'team' => $this->team,
                        'name' => $this->name,
                        'acceptUrl' => $this->url,
                    ]);
    }
}
