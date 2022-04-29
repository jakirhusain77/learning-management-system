<?php

namespace Modules\Assignment\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\Assignment\Entities\Assignment;
use Modules\Assignment\Http\Requests\StoreAssignmentRequest;
use Modules\Assignment\Http\Requests\UpdateAssignmentRequest;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\Assignment\Http\Traits\AssignmentTrait;
use Throwable;

class AssignmentController extends Controller
{
    use AssignmentTrait;

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return AssignmentResource::collection(
            $this->assignmentRepo->allWithSearch()
        );
    }

    /**
     * @param StoreAssignmentRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreAssignmentRequest $request): JsonResponse
    {
        $request->request->add(['created_by' => auth()->user()->id]);
        $assignment = DB::transaction(function () use ($request) {
            $topic = $this->topicRepository->create([
                'title' => $request->assignment_topic,
                'created_by' => $request->created_by
            ]);

            $request->request->add([
                'topic_id' => $topic->id,
                'assignment_code' => 'AL-' . $request->course_id
            ]);

            $assignment = $this->assignmentRepo->create(
                $request->only([
                    'course_id',
                    'assignment_code',
                    'assignment_type',
                    'topic_id',
                    'number_of_exercises',
                    'assignment_download_file',
                    'plagiarism',
                    'word_count',
                    'ref_assignment_no',
                    'status',
                    'package_id',
                    'created_by'
                ])
            );
            if (!empty($request->topic_content)) {
                foreach ($request->topic_content as $docDetail) {
                    $this->topicDocDetailRepo->create([
                        'topic_id' => $topic->id,
                        'title' => $docDetail['title'],
                        'link' => $docDetail['link'] ?? null,
                        'note' => $docDetail['note'] ?? null,
                        'created_by' => auth()->user()->id
                    ]);
                }
            }
            $this->attachTags($request, $assignment);
            $this->createAssignmentsForPackageStudents(
                $assignment->course_id,
                $assignment
            );
            return $assignment;
        });

        return apiResponse(
            [
                'assignment' => AssignmentResource::make($assignment->fresh())
            ],
            'Assignment created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateAssignmentRequest $request
     * @param Assignment $assignment
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(
        UpdateAssignmentRequest $request,
        Assignment $assignment
    ): JsonResponse {
        $request->request->add(['updated_by' => auth()->user()->id]);
        DB::transaction(function () use ($assignment, $request) {
            if ($request->has('assignment_topic')) {
                $this->topicRepository->update($assignment->topic_id, [
                    'title' => $request->assignment_topic,
                    'updated_by' => $request['updated_by']
                ]);
            }

            $assignment->update(
                $request->only([
                    'assignment_download_file',
                    'assignment_type',
                    'plagiarism',
                    'word_count',
                    'number_of_exercises',
                    'ref_assignment_no',
                    'status',
                    'updated_by'
                ])
            );

            if (!$request->has('topic_content')) {
                $this->topicDocDetailRepo->deleteAllRecordsWithId(
                    $assignment->topic_id
                );
            } else {
                $this->topicDocDetailRepo->deleteAllRecordsWithId(
                    $assignment->topic_id
                );
                foreach ($request->topic_content as $docDetail) {
                    $this->topicDocDetailRepo->create([
                        'topic_id' => $assignment->topic_id,
                        'title' => $docDetail['title'],
                        'link' => $docDetail['link'],
                        'note' => $docDetail['note'],
                        'created_by' => auth()->user()->id,
                        'updated_by' => auth()->user()->id
                    ]);
                }
            }
            $this->syncTags($request, $assignment);
        });

        return apiResponse(
            [
                'assignment' => AssignmentResource::make($assignment->fresh())
            ],
            'Assignment updated successfully'
        );
    }
}
