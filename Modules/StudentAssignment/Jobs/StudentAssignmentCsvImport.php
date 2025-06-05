<?php

namespace Modules\StudentAssignment\Jobs;

use App\Models\User;
use Carbon\Carbon;
use DateTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use League\Csv\Reader;
use Modules\Assignment\Entities\Assignment;
use Modules\Assignment\Repositories\Interfaces\AssignmentRepositoryInterface;
use Modules\AssignmentSendingLog\Entities\AssignmentLog;
use Modules\AssignmentSendingLog\Entities\AssignmentLogMapping;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Traits\EnrollmentTrait;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Emails\StudentAssignmentCreated;
use Modules\StudentAssignment\Entities\FirstAssignmentSendLog;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Notifications\StudentAssignmentCreated as StudentAssignmentCreatedNotification;
use Modules\StudentAssignment\Repositories\Interfaces\StudentAssignmentRepositoryInterface;
use Modules\Topic\Repositories\Interfaces\TopicRepositoryInterface;
use PhpOffice\PhpSpreadsheet\Calculation\DateTimeExcel\Date;

class StudentAssignmentCsvImport implements ShouldQueue
{
    use Dispatchable,
        InteractsWithQueue,
        Queueable,
        SerializesModels,
        EnrollmentTrait,
        kanboardTrait;

    public function __construct(
        private User $user,
        private $fileExtension,
        private $fileS3Url,
        private $importFileContent,
        private TopicRepositoryInterface $topicRepo,
        private EnrollmentRepositoryInterface $enrollmentRepo,
        private AssignmentRepositoryInterface $assignmentRepo,
        private StudentAssignmentRepositoryInterface $studentAssignmentRepo,
        private TagRepositoryInterface $tagRepo
    ) {
    }

    public function handle()
    {

        $reader = Reader::createFromString($this->importFileContent);

        $reader->setHeaderOffset(0);

        $assignmentLog = AssignmentLog::query()->create([
            'process_id' => time(),
            'assignment_type' => AssignmentLog::CSV,
            'csv_file_location' => $this->fileS3Url,
            'created_by' => $this->user->id,
            'created_at' => now()
        ]);

        $creationCount = 0;
        foreach ($reader->getRecords() as $row) {
            $enrollment = Enrollment::query()
                ->where('enrollment_code', $row['Enrollment Code'])
                ->where(function ($query) {
                    $query->whereRelation('course', 'course_category_id', 8);
                    $query->orwhereNotNull('batch_id');
                })->first();

            if ($enrollment) {

                // check for deactive student
                if (
                    $this->check_for_deactive_student(
                        $enrollment?->student_id
                    ) == 0
                ) {
                    continue;
                }

                // If we found a topic then
                if ($topic = $this->topicRepo->find('title', $row['Topic'])) {
                    /** checking If same topic assignment Already exists for specific enrollment */

                    $checkEnrollmentTopic = $this->studentAssignmentRepo->checkEnrollmentTopic(
                        $enrollment?->id,
                        $topic->id
                    );
                    if ($checkEnrollmentTopic) {
                        $assignmentLogMapping = new AssignmentLogMapping();
                        $assignmentLogMapping->assignment_log_id =
                            $assignmentLog->id;
                        $assignmentLogMapping->enrollment_id = $enrollment->id;
                        $assignmentLogMapping->student_name =
                            $enrollment->student->full_name;
                        $assignmentLogMapping->student_email =
                            $enrollment->student->email;
                        $assignmentLogMapping->student_id =
                            $enrollment->student_id;
                        $assignmentLogMapping->sent_status =
                            AssignmentLog::NOT_SENT;
                        $assignmentLogMapping->created_at = date('Y-m-d H:i:s');
                        $assignmentLogMapping->save();

                        continue;
                    }

                    $assignment = $this->process($enrollment, $topic, $row);
                    $creationCount++;
                    // save enrty in first assignmen log if enrollment is not exist and assignment type is subjective
                    $check_if_enrollment_exist = $this->checkFirstAssignmentLog($enrollment);

                    if ($row['Type'] == Assignment::TYPE_SUBJECTIVE && !$check_if_enrollment_exist) {
                        $firstAssignment = $this->addFirstAssignmentLog($enrollment, $assignment);
                    }

                    $this->getAssignmentLogMapping(
                        $assignmentLog,
                        $enrollment,
                        $assignment
                    );

                    // save notification
                    // $result->student->notify(new StudentAssignmentCreatedNotification()); // this notification will be for the students.
                    $this->user?->notify(
                        new StudentAssignmentCreatedNotification(
                            $this->user,
                            $enrollment?->id
                        )
                    );
                } else {
                    // If we didn't find a topic then
                    $topic = $this->topicRepo->create([
                        'title' => $row['Topic'],
                        'created_by' => $this->user->id
                    ]);

                    $assignment = $this->process($enrollment, $topic, $row);
                    $creationCount++;

                    // save enrty in first assignmen log if enrollment is not exist and assignment type is subjective
                    $check_if_enrollment_exist = $this->checkFirstAssignmentLog($enrollment);

                    if ($row['Type'] == Assignment::TYPE_SUBJECTIVE && !$check_if_enrollment_exist) {
                        $firstAssignment = $this->addFirstAssignmentLog($enrollment, $assignment);
                    }


                    $this->getAssignmentLogMapping(
                        $assignmentLog,
                        $enrollment,
                        $assignment
                    );

                    // save notification
                    // $result->student->notify(new StudentAssignmentCreatedNotification()); // this notification will be for the students.
                    $this->user?->notify(
                        new StudentAssignmentCreatedNotification(
                            $this->user,
                            $enrollment?->id
                        )
                    );
                }
            }
        }
    }

