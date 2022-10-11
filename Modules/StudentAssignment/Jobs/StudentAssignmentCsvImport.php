<?php

namespace Modules\StudentAssignment\Jobs;

use Carbon\Carbon;
use DateTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use League\Csv\Reader;
use Modules\Assignment\Repositories\Interfaces\AssignmentRepositoryInterface;
use Modules\AssignmentSendingLog\Entities\AssignmentLog;
use Modules\AssignmentSendingLog\Entities\AssignmentLogMapping;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Enrollment\Emails\EnrollmentCreated;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Entities\EnrollmentCSVReport;
use Modules\Enrollment\Http\Traits\EnrollmentTrait;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;
use Modules\Student\Entities\Student;
use Modules\Student\Http\Controllers\StudentController;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;
use Modules\StudentAssignment\Emails\StudentAssignmentCreated;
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
        private $user,
        private $fileS3Url,
        private $importFileContent,
        private $ip,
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

        Validator::make(
            ['header' => $reader->getHeader()],
            [
                'header.*' => [
                    'required',
                    'in:Enrollment Code,Topic,Plagiarism,Last Date,Word Count,Download,Type,Tags,Exercises'
                ]
            ]
        )->validate();

        Validator::make(
            [
                'enrollment_code' => collect(
                    $reader->fetchColumnByName('Enrollment Code')
                )->toArray(),
                'topic' => collect(
                    $reader->fetchColumnByName('Topic')
                )->toArray(),
                'plagiarism' => collect(
                    $reader->fetchColumnByName('Plagiarism')
                )->toArray(),
                'word_count' => collect(
                    $reader->fetchColumnByName('Word Count')
                )->toArray(),
                'download' => collect(
                    $reader->fetchColumnByName('Course')
                )->toArray(),
                'type' => collect(
                    $reader->fetchColumnByName('Reference Package')
                )->toArray(),
                'last_date' => collect(
                    $reader->fetchColumnByName('Last Date')
                )->toArray(),
                'exercises' => collect(
                    $reader->fetchColumnByName('Reference Package')
                )->toArray(),
                'tags' => collect(
                    $reader->fetchColumnByName('Reference Package')
                )->toArray()
            ],
            [
                'email.*' => ['required', 'email'],
                'full_name.*' => ['required', 'string', 'max:255'],
                'phone.*' => ['required'],
                'course.*' => ['required', 'exists:courses,id'],
                'batch.*' => ['required', 'exists:course_batches,id'],
                'reference_package.*' => ['nullable', 'exists:packages,id']
            ]
        )->validate();

        $assignmentLog = AssignmentLog::query()->create([
            'process_id' => time(),
            'assignment_type' => AssignmentLog::CSV,
            'server_request' => json_encode($_SERVER),
            'csv_file_location' => $this->full_path,
            'created_by' => auth()->user()->id,
            'created_at' => now()
        ]);

        $creationCount = 0;
        foreach ($reader->getRecords() as $row) {
            $enrollment = $this->enrollmentRepo->find(
                'enrollment_code',
                $row['enrollment_code']
            );

            // check for deactive student
            $student_status = $this->check_for_deactive_student(
                $enrollment?->student_id
            );

            if ($student_status == 0) {
                continue;
            }

            // If we found a topic then
            if ($topic = $this->topicRepo->find('title', $row['topic'])) {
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
                    $assignmentLogMapping->student_id = $enrollment->student_id;
                    $assignmentLogMapping->sent_status =
                        AssignmentLog::NOT_SENT;
                    $assignmentLogMapping->created_at = date('Y-m-d H:i:s');
                    $assignmentLogMapping->save();

                    continue;
                }

                $assignment = $this->process($enrollment, $topic, $row);
                $creationCount++;

                $this->getAssignmentLogMapping(
                    $assignmentLog,
                    $enrollment,
                    $assignment
                );
            } else {
                // If we didn't find a topic then
                $topic = $this->topicRepo->create([
                    'title' => $row['topic'],
                    'created_by' => $this->authId
                ]);

                $assignment = $this->process($enrollment, $topic, $row);
                $creationCount++;

                $this->getAssignmentLogMapping(
                    $assignmentLog,
                    $enrollment,
                    $assignment
                );
            }
        }
    }

    private function process($enrollment, $topic, $row): array
    {
        return DB::transaction(function () use ($enrollment, $topic, $row) {
            $assignment = $this->assignmentRepo->create([
                'course_id' => $enrollment->course_id,
                'assignment_code' => 'AL-' . $enrollment->course_id,
                'assignment_type' => $row['type'],
                'topic_id' => $topic->id,
                'assignment_download_file' => $row['download'],
                'plagiarism' => $row['plagiarism'],
                'word_count' => $row['word_count'],
                'created_by' => $this->authId
            ]);
            $tags = explode(',', $row['tags']);

            foreach ($tags as $tag) {
                if ($this->tagRepo->findById($tag)) {
                    $assignment->tags()->attach($tag, []);
                }
            }

            $studentAssignment = $this->studentAssignmentRepo->create([
                'enrollment_id' => $enrollment->id,
                'assignment_id' => $assignment->id,
                'submission_last_date' =>
                    $this->fileExtension === 'xlsx'
                        ? Carbon::instance(
                            Date::excelToDateTimeObject($row['last_date'])
                        )
                        : DateTime::createFromFormat(
                            'd/m/Y',
                            $row['last_date']
                        ),
                'number_of_exercises' => $row['exercises'],
                'created_by' => $this->authId
            ]);

            Mail::to($studentAssignment->enrollment->student->email)->queue(
                new StudentAssignmentCreated($studentAssignment)
            );

            return [
                'assignment_id' => $assignment->id,
                'assignment_code' => 'AL-' . $enrollment->course_id,
                'assignment_type' => $row['type']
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

    /**
     * @return int
     */
    public function chunkSize(): int
    {
        return 1000;
    }
}
