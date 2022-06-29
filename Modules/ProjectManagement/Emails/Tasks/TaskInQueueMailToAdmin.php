<?php

namespace Modules\ProjectManagement\Emails\Tasks;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\ProjectManagement\Entities\Project;

class TaskInQueueMailToAdmin extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(private Project $project)
    {
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->markdown('emails.projects.tasks.task_in_queue_mail_to_admin', [
            'project' => $this->project
        ])->subject('Task creation is in Queue');
    }
}
