<?php

namespace Modules\Enrollment\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;
use Modules\Assignment\Entities\Assignment;
use Modules\Enrollment\Entities\Enrollment;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Illuminate\Support\Facades\DB;
use Modules\StudentAssignment\Emails\StudentAssignmentCreated;
use Modules\Enrollment\Emails\AssignPreviouseAssignments;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Modules\Course\Entities\Course;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\FirstAssignmentSendLog;

class BatchsAssignmentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $id;
    protected $userId;
    protected $request;
    protected $studentEmail;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($request, $id, $userId, $studentEmail)
    {
        $this->userId = $userId;
        $this->id = $id;
        $this->request = $request;
        $this->studentEmail = $studentEmail;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $status = [
            Enrollment::NORMAL_ENROLLMENT,
            Enrollment::BOOTCAMP_ENROLLMENT
        ];

        try {
                // Fetch enrollments based on specified conditions
                    $enrollments = Enrollment::where('course_id', $this->request['course_id'])
                        ->where('batch_id', $this->request['batch_id'])
                        ->where('status', Enrollment::ACTIVE)
                        ->whereIn('type', $status)
                        ->get();

                    $enrollmentIds = $enrollments->pluck('id');


                    $assignmentIds = StudentAssignment::whereIn('enrollment_id', $enrollmentIds)
                                   ->whereNull('deleted_at')
                                   ->pluck('assignment_id');

                    

                    $assignments = Assignment::whereIn('id', $assignmentIds)
                        ->where('assignment_type', '!=', Assignment::TYPE_WRITTEN)
                        ->select('topic_id', 'id', 'number_of_exercises','assignment_type')
                        ->groupBy('topic_id')
                        ->get();

                if ($assignments) {
                    $studentAssignments = [];
                    // Fetch relevant stduentAssignment data
                    $stduentAssignment = StudentAssignment::whereIn('assignment_id', $assignments->pluck('id')->all())->get();

                    // Create a map of assignment IDs to submission_last_date from stduentAssignment
                    $submit_counter = [];

                    foreach ($stduentAssignment as $item) {
                        $submit_counter[$item->assignment_id] = $item->submit_counter;
                    }
                    $time = now();
                    $assignmentId = null;
                    $conditionMet = false;
                    foreach ($assignments as $assignment) {
                        if(!$conditionMet && $assignment->assignment_type == Assignment::TYPE_SUBJECTIVE)
                        {
                            $assignmentId = $assignment->id;
                            $conditionMet = true;
                        }

                        $submissionCounter = $submit_counter[$assignment->id] ?? null;

                        $studentAssignments[] = [
                            'enrollment_id' => $this->id,
                            'assignment_id' => $assignment->id,
                            'submit_counter' => $submissionCounter,
                            'submission_last_date' => $this->request['submission_last_date'],
                            'number_of_exercises' => $assignment->number_of_exercises,
                            'created_by' => $this->userId,
                            'created_at' => $time,
                            'updated_at' => $time,
                        ];
                    }

                    StudentAssignment::insert($studentAssignments);

                    $check_if_enrollment_exist = FirstAssignmentSendLog::where('enrollment_id', $this->id)
                        ->where('course_id', $this->request['course_id'])
                        ->where('batch_id', $this->request['batch_id'])
                        ->first();
                    if(!$check_if_enrollment_exist && $assignmentId){
                        $this->addFirstAssignmentLog($assignmentId);
                    }
                    $studentName = Student::where('email',$this->studentEmail)->select('full_name');
                    $courseName = Course::where('id',$this->request['course_id'])->select('course_name');
                    Mail::to($this->studentEmail)->queue(
                        new AssignPreviouseAssignments($studentAssignments,$courseName,$studentName)
                    );
                }

        } catch (\Exception $e) {
            Log::error($e->getMessage());
        }
    }

    public function addFirstAssignmentLog($assignmentId)
    {
        $studentAssignmentId = StudentAssignment::where('assignment_id', $assignmentId)
                    ->where('enrollment_id', $this->id)
                    ->first();

        $fasl = new FirstAssignmentSendLog();
        $fasl->enrollment_id = $this->id;
        $fasl->assignment_id = $studentAssignmentId->id;
        $fasl->course_id = $this->request['course_id'];
        $fasl->batch_id = $this->request['batch_id'];
        $fasl->first_assignment_send_at = date('Y-m-d');
        $fasl->status =
        FirstAssignmentSendLog::status_1;
        $fasl->save();

    }
}
