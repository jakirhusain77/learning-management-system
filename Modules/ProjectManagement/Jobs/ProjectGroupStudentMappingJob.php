<?php

namespace Modules\ProjectManagement\Jobs;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\ProjectManagement\Emails\ProjectCreated;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;

class ProjectGroupStudentMappingJob implements ShouldQueue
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
    public function __construct(
        private int $courseId,
        private int $batchId,
        private Project $project,
        private int $groupId,
        private EnrollmentRepositoryInterface $enrollmentRepo
    ) {
    }

    public function handle(): void
    {
        $enrollments = $this->enrollmentRepo->enrollmentsWithASpecificCourseIdAndBatchId(
            $this->courseId,
            $this->batchId
        );

        $enrollments->map(function ($enrollment) {
            if (is_null($enrollment->student->kanboard_id)) {
                $createUserResponse = $this->createUser([
                    'username' => $enrollment->student->email,
                    'name' => $enrollment->student->full_name,
                    'email' => $enrollment->student->email,
                    'role' => 'app-user',
                    'password' => 'lsmentoradmin'
                ]);
                $kanboardId = $createUserResponse->json('result');
                $enrollment->student->update([
                    'kanboard_id' => $kanboardId
                ]);

                $this->addUserToGroup($kanboardId, $enrollment);
            } else {
                $this->addUserToGroup(
                    $enrollment->student->kanboard_id,
                    $enrollment
                );
            }
        });
    }

    /**
     * @param $groupId
     * @param $userId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function addToGroup($groupId, $userId): PromiseInterface|Response
    {
        return $this->addGroupMember($groupId, $userId);
    }

    /**
     * @param int $kanboardId
     * @param $enrollment
     * @return void
     * @throws RequestException
     */
    private function addUserToGroup(int $kanboardId, $enrollment): void
    {
        $this->addToGroup($this->groupId, $kanboardId);


        $project_update = Project::find($this->project['id']); 
        $project_update->status = Project::STATUS_ACTIVE;        
        $project_update->save();

        // send Email to Student
        Mail::to($enrollment->student->email)->send(
            new ProjectCreated($this->project)
        );
    }
}
