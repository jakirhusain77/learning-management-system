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

class AssignOldAssignments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $id;
    protected $userId;
    protected $request;
    protected $studentEmail;
    protected $enrollmentId;


    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($request, $id, $userId, $studentEmail,$enrollmentId)
    {
        $this->userId = $userId;
        $this->id = $id;
        $this->request = $request;
        $this->studentEmail = $studentEmail;
        $this->enrollmentId = $enrollmentId;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        log::info($this->request);
        $status = [
            Enrollment::NORMAL_ENROLLMENT,
            Enrollment::BOOTCAMP_ENROLLMENT
        ];

        try {
                // $enrollment = $this->enrollmentRepo->findById($this->id);
                // log::info($enrollment);
                // log::info($enrollment->student->email);

                $enrollments = Enrollment::where('course_id', $this->request['course_id'])
                        ->where('batch_id', $this->request['batch_id'])
                        ->where('status', Enrollment::ACTIVE)
                        ->whereIn('type', $status)
                        ->get();

                $assignmentIds = StudentAssignment::whereIn('enrollment_id', $enrollments->pluck('id'))
                         ->pluck('assignment_id');

                $assignments = Assignment::whereIn('id', $assignmentIds)
                        ->select('topic_id', 'id', 'number_of_exercises')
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
                    foreach ($assignments as $assignment) {
                        $submissionCounter = $submit_counter[$assignment->id] ?? null;

                        $studentAssignments[] = [
                            'enrollment_id' => $this->id,
                            'assignment_id' => $assignment->id,
                            'submit_counter' => $submissionCounter,
                            'submission_last_date' => $this->request['submission_last_date'],
                            'number_of_exercises' => $assignment->number_of_exercises,
                            'created_by' =>$this->userId,
                            'created_at' => $time,
                            'updated_at' => $time,
                        ];
                    }

                    StudentAssignment::insert($studentAssignments);

                    // Mail::to($this->studentEmail)->queue(
                    //     new AssignPreviouseAssignments()
                    // );

                    $studentAssignmentIds = StudentAssignment::where('enrollment_id', $this->enrollmentId)
                    ->whereHas('assignment', function ($query) use ($assignments) {
                        $query->whereIn('topic_id', $assignments->pluck('topic_id'));
                    })
                    ->pluck('id');

                    $assignmentIds = $studentAssignmentIds->toArray();

                    StudentAssignment::where('enrollment_id', $this->enrollmentId)
                        ->whereNotIn('id', $assignmentIds)
                        ->update([
                            'enrollment_id' => $this->id
                        ]);
                }


        } catch (\Exception $e) {
            Log::error($e->getMessage());
        }
    }
}
