<?php

namespace Modules\ProjectManagement\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Modules\ProjectManagement\Emails\Tasks\TaskAddedMailToAdmin;
use Modules\ProjectManagement\Emails\Tasks\TaskCreated;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Entities\ProjectTaskStudentFiles;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;
use Modules\ProjectManagement\Jobs\Tasks\SendEmailsToMentorsOnTaskCreation;
use Modules\ProjectManagement\Notifications\ProjectTaskCreationCompleted;

class StudentTaskCreationJob implements ShouldQueue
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
    public function __construct(protected array $data, private Project $project)
    {
    }

    /**
     * Execute the job.
     *
     * @return void
     * @throws RequestException
     */
    public function handle(): void
    {
        foreach ($this->data['student_ids'] as $student) {
            $this->data['owner_id'] = $student;

            $response = $this->createTask($this->data);

            $user = $this->getUser($student)->json('result');

            Mail::to($user['email'])->send(new TaskCreated($this->data));

            if (array_key_exists('fileName', $this->data)) {

                $taskFile = $this->createTaskFile(
                    $this->data['project_id'],
                    $response->json('result'),
                    $this->data['fileName'],
                    $this->data['fileContent']
                )->json('result');

                if ($taskFile !== false) {
                    ProjectTaskStudentFiles::query()->create([
                        'student_id' => $student,
                        'file_id' => $taskFile,
                        'file_name' => $this->data['fileName']
                    ]);
                }
            }
        }

        Mail::to('admin@ipleaders.in')->send(
            new TaskAddedMailToAdmin($this->data)
        );

        SendEmailsToMentorsOnTaskCreation::dispatchIf(
            $this->project->mentors()->count() > 0,
            $this->project,
            $this->data
        );

        // Notify admin user that task creation is completed
        auth()
            ->user()
            ?->notify(new ProjectTaskCreationCompleted());
    }
}
