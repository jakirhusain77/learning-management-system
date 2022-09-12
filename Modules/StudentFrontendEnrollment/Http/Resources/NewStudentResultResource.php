<?php

namespace Modules\StudentFrontendEnrollment\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\URL;
use JsonSerializable;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\Result\Entities\CourseFeaturedAssignmentMapping;
use Modules\Result\Entities\Result;
use Modules\Result\Entities\StudentResultVideoMapping;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Topic\Entities\Topic;

class NewStudentResultResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'resultId' => $this->id,
            'feadbackFile' => URL::to('/storage/' . $this->feedback_file),
            'videoFeedback' => null,
            'waived' => 1,
            'markDeduction' => 1,
            'evaluationCsatEligible' => $this->checkCsat(
                $this->student_id,
                $this->evaluator_id,
                $this->id
            ),
            'SubmissionDate' => $this->student_assignment->submission_last_date ?? null,
            'plag' => [
                'score' => $this->plagiarism_result,
                'file' => $this->plagiarism_result_file
            ],
            'evaluationVideoRate' => [
                'rating' => 1,
                'comment' => 1
            ],
            'assignment' => [
                'assignmentId' => $this->student_assignment->id,
                'assignmentCode' => $this->student_assignment->assignment->assignment_code,
                'topic' => $this->student_assignment->assignment->topic->title,
                'assignmentType' => ($this->student_assignment->assignment->assignment_type == 0) ? 'subjective' : 'written',
                'questionLink' => $this->student_assignment->assignment->assignment_download_file,
                'SubmissionLastDate' => $this->student_assignment->submission_last_date
            ],
            'resultScore' => $this->getResultScore($this->resultExerciseScores),
            'evaluator' => [
                'name' => $this->evaluator->full_name,
                'email' => $this->evaluator->email,
                'phone' => $this->evaluator->phone
            ]
        ];
    }

    private function getResultScore($resultExerciseScores){
        $result = [];
        if(count($resultExerciseScores) > 0){
            foreach($resultExerciseScores as $value){
                array_push($result, [
                    'id' => $value->id,
                    'serialNumber' => $value->serial_number,
                    'obtainMarks' => $value->obtain_marks,
                    'totalMarks' => $value->full_marks
                ]);
            }
            return $result;
        }
    }

    private function checkCsat($student_id, $evaluator_id, $result_id)
    {
        $data = EvaluatorCSATForm::query()
            ->where('result_id', $result_id)
            ->where('evaluator_id', $evaluator_id)
            ->where('student_id', $student_id)
            ->count();
        return $data > 0 ? 'N' : 'Y';
    }

    
}
