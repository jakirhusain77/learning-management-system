<?php

namespace Modules\Assignment\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Modules\Assignment\Entities\Assignment;
use Modules\Assignment\Http\Requests\DeactivateMultipleRequest;
use Modules\Assignment\Jobs\AssignmentCSVDownloadStart;
use Modules\Assignment\Repositories\Interfaces\AssignmentRepositoryInterface;
use Modules\AssignmentTag\Entities\Tag;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\StudentAssignment\Repositories\Interfaces\StudentAssignmentRepositoryInterface;
use Modules\Topic\Repositories\Interfaces\TopicDocDetailRepositoryInterface;
use Modules\Topic\Repositories\Interfaces\TopicRepositoryInterface;
use Throwable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

trait AssignmentTrait
{
    private AssignmentRepositoryInterface $assignmentRepo;
    private TopicRepositoryInterface $topicRepository;
    private TopicDocDetailRepositoryInterface $topicDocDetailRepo;
    private TagRepositoryInterface $tagRepo;
    private EnrollmentRepositoryInterface $enrollmentRepo;
    private StudentAssignmentRepositoryInterface $studentAssignmentRepo;

    public function __construct(
        AssignmentRepositoryInterface        $assignmentRepo,
        TopicRepositoryInterface             $topicRepository,
        TopicDocDetailRepositoryInterface    $topicDocDetailRepo,
        TagRepositoryInterface               $tagRepo,
        EnrollmentRepositoryInterface        $enrollmentRepo,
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
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->assignmentRepo->allWithSearchWithOutPaginationCount();

        $response = [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];

        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
           
            $totalAfterCursor = $this->assignmentRepo->allWithSearchCountWithPreviousPageCursor(
                $cursor->id,
                ['*']
            );
            $response = [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];

            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->assignmentRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                $response = [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }
        }
        
        return $response;
    }

    /**
     * @param $request
     * @param $assignment
     * @return void
     */
    public function syncTags($request, $assignment): void
    {
        if (!$request->has('tags')) {
            $assignment->tags()->sync([]);
        } else {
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

    /**
     * @throws Throwable
     */
    public function createAssignment($request)
    {
        $request->request->add(['created_by' => auth()->user()->id]);
        return DB::transaction(function () use ($request) {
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

            $assignment->update([
                'assignment_code' =>
                'AL-' . $assignment->course_id . '-' . $assignment->id
            ]);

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
     * @throws Throwable
     */
    public function updateAssignment($request, Assignment $assignment): void
    {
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
    }
    public function export(Request $request, $course_id): mixed
    {
        $data = Validator::make($request->all(), [
            'data' => ['nullable', 'array'],
        ])->validate();

        AssignmentCSVDownloadStart::dispatch(
            $request?->user(),
            $request?->all(),
            $data['data'] ?? [],
            $course_id
        )->onQueue('default_medium');

        return apiResponse('', 'Assignment Csv file exporting started');
    }
}
