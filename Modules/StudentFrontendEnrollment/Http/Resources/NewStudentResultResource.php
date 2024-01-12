<?php

namespace Modules\StudentFrontendEnrollment\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use JsonSerializable;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;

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
            'feadbackFile' => $this->feedback_file,
            'videoFeedback' => $this->feedback_link,
            'waived' => $this->waive_marks,
            'markDeduction' => $this->waive_marks,
            'evaluationCsatEligible' => $this->checkCsat(
                $this->student_id,
                $this->evaluator_id,
                $this->id
            ),
            'SubmissionDate' => $this->submitted_date ?? null,
            'plag' => [
                'score' => $this->plagiarism_result,
                'file' => $this->plagiarism_result_file
            ],
            'evaluationVideoRate' => $this->getVideoRating(
                $this->studentResultVideoMapping
            ),
            'assignment' => [
                'assignmentId' => $this->student_assignment->id,
                'assignmentCode' =>
                    $this->student_assignment->assignment->assignment_code,
                'topic' => $this->student_assignment->assignment->topic->title,
                'assignmentType' =>
                    $this->student_assignment->assignment->assignment_type == 0
                        ? 'subjective'
                        : 'written',
                'questionLink' =>
                    $this->student_assignment->assignment
                        ->assignment_download_file,
                'SubmissionLastDate' =>
                $this->student_assignment->submission_last_date ? $this->student_assignment->submission_last_date . ' 23:59:59' : null,
            ],
            'resultScore' => $this->getResultScore($this->resultExerciseScores),
            'evaluator' => [
                'name' => $this->evaluator?->full_name,
                'email' => $this->evaluator?->email,
                'phone' => $this->evaluator?->phone
            ]
        ];
    }

    private function getVideoRating($studentResultVideoMapping)
    {
        if (count($studentResultVideoMapping) > 0) {
            return [
                'rating' => $studentResultVideoMapping[0]->rating_value,
                'comment' => $studentResultVideoMapping[0]->comment
            ];
        }
        return null;
    }

    private function getResultScore($resultExerciseScores)
    {
        $result = [];
        if (count($resultExerciseScores) > 0) {
            foreach ($resultExerciseScores as $value) {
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
         $evaluatorCSATForm = EvaluatorCSATForm::query()
        ->where('result_id', $result_id)
        ->where('evaluator_id', $evaluator_id)
        ->where('student_id', $student_id)
        ->with('evaluatorcsatform') // Eager load the evaluatorcsatform relation
        ->first();

    return $evaluatorCSATForm ? 'N' : 'Y';
    }
    
}