    private function check_for_deactive_student($student_id)
    {
        return Student::find($student_id)->status;
    }

    private function process($enrollment, $topic, $row): array
    {

        return DB::transaction(function () use ($enrollment, $topic, $row) {
            $assignment = $this->assignmentRepo->create([
                'course_id' => $enrollment->course_id,
                'assignment_code' => 'AL-' . $enrollment->course_id,
                'assignment_type' => $row['Type'],
                'topic_id' => $topic->id,
                'assignment_download_file' => $row['Download'],
                'plagiarism' => Assignment::PLAGIARISM_NO,
                'word_count' => $row['Word Count'],
                'created_by' => $this->user->id,
                //'auto_assignment' => isset($row['Auto Assignment']) ? $row['Auto Assignment'] : 0,
                'number_of_exercises' => $row['Exercises']
            ]);

            $assignment->update([
                'assignment_code' =>
                'AL-' . $assignment->course_id . '-' . $assignment->id
            ]);

            $assignment = $assignment->fresh();

            $tags = explode(',', $row['Tags']);

            foreach ($tags as $tag) {
                if ($this->tagRepo->findById($tag)) {
                    $assignment->tags()->attach($tag, []);
                }
            }

            $studentAssignment = StudentAssignment::create([
                'enrollment_id' => $enrollment->id,
                'assignment_id' => $assignment->id,
                'submission_last_date' =>
                $this->fileExtension === 'xlsx'
                    ? Carbon::instance(
                        Date::excelToDateTimeObject($row['Last Date'])
                    )
                    : DateTime::createFromFormat(
                        'd/m/Y',
                        $row['Last Date']
                    ),
                'number_of_exercises' => $row['Exercises'],
                'created_by' => $this->user->id
            ]);
            $studentName = $studentAssignment->enrollment->student->full_name;
            $course_name = $studentAssignment->enrollment->course->course_name;
            Mail::to($studentAssignment->enrollment->student->email)->cc(env('ADMIN_EMAIL_ID'))->send(
                new StudentAssignmentCreated($studentAssignment,$studentName,$course_name,$topic->title)
            );

            return [
                'assignment_id' => $assignment->id,
                'assignment_code' => $assignment->assignment_code,
                'assignment_type' => $row['Type'],
                'studentAssignment_id' => $studentAssignment->id
            ];
        });
    }

    /**
     * @param $assignmentLog
     * @param $enrollment
     * @param $assignment
     * @return AssignmentLogMapping
     */
    private function getAssignmentLogMapping(
        $assignmentLog,
        $enrollment,
        $assignment
    ): AssignmentLogMapping {
        return AssignmentLogMapping::query()->create([
            'assignment_log_id' => $assignmentLog->id,
            'enrollment_id' => $enrollment->id,
            'assignment_id' => $assignment['assignment_id'],
            'student_name' => $enrollment->student->full_name,
            'student_email' => $enrollment->student->email,
            'student_id' => $enrollment->student_id,
            'assignment_code' => $assignment['assignment_code'],
            'assignment_type' => $assignment['assignment_type'],
            'sent_status' => AssignmentLog::SENT,
            'created_at' => now()
        ]);
    }

    // this function check if enrollment is exist in first assignment send log table
    private function checkFirstAssignmentLog($enrollment)
    {
        return FirstAssignmentSendLog::where('enrollment_id', $enrollment->id)
            ->where('course_id', $enrollment->course_id)
            ->where('batch_id', $enrollment->course_id)
            ->first();
    }
    /**
     * @param $enrollment
     * @param $assignment
     */
    private function addFirstAssignmentLog($enrollment, $assignment)
    {
        $fasl = new FirstAssignmentSendLog();
        $fasl->enrollment_id = $enrollment->id;
        $fasl->assignment_id = $assignment['studentAssignment_id'];
        $fasl->course_id = $enrollment->course_id;
        $fasl->batch_id = $enrollment->batch_id;
        $fasl->first_assignment_send_at = date('Y-m-d');
        $fasl->status = FirstAssignmentSendLog::status_1;
        $fasl->save();
    }
    /**
     * @return int
     */
    public function chunkSize(): int
    {
        return 1000;
    }
}
