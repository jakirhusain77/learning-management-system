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
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;

class ProjectGroupStudentMappingJob implements ShouldQueue
{
    use Dispatchable,
        InteractsWithQueue,
        Queueable,
        SerializesModels,
        kanboardTrait;

    private int $courseId;
    private int $batchId;
    private int $groupId;
    private EnrollmentRepositoryInterface $enrollmentRepo;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(
        int $courseId,
        int $batchId,
        int $groupId,
        EnrollmentRepositoryInterface $enrollmentRepo
    ) {
        $this->courseId = $courseId;
        $this->batchId = $batchId;
        $this->groupId = $groupId;
        $this->enrollmentRepo = $enrollmentRepo;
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
                    'role' => 'app-admin',
                    'password' => 'lsmentoradmin'
                ]);
                $enrollment->student->update([
                    'kanboard_id' => $createUserResponse->json('result')
                ]);

                $this->addToGroup(
                    $this->groupId,
                    $createUserResponse->json('result')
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
}
