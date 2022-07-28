<?php

namespace Modules\CourseCategory\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\StudentAssignment\Entities\StudentAssignment;

class CategoriesCoursesResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::only(parent::toArray($request), ['id', 'course_name'])
            ),
            'number_of_students' => $this->enrollments_count,

            'submitted_assignments_percentage' => $this->calculateThePercentage(
                $this->student_assignments_count,
                $this->submitted_student_assignments
            ),

            'number_of_students_submitted_assignments' =>
                $this->number_of_students_submitted_assignments,
            'students_submitted_assignments_percentage' => $this->calculateThePercentage(
                $this->number_of_students_who_have_student_assignments,
                $this->number_of_students_submitted_assignments
            ),
            'number_of_students_where_submitted_assignments_is_40_or_above' => $this->calculateTheNumberOfStudentsWith40PercentOrMoreSubmission(
                $this->enrollments()
                    ->select('id')
                    ->withCount(['studentAssignments'])
                    ->get()
            ),
            'percentage_of_where_students_submitted_assignments_is_40_or_above' => $this->calculateThePercentage(
                $this->enrollments_count,
                $this->calculateTheNumberOfStudentsWith40PercentOrMoreSubmission(
                    $this->enrollments()
                        ->select('id')
                        ->withCount(['studentAssignments'])
                        ->get()
                )
            ),
            'number_of_students_submitted_assignments_is_zero' => $this->calculateTheNumberOfStudentsWithZeroSubmission(
                $this->enrollments
                    ->select('id')
                    ->withCount(['studentAssignments'])
                    ->get()
            ),
            'percentage_of_where_students_submitted_assignments_is_zero' => $this->calculateThePercentage(
                $this->enrollments_count,
                $this->calculateTheNumberOfStudentsWithZeroSubmission(
                    $this->enrollments()
                        ->select('id')
                        ->withCount(['studentAssignments'])
                        ->get()
                )
            ),
            'number_of_students_submitted_excluding_package_assignments_is_zero' => $this->calculateTheNumberOfStudentsWithZeroSubmission(
                $this->enrollments()
                    ->select('id')
                    ->whereNull('package_id')
                    ->withCount(['studentAssignments'])
                    ->get()
            ),
            'percentage_of_where_students_submitted_excluding_package_assignments_is_zero' => $this->calculateThePercentage(
                $this->enrollments->whereNull('package_id')->count(),
                $this->calculateTheNumberOfStudentsWithZeroSubmission(
                    $this->enrollments()
                        ->select('id')
                        ->whereNull('package_id')
                        ->withCount(['studentAssignments'])
                        ->get()
                )
            )
        ];
    }

    /**
     * @param $total
     * @param $value
     * @return float|int
     */
    private function calculateThePercentage($total, $value): float|int
    {
        if ($total <= 0) {
            return 0;
        }
        return round(($value / $total) * 100, 2);
    }

    /**
     * @param $enrollments
     * @return int
     */
    private function calculateTheNumberOfStudentsWith40PercentOrMoreSubmission(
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
                $percentageOfSubmittedAssignments = $this->calculateThePercentage(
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
