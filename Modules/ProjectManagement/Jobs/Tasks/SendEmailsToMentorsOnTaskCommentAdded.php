<?php

namespace Modules\ProjectManagement\Jobs\Tasks;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Modules\ProjectManagement\Emails\Tasks\CommentAddedOnTask;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Entities\ProjectMentor;

class SendEmailsToMentorsOnTaskCommentAdded implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(private Project $project, private $task)
    {
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $this->project->mentors()->chunkMap(function (ProjectMentor $mentor) {

            // send a mail to mentors
            Mail::to($mentor->user->email)->send(
                new CommentAddedOnTask($this->task)
            );
        });
    }
}
