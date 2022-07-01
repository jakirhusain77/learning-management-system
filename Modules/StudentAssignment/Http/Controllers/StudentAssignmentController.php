<?php

namespace Modules\StudentAssignment\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Maatwebsite\Excel\Excel;
use Modules\Assignment\Repositories\Interfaces\AssignmentRepositoryInterface;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\Result\Repositories\Interfaces\ResultExerciseScoreRepositoryInterface;
use Modules\Result\Repositories\Interfaces\ResultRepositoryInterface;
use Modules\StudentAssignment\Emails\StudentAssignmentUpdated;
use Modules\StudentAssignment\Entities\FirstAssignmentSendLog;
use Modules\StudentAssignment\Entities\StudentAssignment;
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

    public function __construct(
        private StudentAssignmentRepositoryInterface $studentAssignmentRepo,
        private TopicRepositoryInterface $topicRepo,
        private AssignmentRepositoryInterface $assignmentRepo,
        private Excel $excel,
        private EnrollmentRepositoryInterface $enrollmentRepo,
        private TagRepositoryInterface $tagRepo,
        private ResultRepositoryInterface $resultRepo,
        private ResultExerciseScoreRepositoryInterface $resultExerciseRepo
    ) {
    }

    /**
     * @return mixed
     */
    public function index(): mixed
    {
        return StudentAssignmentResource::collection(
            $this->studentAssignmentRepo->allWithSearch()
        )->additional([
            'meta' => [
                'submitted_assignment' => $this->studentAssignmentRepo->allWithSearchSubmittedCount(),
                'created_assignment' => $this->studentAssignmentRepo->allWithSearchCreatedCount()
            ]
        ]);
    }

    /**
     * @param StoreRequest $request
     * @return mixed
     * @throws Throwable
     */
    public function store(StoreRequest $request): mixed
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
                    /** checking If same topic assignment Already exists for specific enrollment */
                    
                    $checkEnrollmentTopic = $this->studentAssignmentRepo->checkEnrollmentTopic($enrollment->id,$topic->id);
                    if($checkEnrollmentTopic){
                        continue;
                    }

                    // create assignment
                    $assignment = $this->createAssignment(
                        $request,
                        $topic->id,
                        $enrollment
                    );
                    // Attach Tags to Assignment
                    $this->attachTags($request, $assignment);
                    // create student assignment
                    $student_assignment = $this->createStudentAssignment(
                        $request,
                        $id,
                        $assignment->id
                    );
                    $check_if_enrollment_exist = StudentAssignment::where('enrollment_id', $id)->get();
                    if(count($check_if_enrollment_exist) == 1){
                        $course_batch = Enrollment::where('id', $id)->first();
                        $fasl = new FirstAssignmentSendLog();
                        $fasl->enrollment_id = $id;
                        $fasl->assignment_id = $student_assignment->id;
                        $fasl->course_id = $course_batch->course_id;
                        $fasl->batch_id = $course_batch->batch_id;
                        $fasl->first_assignment_send_at = date('Y-m-d', strtotime($student_assignment->created_at));
                        $fasl->status = FirstAssignmentSendLog::status_1;
                        $fasl->save();
                    }
                }
            });
            return apiResponse(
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

                $student_assignment = $this->createStudentAssignment($request, $id, $assignment->id);

                $check_if_enrollment_exist = StudentAssignment::where('enrollment_id', $id)->get();
                if(count($check_if_enrollment_exist) == 1){
                    $course_batch = Enrollment::where('id', $id)->first();
                    $fasl = new FirstAssignmentSendLog();
                    $fasl->enrollment_id = $id;
                    $fasl->assignment_id = $student_assignment->id;
                    $fasl->course_id = $course_batch->course_id;
                    $fasl->batch_id = $course_batch->batch_id;
                    $fasl->first_assignment_send_at = date('Y-m-d', strtotime($student_assignment->created_at));
                    $fasl->status = FirstAssignmentSendLog::status_1;
                    $fasl->save();
                }
            }
        });
        return apiResponse(
            [],
            'Student Assignments created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateRequest $request
     * @param StudentAssignment $studentAssignment
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(
        UpdateRequest $request,
        StudentAssignment $studentAssignment
    ): JsonResponse {
        $request->request->add(['updated_by' => auth()->user()->id]);
        $topic = $this->topicRepo->findById(
            $studentAssignment->assignment->topic_id
        );
        DB::transaction(function () use ($studentAssignment, $topic, $request) {
            $this->topicRepo->update(
                $topic->id,
                $request->only(['title', 'updated_by'])
            );
            $this->studentAssignmentRepo->update(
                $studentAssignment->id,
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
                    'number_of_exercises',
                    'word_count',
                    'updated_by'
                ])
            );
            $this->syncTags($request, $studentAssignment->assignment);

            // Send the Mail to Student
            Mail::to($studentAssignment->enrollment->student->email)->queue(
                new StudentAssignmentUpdated($studentAssignment)
            );

            // Send the Mail to Admin
            Mail::to(env('ADMIN_EMAIL'))->queue(
                new StudentAssignmentUpdated($studentAssignment)
            );
        });
        return apiResponse(
            [
                'student_assignment' => StudentAssignmentResource::make(
                    $studentAssignment->fresh()
                )
            ],
            'Student Assignment updated successfully'
        );
    }

    /**
     * @param StudentAssignment $studentAssignment
     * @return JsonResponse
     * @throws Throwable
     */
    public function destroy(StudentAssignment $studentAssignment): JsonResponse
    {
        if (
            $studentAssignment->status === StudentAssignment::STATUS_SUBMITTED
        ) {
            return apiResponse(
                [],
                'Student Assignment with status Submitted cannot be deleted',
                'error',
                404
            );
        }
        $studentAssignment->delete();
        return apiResponse([], 'Student Assignment deleted successfully');
    }
}
