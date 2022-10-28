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
    public function toArray($request)
    {
        return [
            'assignmentId' => $this->id,
            'assignmentCode' => $this->assignment->assignment_code,
            'SubmissionLastDate' => $this->submission_last_date,
            'createdAt' => $this->created_at
                ? date('Y-m-d h:i:s a', strtotime($this->created_at))
                : null,
            'createdBy' => $this->creator->full_name,
            'questionLink' => $this->assignment->assignment_download_file,
            'numberOfExersise' => $this->number_of_exercises,
            'minimumWord' => $this->assignment->word_count,
            'featureAssignmentLink' => $this->getFeatureAssignmentLink(
                $this,
                $this->results,
                $this->assignment
            ),
            'assignmentType' =>
                $this->assignment->assignment_type == 0
                    ? 'subjective'
                    : 'written',
            'assignmentStatus' => $this->checkTheStatus(
                $this->status,
                $this->submit_counter,
                $this->submission_last_date
            ),
            'topic' => $this->getTopic($this->assignment->topic),
            'noteDetails' => $this->getNoteDetails(
                $this->assignment->topic->id,
                $this->enrollment->student_id,
                $this->id
            ),
            'tag' => $this->getTag($this->assignment->tags),
            'resubmit' => $this->getReSubmit($this->id, $this->submit_counter),
            'plag' => $this->getPlag($this->results),
            'resultScore' => $this->getResultScore($this->results),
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
        // if($feature_assignment == 1){
        //     return $student_assignment->results->submitted_file;
        // } else{
        //     return null;
        // }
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
            $submitCounter === 0 &&
            now()->gt(Carbon::make($submission_last_date))
        ) {
            return 'expired';
        }

        return 'Pending';
    }

    private function getTopic($topic)
    {
        return ['id' => $topic->id, 'name' => $topic->title];
    }

    private function getNoteDetails(
        $topic_id,
        $student_id,
        $student_assignment_id
    ) {
        $datas = TopicDocDetail::query()
            ->where('topic_id', $topic_id)
            ->get()
            ->toArray();
        $data = null;

        foreach ($datas as $key => $val) {
            $data[$key]['id'] = $val['id'];
            $data[$key]['title'] = $val['title'];
            $data[$key]['link'] = $val['link'];
            $data[$key]['note'] = $val['note'];

            $video_data = StudentAssignmentVideoMapping::query()
                ->where(
                    fn($query) => $query
                        ->where('topic_doc_details_id', $val['id'])
                        ->where('assignment_id', $student_assignment_id)
                        ->where('student_id', $student_id)
                )
                ->first();
            if (!is_null($video_data)) {
                $data[$key]['rating'] = [
                    'rating' => $video_data['rating'],
                    'comment' => $video_data['comment']
                ];
            } else {
                $data[$key]['rating'] = null;
            }
        }

        return $data;
    }

    private function getTag($tags)
    {
        $data = [];

        foreach ($tags->toArray() as $val) {
            $data[] = $val['name']['en'];
        }

        return $data;
    }

    private function getReSubmit($student_assignment_id, $submit_counter)
    {
        if (!is_null($student_assignment_id)) {
            $counter = Result::query()
                ->whereRelation(
                    'student_assignment',
                    'id',
                    $student_assignment_id
                )
                ->where('latest', 1)
                ->latest()
                ->first();
            if ($counter) {
                return [
                    'counter' => $submit_counter,
                    'reason' => $counter->reason,
                    'feedback' => $counter->resubmission_feedback
                ];
            }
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

    private function getResultScore($results)
    {
        $final_score = [];
        if (count($results) > 0) {
            $scores = ResultExerciseScore::where(
                'result_id',
                $results[0]->id
            )->get();
            if (count($scores) > 0) {
                foreach ($scores as $value) {
                    array_push($final_score, [
                        'id' => $value->id,
                        'serialNumber' => $value->serial_number,
                        'obtainMarks' => $value->obtain_marks,
                        'totalMarks' => $value->full_marks
                    ]);
                }
            }
        }
        return $final_score;
    }

    private function getCsatRequired($enrollment)
    {
        $response = AssignmentCSATForm::where(
            'enrollment_id',
            $enrollment->id
        )->first();

        if ($response) {
            return 'N';
        }

        return 'Y';
    }
}
