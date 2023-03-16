<?php

namespace Modules\Enrollment\Jobs;

use App\Models\User;
use DB;
use Modules\Notification\Mail\CreateNotificationMail;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Log;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentSendingLog\Entities\AssignmentLog;
use Modules\AssignmentSendingLog\Entities\AssignmentLogMapping;
use Modules\StudentAssignment\Entities\StudentAssignment;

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
    public function handle()
    {
        $get_assignment = Assignment::query()
            ->where('course_id', $this->enrollment->course_id)
            ->groupBy('topic_id')
            ->orderBy('id', 'ASC')
            ->get();

        if (count($get_assignment) > 0) {
            foreach ($get_assignment as $value) {
                $assignmentLog = new AssignmentLog();
                $assignmentLog->process_id = time();
                $assignmentLog->assignment_type = 'N';
                $assignmentLog->server_request = json_encode($_SERVER);
                $assignmentLog->created_by = $this->userId;
                $assignmentLog->created_at = now();
                $assignmentLog->save();

                $create_assignment = Assignment::query()->create([
                    'course_id' => $value->course_id,
                    'assignment_code' => $value->assignment_code,
                    'assignment_type' => $value->assignment_type,
                    'number_of_exercises' => $value->number_of_exercises,
                    'topic_id' => $value->topic_id,
                    'assignment_download_file' =>
                        $value->assignment_download_file,
                    'plagiarism' => $value->plagiarism,
                    'word_count' => $value->word_count,
                    'package_id' => $value->package_id,
                    'created_by' => $value->created_by
                ]);

                $create_assignment->update([
                    'assignment_code' =>
                        'AL-' . $create_assignment->course_id . '-' . $create_assignment->id
                ]);

                StudentAssignment::query()->create([
                    'enrollment_id' => $this->enrollment->id,
                    'assignment_id' => $create_assignment->id,
                    'submit_counter' => 4,
                    'number_of_exercises' => $value->number_of_exercises,
                    'created_by' => $value->created_by
                ]);

                $assignmentLogMapping = new AssignmentLogMapping();
                $assignmentLogMapping->assignment_log_id = $assignmentLog->id;
                $assignmentLogMapping->enrollment_id = $this->enrollment->id;
                $assignmentLogMapping->assignment_id = $create_assignment->id;
                $assignmentLogMapping->student_name =
                    $this->enrollment->student->full_name;
                $assignmentLogMapping->student_email =
                    $this->enrollment->student->email;
                $assignmentLogMapping->student_id =
                    $this->enrollment->student_id;
                $assignmentLogMapping->assignment_code =
                    $value->assignment_code;
                $assignmentLogMapping->assignment_type =
                    $value->assignment_type;
                $assignmentLogMapping->sent_status = AssignmentLog::SENT;
                $assignmentLogMapping->created_at = date('Y-m-d H:i:s');
                $assignmentLogMapping->save();
            }
        }
    }
}
