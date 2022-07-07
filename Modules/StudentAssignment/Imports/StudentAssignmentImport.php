<?php

namespace Modules\StudentAssignment\Imports;

use Carbon\Carbon;
use DateTime;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\Assignment\Entities\Assignment;
use Modules\Assignment\Repositories\Interfaces\AssignmentRepositoryInterface;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\StudentAssignment\Emails\StudentAssignmentCreated;
use Modules\StudentAssignment\Repositories\Interfaces\StudentAssignmentRepositoryInterface;
use Modules\Topic\Repositories\Interfaces\TopicRepositoryInterface;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class StudentAssignmentImport implements
    ToCollection,
    WithChunkReading,
    WithHeadingRow,
    SkipsOnError,
    SkipsOnFailure
{
    use Importable, SkipsErrors, SkipsFailures;

    private int $authId;
    private TopicRepositoryInterface $topicRepo;
    private EnrollmentRepositoryInterface $enrollmentRepo;
    private AssignmentRepositoryInterface $assignmentRepo;
    private StudentAssignmentRepositoryInterface $studentAssignmentRepo;
    private TagRepositoryInterface $tagRepo;
    private string $fileExtension;

    public function __construct(
        int $authId,
        string $fileExtension,
        TopicRepositoryInterface $topicRepo,
        EnrollmentRepositoryInterface $enrollmentRepo,
        AssignmentRepositoryInterface $assignmentRepo,
        StudentAssignmentRepositoryInterface $studentAssignmentRepo,
        TagRepositoryInterface $tagRepo
    ) {
        $this->authId = $authId;
        $this->topicRepo = $topicRepo;
        $this->enrollmentRepo = $enrollmentRepo;
        $this->assignmentRepo = $assignmentRepo;
        $this->studentAssignmentRepo = $studentAssignmentRepo;
        $this->tagRepo = $tagRepo;
        $this->fileExtension = $fileExtension;
    }

    /**
     * @param Collection $collection
     */
    public function collection(Collection $collection)
    {
        Validator::make($collection->toArray(), [
            '*.enrollment_code' => [
                'required',
                'string',
                'exists:enrollments,enrollment_code'
            ],
            '*.topic' => ['required', 'string'],
            '*.plagiarism' => 'required|in:0,1',
            '*.word_count' => 'required|integer',
            '*.download' => 'nullable|url',
            '*.type' => [
                'required',
                Rule::in([
                    Assignment::TYPE_SUBJECTIVE,
                    Assignment::TYPE_WRITTEN
                ])
            ],
            '*.last_date' => ['required'],
            '*.exercises' => ['required', 'numeric', 'min:1', 'max:10'],
            '*.tags' => ['required']
        ])->validate();

        foreach ($collection as $row) {
            $enrollment = $this->enrollmentRepo->find(
                'enrollment_code',
                $row['enrollment_code']
            );

            // If we found a topic then
            if ($topic = $this->topicRepo->find('title', $row['topic'])) {

                $checkEnrollmentTopic = $this->studentAssignmentRepo->checkEnrollmentTopic($enrollment->id,$topic->id);
                if($checkEnrollmentTopic){
                    continue;
                }

                $this->process($enrollment, $topic, $row);
            } else{
                // If we didn't find a topic then
                $topic = $this->topicRepo->create([
                    'title' => $row['topic'],
                    'created_by' => $this->authId
                ]);
                $this->process($enrollment, $topic, $row);
            }

        }
    }

    private function process($enrollment, $topic, $row): void
    {
        DB::transaction(function () use ($enrollment, $topic, $row) {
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
        });
    }

    /**
     * @return int
     */
    public function chunkSize(): int
    {
        return 1000;
    }
}
