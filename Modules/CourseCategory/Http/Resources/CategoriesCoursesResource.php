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
                Arr::except(parent::toArray($request), [
                    'student_assignments',
                    'enrollments',
                    'created_at',
                    'updated_at',
                    'deleted_at',
                    'created_by',
                    'updated_by'
                ])
            ),
            'number_of_students' => ($studentCount = $this->enrollments->count()),

            'submitted_assignments_percentage' => $this->calculateThePercentage(
                $this->student_assignments->count(),
                $this->student_assignments
                    ->where('status', '=', StudentAssignment::STATUS_SUBMITTED)
                    ->count()
            ),

            'number_of_students_submitted_assignments' => $this->enrollments()
                ->select('id')
                ->whereRelation(
                    'studentAssignments',
                    'status',
                    '=',
                    StudentAssignment::STATUS_SUBMITTED
                )
                ->count(),
            'students_submitted_assignments_percentage' => $this->calculateThePercentage(
                $this->enrollments()
                    ->select('id')
                    ->whereHas('studentAssignments')
                    ->count(),
                $this->enrollments()
                    ->select('id')
                    ->whereRelation(
                        'studentAssignments',
                        'status',
                        '=',
                        StudentAssignment::STATUS_SUBMITTED
                    )
                    ->count()
            ),
            'number_of_students_where_submitted_assignments_is_40_or_above' => $this->calculateTheNumberOfStudentsWith40PercentOrMoreSubmission(
                $this->enrollments()
                    ->select('id')
                    ->withCount(['studentAssignments'])
                    ->get()
            ),
            'percentage_of_where_students_submitted_assignments_is_40_or_above' => $this->calculateThePercentage(
                $studentCount,
                $this->calculateTheNumberOfStudentsWith40PercentOrMoreSubmission(
                    $this->enrollments()
                        ->select('id')
                        ->withCount(['studentAssignments'])
                        ->get()
                )
            ),
            'number_of_students_submitted_assignments_is_zero' => $this->calculateTheNumberOfStudentsWithZeroSubmission(
                $this->enrollments()
                    ->select('id')
                    ->withCount(['studentAssignments'])
                    ->get()
            ),
            'percentage_of_where_students_submitted_assignments_is_zero' => $this->calculateThePercentage(
                $studentCount,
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
