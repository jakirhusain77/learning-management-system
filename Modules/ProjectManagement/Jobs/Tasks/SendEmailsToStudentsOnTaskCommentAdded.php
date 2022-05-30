<?php

namespace Modules\ProjectManagement\Jobs\Tasks;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Modules\ProjectManagement\Emails\Tasks\CommentAddedOnTask;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;

class SendEmailsToStudentsOnTaskCommentAdded implements ShouldQueue
{
    use Dispatchable,
        InteractsWithQueue,
        Queueable,
        SerializesModels,
        kanboardTrait;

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
     * @throws RequestException
     */
    public function handle()
    {
        $students = collect(
            $this->getGroupMembers($this->project->kan_group_id)->json('result')
        );
        if ($students->count() > 0) {
            $students->map(function ($student) {
                Mail::to($student['email'])->send(
                    new CommentAddedOnTask($this->task)
                );
            });
        }
    }
}
