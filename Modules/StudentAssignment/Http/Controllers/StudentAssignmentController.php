<?php

namespace Modules\StudentAssignment\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Http\Requests\StoreRequest;
use Modules\StudentAssignment\Http\Requests\UpdateRequest;
use Modules\StudentAssignment\Http\Resources\StudentAssignmentResource;
use Modules\StudentAssignment\Http\Traits\StudentAssignmentTrait;
use Throwable;

class StudentAssignmentController extends Controller
{
    use StudentAssignmentTrait;

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return StudentAssignmentResource::collection(
            $this->studentAssignmentRepo->allWithSearch()
        );
    }

    /**
     * @param StoreRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreRequest $request): JsonResponse
    {
        $request->request->add(['created_by' => auth()->user()->id]);
        // If we found a topic then
        if (
            $topic = $this->topicRepo->find(
                'title',
                $request['assignment_topic']
            )
        ) {
            $studentAssignment = DB::transaction(function () use (
                $topic,
                $request
            ) {
                foreach ($request['enrollment_ids'] as $id) {
                    $enrollment = $this->enrollmentRepo->find('id', $id);
                    // create assignment
                    $assignment = $this->createAssignment(
                        $request,
                        $topic->id,
                        $enrollment
                    );
                    // Attach Tags to Assignment
                    $this->attachTags($request, $assignment);
                    // create student assignment
                    $this->createStudentAssignment(
                        $request,
                        $id,
                        $assignment->id
                    );
                }
            });
            return $this->apiResponse(
                [],
                'Student Assignments created successfully',
                statusCode: 201
            );
        }

        // If we didn't find a topic then
        $studentAssignment = DB::transaction(function () use ($request) {
            $topic = $this->topicRepo->create([
                'title' => $request['assignment_topic'],
                'created_by' => $request['created_by']
            ]);
            foreach ($request['enrollment_ids'] as $id) {
                $enrollment = $this->enrollmentRepo->find('id', $id);

                // create assignment
                $assignment = $this->createAssignment(
                    $request,
                    $topic->id,
                    $enrollment
                );

                // Attach Tags to Assignment
                $this->attachTags($request, $assignment);

                // create student assignment

                $this->createStudentAssignment($request, $id, $assignment->id);
            }
        });
        return $this->apiResponse(
            [],
            'Student Assignments created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateRequest $request
     * @param $id
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateRequest $request, $id): JsonResponse
    {
        if (
            !($studentAssignment = $this->studentAssignmentRepo->findById($id))
        ) {
            return $this->apiResponse(
                [],
                'Student Assignment Not Found',
                'error',
                404
            );
        }
        $request->request->add(['updated_by' => auth()->user()->id]);
        $topic = $this->topicRepo->findById(
            $studentAssignment->assignment->topic_id
        );
        DB::transaction(function () use (
            $studentAssignment,
            $id,
            $topic,
            $request
        ) {
            $this->topicRepo->update(
                $topic->id,
                $request->only(['title', 'updated_by'])
            );
            $this->studentAssignmentRepo->update(
                $id,
                $request->only([
                    'submission_last_date',
                    'number_of_exercises',
                    'updated_by'
                ])
            );
            $this->assignmentRepo->update(
                $studentAssignment->assignment_id,
                $request->only([
                    'assignment_download_file',
                    'assignment_type',
                    'plagiarism',
                    'word_count',
                    'updated_by'
                ])
            );
            $this->syncTags($request, $studentAssignment->assignment);
        });
        return $this->apiResponse(
            [
                'student_assignment' => StudentAssignmentResource::make(
                    $this->studentAssignmentRepo->findById($id)
                )
            ],
            'Student Assignment updated successfully'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        if (
            !($studentAssignment = $this->studentAssignmentRepo->findById($id))
        ) {
            return $this->apiResponse(
                [],
                'Student Assignment Not Found',
                'error',
                404
            );
        }
        if ($studentAssignment->status !== StudentAssignment::STATUS_ACTIVE) {
            return $this->apiResponse(
                [],
                'Student Assignment with status active only can be deleted',
                'error',
                404
            );
        }
        $this->studentAssignmentRepo->delete($id);
        return $this->apiResponse(
            [],
            'Student Assignment deleted successfully'
        );
    }
}
