<?php

namespace Modules\Enrollment\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Assignment\Entities\Assignment;
use Spatie\Activitylog\Models\Activity;
use Modules\StudentAssignment\Entities\StudentAssignment;


class HandleMissedAssignments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $enrollment;
    protected $userId;
    protected $request;



    public function __construct(Enrollment $enrollment , $request, $userId)
    {
        $this->enrollment = $enrollment;
        $this->userId = $userId;
        $this->request = $request;
    }

    public function handle()
    {
        try {
        // Get last deactivation activity
        $lastDeactivation = Activity::where('subject_type', Enrollment::class)
            ->where('subject_id', $this->enrollment->id)
            ->where('event', 'Enrollment Deactivated')
            ->latest()
            ->first();

        if ($lastDeactivation) {
            $deactivationDate = $lastDeactivation->created_at;
            $currentDate = now();

            $enrollments = Enrollment::where('course_id', $this->enrollment->course_id)
            ->where('batch_id', $this->enrollment->batch_id)
            ->where('status', Enrollment::ACTIVE)
            ->where('type', $this->enrollment->type)
            ->get();

            $enrollmentIds = $enrollments->pluck('id');


            // Get all assignments that were due after the last deactivation date
            $assignmentIds = StudentAssignment::whereIn('enrollment_id', $enrollmentIds)
                           ->whereBetween('created_at', [$deactivationDate, $currentDate])
                           ->whereNull('deleted_at')
                           ->pluck('assignment_id');

            

            $assignments = Assignment::whereIn('id', $assignmentIds)
                // ->where('assignment_type', '!=', Assignment::TYPE_WRITTEN)
                ->select('topic_id', 'id', 'number_of_exercises','assignment_type')
                ->groupBy('topic_id')
                ->get();

            if($assignments){
                $studentAssignments = [];
                    // Fetch relevant stduentAssignment data
                    $stduentAssignment = StudentAssignment::whereIn('assignment_id', $assignments->pluck('id')->all())->get();

                    // Create a map of assignment IDs to submission_last_date from stduentAssignment
                    $submit_counter = [];

                    foreach ($stduentAssignment as $item) {
                        $submit_counter[$item->assignment_id] = $item->submit_counter;
                    }


                $time = now();
                foreach($assignments as $assignment){
                    $submissionCounter = $submit_counter[$assignment->id] ?? null;


                    $studentAssignments[] = [
                        'enrollment_id' => $this->enrollment->id,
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
            }
        }
        } catch (\Exception $e) {
            \Log::error($e->getMessage());
        }
    }
}
