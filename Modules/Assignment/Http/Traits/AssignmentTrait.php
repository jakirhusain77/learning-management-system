<?php

namespace Modules\Assignment\Http\Traits;

use Illuminate\Http\JsonResponse;
use Modules\Assignment\Http\Requests\DeactivateMultipleRequest;
use Modules\Assignment\Repositories\Interfaces\AssignmentRepositoryInterface;
use Modules\AssignmentTag\Entities\Tag;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\StudentAssignment\Repositories\Interfaces\StudentAssignmentRepositoryInterface;
use Modules\Topic\Repositories\Interfaces\TopicDocDetailRepositoryInterface;
use Modules\Topic\Repositories\Interfaces\TopicRepositoryInterface;

trait AssignmentTrait
{
    private AssignmentRepositoryInterface $assignmentRepo;
    private TopicRepositoryInterface $topicRepository;
    private TopicDocDetailRepositoryInterface $topicDocDetailRepo;
    private TagRepositoryInterface $tagRepo;
    private EnrollmentRepositoryInterface $enrollmentRepo;
    private StudentAssignmentRepositoryInterface $studentAssignmentRepo;

    public function __construct(
        AssignmentRepositoryInterface $assignmentRepo,
        TopicRepositoryInterface $topicRepository,
        TopicDocDetailRepositoryInterface $topicDocDetailRepo,
        TagRepositoryInterface $tagRepo,
        EnrollmentRepositoryInterface $enrollmentRepo,
        StudentAssignmentRepositoryInterface $studentAssignmentRepo
    ) {
        $this->assignmentRepo = $assignmentRepo;
        $this->topicRepository = $topicRepository;
        $this->topicDocDetailRepo = $topicDocDetailRepo;
        $this->tagRepo = $tagRepo;
        $this->enrollmentRepo = $enrollmentRepo;
        $this->studentAssignmentRepo = $studentAssignmentRepo;
    }

    /**
     * @param $request
     * @param $assignment
     * @return void
     */
    public function attachTags($request, $assignment): void
    {
        if ($request->has('tags')) {
            foreach ($request->tags as $item) {
                if ($item['key'] == 0) {
                    $newTag = $this->tagRepo->create([
                        'type' => Tag::ASSIGNMENT_TAG,
                        'name' => $item['value'],
                        'status' => Tag::ACTIVE,
                        'created_by' => auth()->user()->id
                    ]);
                    $assignment->tags()->attach($newTag->id, []);
                } elseif ($tag = $this->tagRepo->findById($item['key'])) {
                    $assignment->tags()->attach($tag->id, []);
                }
            }
        }
    }

    /**
     * @param $request
     * @param $assignment
     * @return void
     */
    public function syncTags($request, $assignment): void
    {
        if ($request->has('tags')) {
            $tagIds = collect([]);
            foreach ($request->tags as $item) {
                if ($item['key'] == 0) {
                    $newTag = $this->tagRepo->create([
                        'type' => Tag::ASSIGNMENT_TAG,
                        'name' => $item['value'],
                        'status' => Tag::ACTIVE,
                        'created_by' => auth()->user()->id
                    ]);
                    $tagIds->push($newTag->id);
                } elseif ($tag = $this->tagRepo->findById($item['key'])) {
                    $tagIds->push($tag->id);
                }
            }
            $assignment->tags()->sync($tagIds->all());
        }
    }

    /**
     * @param DeactivateMultipleRequest $request
     * @return JsonResponse
     */
    public function deactivateMultiple(
        DeactivateMultipleRequest $request
    ): JsonResponse {
        $this->assignmentRepo->deactivateMultiple($request->ids);
        return apiResponse([], 'Assignments deleted successfully');
    }

    public function createAssignmentsForPackageStudents($courseId, $assignment)
    {
        $students = $this->enrollmentRepo->enrollmentsWithASpecificCourseId(
            $courseId
        );
        foreach ($students as $student) {
            $this->studentAssignmentRepo->create([
                'enrollment_id' => $student->id,
                'assignment_id' => $assignment->id,
                'number_of_exercises' => $assignment->number_of_exercises,
                'created_by' => auth()->user()->id
            ]);
        }
    }

    /**
     * @return JsonResponse
     */
    public function getAssignmentCounts(): JsonResponse
    {
        
        $submittedAssignment = $this->assignmentRepo->allWithSearchSubmittedCount();
        $activeAssignment = $this->assignmentRepo->allWithSearchCreatedCount();

        return apiResponse(
            [
                'submitted_assignment' => $submittedAssignment,
                'created_assignment' => $activeAssignment
            ],
            'Successfull',
            200
        );
    }

}
