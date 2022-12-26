<?php

namespace Modules\StudentMyCourses\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\Result\Entities\Result;
use Modules\Result\Entities\ResultExerciseScore;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Topic\Entities\StudentAssignmentVideoMapping;
use Modules\Topic\Entities\TopicDocDetail;

class NewAssignmentDetailsResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            'assignmentId' => $this->id,
            'assignmentCode' => $this->assignment->assignment_code,
            'SubmissionLastDate' => $this->submission_last_date,
            'createdAt' => $this->created_at
                ? Carbon::make($this->created_at)?->format('Y-m-d h:i:s a')
                : null,
            'createdBy' => $this->creator?->full_name,
            'questionLink' => $this->assignment?->assignment_download_file,
            'numberOfExersise' => $this->number_of_exercises,
            'minimumWord' => $this->assignment?->word_count,
            'featureAssignmentLink' => $this->getFeatureAssignmentLink(
                $this,
                $this->results,
                $this->assignment
            ),
            'assignmentType' =>
                $this->assignment->assignment_type ===
                Assignment::TYPE_SUBJECTIVE
                    ? 'subjective'
                    : 'written',
            'assignmentStatus' => $this->checkTheStatus(
                $this->status,
                $this->submit_counter,
                $this->submission_last_date
            ),
            'topic' => [
                'id' => $this->assignment->topic->id,
                'name' => $this->assignment->topic->title
            ],
            'noteDetails' => $this->getNoteDetails(
                $this->assignment->topic->docDetail,
                $this->enrollment->student_id,
                $this->id
            ),
            'tag' => $this->assignment?->tags->map(function ($tag) {
                return [$tag->name->en];
            }),
            'resubmit' => $this->getReSubmit(
                $this->results,
                $this->submit_counter
            ),
            'plag' => $this->getPlag($this->results),
            'resultScore' => $this->results
                ?->first()
                ?->resultExerciseScores?->map(function ($score) {
                    return [
                        'id' => $score->id,
                        'serialNumber' => $score->serial_number,
                        'obtainMarks' => $score->obtain_marks,
                        'totalMarks' => $score->full_marks
                    ];
                }),
            'assignmentCsatRequired' => is_null(
                $this->assignmentCsatForm?->rating
            )
                ? 'Y'
                : 'N'
        ];
    }

    private function getFeatureAssignmentLink(
        $student_assignment,
        $result,
        $assignment
    ) {
        $feature_assignment_link = null;
        if ($result) {
            foreach ($result as $value) {
                if ($value->feature_assignment == 1) {
                    $feature_assignment_link = $value->submitted_file;
                }
            }
        }
        if ($assignment) {
            $topic_id = $assignment->topic_id;
            $course_id = $assignment->course_id;

            $getAssignmentTableData = Assignment::where('course_id', $course_id)
                ->where('topic_id', $topic_id)
                ->get();
            if (count($getAssignmentTableData) > 0) {
                foreach ($getAssignmentTableData as $value) {
                    if ($value->studentAssignments) {
                        foreach ($value->studentAssignments as $value) {
                            $result = $value->results;
                            foreach ($result as $value) {
                                if ($value->feature_assignment == 1) {
                                    $feature_assignment_link =
                                        $value->submitted_file;
                                }
                            }
                        }
                    }
                }
            }
        }
        return $feature_assignment_link;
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
        if ($status === StudentAssignment::STATUS_SUBMITTED) {
            return 'submitted';
        }

        if ($status === StudentAssignment::STATUS_EVALUATED) {
            return 'evaluated';
        }

        if (
            $submitCounter === 0 ||
            now()->gt(Carbon::make($submission_last_date))
        ) {
            return 'expired';
        }

        return 'Pending';
    }

    private function getNoteDetails(
        $topicDocDetails,
        $studentId,
        $studentAssignmentId
    ) {
        return $topicDocDetails?->map(function ($doc) use (
            $studentId,
            $studentAssignmentId
        ) {
            $video_data = $doc->studentAssignmentVideoMapping
                ->where('assignment_id', $studentAssignmentId)
                ->where('student_id', $studentId)
                ->first();

            return [
                'id' => $doc->id,
                'title' => $doc->title,
                'link' => $doc->link,
                'note' => $doc->note,
                'rating' => $video_data
                    ? [
                        'rating' => $video_data->rating,
                        'comment' => $video_data->comment
                    ]
                    : null
            ];
        });
    }

    private function getReSubmit($results, $submit_counter)
    {
        $counter = $results->where('latest', 1)->first();
        if ($counter) {
            return [
                'counter' => $submit_counter,
                'reason' => $counter->reason,
                'feedback' => $counter->resubmission_feedback
            ];
        }
    }

    private function getPlag($results)
    {
        $count = $results->count();
        if ($count > 0) {
            $old_val = [];
            foreach ($results as $value) {
                if (
                    !is_null($value->plagiarism_result) &&
                    !is_null($value->plagiarism_result_file)
                ) {
                    $old_val[] = [
                        'score' => $value->plagiarism_result,
                        'file' => $value->plagiarism_result_file
                    ];
                }
            }

            $values = collect($old_val);

            $first = $values->first();

            if ($values->count() > 1) {
                return [
                    'score' => $first['score'],
                    'file' => $first['file'],
                    'oldflag' => $values
                        ->slice(1)
                        ->values()
                        ->all()
                ];
            }
            return !is_null($value->plagiarism_result) ? $first : null;
        }
    }
}
