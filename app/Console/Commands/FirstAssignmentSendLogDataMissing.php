<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Assignment\Entities\Assignment;
use Modules\Enrollment\Entities\Enrollment;
use Modules\StudentAssignment\Entities\FirstAssignmentSendLog;
use Modules\StudentAssignment\Entities\StudentAssignment;

class FirstAssignmentSendLogDataMissing extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'NpsIssueFix:FirstAssignmentSendLogDataMissing';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Data missging for NPS in First Assignmet Send Log';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        // Get Enrollments
        $enrollments = Enrollment::query()->lazy(200);
        // $enrollments = Enrollment::where('id', 16760)->get();
        // $enrollments = Enrollment::whereIn('id', [16546, 16680, 16708, 16740])->get();

        foreach ($enrollments as $enrollment) {
            // Get Subjective Assignment
            $check_if_enrollment_exist = StudentAssignment::query()
                ->whereRelation(
                    'assignment',
                    'assignment_type',
                    Assignment::TYPE_SUBJECTIVE
                )
                ->where('enrollment_id', $enrollment->id)
                ->whereNotNull('created_at')
                ->orderBy('created_at', 'asc')
                ->first();

            // CHECK IF THE ASSIGNMENT TYPE IS SUBJECTIVE FOR FIRST_ASSIGNMENT_SENDING_LOG
            if ($check_if_enrollment_exist) {
                if (
                    $check_if_enrollment_exist->assignment->assignment_type ==
                    Assignment::TYPE_SUBJECTIVE
                ) {
                    $logAlreadyAdded = FirstAssignmentSendLog::query()
                        ->where('enrollment_id', $enrollment->id)
                        ->where('batch_id', $enrollment->batch_id)
                        ->where('course_id', $enrollment->course_id)
                        ->get();

                    if (count($logAlreadyAdded)) {
                        echo "Enrollment:" . $enrollment->id . " -already added! \n";
                    } else {

                        $fasl =   new FirstAssignmentSendLog();
                        $fasl->enrollment_id = $enrollment->id;
                        $fasl->assignment_id = $check_if_enrollment_exist->id;
                        $fasl->course_id = $enrollment->course_id;
                        $fasl->batch_id = $enrollment->batch_id;
                        $fasl->first_assignment_send_at = date(
                            'Y-m-d',
                            strtotime($check_if_enrollment_exist->created_at)
                        );
                        $fasl->created_at = $check_if_enrollment_exist->created_at;
                        $fasl->status =
                            FirstAssignmentSendLog::status_1;
                        $fasl->save();

                        echo "Enrollment: " . $enrollment->id . " - added successfully \n";
                    }
                }
            }
        }

        return 0;
    }
}
