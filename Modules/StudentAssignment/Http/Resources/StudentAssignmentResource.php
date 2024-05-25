<?php

namespace Modules\StudentAssignment\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentTag\Http\Resources\TagResource;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\Result;
use Modules\StudentAssignment\Entities\StudentAssignment;

class StudentAssignmentResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            $this->merge([
                'id' => $this->id,
                'submission_last_date' =>  $this->submission_last_date ? $this->submission_last_date . ' 23:59:59' : null,
                'submit_counter' => $this->submit_counter,
                'number_of_exercises' => $this->number_of_exercises,
                'mandatory' => $this->mandatory,
            ]),
            'status' => $this->checkTheStatus(
                $this->status,
                $this->submit_counter,
                $this->submission_last_date
            ),
            'added_date' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_date' => $this->updated_at?->format('Y-m-d H:i:s'),
            'oldPlagRecord' => $this->getResubmittedRecords(
                $this->results,
                $this->enrollment->student_id
            ), //Not Found in new database (Plag_history_table)
            'plagVal' => $this->getDataFromResultsTable(
                $this->results,
                'plagVal'
            ),
            'plag_link' => $this->getDataFromResultsTable(
                $this->results,
                'plag_link'
            ),
            'feedback' => $this->getDataFromResultsTable(
                $this->results,
                'feedback'
            ),
            'plagreq' => $this->assignment->plagiarism ? 'Y' : 'N',
            'rating_id' => $this->getReason(
                $this->id,
                $this->enrollment->student_id
            ),
            'enrollment' => $this->getEnrollmentInfo($this->enrollment),
            'assignment' => $this->getAssignmentInfo($this->assignment),
            'enrollment_type' => $this->get_enrollment_type($this->enrollment),
            'creator' => $this->creator->only('id', 'first_name', 'last_name'),
            'updater' => $this->updater?->only('id', 'first_name', 'last_name'),
            'edmingle_batch_name' => $this->enrollment?->edmingleBatch?->edmingle_batch_name
        ];
    }

    /**
     * @param $status
     * @param $submitCounter
     * @param $submission_last_date
     * @return string
     */
    private function checkTheStatus(
        $status,
        $submitCounter,
        $submission_last_date
    ): string {
        $currentDateTime = now();
        $submissionLastDate = Carbon::make($submission_last_date);

        if (
            $submitCounter === 0 &&
            ($currentDateTime->gt($submissionLastDate) && !$currentDateTime->isSameDay($submissionLastDate))
        ) {
            return 'Expired';
        }
        if (
            $status !== StudentAssignment::STATUS_SUBMITTED &&
            $status !== StudentAssignment::STATUS_EVALUATED &&
            ($currentDateTime->gt($submissionLastDate) && !$currentDateTime->isSameDay($submissionLastDate))

        ) {
            return 'Expired';
        }

        if ($status === StudentAssignment::STATUS_SUBMITTED) {
            return 'Submitted';
        }

        if ($status === StudentAssignment::STATUS_EVALUATED) {
            return 'Evaluated';
        }

        return 'Pending';
    }

    private function getResubmittedRecords($results, $studentId): array
    {
        return $results
            ->where('student_id', $studentId)
            ->where('status', Result::RESUBMIT)
            ->all();
    }

    private function getDataFromResultsTable($results, $string)
    {
        
        $datas = null;
        $data = $results;
        if ($string == 'is_email_sent') {
            foreach ($data as $val) {
                $datas = $val['is_email_sent'];
                break;
            }
            return $datas == 0 ? 'Pending' : 'Sent';
        }

        if ($string == 'plagVal') {
            foreach ($data as $val) {
                $datas = $val['plagiarism_result'];
                break;
            }
            return $datas;
        }

        if ($string == 'plag_link') {
            foreach ($data as $val) {
                $datas = $val['plagiarism_result_file'];
                break;
            }
            return $datas;
        }

        if ($string == 'review_done') {
            foreach ($data as $val) {
                $datas = $val['is_review_done'];
                break;
            }
            return $datas == 0 ? 'N' : 'Y';
        }

        if ($string == 'feedback') {
            foreach ($data as $val) {
                $datas = $val['resubmission_feedback'];
                break;
            }
            return $datas ?? null;
        }

        return null;
    }

    private function getReason($student_assignment_id, $student_id)
    {
        $data = Result::query()
            ->where('assignment_id', $student_assignment_id)
            ->where('student_id', $student_id)
            ->where('status', Result::RESUBMIT)
            ->latest()
            ->first('reason');
        if ($data != null) {
            return $data['reason'];
        }

        return null;
    }

    private function getEnrollmentInfo($enrollment)
    {
        return [
            'student' => [
                'full_name' => $enrollment->student->full_name,
                'email' => $enrollment->student->email,
                'country_code' => $enrollment->student?->countryRelation?->phone_code,
                'phone' => $enrollment->student->phone,
                'id' => $enrollment->student->id,
            ],
            'bootcamp_name' => $enrollment->bootcamp_name,
            'enrollment_code' => $enrollment->enrollment_code,
            'total_exercises' => $enrollment->total_exercises,
            'witten_exercises_completed' => $this->totalWittenExercisesCompleted(
                $enrollment->student_id,
                $enrollment->id,
                $enrollment->bootcamp_id
            ),
            'witten_exercises' =>
            $enrollment->written_assignments_exercise_count,
            'subjective_exercises_completed' => app(
                CourseCompletionMasterController::class
            )->getSubjectiDoneByStudent(
                $enrollment->student->id,
                $enrollment->id
            ),
            'subjective_exercises' =>
            $enrollment->subjective_assignments_exercise_count,
            'course' => $enrollment->course->only('id', 'course_name'),
            'batch' => $enrollment->batch
                ? [
                    'batch_date' => $enrollment->batch->batch_date
                ]
                : null
        ];
    }

    private function totalWittenExercisesCompleted(
        $student_id,
        $enrollment_id,
        $bootcamp_id
    ) {
        $data = 0;
        if ($bootcamp_id !== null) {
            $data = app(
                CourseCompletionMasterController::class
            )->getWrittenDoneByStudent(
                $student_id,
                $enrollment_id,
                $bootcamp_id
            );

            return $data;
        }

        $data = app(
            CourseCompletionMasterController::class
        )->getWrittenDoneByStudent($student_id, $enrollment_id);

        return $data;
    }

    private function getAssignmentInfo($assignment): array
    {
        return [
            'topic' => $assignment->topic->only('title'),
            'assignment_code' => $assignment->assignment_code,
            'word_count' => $assignment->word_count,
            'assignment_download_file' => $assignment->assignment_download_file,
            'plagiarism' =>
            $assignment->plagiarism === Assignment::PLAGIARISM_YES
                ? 'Yes'
                : 'No',
            'assignment_type' =>
            $assignment->assignment_type === Assignment::TYPE_WRITTEN
                ? 'Written'
                : 'Subjective',
            'number_of_exercises' => $assignment->number_of_exercises,
            'tags' => TagResource::collection($assignment->tags)
        ];
    }

    private function get_enrollment_type($enrollment): string
    {
        if ($enrollment->type == Enrollment::PACKAGE_BATCH_ENROLLMENT) {
            return 'Package With Batch';
        }

        if ($enrollment->type == Enrollment::PACKAGE_ENROLLMENT) {
            return 'Package';
        }

        if ($enrollment->type == Enrollment::NORMAL_ENROLLMENT) {
            return 'Standard';
        }

        return 'Bootcamp';
    }
}
