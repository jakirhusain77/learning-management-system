<?php

namespace Modules\StudentMyCourses\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\URL;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\Result\Http\Resources\ResultExerciseScoresResource;

class StudentResultPreviewResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'evaluator_id',
                    'assignment_id',
                    'status',
                    'is_email_sent',
                    'student_id',
                    'plagiarism_result',
                    'plagiarism_result_file',
                    'submitted_date',
                    'submitted_file',
                    'feedback_file',
                    'feedback_file_original_name',
                    'feedback_link',
                    'evaluation_date',
                    'evaluation_due_date',
                    'feedback_to_student',
                    'is_review_done',
                    'waive_marks',
                    'feature_assignment',
                    'reason',
                    'resubmission_feedback',
                    'bootcamp_id',
                    'unicheck_details',
                    'unicheck_file_details',
                    'unicheck_check_details'
                ])
            ),
            // 'assignment' => $this->student_assignment->assignment->topic->only('id','title'),
            // 'result_scores' => ResultExerciseScoresResource::collection(
            //     $this->resultExerciseScores
            // )

            'feedBackFilePath' => $this->feedback_file
                ? $this->getFeedbackLink($this->feedback_file)
                : null, //static Need upload path
            // 'feedBackFilePath' => "http://apv3.lawsikho.in/assets/uploads/feedback_file/", //static Need upload path
            'feedback_file_name' => $this->feedback_file_original_name ?? null,
            'muScore' =>
                    $this->getMultiScore($this->resultExerciseScores) ?? null,
            'org_feedback_file_name' =>
                    $this->feedback_file_original_name ?? null,
            'pagreq_in_per' => $this->plagiarism_result ?? null
        ];
    }

    private function getMultiScore($results = null)
    {
        $data = null;

        if ($results != null) {
            foreach ($results as $val) {
                $data[] = $val['obtain_marks'];
            }
        }

        return $data;
    }

    private function getFeedbackLink($param)
    {
        $data = null;
        if ($param != null) {
            $data = URL::to('/storage/' . $param);
        }
        return $data;
    }
}
