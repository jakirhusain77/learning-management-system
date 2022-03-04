<?php

namespace Modules\StudentAssignment\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Excel;
use Modules\Assignment\Repositories\Interfaces\AssignmentRepositoryInterface;
use Modules\StudentAssignment\Exports\AssignmentExport;
use Modules\StudentAssignment\Http\Requests\StoreRequest;
use Modules\StudentAssignment\Http\Requests\UpdateRequest;
use Modules\StudentAssignment\Http\Resources\StudentAssignmentResource;
use Modules\StudentAssignment\Http\Traits\StudentAssignmentTrait;
use Modules\StudentAssignment\Repositories\Interfaces\StudentAssignmentRepositoryInterface;
use Modules\Topic\Repositories\Interfaces\TopicRepositoryInterface;
use Throwable;

class StudentAssignmentController extends Controller
{
    use StudentAssignmentTrait;

    private StudentAssignmentRepositoryInterface $studentAssignmentRepo;
    private TopicRepositoryInterface $topicRepo;
    private AssignmentRepositoryInterface $assignmentRepo;
    private Excel $excel;

    public function __construct(
        StudentAssignmentRepositoryInterface $studentAssignmentRepo,
        TopicRepositoryInterface $topicRepo,
        AssignmentRepositoryInterface $assignmentRepo,
        Excel $excel
    ) {
        $this->studentAssignmentRepo = $studentAssignmentRepo;
        $this->topicRepo = $topicRepo;
        $this->assignmentRepo = $assignmentRepo;
        $this->excel = $excel;
    }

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
                $assignment = $this->createAssignment($request, $topic->id);
                return $this->createStudentAssignment(
                    $request,
                    $assignment->id
                );
            });
            return $this->apiResponse(
                [
                    'student_assignment' => StudentAssignmentResource::make(
                        $studentAssignment
                    )
                ],
                'Student Assignment created successfully',
                statusCode: 201
            );
        }

        $studentAssignment = DB::transaction(function () use ($request) {
            $topic = $this->topicRepo->create([
                'title' => $request['assignment_topic'],
                'created_by' => $request['created_by']
            ]);
            $assignment = $this->createAssignment($request, $topic->id);
            return $this->createStudentAssignment($request, $assignment->id);
        });
        return $this->apiResponse(
            [
                'student_assignment' => StudentAssignmentResource::make(
                    $this->studentAssignmentRepo->findById(
                        $studentAssignment->id
                    )
                )
            ],
            'Student Assignment created successfully',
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
            $this->topicRepo->update($topic->id, [
                'title' => $request['assignment_topic'],
                'updated_by' => $request['updated_by']
            ]);
            $this->studentAssignmentRepo->update($id, [
                'submission_last_date' => $request['submission_last_date'],
                'number_of_exercises' => $request['number_of_exercises'],
                'updated_by' => $request['updated_by']
            ]);
            $this->assignmentRepo->update($studentAssignment->assignment_id, [
                'assignment_download_file' =>
                    $request['assignment_download_file'],
                'assignment_type' => $request['assignment_type'],
                'plagiarism' => $request['plagiarism'],
                'word_count' => $request['word_count'],
                'updated_by' => $request['updated_by']
            ]);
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

    public function export()
    {
        return $this->excel->download(
            new AssignmentExport($this->studentAssignmentRepo),
            'assignments.csv',
            Excel::CSV
        );
    }
}
