<?php

namespace Modules\Course\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\StudentAssignment\Entities\StudentAssignment;

class CourseBatchesResource extends JsonResource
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
            $this->merge(
                Arr::only(parent::toArray($request), ['id', 'batch_date'])
            ),
            'number_of_students' => $this->enrollments_count,

            'submitted_assignments_percentage' => calculateThePercentage(
                $this->student_assignments_count,
                $this->submitted_student_assignments
            ),

            'number_of_students_submitted_assignments' =>
                $this->number_of_students_submitted_assignments,
            'students_submitted_assignments_percentage' => calculateThePercentage(
                $this->number_of_students_who_have_student_assignments,
                $this->number_of_students_submitted_assignments
            ),
            'number_of_students_where_submitted_assignments_is_40_or_above' => $this->enrollments
                ->filter(function ($value, $key) {
                    if ($value['student_assignments_count'] !== 0) {
                        return ($value['submitted_assignments_count'] /
                            $value['student_assignments_count']) *
                            100 >
                            40;
                    }
                })
                ->count(),
            'percentage_of_where_students_submitted_assignments_is_40_or_above' => calculateThePercentage(
                $this->enrollments_count,
                $this->enrollments
                    ->filter(function ($value, $key) {
                        if ($value['student_assignments_count'] !== 0) {
                            return ($value['submitted_assignments_count'] /
                                $value['student_assignments_count']) *
                                100 >
                                40;
                        }
                    })
                    ->count()
            ),
            'number_of_students_submitted_assignments_is_zero' => $this->enrollments
                ->filter(function ($value, $key) {
                    return $value['student_assignments_count'] ===
                        $value['un_submitted_assignments_count'];
                })
                ->count(),
            'percentage_of_where_students_submitted_assignments_is_zero' => calculateThePercentage(
                $this->enrollments_count,
                $this->enrollments
                    ->filter(function ($value, $key) {
                        return $value['student_assignments_count'] ===
                            $value['un_submitted_assignments_count'];
                    })
                    ->count()
            )
        ];
    }

    /**
     * @param $enrollments
     * @return int
     */
    public function calculateTheNumberOfStudentsWith40PercentOrMoreSubmission(
        $enrollments
    ): int {
        $studentCountWith40PercentOrMoreSubmissions = 0;
        foreach ($enrollments as $enrollment) {
            if ($enrollment->student_assignments_count <= 0) {
                continue;
            }

            $studentSubmittedAssignmentsCount = $enrollment
                ->studentAssignments()
                ->select('id')
                ->where('status', '=', StudentAssignment::STATUS_SUBMITTED)
                ->count();
            if ($studentSubmittedAssignmentsCount > 0) {
                $percentageOfSubmittedAssignments = calculateThePercentage(
                    $enrollment->student_assignments_count,
                    $studentSubmittedAssignmentsCount
                );
                if ($percentageOfSubmittedAssignments >= 40) {
                    $studentCountWith40PercentOrMoreSubmissions++;
                }
            }
        }

        return $studentCountWith40PercentOrMoreSubmissions;
    }

    /**
     * @param $enrollments
     * @return int
     */
    private function calculateTheNumberOfStudentsWithZeroSubmission(
        $enrollments
    ): int {
        $studentCountWithZeroSubmission = 0;
        foreach ($enrollments as $enrollment) {
            if ($enrollment->student_assignments_count = 0) {
                continue;
            }

            $studentActiveAssignmentsCount = $enrollment
                ->studentAssignments()
                ->select('id')
                ->where('status', '=', StudentAssignment::STATUS_ACTIVE)
                ->count();
            if (
                $enrollment->student_assignments_count = $studentActiveAssignmentsCount
            ) {
                $studentCountWithZeroSubmission++;
            }
        }

        return $studentCountWithZeroSubmission;
    }
}
