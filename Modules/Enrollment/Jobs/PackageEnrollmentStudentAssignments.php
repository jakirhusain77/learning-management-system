<?php

namespace Modules\Enrollment\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentSendingLog\Entities\AssignmentLog;
use Modules\AssignmentSendingLog\Entities\AssignmentLogMapping;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Package\Events\PackageEnrollmentStudentAssignmentsCompleted;

class PackageEnrollmentStudentAssignments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(protected $enrollment, protected int $userId)
    {
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $libraryAssignments = Assignment::query()
            ->where('course_id', $this->enrollment->course_id)
            ->groupBy('topic_id')
            ->orderBy('id', 'ASC')
            ->get();
        foreach ($libraryAssignments as $value) {
            $assignmentLog = AssignmentLog::create([
                'process_id' => time(),
                'assignment_type' => 'N',
                'server_request' => json_encode(request()->server()),
                'created_by' => $value->created_by
            ]);

            $newLibraryAssignment = Assignment::query()->create([
                'course_id' => $value->course_id,
                'assignment_code' => $value->assignment_code,
                'assignment_type' => $value->assignment_type,
                'number_of_exercises' => $value->number_of_exercises,
                'topic_id' => $value->topic_id,
                'assignment_download_file' => $value->assignment_download_file,
                'plagiarism' => Assignment::PLAGIARISM_NO,
                'word_count' => $value->word_count,
                'package_id' => $value->package_id,
                'created_by' => $value->created_by
            ]);

            $newLibraryAssignment->update([
                'assignment_code' =>
                    'AL-' .
                    $newLibraryAssignment->course_id .
                    '-' .
                    $newLibraryAssignment->id
            ]);

            StudentAssignment::query()->create([
                'enrollment_id' => $this->enrollment->id,
                'assignment_id' => $newLibraryAssignment->id,
                'submit_counter' => 4,
                'number_of_exercises' => $value->number_of_exercises,
                'created_by' => $value->created_by
            ]);

            AssignmentLogMapping::query()->create([
                'assignment_log_id' => $assignmentLog->id,
                'enrollment_id' => $this->enrollment->id,
                'assignment_id' => $newLibraryAssignment->id,
                'student_name' => $this->enrollment->student->full_name,
                'student_email' => $this->enrollment->student->email,
                'student_id' => $this->enrollment->student_id,
                'assignment_code' => $value->assignment_code,
                'assignment_type' => $value->assignment_type,
                'sent_status' => AssignmentLog::SENT
            ]);
        }
        // event(new PackageEnrollmentStudentAssignmentsCompleted());

    }
}
